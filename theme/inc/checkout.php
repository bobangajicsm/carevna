<?php
/**
 * Korpa i naplata: pomoćne funkcije i izmene Woo podrazumevanog ponašanja.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Naplata bez stranice "Hvala" (tu ide pojednostavljen header i footer).
 */
function carevna_is_checkout_flow(): bool {
	return function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url( 'order-received' );
}

/**
 * Varijanta stavke: "Dužina lanca: 45 cm", bez naziva "45 cm", a za proste proizvode "Jedna veličina".
 *
 * @param array $cart_item  Stavka korpe.
 * @param bool  $with_label Da li ide naziv atributa.
 */
function carevna_cart_item_variant( array $cart_item, bool $with_label = true ): string {
	$parts = array();
	if ( ! empty( $cart_item['variation'] ) && is_array( $cart_item['variation'] ) ) {
		foreach ( $cart_item['variation'] as $name => $value ) {
			if ( '' === $value ) {
				continue;
			}
			$taxonomy = str_replace( 'attribute_', '', $name );
			if ( taxonomy_exists( $taxonomy ) ) {
				$term  = get_term_by( 'slug', $value, $taxonomy );
				$value = $term ? $term->name : $value;
			}
			$parts[] = $with_label ? wc_attribute_label( $taxonomy, $cart_item['data'] ) . ': ' . $value : $value;
		}
	}
	return $parts ? implode( ' · ', $parts ) : 'Jedna veličina';
}

/**
 * Proizvod za materijal i link (kod varijacije to je glavni proizvod).
 *
 * @param WC_Product $product Proizvod ili varijacija.
 */
function carevna_parent_product( WC_Product $product ): WC_Product {
	if ( $product->is_type( 'variation' ) ) {
		$parent = wc_get_product( $product->get_parent_id() );
		return $parent ? $parent : $product;
	}
	return $product;
}

/**
 * "Dodaj uz porudžbinu": prvo cross-sell iz admina, pa prosti proizvodi (dodaju se jednim klikom)
 * iz kategorija kojih nema u korpi, po prodaji.
 *
 * @param int $limit Broj proizvoda.
 * @return WC_Product[]
 */
function carevna_cart_upsell_products( int $limit = 4 ): array {
	$in_cart = array();
	$cats    = array();
	$cross   = array();
	if ( WC()->cart ) {
		foreach ( WC()->cart->get_cart() as $item ) {
			$product_id = (int) $item['product_id'];
			$in_cart[]  = $product_id;
			$cats       = array_merge( $cats, wc_get_product_term_ids( $product_id, 'product_cat' ) );
			$parent     = wc_get_product( $product_id );
			if ( $parent ) {
				$cross = array_merge( $cross, $parent->get_cross_sell_ids() );
			}
		}
	}

	$candidates = wc_get_products(
		array(
			'status'       => 'publish',
			'visibility'   => 'catalog',
			'stock_status' => 'instock',
			'limit'        => 30,
			'exclude'      => $in_cart,
			'orderby'      => 'meta_value_num',
			'meta_key'     => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
			'order'        => 'DESC',
		)
	);

	$scored = array();
	foreach ( $candidates as $rank => $product ) {
		$score = 0;
		if ( in_array( $product->get_id(), $cross, true ) ) {
			$score += 8;
		}
		if ( $product->is_type( 'simple' ) ) {
			$score += 4;
		}
		if ( ! array_intersect( $cats, wc_get_product_term_ids( $product->get_id(), 'product_cat' ) ) ) {
			$score += 2;
		}
		$scored[] = array( $score, $rank, $product );
	}
	usort( $scored, static fn( $a, $b ) => $b[0] <=> $a[0] ?: $a[1] <=> $b[1] );

	return array_map( static fn( $row ) => $row[2], array_slice( $scored, 0, $limit ) );
}

/**
 * Najomiljenije za praznu korpu.
 *
 * @return WC_Product[]
 */
function carevna_cart_empty_products(): array {
	$items = function_exists( 'carevna_home_featured' ) ? carevna_home_featured() : array();
	return array_slice( $items, 0, 4 );
}

/**
 * Dostava u formi naplate: kartice sa radio dugmetom. Osvežava se kao Woo fragment.
 */
function carevna_checkout_shipping_options(): void {
	echo '<div class="choice-list js-ship-options">';
	if ( ! WC()->cart || ! WC()->cart->needs_shipping() ) {
		echo '</div>';
		return;
	}
	$packages = WC()->shipping()->get_packages();
	$chosen   = WC()->session ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
	$delivery = carevna_opt( 'delivery_time' );

	foreach ( $packages as $index => $package ) {
		$rates = $package['rates'] ?? array();
		if ( ! $rates ) {
			echo '<p class="choice-list__empty">Za ovu adresu dostava nije dostupna. Piši nam na Viber i dogovorićemo se.</p>';
			continue;
		}
		$current = isset( $chosen[ $index ] ) && isset( $rates[ $chosen[ $index ] ] ) ? $chosen[ $index ] : (string) key( $rates );
		foreach ( $rates as $rate ) {
			$input_id = 'shipping_method_' . $index . '_' . sanitize_title( $rate->get_id() );
			$cost     = (float) $rate->get_cost();
			$is_free  = 'free_shipping' === $rate->get_method_id();
			$sub      = ( $is_free ? 'Kurirska služba · stiže za ' : 'Stiže za ' ) . $delivery;
			printf(
				'<label class="choice-card" for="%1$s"><input type="radio" name="shipping_method[%2$d]" data-index="%2$d" id="%1$s" value="%3$s" class="shipping_method" %4$s><span class="choice-card__text"><span class="choice-card__title">%5$s</span><span class="choice-card__sub">%6$s</span></span><span class="choice-card__price">%7$s</span></label>',
				esc_attr( $input_id ),
				(int) $index,
				esc_attr( $rate->get_id() ),
				checked( $rate->get_id(), $current, false ),
				esc_html( $rate->get_label() ),
				esc_html( $sub ),
				esc_html( $cost > 0 ? carevna_format_price( $cost ) : 'Gratis' )
			);
		}
	}
	echo '</div>';
}

