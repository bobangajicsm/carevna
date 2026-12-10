<?php
/**
 * Početna: hero (predmet na materijalu), pločice kategorija i materijala.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adresa fotke za početnu: izabrana u Prilagodi, inače fotka iz teme (assets/img/home).
 *
 * @param string $key  Ključ podešavanja (hero, hero_mobile, newsletter, mat_*).
 * @param string $file Fajl u temi.
 * @param string $size Veličina iz medijateke.
 */
function carevna_home_src( string $key, string $file, string $size = 'full' ): string {
	$id = (int) get_theme_mod( 'carevna_img_' . $key, 0 );
	if ( $id ) {
		$url = wp_get_attachment_image_url( $id, $size );
		if ( $url ) {
			return $url;
		}
	}
	return CAREVNA_URI . '/assets/img/home/' . $file;
}

/**
 * Fotke za pločicu: glavna i druga (za hover) iz prvog proizvoda koji ima fotku.
 *
 * @param array $args Argumenti za wc_get_products.
 * @return array [glavna, druga] ID-jevi ili prazan niz.
 */
function carevna_home_tile_images( array $args ): array {
	$products = wc_get_products(
		array_merge(
			array(
				'status'       => 'publish',
				'limit'        => 24,
				'stock_status' => 'instock',
				'visibility'   => 'catalog',
			),
			$args
		)
	);
	$coins = empty( $args['category'] ) || ! in_array( 'zlatnici', (array) $args['category'], true );
	foreach ( $products as $product ) {
		if ( $coins && has_term( 'zlatnici', 'product_cat', $product->get_id() ) ) {
			continue; // Na pločicama nakit, ne zlatnici.
		}
		if ( false !== stripos( (string) $product->get_meta( '_carevna_izvor_naziv' ), 'guess' ) ) {
			continue; // GUESS ima logo na fotki, a brendove ne ističemo.
		}
		if ( $product->get_image_id() ) {
			return array( (int) $product->get_image_id(), carevna_card_hover_image_id( $product ) );
		}
	}
	return array();
}

/**
 * Pločice "Kupuj po kategoriji" (Monica Vinader): naziv, link, glavna fotka, fotka na hover.
 * Fotka je fotka kategorije ako je izabrana, inače prvi proizvod iz kategorije.
 */
function carevna_home_category_tiles(): array {
	$shop  = get_permalink( wc_get_page_id( 'shop' ) );
	$tiles = array();

	$best = carevna_home_tile_images(
		array(
			'orderby'  => 'meta_value_num',
			'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
			'order'    => 'DESC',
		)
	);
	if ( $best ) {
		$tiles[] = array( 'Najprodavanije', add_query_arg( 'orderby', 'popularity', $shop ), $best[0], $best[1] );
	}

	foreach ( array( 'ogrlice', 'mindjuse', 'narukvice', 'prstenje' ) as $slug ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		$thumb  = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$images = carevna_home_tile_images( array( 'category' => array( $slug ) ) );
		if ( $thumb && ! ( defined( 'CAREVNA_PLACEHOLDER_META' ) && get_post_meta( $thumb, CAREVNA_PLACEHOLDER_META, true ) ) ) {
			$images = array( $thumb, $images[0] ?? 0 );
		}
		if ( $images ) {
			$tiles[] = array( $term->name, get_term_link( $term ), $images[0], $images[1] );
		}
	}

	$sale_ids = array_slice( wc_get_product_ids_on_sale(), 0, 40 );
	if ( $sale_ids ) {
		$sale = carevna_home_tile_images( array( 'include' => $sale_ids ) );
		if ( $sale ) {
			$tiles[] = array( 'Akcija', add_query_arg( 'akcija', '1', $shop ), $sale[0], $sale[1] );
		}
	}
	return $tiles;
}

/**
 * Pločice "Izaberi po materijalu": cela pločica je fotka, samo naslov.
 */
function carevna_home_material_tiles(): array {
	$shop = get_permalink( wc_get_page_id( 'shop' ) );
	$men  = get_term_by( 'slug', 'za-njega', 'product_cat' );
	return array(
		array( 'Hirurški čelik', add_query_arg( 'filter_materijal', 'hirurski-celik', $shop ), carevna_home_src( 'mat_celik', 'mat-celik.jpg', 'medium_large' ) ),
		array( 'Srebro 925', add_query_arg( 'filter_materijal', 'srebro-925', $shop ), carevna_home_src( 'mat_srebro', 'mat-srebro.jpg', 'medium_large' ) ),
		array( 'Zlato', add_query_arg( 'filter_materijal', 'zlato', $shop ), carevna_home_src( 'mat_zlato', 'mat-zlato.jpg', 'medium_large' ) ),
		array( 'Za njega', $men ? get_term_link( $men ) : $shop, carevna_home_src( 'mat_njega', 'mat-njega.jpg', 'medium_large' ) ),
	);
}

/*
 * ?akcija=1 u prodavnici: samo proizvodi na akciji (pločica Akcija i brzi čip).
 */
// Prodavnica (Sav nakit, Novo, Najprodavanije, Srebro, Zlato, Akcija) prikazuje nakit; zlatnici su samo u svojoj kategoriji i u pretrazi.
add_action(
	'woocommerce_product_query',
	static function ( $query ) {
		if ( ! is_shop() || is_search() ) {
			return;
		}
		$tax   = (array) $query->get( 'tax_query' );
		$tax[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => array( 'zlatnici' ),
			'operator' => 'NOT IN',
		);
		$query->set( 'tax_query', $tax );
	}
);

add_action(
	'woocommerce_product_query',
	static function ( $query ) {
		if ( empty( $_GET['akcija'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- javni filter.
			return;
		}
		$ids = wc_get_product_ids_on_sale();
		$query->set( 'post__in', $ids ? $ids : array( 0 ) );
	}
);
