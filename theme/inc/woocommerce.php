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
		// "ukupno|prag besplatne dostave" za obaveštenje posle dodavanja (isti račun kao na strani korpe).
		if ( WC()->cart ) {
			$free_min                  = function_exists( 'carevna_free_shipping_min' ) ? carevna_free_shipping_min() : 0.0;
			$fragments['carevna_cart'] = (float) WC()->cart->get_displayed_subtotal() . '|' . $free_min;
		}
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

/*
 * Promo pločica zauzima jedno mesto u gridu na prvoj strani, pa prva strana ima jedan
 * proizvod manje (11 + pločica = 12), a ostale pune strane. Ovako redovi ostaju puni.
 */
add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() || $query->is_search() ) {
			return;
		}
		if ( ! ( $query->is_post_type_archive( 'product' ) || $query->is_tax( get_object_taxonomies( 'product' ) ) ) ) {
			return;
		}
		$per_page = (int) $query->get( 'posts_per_page' );
		if ( $per_page < 4 ) {
			return;
		}
		$paged = max( 1, (int) $query->get( 'paged' ) );
		$query->set( 'carevna_ppp', $per_page );
		if ( 1 === $paged ) {
			$query->set( 'posts_per_page', $per_page - 1 );
		} else {
			$query->set( 'offset', ( $per_page - 1 ) + ( $paged - 2 ) * $per_page );
		}
	},
	30
);

add_filter(
	'the_posts',
	static function ( $posts, $query ) {
		$per_page = (int) $query->get( 'carevna_ppp' );
		if ( $per_page && $query->is_main_query() ) {
			$rest                  = max( 0, (int) $query->found_posts - ( $per_page - 1 ) );
			$query->max_num_pages  = 1 + (int) ceil( $rest / $per_page );
		}
		return $posts;
	},
	10,
	2
);

/**
 * Raspon proizvoda na trenutnoj strani, uz promo pločicu na prvoj: array( od, do, po strani ).
 */
function carevna_page_range(): array {
	$total    = (int) wc_get_loop_prop( 'total' );
	$current  = max( 1, (int) wc_get_loop_prop( 'current_page' ) );
	$per_page = (int) $GLOBALS['wp_query']->get( 'carevna_ppp' );
	if ( ! $per_page ) {
		$per_page = (int) wc_get_loop_prop( 'per_page' );
		return array( ( $current - 1 ) * $per_page + 1, min( $total, $current * $per_page ), $per_page );
	}
	$first = $per_page - 1;
	$from  = 1 === $current ? 1 : $first + ( $current - 2 ) * $per_page + 1;
	$to    = min( $total, $first + ( $current - 1 ) * $per_page );
	return array( $from, $to, $per_page );
}

/**
 * Da li na ovoj strani ide promo pločica.
 */
function carevna_show_promo_tile(): bool {
	return (bool) $GLOBALS['wp_query']->get( 'carevna_ppp' ) && 1 === max( 1, (int) wc_get_loop_prop( 'current_page' ) ) && (int) wc_get_loop_prop( 'total' ) > 2;
}

/*
 * Fotke dobavljača su kvadratne (1:1), a kartice i galerija su 4:5. Sa "cover" se svaka kvadratna fotka
 * secka levo i desno (ogrlice ostaju bez krajeva). Kvadratne i položene fotke dobijaju klasu is-contain
 * i prikazuju se cele, na podlozi kartice; uspravne (naše 4:5 na modelu) i dalje popunjavaju okvir.
 */
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr, $attachment, $size ) {
		$src = wp_get_attachment_image_src( $attachment->ID, $size );
		if ( $src && ! empty( $src[1] ) && ! empty( $src[2] ) && $src[1] / $src[2] >= 0.9 ) {
			$attr['class'] = trim( ( $attr['class'] ?? '' ) . ' is-contain' );
		}
		return $attr;
	},
	10,
	3
);

/**
 * Popust u procentima (zaokruženo), za bedž na kartici. Kod varijanti najveći popust.
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_sale_percent( WC_Product $product ): int {
	$best  = 0;
	$pairs = array();
	if ( $product->is_type( 'variable' ) ) {
		$prices = $product->get_variation_prices( true );
		foreach ( (array) ( $prices['regular_price'] ?? array() ) as $id => $regular ) {
			$pairs[] = array( (float) $regular, (float) ( $prices['sale_price'][ $id ] ?? $regular ) );
		}
	} else {
		$pairs[] = array( (float) $product->get_regular_price(), (float) $product->get_sale_price() );
	}
	foreach ( $pairs as $pair ) {
		if ( $pair[0] > 0 && $pair[1] > 0 && $pair[1] < $pair[0] ) {
			$best = max( $best, (int) round( 100 - $pair[1] / $pair[0] * 100 ) );
		}
	}
	return $best;
}

