<?php
/**
 * Pomoćne funkcije koje koriste i tema i plugin.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Srpska množina: 1 proizvod, 2–4 proizvoda, 5+ proizvoda (21 proizvod, 22 proizvoda...).
 *
 * @param int    $n     Broj.
 * @param string $one   Oblik za 1, 21, 31...
 * @param string $few   Oblik za 2–4, 22–24...
 * @param string $many  Oblik za 0, 5–20, 25–30...
 */
function carevna_plural( int $n, string $one, string $few, string $many ): string {
	$mod10  = $n % 10;
	$mod100 = $n % 100;
	if ( 1 === $mod10 && 11 !== $mod100 ) {
		return $one;
	}
	if ( $mod10 >= 2 && $mod10 <= 4 && ( $mod100 < 12 || $mod100 > 14 ) ) {
		return $few;
	}
	return $many;
}

/**
 * Broj proizvoda sa ispravnim oblikom reči, npr. "24 proizvoda".
 */
function carevna_count_products( int $n ): string {
	return $n . ' ' . carevna_plural( $n, 'proizvod', 'proizvoda', 'proizvoda' );
}

/**
 * Cena u formatu "4.490 din" bez HTML-a.
 */
function carevna_format_price( float $amount ): string {
	return number_format( $amount, 0, ',', '.' ) . ' din';
}

/**
 * Bedž proizvoda (npr. "Najprodavanije"), prazan string ako ga nema.
 */
function carevna_product_badge( $product ): string {
	$product = wc_get_product( $product );
	if ( ! $product ) {
		return '';
	}
	$badge = (string) $product->get_meta( '_carevna_badge' );
	if ( '' === $badge ) {
		$rank = (int) $product->get_meta( '_carevna_rank' );
		if ( $rank > 0 && $rank <= 30 && $product->is_in_stock() ) {
			$badge = 'Najprodavanije';
		}
	}
	return $badge;
}

/**
 * Linija materijala ispod naziva, npr. "Srebro 925 · cirkon".
 */
function carevna_product_material( $product ): string {
	$product = wc_get_product( $product );
	if ( ! $product ) {
		return '';
	}
	$id    = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	$terms = wc_get_product_terms( $id, 'pa_materijal', array( 'fields' => 'names', 'orderby' => 'menu_order' ) );
	return implode( ' · ', $terms );
}

/**
 * ID slike iz placeholder seta (po ID-u fotke iz dizajna), 0 ako nije uvezena.
 */
function carevna_seed_image_id( string $key ): int {
	$map = get_option( 'carevna_seed_images', array() );
	return isset( $map[ $key ] ) ? (int) $map[ $key ] : 0;
}
