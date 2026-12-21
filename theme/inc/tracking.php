<?php
/**
 * Meta piksel i Google Analytics 4, samo uz saglasnost (traka za kolačiće).
 * ID-jevi se upisuju u Izgled → Prilagodi → Carevna. Dok nisu upisani, nema ni trake ni skripti.
 *
 * Događaji: PageView, ViewContent (proizvod), AddToCart, InitiateCheckout, Purchase (Hvala), Search.
 * content_ids = ID proizvoda ili varijacije, isto kao `id` u Meta feedu (carevna-core/inc/meta-feed.php).
 * Vrednosti su ovde u RSD; Meti idu preračunate u EUR (Meta ne podržava dinar), GA4 dobija RSD.
 * Sve se šalje iz pregledača tek kad kupac prihvati kolačiće, pa radi i na keširanim stranama.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Upisani ID-jevi: ['fb' => '123...', 'ga' => 'G-...'].
 */
function carevna_tracking_ids(): array {
	$fb = preg_replace( '/\D/', '', carevna_opt( 'meta_pixel' ) );
	$ga = strtoupper( preg_replace( '/[^A-Za-z0-9\-]/', '', carevna_opt( 'ga4' ) ) );
	return array_filter(
		array(
			'fb' => $fb,
			'ga' => 0 === strpos( $ga, 'G-' ) ? $ga : '',
		)
	);
}

/**
 * Da li je uključeno bilo kakvo praćenje (pa treba traka za saglasnost).
 */
function carevna_tracking_enabled(): bool {
	return (bool) carevna_tracking_ids();
}

/**
 * Događaji za trenutnu stranu (bez ličnih podataka, osim na strani "Hvala").
 */
function carevna_tracking_events(): array {
	$events = array();
	if ( ! function_exists( 'is_product' ) ) {
		return $events;
	}

	if ( is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( $product ) {
			$price    = (float) ( $product->is_type( 'variable' ) ? $product->get_variation_price( 'min' ) : $product->get_price() );
			$events[] = array(
				'name' => 'ViewContent',
				'data' => array(
					'content_ids'  => array( (string) $product->get_id() ),
					'content_name' => $product->get_name(),
					'content_type' => $product->is_type( 'variable' ) ? 'product_group' : 'product',
					'value'        => $price,
					'currency'     => 'RSD',
				),
			);
		}
	} elseif ( is_checkout() && ! is_wc_endpoint_url( 'order-received' ) && WC()->cart && ! WC()->cart->is_empty() ) {
		$ids = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$ids[] = (string) ( ! empty( $item['variation_id'] ) ? $item['variation_id'] : $item['product_id'] );
		}
		$events[] = array(
			'name' => 'InitiateCheckout',
			'data' => array(
				'content_ids'  => array_values( array_unique( $ids ) ),
				'content_type' => 'product',
				'num_items'    => WC()->cart->get_cart_contents_count(),
				'value'        => (float) WC()->cart->get_total( 'edit' ),
				'currency'     => 'RSD',
			),
		);
	} elseif ( is_wc_endpoint_url( 'order-received' ) ) {
		$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
		$key   = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $order && $order->key_is_valid( $key ) && ! $order->has_status( 'failed' ) ) {
			$ids   = array();
			$count = 0;
			foreach ( $order->get_items() as $item ) {
				$ids[]  = (string) ( $item->get_variation_id() ? $item->get_variation_id() : $item->get_product_id() );
				$count += (int) $item->get_quantity();
			}
			$events[] = array(
				'name'  => 'Purchase',
				'order' => (string) $order->get_id(),
				'data'  => array(
					'content_ids'  => array_values( array_unique( $ids ) ),
					'content_type' => 'product',
					'num_items'    => $count,
					'value'        => (float) $order->get_total(),
					'currency'     => 'RSD',
				),
			);
		}
	} elseif ( is_search() ) {
		$events[] = array(
			'name' => 'Search',
			'data' => array( 'search_string' => get_search_query( false ) ),
		);
	}
	return $events;
}

/**
 * Napredno uparivanje za Meta (email i telefon kupca, Meta ih šifruje u pregledaču), samo na strani "Hvala".
 */
