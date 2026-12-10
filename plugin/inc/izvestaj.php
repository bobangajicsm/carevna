<?php
/**
 * Nedeljni izveštaj "Carevna brojke".
 *
 * Svakog ponedeljka u 7:00 stiže mejl sa brojkama za prošlu nedelju (ponedeljak–nedelja):
 * porudžbine, promet, naša zarada (rabat), otkazane, plaćanje, top proizvodi, recenzije i prijave
 * na newsletter. Čita ga nedeljna provera u Carevna OS (Google Sheet "Carevna — Dužnosti").
 *
 * Primaoci se podešavaju u WooCommerce → Nedeljni izveštaj (opcija u bazi, ne u kodu: repo je javan).
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_IZVESTAJ_OPTION = 'carevna_izvestaj_primaoci';
const CAREVNA_IZVESTAJ_HOOK   = 'carevna_izvestaj_nedeljni';

/**
 * Prošla nedelja: ponedeljak 00:00 do sledećeg ponedeljka 00:00 (lokalno vreme).
 *
 * @param DateTimeImmutable|null $now Sada (za test).
 * @return DateTimeImmutable[] [početak, kraj (isključen)]
 */
function carevna_izvestaj_period( ?DateTimeImmutable $now = null ): array {
	$now   = $now ?: new DateTimeImmutable( 'now', wp_timezone() );
	$start = $now->modify( 'monday this week' )->setTime( 0, 0 )->modify( '-7 days' );
	return array( $start, $start->modify( '+7 days' ) );
}

/**
 * Primaoci izveštaja.
 */
function carevna_izvestaj_primaoci(): array {
	$raw  = (string) get_option( CAREVNA_IZVESTAJ_OPTION, '' );
	$list = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', $raw ) ) ), 'is_email' );
	return $list ? array_values( $list ) : array( CAREVNA_SHOP_EMAIL );
}

/**
 * Brojke za period.
 *
 * @param DateTimeImmutable $start Početak.
 * @param DateTimeImmutable $end   Kraj (isključen).
 */
function carevna_izvestaj_data( DateTimeImmutable $start, DateTimeImmutable $end ): array {
	$orders = wc_get_orders(
		array(
			'limit'        => -1,
			'type'         => 'shop_order',
			'date_created' => $start->getTimestamp() . '...' . ( $end->getTimestamp() - 1 ),
		)
	);

	$valid_statuses = array( 'processing', 'on-hold', 'completed' );
	$d              = array(
		'porudzbine'      => 0,
		'promet'          => 0.0,
		'zarada'          => 0.0,
		'otkazane'        => 0,
		'vracene'         => 0,
		'neuspele'        => 0,
		'ceka_placanje'   => 0,
		'pouzecem'        => 0,
		'karticom'        => 0,
		'ponovni_kupci'   => 0,
		'proizvodi'       => array(),
		'recenzije'       => 0,
		'utisci'          => 0,
		'newsletter'      => 0,
		'prosek'          => 0.0,
		'od'              => $start->format( 'Y-m-d' ),
		'do'              => $end->modify( '-1 day' )->format( 'Y-m-d' ),
	);

	foreach ( $orders as $order ) {
		if ( ! $order instanceof WC_Order ) {
			continue;
		}
		$status = $order->get_status();
		if ( 'cancelled' === $status ) {
			++$d['otkazane'];
			continue;
		}
		if ( 'refunded' === $status ) {
			++$d['vracene'];
			continue;
		}
		if ( 'failed' === $status ) {
			++$d['neuspele'];
			continue;
		}
		if ( 'pending' === $status ) {
			++$d['ceka_placanje'];
			continue;
		}
		if ( ! in_array( $status, $valid_statuses, true ) ) {
			continue;
		}

		++$d['porudzbine'];
		$d['promet'] += (float) $order->get_total() - (float) $order->get_total_refunded();
		if ( 'cod' === $order->get_payment_method() ) {
			++$d['pouzecem'];
		} else {
			++$d['karticom'];
		}

		foreach ( $order->get_items() as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$line   = (float) $item->get_total() + (float) $item->get_total_tax();
			$rebate = (float) $item->get_meta( '_carevna_rabat' );
			$d['zarada'] += $line * $rebate / 100;
			$name = $item->get_name();
			$d['proizvodi'][ $name ] = ( $d['proizvodi'][ $name ] ?? 0 ) + (int) $item->get_quantity();
		}

		$email = $order->get_billing_email();
		if ( $email ) {
			$earlier = wc_get_orders(
				array(
					'limit'         => 1,
					'return'        => 'ids',
					'billing_email' => $email,
					'status'        => $valid_statuses,
					'date_created'  => '<' . $start->getTimestamp(),
				)
			);
			if ( $earlier ) {
				++$d['ponovni_kupci'];
			}
		}
	}

	$d['prosek'] = $d['porudzbine'] ? $d['promet'] / $d['porudzbine'] : 0.0;
	arsort( $d['proizvodi'] );
	$d['proizvodi'] = array_slice( $d['proizvodi'], 0, 5, true );

	$range = array(
		'after'     => $start->format( 'Y-m-d H:i:s' ),
		'before'    => $end->format( 'Y-m-d H:i:s' ),
		'inclusive' => true,
	);
	$d['recenzije'] = (int) get_comments(
		array(
			'type'       => 'review',
			'status'     => 'all',
			'count'      => true,
			'date_query' => array( $range ),
		)
	);
	if ( defined( 'CAREVNA_SHOP_REVIEW' ) ) {
		$d['utisci'] = (int) get_comments(
			array(
				'type'       => CAREVNA_SHOP_REVIEW,
				'status'     => 'all',
				'count'      => true,
				'date_query' => array( $range ),
			)
		);
	}

	if ( defined( 'CAREVNA_NEWSLETTER_OPTION' ) ) {
		$utc_start = $start->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i' );
		$utc_end   = $end->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i' );
		foreach ( (array) get_option( CAREVNA_NEWSLETTER_OPTION, array() ) as $when ) {
			if ( is_string( $when ) && $when >= $utc_start && $when < $utc_end ) {
				++$d['newsletter'];
			}
		}
	}

	return $d;
}

