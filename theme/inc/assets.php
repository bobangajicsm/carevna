<?php
/**
 * CSS, JS i fontovi.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Verzija fajla po vremenu izmene, da keš uvek dobije novu verziju posle deploy-a.
 */
function carevna_asset_version( string $relative ): string {
	$path = CAREVNA_DIR . '/' . $relative;
	return file_exists( $path ) ? (string) filemtime( $path ) : CAREVNA_VERSION;
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_enqueue_style( 'carevna-fonts', CAREVNA_URI . '/assets/css/fonts.css', array(), carevna_asset_version( 'assets/css/fonts.css' ) );
		wp_enqueue_style( 'carevna', CAREVNA_URI . '/assets/css/main.css', array( 'carevna-fonts' ), carevna_asset_version( 'assets/css/main.css' ) );
		wp_enqueue_style( 'carevna-v2', CAREVNA_URI . '/assets/css/v2.css', array( 'carevna' ), carevna_asset_version( 'assets/css/v2.css' ) );
		wp_enqueue_script( 'carevna', CAREVNA_URI . '/assets/js/main.js', array(), carevna_asset_version( 'assets/js/main.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_enqueue_script( 'carevna-v2', CAREVNA_URI . '/assets/js/v2.js', array( 'carevna' ), carevna_asset_version( 'assets/js/v2.js' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
		wp_localize_script(
			'carevna',
			'carevnaData',
			array(
				'addToCartUrl' => class_exists( 'WC_AJAX' ) ? WC_AJAX::get_endpoint( 'add_to_cart' ) : '',
				'cartUrl'      => function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : '',
			)
		);

		// Blok stilovi Woo-a ne trebaju (koristimo klasične šablone).
		wp_dequeue_style( 'wc-blocks-style' );
		wp_dequeue_style( 'wc-blocks-vendors-style' );
		if ( ! is_singular( 'post' ) && ! is_page() ) {
			wp_dequeue_style( 'wp-block-library' );
			wp_dequeue_style( 'global-styles' );
			wp_dequeue_style( 'classic-theme-styles' );
		}
	},
	20
);

/*
 * Brzina: Woo jQuery skripte trebaju samo korpi, naplati i nalogu.
 * Na ostalim stranama (dodavanje u korpu, galerija, omiljeno) sve radi naš main.js.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		if ( ! function_exists( 'is_cart' ) ) {
			return;
		}
		if ( is_cart() || is_checkout() ) {
			// Država je skrivena (samo Srbija), pa ni select2 ne treba.
			wp_dequeue_script( 'selectWoo' );
			wp_dequeue_style( 'select2' );
		}
		if ( is_cart() || is_checkout() || is_account_page() ) {
			return;
		}
		foreach ( array( 'wc-add-to-cart', 'woocommerce', 'jquery-blockui', 'js-cookie', 'wc-single-product', 'zoom', 'flexslider', 'photoswipe', 'photoswipe-ui-default', 'wc-cart-fragments' ) as $handle ) {
			wp_dequeue_script( $handle );
		}
		wp_dequeue_style( 'photoswipe' );
		wp_dequeue_style( 'photoswipe-default-skin' );
	},
	99
);

// Svoje stilove pišemo za ceo Woo, pa njegove ne učitavamo.
add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );

// Fontovi koji se vide odmah: preload.
add_action(
	'wp_head',
	static function () {
		$fonts = array( 'poppins-latin-400-normal.woff2', 'playfair-display-latin-400-normal.woff2' );
		foreach ( $fonts as $font ) {
			printf( '<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url( CAREVNA_URI . '/assets/fonts/' . $font ) );
		}
	},
	1
);

// Favicon: bordo Ц na beloj podlozi (ako u Prilagodi nije izabrana druga ikonica sajta).
add_action(
	'wp_head',
	static function () {
		if ( has_site_icon() ) {
			return;
		}
		$base = CAREVNA_URI . '/assets/img/';
		$v    = '?v=' . carevna_asset_version( 'assets/img/favicon.svg' ); // nova verzija ikonice se odmah vidi
		printf( '<link rel="icon" href="%s" type="image/svg+xml">' . "\n", esc_url( $base . 'favicon.svg' . $v ) );
		printf( '<link rel="icon" href="%s" sizes="32x32" type="image/png">' . "\n", esc_url( $base . 'favicon-32.png' . $v ) );
		printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $base . 'apple-touch-icon.png' . $v ) );
	},
	2
);
