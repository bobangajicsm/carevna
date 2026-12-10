<?php
/**
 * Ocene kupaca: 7 dana posle "Završeno" kupac dobija jedan mejl sa linkom na stranu
 * "Oceni porudžbinu" (bez naloga). Tamo oceni Carevnu (zvezdice + komentar) i svaki proizvod.
 *
 * - Ocena Carevne je komentar tipa "carevna_shop" na strani "Utisci kupaca" (prosek + komentari).
 * - Ocena proizvoda je obična Woo recenzija sa oznakom "verifikovani kupac".
 * - Sve čeka odobrenje (Komentari / Proizvodi → Recenzije), a kontakt@carevna.rs dobija obaveštenje.
 * - Ocenu daje samo kupac sa linkom iz mejla (ključ vezan za porudžbinu), i to jednom.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_SHOP_REVIEW = 'carevna_shop';

/**
 * ID strane po slug-u (0 ako ne postoji).
 *
 * @param string $slug Slug.
 */
function carevna_ocene_page( string $slug ): int {
	$page = get_page_by_path( $slug );
	return $page ? (int) $page->ID : 0;
}

/**
 * Link za ocenjivanje porudžbine (sa ključem).
 *
 * @param WC_Order $order Porudžbina.
 */
function carevna_ocene_url( WC_Order $order ): string {
	$key = (string) $order->get_meta( '_carevna_ocena_kljuc' );
	if ( '' === $key ) {
		$key = wp_generate_password( 32, false );
		$order->update_meta_data( '_carevna_ocena_kljuc', $key );
		$order->save();
	}
	return add_query_arg(
		array(
			'o' => $order->get_id(),
			'k' => $key,
		),
		get_permalink( carevna_ocene_page( 'oceni' ) )
	);
}

/* ---------- Zakazivanje i mejl ---------- */

add_action(
	'woocommerce_order_status_completed',
	static function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! is_email( $order->get_billing_email() ) || $order->get_meta( '_carevna_ocena_zakazana' ) ) {
			return;
		}
		$when = time() + (int) apply_filters( 'carevna_ocene_delay', 7 * DAY_IN_SECONDS );
		$order->update_meta_data( '_carevna_ocena_zakazana', $when );
		$order->save();
		carevna_ocene_url( $order ); // Napravi ključ.
		wp_schedule_single_event( $when, 'carevna_ocene_mejl', array( (int) $order_id ) );
	}
);

add_action( 'carevna_ocene_mejl', 'carevna_ocene_send' );

/**
 * Pošalje kupcu mejl za ocenu (jednom).
 *
 * @param int  $order_id Porudžbina.
 * @param bool $force    Pošalji i ako je već poslat.
 */
function carevna_ocene_send( $order_id, bool $force = false ): bool {
	$order = wc_get_order( $order_id );
	if ( ! $order || ! is_email( $order->get_billing_email() ) ) {
		return false;
	}
	if ( ! $force && ( $order->get_meta( '_carevna_ocena_poslata' ) || $order->get_meta( '_carevna_ocena_data' ) || ! $order->has_status( 'completed' ) ) ) {
		return false;
	}
	$name    = trim( (string) $order->get_billing_first_name() );
	$button  = 'display:inline-block;padding:14px 30px;border-radius:999px;background:#1E1A1B;color:#FFFCF9;text-decoration:none;font-size:13px;font-weight:600;letter-spacing:.1em;text-transform:uppercase';
	$content = sprintf(
		'<p>Zdravo%1$s,</p><p>tvoja porudžbina #%2$s je stigla pre par dana. Imaš li minut da nam kažeš kako ti se dopada nakit i kako je prošla kupovina?</p><p>Tvoja ocena pomaže drugima da izaberu, a nama da biramo još bolje.</p><p style="margin:28px 0;text-align:center"><a href="%3$s" style="%4$s">Oceni porudžbinu</a></p><p>Hvala ti!<br>Carevna</p>',
		'' !== $name ? ' ' . esc_html( $name ) : '',
		esc_html( $order->get_order_number() ),
		esc_url( carevna_ocene_url( $order ) ),
		$button
	);
	$mailer = WC()->mailer();
	$sent   = $mailer->send(
		$order->get_billing_email(),
		sprintf( 'Kako ti se dopada nakit? Oceni porudžbinu #%s', $order->get_order_number() ),
		$mailer->wrap_message( 'Kako ti se dopada?', $content )
	);
	if ( $sent ) {
		$order->update_meta_data( '_carevna_ocena_poslata', time() );
		$order->save();
		$order->add_order_note( 'Kupcu je poslat mejl za ocenu porudžbine.' );
	}
	return (bool) $sent;
}