/**
 * Dostava za pregled porudžbine: "400 din", "Gratis" ili crtica dok nije izračunata.
 */
function carevna_checkout_shipping_label(): string {
	$cart = WC()->cart;
	if ( ! $cart || ! $cart->needs_shipping() ) {
		return 'Gratis';
	}
	$has_rates = false;
	foreach ( WC()->shipping()->get_packages() as $package ) {
		if ( ! empty( $package['rates'] ) ) {
			$has_rates = true;
		}
	}
	if ( ! $has_rates ) {
		return '—';
	}
	$cost = (float) $cart->get_shipping_total();
	return $cost > 0 ? carevna_format_price( $cost ) : 'Gratis';
}

/**
 * Ukupno za naplatu.
 */
function carevna_checkout_total(): string {
	return WC()->cart ? carevna_format_price( (float) WC()->cart->get_total( 'edit' ) ) : '';
}

// Dostava i ukupno na mobilnom se osvežavaju zajedno sa pregledom porudžbine.
add_filter(
	'woocommerce_update_order_review_fragments',
	static function ( $fragments ) {
		ob_start();
		carevna_checkout_shipping_options();
		$fragments['.js-ship-options']    = ob_get_clean();
		$fragments['.js-checkout-total'] = '<span class="js-checkout-total">' . esc_html( carevna_checkout_total() ) . '</span>';
		return $fragments;
	}
);

// Plaćanje ide u formu (korak 3), a ne ispod pregleda porudžbine.
remove_action( 'woocommerce_checkout_order_review', 'woocommerce_checkout_payment', 20 );

// Prazna korpa: svoja poruka u šablonu.
remove_action( 'woocommerce_cart_is_empty', 'wc_empty_cart_message', 10 );

// "Hvala" strana: svoj prikaz porudžbine.
remove_action( 'woocommerce_thankyou', 'woocommerce_order_details_table', 10 );

// Korpa se menja običnim slanjem forme (bez Woo AJAX skripte), bez poruke "Korpa je ažurirana".
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( is_cart() ) {
			wp_dequeue_script( 'wc-cart' );
		}
		if ( is_cart() || is_checkout() || is_account_page() ) {
			wp_enqueue_style( 'carevna-checkout', CAREVNA_URI . '/assets/css/checkout.css', array( 'carevna' ), carevna_asset_version( 'assets/css/checkout.css' ) );
		}
	},
	30
);

add_filter(
	'woocommerce_add_success',
	static function ( $message ) {
		return __( 'Cart updated.', 'woocommerce' ) === $message ? '' : $message;
	}
);

/**
 * Dodavanje iz "Dodaj uz porudžbinu" (forma na stranici korpe).
 */
function carevna_is_add_from_cart(): bool {
	return ! empty( $_REQUEST['carevna_from_cart'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

// Posle dodavanja iz korpe: nazad u korpu (osvežavanje stranice ne dodaje ponovo).
add_filter(
	'woocommerce_add_to_cart_redirect',
	static function ( $url ) {
		return carevna_is_add_from_cart() ? wc_get_cart_url() : $url;
	}
);

// Poruka posle dodavanja: na "ti", kratko; u korpi bez dugmeta "Pregled korpe".
add_filter(
	'wc_add_to_cart_message_html',
	static function ( $message, $products ) {
		$names = array();
		foreach ( (array) $products as $product_id => $qty ) {
			$names[] = '„' . wp_strip_all_tags( get_the_title( $product_id ) ) . '“';
		}
		$text = $names ? implode( ', ', $names ) . ( count( $names ) > 1 ? ' su u korpi.' : ' je u korpi.' ) : 'Dodato u korpu.';
		if ( carevna_is_add_from_cart() || is_cart() ) {
			return esc_html( $text );
		}
		return sprintf( '<a href="%s" tabindex="1" class="button wc-forward">Pogledaj korpu</a> %s', esc_url( wc_get_cart_url() ), esc_html( $text ) );
	},
	10,
	2
);

/* ===================== Moj nalog ===================== */

// Nema digitalnih proizvoda, pa ni "Preuzimanja".
add_filter(
	'woocommerce_account_menu_items',
	static function ( $items ) {
		unset( $items['downloads'] );
		return $items;
	}
);

// Kupci kupuju bez naloga, pa im to kažemo odmah iznad prijave.
add_action(
	'woocommerce_before_customer_login_form',
	static function () {
		printf(
			'<p class="account__note">Za kupovinu ti ne treba nalog. Ako imaš pitanje o porudžbini, <a href="%s">piši nam na Viber</a>.</p>',
			esc_url( carevna_viber_url() )
		);
	}
);
