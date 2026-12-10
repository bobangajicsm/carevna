<?php
/**
 * WooCommerce: uklanjanje podrazumevanog i pomoćne funkcije za kartice.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

// Svoje omotače i putanju pravimo u šablonima.
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * Cena za karticu: "4.490 din", a za raspon "od 3.290 din".
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_card_price( WC_Product $product ): string {
	if ( $product->is_type( 'variable' ) ) {
		$min = (float) $product->get_variation_price( 'min', true );
		$max = (float) $product->get_variation_price( 'max', true );
		if ( $min !== $max ) {
			return 'od ' . carevna_format_price( $min );
		}
		return carevna_format_price( $min );
	}
	if ( $product->is_on_sale() ) {
		return sprintf(
			'<del>%s</del> <ins>%s</ins>',
			esc_html( carevna_format_price( (float) $product->get_regular_price() ) ),
			esc_html( carevna_format_price( (float) $product->get_price() ) )
		);
	}
	return carevna_format_price( (float) $product->get_price() );
}

/**
 * Druga slika za hover (prva iz galerije).
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_card_hover_image_id( WC_Product $product ): int {
	$gallery = $product->get_gallery_image_ids();
	return $gallery ? (int) $gallery[0] : 0;
}

/**
 * Naš video proizvoda (mp4 iz medijateke), za hover na kartici i galeriju. Prazno ako ga nema.
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_card_video_url( WC_Product $product ): string {
	$id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	return esc_url_raw( (string) get_post_meta( $id, '_carevna_video', true ) );
}

/*
 * Broj u korpi u kolačiću, da ga JS upiše i na keširanoj strani
 * (keš čuva HTML sa "Korpa (0)" za sve posetioce).
 */
add_action(
	'woocommerce_set_cart_cookies',
	static function ( $set ) {
		$count = $set && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
		wc_setcookie( 'carevna_cart', (string) $count, $count ? time() + 2 * DAY_IN_SECONDS : time() - HOUR_IN_SECONDS );
	}
);

// Broj u korpi se osvežava i posle AJAX dodavanja.
add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( $fragments ) {
		$count                            = carevna_cart_count();
		$fragments['span.js-cart-count'] = '<span class="js-cart-count">' . $count . '</span>';
		return $fragments;
	}
);

/**
 * "Najomiljenije" na početnoj: istaknuti proizvodi (zvezdica u adminu),
 * a dok ih nema, najprodavaniji iz svake kategorije.
 *
 * @return WC_Product[]
 */
function carevna_home_featured(): array {
	$featured = wc_get_products(
		array(
			'featured' => true,
			'limit'    => 8,
			'status'   => 'publish',
			'orderby'  => 'menu_order',
		)
	);
	if ( count( $featured ) >= 4 ) {
		return array_slice( $featured, 0, count( $featured ) >= 8 ? 8 : 4 );
	}
	$items = array();
	foreach ( array( 'ogrlice', 'mindjuse', 'prstenje', 'narukvice' ) as $slug ) {
		$found = wc_get_products(
			array(
				'category' => array( $slug ),
				'limit'    => 1,
				'status'   => 'publish',
				'orderby'  => 'meta_value_num',
				'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
				'order'    => 'DESC',
			)
		);
		if ( $found ) {
			$items[] = $found[0];
		}
	}
	return $items;
}