// Akcija u porudžbini: "Pošalji mejl za ocenu".
add_filter(
	'woocommerce_order_actions',
	static function ( $actions ) {
		$actions['carevna_ocene_mejl'] = 'Pošalji mejl za ocenu';
		return $actions;
	}
);
add_action(
	'woocommerce_order_action_carevna_ocene_mejl',
	static function ( $order ) {
		carevna_ocene_send( $order->get_id(), true );
	}
);

/* ---------- Strana "Oceni porudžbinu" ---------- */

/**
 * Porudžbina iz linka, ako je ključ ispravan.
 */
function carevna_ocene_order_from_request(): ?WC_Order {
	// phpcs:disable WordPress.Security.NonceVerification -- ključ iz mejla je provera.
	$order_id = isset( $_REQUEST['o'] ) ? absint( $_REQUEST['o'] ) : 0;
	$key      = isset( $_REQUEST['k'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['k'] ) ) : '';
	// phpcs:enable
	$order = $order_id ? wc_get_order( $order_id ) : null;
	if ( ! $order || '' === $key ) {
		return null;
	}
	$saved = (string) $order->get_meta( '_carevna_ocena_kljuc' );
	return ( '' !== $saved && hash_equals( $saved, $key ) ) ? $order : null;
}

/**
 * Proizvodi iz porudžbine (glavni proizvod, bez duplikata): ID => naziv.
 *
 * @param WC_Order $order Porudžbina.
 */
function carevna_ocene_products( WC_Order $order ): array {
	$list = array();
	foreach ( $order->get_items() as $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			continue;
		}
		$id = $item->get_product_id();
		if ( $id && get_post( $id ) ) {
			$list[ $id ] = $item->get_name();
		}
	}
	return $list;
}

// Strana bez keša i bez indeksiranja (svaki link je lični).
add_action(
	'template_redirect',
	static function () {
		if ( ! is_page( 'oceni' ) ) {
			return;
		}
		nocache_headers();
		do_action( 'litespeed_control_set_nocache', 'carevna ocene' );

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['carevna_ocene'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			return;
		}
		$order = carevna_ocene_order_from_request();
		if ( ! $order || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_carevna_ocene'] ?? '' ) ), 'carevna_ocene_' . $order->get_id() ) ) {
			return;
		}
		if ( ! $order->get_meta( '_carevna_ocena_data' ) ) {
			carevna_ocene_save( $order );
		}
		wp_safe_redirect( add_query_arg( 'hvala', 1, carevna_ocene_url( $order ) ) );
		exit;
	}
);

add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( is_page( 'oceni' ) ) {
			$robots['noindex']  = true;
			$robots['nofollow'] = true;
		} elseif ( is_page( 'utisci-kupaca' ) && ! carevna_shop_rating()[1] ) {
			$robots['noindex'] = true; // Prazna strana ne ide u Google dok ne stigne prva ocena.
		}
		return $robots;
	}
);

/**
 * Upis ocena iz forme.
 *
 * @param WC_Order $order Porudžbina.
 */
