<?php
/**
 * Keš za feedove (Meta, Google): gotov fajl u uploads/carevna-feeds, da se feed ne pravi pri svakom otvaranju.
 *
 * Pravi se ponovo pri prvom otvaranju posle izmene proizvoda, dostave ili kursa, a najmanje jednom u 24 sata.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Putanja fajla u folderu za keš, ili '' ako folder ne može da se napravi.
 */
function carevna_feed_cache_path( string $name ): string {
	$dir = wp_upload_dir()['basedir'] . '/carevna-feeds';
	return wp_mkdir_p( $dir ) ? $dir . '/' . $name : '';
}

/**
 * Označi da feedovi više nisu tačni.
 */
function carevna_feed_cache_stale() {
	$mark = carevna_feed_cache_path( 'izmena' );
	if ( $mark ) {
		@touch( $mark ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}
}
foreach ( array(
	'woocommerce_new_product',
	'woocommerce_update_product',
	'woocommerce_new_product_variation',
	'woocommerce_update_product_variation',
	'trashed_post',
	'untrashed_post',
	'deleted_post',
	'update_option_carevna_eur_rate',
	'add_option_carevna_eur_rate',
	'delete_transient_carevna_free_min', // Izmena dostave (inc/checkout.php).
) as $carevna_feed_hook ) {
	add_action( $carevna_feed_hook, 'carevna_feed_cache_stale', 10, 0 );
}
unset( $carevna_feed_hook );

/**
 * Pošalji feed iz keša, ili ga napravi pa sačuvaj.
 *
 * @param string   $name  Ime fajla.
 * @param callable $build Funkcija koja ispisuje ceo feed.
 */
function carevna_feed_cache_output( string $name, callable $build ) {
	$file = carevna_feed_cache_path( $name );
	if ( ! $file ) {
		$build();
		return;
	}
	clearstatcache();
	$mark  = dirname( $file ) . '/izmena';
	$made  = is_file( $file ) ? (int) filemtime( $file ) : 0;
	$fresh = $made > time() - DAY_IN_SECONDS && $made > ( is_file( $mark ) ? (int) filemtime( $mark ) : 0 );
	if ( $fresh ) {
		readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return;
	}

	// Samo jedan zahtev pravi feed; ostali za to vreme dobijaju prethodni.
	$lock = fopen( $file . '.lock', 'c' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( $made && $lock && ! flock( $lock, LOCK_EX | LOCK_NB ) ) {
		readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return;
	}

	$start = time();
	ob_start();
	$build();
	$body = (string) ob_get_clean();
	$tmp  = $file . '.' . uniqid( '', true ) . '.tmp';
	if ( strlen( $body ) === file_put_contents( $tmp, $body ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		touch( $tmp, $start ); // Izmena u toku pravljenja mora da poništi ovaj fajl.
		rename( $tmp, $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	} elseif ( is_file( $tmp ) ) {
		unlink( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	if ( $lock ) {
		fclose( $lock ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	}
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput
}