function carevna_tracking_user(): array {
	if ( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url( 'order-received' ) ) {
		return array();
	}
	$order = wc_get_order( absint( get_query_var( 'order-received' ) ) );
	$key   = isset( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $order || ! $order->key_is_valid( $key ) ) {
		return array();
	}
	$phone = preg_replace( '/\D/', '', $order->get_billing_phone() );
	if ( 0 === strpos( $phone, '0' ) ) {
		$phone = '381' . substr( $phone, 1 );
	}
	return array_filter(
		array(
			'em'      => strtolower( trim( $order->get_billing_email() ) ),
			'ph'      => $phone,
			'fn'      => mb_strtolower( $order->get_billing_first_name() ),
			'ln'      => mb_strtolower( $order->get_billing_last_name() ),
			'ct'      => mb_strtolower( preg_replace( '/\s+/', '', $order->get_billing_city() ) ),
			'zp'      => $order->get_billing_postcode(),
			'country' => 'rs',
		)
	);
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! carevna_tracking_enabled() ) {
			return;
		}
		wp_enqueue_script( 'carevna-consent', CAREVNA_URI . '/assets/js/consent.js', array(), carevna_asset_version( 'assets/js/consent.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'carevna-consent',
			'carevnaTrack',
			array_merge(
				carevna_tracking_ids(),
				array(
					// Meta ne podržava RSD: consent.js Meti šalje vrednost u EUR po ovom kursu (isti kao Meta feed u carevna-core).
					'eur'    => (float) get_option( 'carevna_eur_rate', 117.2 ),
					'events' => carevna_tracking_events(),
					'user'   => (object) carevna_tracking_user(),
				)
			)
		);
	},
	40
);

// Traka za kolačiće (prikazuje je JS ako izbor još nije napravljen).
add_action(
	'wp_footer',
	static function () {
		if ( ! carevna_tracking_enabled() ) {
			return;
		}
		?>
		<div class="cookie-bar" id="cookie-bar" role="dialog" aria-live="polite" aria-label="Kolačići" hidden>
			<div class="container cookie-bar__inner">
				<p class="cookie-bar__text">Koristimo kolačiće za korpu i, uz tvoju saglasnost, za merenje poseta i oglasa. <a href="<?php echo esc_url( carevna_page_url( 'politika-privatnosti' ) ); ?>">Više o tome</a></p>
				<div class="cookie-bar__actions">
					<button type="button" class="btn btn--outline btn--sm js-consent" data-consent="necessary">Samo neophodni</button>
					<button type="button" class="btn btn--dark btn--sm js-consent" data-consent="all">Prihvatam</button>
				</div>
			</div>
		</div>
		<?php
	},
	5
);

/**
 * [carevna_kolacici] — rečenica za Politiku privatnosti, prema servisima koji su uključeni.
 */
add_shortcode(
	'carevna_kolacici',
	static function () {
		$ids      = carevna_tracking_ids();
		$services = array();
		if ( ! empty( $ids['fb'] ) ) {
			$services[] = 'Meta piksel (Meta Platforms Ireland Ltd.) za merenje i prikazivanje oglasa na Facebooku i Instagramu';
		}
		if ( ! empty( $ids['ga'] ) ) {
			$services[] = 'Google Analytics (Google Ireland Ltd.) za statistiku poseta';
		}
		$text = 'Neophodni kolačići omogućavaju korpu i naplatu i rade uvek. Omiljeni proizvodi se čuvaju samo u tvom pregledaču.';
		if ( $services ) {
			$text .= ' Uz tvoju saglasnost, koju daješ u traci na dnu sajta, koristimo i: ' . implode( '; ', $services ) . '. Na strani „Hvala“ Meta pikselu šaljemo i email i telefon iz porudžbine u šifrovanom obliku, da bi merenje oglasa bilo tačnije. Ovi servisi mogu da prenose podatke van Srbije, uključujući SAD. Saglasnost možeš da promeniš ili povučeš u svakom trenutku preko linka „Podešavanja kolačića“ u dnu sajta.';
		} else {
			$text .= ' Kolačiće za analitiku i oglase trenutno ne koristimo. Ako ih uvedemo, pre toga ćemo te pitati za saglasnost.';
		}
		return esc_html( $text );
	}
);