function carevna_ocene_save( WC_Order $order ): void {
	// phpcs:disable WordPress.Security.NonceVerification -- provereno u template_redirect.
	$clean_rating = static fn( $v ): int => max( 0, min( 5, (int) $v ) );
	$clean_text   = static fn( $v ): string => mb_substr( trim( sanitize_textarea_field( wp_unslash( (string) $v ) ) ), 0, 1500 );
	$name         = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['ime'] ?? '' ) ) ), 0, 40 );
	$city         = mb_substr( trim( sanitize_text_field( wp_unslash( $_POST['grad'] ?? '' ) ) ), 0, 40 );
	$name         = '' !== $name ? $name : 'Kupac';
	$email        = $order->get_billing_email();
	$lines        = array();

	$shop_rating = $clean_rating( $_POST['ocena_carevna'] ?? 0 );
	$shop_text   = $clean_text( $_POST['tekst_carevna'] ?? '' );
	$page_id     = carevna_ocene_page( 'utisci-kupaca' );
	if ( $shop_rating && $page_id ) {
		wp_insert_comment(
			array(
				'comment_post_ID'      => $page_id,
				'comment_author'       => $name,
				'comment_author_email' => $email,
				'comment_content'      => $shop_text,
				'comment_type'         => CAREVNA_SHOP_REVIEW,
				'comment_approved'     => 0,
				'comment_meta'         => array(
					'rating'         => $shop_rating,
					'grad'           => $city,
					'_carevna_order' => $order->get_id(),
				),
			)
		);
		$lines[] = 'Carevna: ' . str_repeat( '★', $shop_rating ) . ( '' !== $shop_text ? ' „' . $shop_text . '“' : '' );
	}

	$ratings = (array) ( $_POST['ocena'] ?? array() );
	$texts   = (array) ( $_POST['tekst'] ?? array() );
	foreach ( carevna_ocene_products( $order ) as $product_id => $product_name ) {
		$rating = $clean_rating( $ratings[ $product_id ] ?? 0 );
		if ( ! $rating ) {
			continue;
		}
		$text = $clean_text( $texts[ $product_id ] ?? '' );
		wp_insert_comment(
			array(
				'comment_post_ID'      => $product_id,
				'comment_author'       => $name,
				'comment_author_email' => $email,
				'comment_content'      => $text,
				'comment_type'         => 'review',
				'comment_approved'     => 0,
				'comment_meta'         => array(
					'rating'         => $rating,
					'verified'       => 1,
					'grad'           => $city,
					'_carevna_order' => $order->get_id(),
				),
			)
		);
		$lines[] = $product_name . ': ' . str_repeat( '★', $rating ) . ( '' !== $text ? ' „' . $text . '“' : '' );
	}
	// phpcs:enable

	$order->update_meta_data( '_carevna_ocena_data', time() );
	$order->save();
	$order->add_order_note( 'Kupac je ocenio porudžbinu:' . "\n" . implode( "\n", $lines ) );

	// Obaveštenje nama, sa linkom za odobravanje.
	$to = (string) get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) );
	wp_mail(
		$to,
		sprintf( 'Nova ocena: porudžbina #%s (%s)', $order->get_order_number(), $shop_rating ? $shop_rating . '/5' : 'samo proizvodi' ),
		$name . ( '' !== $city ? ', ' . $city : '' ) . "\n\n" . implode( "\n\n", $lines ) . "\n\nOdobri ili sakrij:\n" . admin_url( 'edit-comments.php?comment_status=moderated' ) . "\n\nPorudžbina:\n" . $order->get_edit_order_url()
	);
}

/**
 * Zvezdice za izbor (radio dugmad, 5 → 1 zbog CSS-a).
 *
 * @param string $name     Ime polja.
 * @param bool   $required Obavezno.
 * @param string $label    Za čitače ekrana.
 */
function carevna_ocene_stars_input( string $name, bool $required, string $label ): string {
	$out = '<span class="rate-stars" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
	for ( $i = 5; $i >= 1; $i-- ) {
		$id   = sanitize_html_class( $name ) . '-' . $i;
		$out .= sprintf(
			'<input type="radio" id="%1$s" name="%2$s" value="%3$d"%4$s><label for="%1$s" title="%3$d od 5"><span class="screen-reader-text">%3$d od 5</span>★</label>',
			esc_attr( $id ),
			esc_attr( $name ),
			$i,
			$required && 5 === $i ? ' required' : ''
		);
	}
	return $out . '</span>';
}

