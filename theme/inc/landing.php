<?php
/**
 * Landing strane (šablon): red proizvoda. Podaci i izbor proizvoda su u pluginu (inc/landing.php).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Red kartica proizvoda (isti izgled kao u listi).
 *
 * @param int[]  $ids     Proizvodi.
 * @param string $heading Naslov kartice (h3, h4…), da se poštuje redosled naslova na strani.
 */
function carevna_landing_row( array $ids, string $heading = 'h3' ): void {
	global $product;
	$previous = $product;
	wc_set_loop_prop( 'carevna_heading', $heading );
	woocommerce_product_loop_start();
	foreach ( $ids as $id ) {
		$item = wc_get_product( (int) $id );
		if ( ! $item ) {
			continue;
		}
		$GLOBALS['product'] = $item; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		wc_get_template_part( 'content', 'product' );
	}
	woocommerce_product_loop_end();
	$GLOBALS['product'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	wc_set_loop_prop( 'carevna_heading', 'h3' );
}
