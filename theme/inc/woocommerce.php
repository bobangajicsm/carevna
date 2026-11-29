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

// Broj u korpi se osvežava i posle AJAX dodavanja.
add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( $fragments ) {
		$count                            = carevna_cart_count();
		$fragments['span.js-cart-count'] = '<span class="js-cart-count">' . $count . '</span>';
		return $fragments;
	}
);
