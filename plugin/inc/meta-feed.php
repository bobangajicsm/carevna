<?php
/**
 * Meta (Facebook/Instagram) katalog feed u EUR.
 *
 * Meta ne podrzava RSD, pa feed preracunava cene u EUR.
 * Feed (CSV): https://carevna.rs/wp-json/carevna/v1/meta-feed
 * Kurs: Podesavanja -> Opste -> "EUR kurs za Meta feed" (podrazumevano 117.2).
 * ID u feedu = WooCommerce ID proizvoda (varijacije: ID varijacije, item_group_id = roditelj),
 * isto kao content_ids koje salje Pixel.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

add_action( 'admin_init', function () {
	register_setting( 'general', 'carevna_eur_rate', array(
		'type'              => 'number',
		'default'           => 117.2,
		'sanitize_callback' => function ( $v ) {
			$v = (float) str_replace( ',', '.', (string) $v );
			return $v > 0 ? $v : 117.2;
		},
	) );
	add_settings_field( 'carevna_eur_rate', 'EUR kurs za Meta feed', function () {
		printf(
			'<input type="number" step="0.0001" min="1" name="carevna_eur_rate" value="%s" class="small-text"> RSD za 1 EUR',
			esc_attr( get_option( 'carevna_eur_rate', 117.2 ) )
		);
	}, 'general' );
} );

/**
 * RSD iznos u Meta format cene ("12.34 EUR").
 */
function carevna_meta_feed_eur( $rsd ) {
	$rate = (float) get_option( 'carevna_eur_rate', 117.2 );
	if ( $rate <= 0 ) {
		$rate = 117.2;
	}
	return number_format( (float) $rsd / $rate, 2, '.', '' ) . ' EUR';
}

/**
 * Jedan red feeda (redosled kolona kao u zaglavlju), ili null ako proizvod nema cenu.
 */
function carevna_meta_feed_row( $product, $parent = null ) {
	$base    = $parent ? $parent : $product;
	$regular = $product->get_regular_price();
	$sale    = $product->get_sale_price();
	if ( '' === $regular || null === $regular ) {
		$regular = $product->get_price();
	}
	if ( '' === $regular || null === $regular ) {
		return null;
	}
	$desc = $base->get_short_description();
	if ( '' === trim( wp_strip_all_tags( $desc ) ) ) {
		$desc = $base->get_description();
	}
	$desc = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $desc ) ) ) );
	if ( '' === $desc ) {
		$desc = $base->get_name();
	}
	$img_id = $product->get_image_id();
	if ( ! $img_id ) {
		$img_id = $base->get_image_id();
	}
	$extra = array();
	foreach ( array_slice( $base->get_gallery_image_ids(), 0, 10 ) as $gid ) {
		$u = wp_get_attachment_url( $gid );
		if ( $u ) {
			$extra[] = $u;
		}
	}
	$cats = wp_get_post_terms( $base->get_id(), 'product_cat', array( 'fields' => 'names' ) );
	return array(
		(string) $product->get_id(),
		mb_substr( $product->get_name(), 0, 200 ),
		mb_substr( $desc, 0, 5000 ),
		$product->is_in_stock() ? 'in stock' : 'out of stock',
		'new',
		carevna_meta_feed_eur( $regular ),
		( '' !== $sale && null !== $sale && $product->is_on_sale() ) ? carevna_meta_feed_eur( $sale ) : '',
		$product->get_permalink(),
		$img_id ? (string) wp_get_attachment_url( $img_id ) : '',
		implode( ',', $extra ),
		'Carevna',
		$parent ? (string) $parent->get_id() : '',
		( ! is_wp_error( $cats ) && ! empty( $cats ) ) ? $cats[0] : '',
	);
}

/**
 * Ispis celog feeda.
 */
function carevna_meta_feed_print() {
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'id', 'title', 'description', 'availability', 'condition', 'price', 'sale_price', 'link', 'image_link', 'additional_image_link', 'brand', 'item_group_id', 'product_type' ), ',', '"', '' );
	$ids = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'return' => 'ids', 'visibility' => 'visible' ) );
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p ) {
			continue;
		}
		$rows = array();
		if ( $p->is_type( 'variable' ) ) {
			foreach ( $p->get_children() as $vid ) {
				$v = wc_get_product( $vid );
				if ( $v && $v->variation_is_visible() ) {
					$rows[] = carevna_meta_feed_row( $v, $p );
				}
			}
		} elseif ( ! $p->is_type( 'grouped' ) && ! $p->is_type( 'external' ) ) {
			$rows[] = carevna_meta_feed_row( $p );
		}
		foreach ( $rows as $row ) {
			if ( $row && '' !== $row[8] ) {
				fputcsv( $out, $row, ',', '"', '' );
			}
		}
	}
	fclose( $out );
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'carevna/v1', '/meta-feed', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			do_action( 'litespeed_control_set_nocache', 'carevna meta feed' );
			nocache_headers();
			header( 'X-LiteSpeed-Cache-Control: no-cache' );
			header( 'Content-Type: text/csv; charset=utf-8' );
			header( 'Content-Disposition: inline; filename="carevna-meta-feed.csv"' );
			carevna_feed_cache_output( 'meta.csv', 'carevna_meta_feed_print' );
			exit;
		},
	) );
} );