/**
 * Datum kao "7. 12."
 *
 * @param string $ymd Datum Y-m-d.
 */
function carevna_izvestaj_dan( string $ymd ): string {
	$t = strtotime( $ymd );
	return (int) gmdate( 'j', $t ) . '. ' . (int) gmdate( 'n', $t ) . '.';
}

/**
 * Mejl: naslov i HTML.
 *
 * @param array $d Brojke.
 * @return string[] [naslov, html]
 */
function carevna_izvestaj_mail( array $d ): array {
	$din   = static fn( $n ) => number_format( (float) $n, 0, ',', '.' ) . ' din';
	$title = 'Carevna brojke: ' . carevna_izvestaj_dan( $d['od'] ) . '–' . carevna_izvestaj_dan( $d['do'] ) . ' ' . gmdate( 'Y', strtotime( $d['do'] ) );

	$rows = array(
		'Porudžbine'                   => (string) $d['porudzbine'],
		'Promet'                       => $din( $d['promet'] ),
		'Prosečna porudžbina'          => $din( $d['prosek'] ),
		'Naša zarada (rabat)'          => $din( $d['zarada'] ),
		'Pouzećem / karticom'          => $d['pouzecem'] . ' / ' . $d['karticom'],
		'Kupci koji su već kupovali'   => (string) $d['ponovni_kupci'],
		'Otkazane'                     => (string) $d['otkazane'],
		'Vraćen novac'                 => (string) $d['vracene'],
		'Neuspela plaćanja'            => (string) $d['neuspele'],
		'Čeka plaćanje'                => (string) $d['ceka_placanje'],
		'Nove recenzije proizvoda'     => (string) $d['recenzije'],
		'Novi utisci o prodavnici'     => (string) $d['utisci'],
		'Nove prijave na newsletter'   => (string) $d['newsletter'],
	);

	$html  = '<div style="font-family:Arial,sans-serif;font-size:14px;color:#1E1A1B">';
	$html .= '<p>Brojke sa carevna.rs za ' . esc_html( carevna_izvestaj_dan( $d['od'] ) . '–' . carevna_izvestaj_dan( $d['do'] ) ) . ' (ponedeljak–nedelja).</p>';
	$html .= '<table cellpadding="6" style="border-collapse:collapse">';
	foreach ( $rows as $label => $value ) {
		$html .= '<tr><td style="border-bottom:1px solid #eee">' . esc_html( $label ) . '</td><td style="border-bottom:1px solid #eee;text-align:right"><strong>' . esc_html( $value ) . '</strong></td></tr>';
	}
	$html .= '</table>';
	if ( $d['proizvodi'] ) {
		$html .= '<p><strong>Najprodavanije:</strong></p><ol>';
		foreach ( $d['proizvodi'] as $name => $qty ) {
			$html .= '<li>' . esc_html( $name ) . ' (' . (int) $qty . ')</li>';
		}
		$html .= '</ol>';
	}
	// Red za automatsku nedeljnu proveru (Carevna OS ga čita iz mejla).
	$machine = sprintf(
		'BROJKE od=%s do=%s porudzbine=%d promet=%d prosek=%d zarada=%d pouzecem=%d karticom=%d ponovni=%d otkazane=%d vracene=%d neuspele=%d recenzije=%d utisci=%d newsletter=%d',
		$d['od'],
		$d['do'],
		$d['porudzbine'],
		round( $d['promet'] ),
		round( $d['prosek'] ),
		round( $d['zarada'] ),
		$d['pouzecem'],
		$d['karticom'],
		$d['ponovni_kupci'],
		$d['otkazane'],
		$d['vracene'],
		$d['neuspele'],
		$d['recenzije'],
		$d['utisci'],
		$d['newsletter']
	);
	$html .= '<p style="color:#999;font-size:11px">' . esc_html( $machine ) . '</p></div>';

	return array( $title, $html );
}