// [carevna_oceni] — forma za ocenu porudžbine.
add_shortcode(
	'carevna_oceni',
	static function () {
		$order = carevna_ocene_order_from_request();
		if ( ! $order ) {
			return '<div class="rate-box"><p class="rate-box__title">Link za ocenu nije ispravan</p><p>Otvori ga iz mejla koji smo ti poslali, ili nam piši ako ne radi.</p></div>';
		}
		// phpcs:ignore WordPress.Security.NonceVerification
		if ( ! empty( $_GET['hvala'] ) || $order->get_meta( '_carevna_ocena_data' ) ) {
			$utisci = get_permalink( carevna_ocene_page( 'utisci-kupaca' ) );
			return '<div class="rate-box"><p class="rate-box__title">Hvala ti!</p><p>Ocena je stigla. Objavljujemo je čim je pogledamo.</p>' . ( $utisci ? '<p><a class="btn btn--outline" href="' . esc_url( $utisci ) . '">Pogledaj utiske kupaca</a></p>' : '' ) . '</div>';
		}

		$first = trim( (string) $order->get_billing_first_name() );
		$last  = trim( (string) $order->get_billing_last_name() );
		$sign  = $first . ( '' !== $last ? ' ' . mb_substr( $last, 0, 1 ) . '.' : '' );
		ob_start();
		?>
		<form class="rate-form" method="post" action="<?php echo esc_url( carevna_ocene_url( $order ) ); ?>">
			<?php wp_nonce_field( 'carevna_ocene_' . $order->get_id(), '_carevna_ocene' ); ?>
			<input type="hidden" name="carevna_ocene" value="1">

			<fieldset class="rate-block">
				<legend class="rate-block__title">Kako je prošla kupovina u Carevni?</legend>
				<p class="rate-block__hint">Porudžbina #<?php echo esc_html( $order->get_order_number() ); ?>: pakovanje, dostava, kako smo se dopisivali.</p>
				<?php echo carevna_ocene_stars_input( 'ocena_carevna', true, 'Ocena Carevne' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<label class="rate-block__label" for="tekst-carevna">Napiši par reči (nije obavezno)</label>
				<textarea id="tekst-carevna" name="tekst_carevna" rows="3" maxlength="1500" placeholder="Npr. stiglo brzo, lepo upakovano, poklon je oduševio."></textarea>
			</fieldset>

			<?php foreach ( carevna_ocene_products( $order ) as $carevna_pid => $carevna_name ) : ?>
				<?php $carevna_product = wc_get_product( $carevna_pid ); ?>
				<fieldset class="rate-block rate-block--product">
					<span class="rate-block__img"><?php echo $carevna_product ? $carevna_product->get_image( 'woocommerce_thumbnail' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<span class="rate-block__body">
						<legend class="rate-block__title"><?php echo esc_html( $carevna_name ); ?></legend>
						<?php echo carevna_ocene_stars_input( 'ocena[' . $carevna_pid . ']', false, 'Ocena: ' . $carevna_name ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<label class="rate-block__label" for="tekst-<?php echo (int) $carevna_pid; ?>">Kako stoji, kako ti se dopada? (nije obavezno)</label>
						<textarea id="tekst-<?php echo (int) $carevna_pid; ?>" name="tekst[<?php echo (int) $carevna_pid; ?>]" rows="2" maxlength="1500"></textarea>
					</span>
				</fieldset>
			<?php endforeach; ?>

			<fieldset class="rate-block rate-block--who">
				<legend class="rate-block__title">Kako da te potpišemo?</legend>
				<div class="rate-who">
					<label for="rate-ime">Ime<input id="rate-ime" class="input" type="text" name="ime" maxlength="40" value="<?php echo esc_attr( $sign ); ?>"></label>
					<label for="rate-grad">Grad<input id="rate-grad" class="input" type="text" name="grad" maxlength="40" value="<?php echo esc_attr( $order->get_shipping_city() ? $order->get_shipping_city() : $order->get_billing_city() ); ?>"></label>
				</div>
				<p class="rate-block__hint">Ime i grad stoje uz ocenu na sajtu. Mejl i adresa se ne prikazuju.</p>
			</fieldset>

			<button type="submit" class="btn btn--dark btn--block">Pošalji ocenu</button>
		</form>
		<?php
		return (string) ob_get_clean();
	}
);

/* ---------- Strana "Utisci kupaca" ---------- */

/**
 * Odobrene ocene Carevne.
 *
 * @param int $number Koliko (0 = sve).
 * @return WP_Comment[]
 */
function carevna_shop_reviews( int $number = 0 ): array {
	$page_id = carevna_ocene_page( 'utisci-kupaca' );
	if ( ! $page_id ) {
		return array();
	}
	return get_comments(
		array(
			'post_id' => $page_id,
			'type'    => CAREVNA_SHOP_REVIEW,
			'status'  => 'approve',
			'number'  => $number,
		)
	);
}

/**
 * Prosek i broj odobrenih ocena Carevne: [prosek, broj].
 */
function carevna_shop_rating(): array {
	$reviews = carevna_shop_reviews();
	$sum     = 0;
	foreach ( $reviews as $review ) {
		$sum += (int) get_comment_meta( $review->comment_ID, 'rating', true );
	}
	return array( $reviews ? round( $sum / count( $reviews ), 1 ) : 0.0, count( $reviews ) );
}

/**
 * Mesec i godina na srpskom ("decembar 2026"), nezavisno od jezika sajta.
 *
 * @param string $date Datum iz baze.
 */
function carevna_ocene_month( string $date ): string {
	$months = array( 'januar', 'februar', 'mart', 'april', 'maj', 'jun', 'jul', 'avgust', 'septembar', 'oktobar', 'novembar', 'decembar' );
	$time   = strtotime( $date );
	return $months[ (int) gmdate( 'n', $time ) - 1 ] . ' ' . gmdate( 'Y', $time );
}

/**
 * "37 ocena" sa ispravnim padežom.
 *
 * @param int $count Broj.
 */
function carevna_ocene_label( int $count ): string {
	$mod10  = $count % 10;
	$mod100 = $count % 100;
	if ( 1 === $mod10 && 11 !== $mod100 ) {
		return $count . ' ocena';
	}
	if ( $mod10 >= 2 && $mod10 <= 4 && ( $mod100 < 12 || $mod100 > 14 ) ) {
		return $count . ' ocene';
	}
	return $count . ' ocena';
}

// [carevna_utisci] — prosek i komentari kupaca o Carevni.
add_shortcode(
	'carevna_utisci',
	static function () {
		list( $avg, $count ) = carevna_shop_rating();
		if ( ! $count ) {
			return '<div class="rate-box"><p class="rate-box__title">Prve ocene stižu uskoro</p><p>Kupila si nešto kod nas? Kad paket stigne, poslaćemo ti mejl sa linkom za ocenu.</p></div>';
		}
		$out  = '<div class="shop-rating"><p class="shop-rating__avg">' . esc_html( number_format( $avg, 1, ',', '' ) ) . '</p><p class="shop-rating__stars" aria-hidden="true">' . esc_html( str_repeat( '★', (int) round( $avg ) ) ) . '</p><p class="shop-rating__count">od 5, na osnovu ' . esc_html( carevna_ocene_label( $count ) ) . ' kupaca</p></div>';
		$out .= '<div class="shop-reviews">';
		foreach ( carevna_shop_reviews( 60 ) as $review ) {
			$rating = (int) get_comment_meta( $review->comment_ID, 'rating', true );
			$city   = (string) get_comment_meta( $review->comment_ID, 'grad', true );
			$out   .= '<figure class="shop-review"><p class="shop-review__stars" aria-label="Ocena ' . $rating . ' od 5">' . esc_html( str_repeat( '★', $rating ) ) . '</p>';
			if ( '' !== trim( $review->comment_content ) ) {
				$out .= '<blockquote class="shop-review__text">' . esc_html( $review->comment_content ) . '</blockquote>';
			}
			$out .= '<figcaption class="shop-review__who">' . esc_html( $review->comment_author . ( '' !== $city ? ', ' . $city : '' ) ) . ' · ' . esc_html( carevna_ocene_month( $review->comment_date ) ) . ' · verifikovana kupovina</figcaption></figure>';
		}
		return $out . '</div>';
	}
);

/* ---------- Admin ---------- */

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'woocommerce', 'Utisci kupaca', 'Utisci kupaca', 'moderate_comments', 'edit-comments.php?comment_type=' . CAREVNA_SHOP_REVIEW );
	},
	60
);

// U listi komentara: zvezdice i link na porudžbinu.
add_filter(
	'comment_text',
	static function ( $text, $comment = null ) {
		if ( ! is_admin() || ! $comment instanceof WP_Comment || ! in_array( $comment->comment_type, array( CAREVNA_SHOP_REVIEW, 'review' ), true ) ) {
			return $text;
		}
		$rating   = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
		$order_id = (int) get_comment_meta( $comment->comment_ID, '_carevna_order', true );
		$prefix   = '';
		if ( CAREVNA_SHOP_REVIEW === $comment->comment_type ) { // Woo recenzijama zvezdice već pokazuje sam.
			$prefix = ( $rating ? '<strong style="color:#A63D5B">' . str_repeat( '★', $rating ) . '</strong> ' : '' ) . '<em>Ocena Carevne</em> ';
		}
		$suffix = $order_id ? '<br><a href="' . esc_url( admin_url( 'post.php?post=' . $order_id . '&action=edit' ) ) . '">Porudžbina #' . $order_id . '</a>' : '';
		return $prefix . ( '' !== trim( (string) $text ) ? $text : '<em>(bez komentara)</em>' ) . $suffix;
	},
	10,
	2
);

// Strane "Oceni porudžbinu" i "Utisci kupaca" i link u footeru (jednom).
add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_ocene_v', 0 ) >= 1 ) {
			return;
		}
		update_option( 'carevna_ocene_v', 1 );
		$pages = array(
			'oceni'         => array( 'Oceni porudžbinu', '<!-- wp:shortcode -->' . "\n" . '[carevna_oceni]' . "\n" . '<!-- /wp:shortcode -->' ),
			'utisci-kupaca' => array( 'Utisci kupaca', '<!-- wp:paragraph -->' . "\n" . '<p>Posle svake isporuke molimo kupce da ocene kupovinu. Ovde su njihove ocene i utisci, i dobri i loši.</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n\n" . '<!-- wp:shortcode -->' . "\n" . '[carevna_utisci]' . "\n" . '<!-- /wp:shortcode -->' ),
		);
		foreach ( $pages as $slug => $page ) {
			if ( carevna_ocene_page( $slug ) ) {
				continue;
			}
			wp_insert_post(
				array(
					'post_type'      => 'page',
					'post_status'    => 'publish',
					'post_name'      => $slug,
					'post_title'     => $page[0],
					'post_content'   => $page[1],
					'comment_status' => 'closed',
					'meta_input'     => array( '_carevna_setup' => 1 ),
				)
			);
		}
		$menu = wp_get_nav_menu_object( 'footer-carevna' );
		$id   = carevna_ocene_page( 'utisci-kupaca' );
		if ( $menu && $id ) {
			wp_update_nav_menu_item(
				$menu->term_id,
				0,
				array(
					'menu-item-title'     => 'Utisci kupaca',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $id,
					'menu-item-type'      => 'post_type',
					'menu-item-status'    => 'publish',
					'menu-item-position'  => 2,
				)
			);
		}
	}
);