/**
 * Pošalji izveštaj za prošlu nedelju.
 */
function carevna_izvestaj_send(): bool {
	if ( ! function_exists( 'wc_get_orders' ) ) {
		return false;
	}
	list( $start, $end ) = carevna_izvestaj_period();
	list( $title, $html ) = carevna_izvestaj_mail( carevna_izvestaj_data( $start, $end ) );
	return wp_mail( carevna_izvestaj_primaoci(), $title, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
}
add_action( CAREVNA_IZVESTAJ_HOOK, 'carevna_izvestaj_send' );

// Zakazivanje: svakog ponedeljka u 7:00.
add_action(
	'init',
	static function () {
		if ( wp_next_scheduled( CAREVNA_IZVESTAJ_HOOK ) ) {
			return;
		}
		$next = new DateTimeImmutable( 'monday this week 07:00', wp_timezone() );
		if ( $next->getTimestamp() <= time() ) {
			$next = $next->modify( '+7 days' );
		}
		wp_schedule_event( $next->getTimestamp(), 'weekly', CAREVNA_IZVESTAJ_HOOK );
	}
);

// WooCommerce → Nedeljni izveštaj: primaoci, pregled i slanje odmah.
add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'woocommerce', 'Nedeljni izveštaj', 'Nedeljni izveštaj', 'manage_woocommerce', 'carevna-izvestaj', 'carevna_izvestaj_admin_page' );
	},
	60
);

add_action(
	'admin_post_carevna_izvestaj',
	static function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Nemate dozvolu.' );
		}
		check_admin_referer( 'carevna_izvestaj' );
		$raw = isset( $_POST['primaoci'] ) ? sanitize_text_field( wp_unslash( $_POST['primaoci'] ) ) : '';
		update_option( CAREVNA_IZVESTAJ_OPTION, $raw, false );
		$msg = 'sacuvano';
		if ( isset( $_POST['posalji'] ) ) {
			$msg = carevna_izvestaj_send() ? 'poslato' : 'greska';
		}
		wp_safe_redirect( admin_url( 'admin.php?page=carevna-izvestaj&poruka=' . $msg ) );
		exit;
	}
);

/**
 * Admin strana izveštaja.
 */
function carevna_izvestaj_admin_page() {
	list( $start, $end ) = carevna_izvestaj_period();
	list( $title, $html ) = carevna_izvestaj_mail( carevna_izvestaj_data( $start, $end ) );
	$next   = wp_next_scheduled( CAREVNA_IZVESTAJ_HOOK );
	$poruka = isset( $_GET['poruka'] ) ? sanitize_key( wp_unslash( $_GET['poruka'] ) ) : '';
	$texts  = array(
		'sacuvano' => 'Sačuvano.',
		'poslato'  => 'Izveštaj je poslat.',
		'greska'   => 'Slanje nije uspelo.',
	);
	echo '<div class="wrap"><h1>Nedeljni izveštaj</h1>';
	if ( isset( $texts[ $poruka ] ) ) {
		echo '<div class="notice notice-info"><p>' . esc_html( $texts[ $poruka ] ) . '</p></div>';
	}
	echo '<p>Svakog ponedeljka u 7:00 stiže mejl sa brojkama za prošlu nedelju.';
	if ( $next ) {
		echo ' Sledeći: <strong>' . esc_html( wp_date( 'j. n. Y. H:i', $next ) ) . '</strong>.';
	}
	echo '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'carevna_izvestaj' );
	echo '<input type="hidden" name="action" value="carevna_izvestaj">';
	echo '<p><label for="primaoci"><strong>Primaoci</strong> (zarezom odvojeni)</label><br>';
	echo '<input type="text" class="large-text" id="primaoci" name="primaoci" value="' . esc_attr( (string) get_option( CAREVNA_IZVESTAJ_OPTION, '' ) ) . '" placeholder="' . esc_attr( CAREVNA_SHOP_EMAIL ) . '"></p>';
	echo '<p><button class="button button-primary" name="sacuvaj" value="1">Sačuvaj</button> ';
	echo '<button class="button" name="posalji" value="1">Sačuvaj i pošalji sada</button></p></form>';
	echo '<h2>' . esc_html( $title ) . '</h2>' . wp_kses_post( $html ) . '</div>';
}
