<?php
/**
 * Osnovna podešavanja teme.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_post_type_support( 'page', 'excerpt' ); // Uvod ispod naslova na stranama pomoći.
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
		add_theme_support( 'responsive-embeds' );

		add_theme_support(
			'woocommerce',
			array(
				'thumbnail_image_width' => 600,
				'single_image_width'    => 1000,
				'product_grid'          => array(
					'default_rows'    => 3,
					'default_columns' => 4,
				),
			)
		);
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );

		register_nav_menus(
			array(
				'primary'      => 'Glavni meni',
				'footer_shop'  => 'Footer: Prodavnica',
				'footer_help'  => 'Footer: Pomoć',
				'footer_brand' => 'Footer: Carevna',
			)
		);
	}
);

// Kvadratne sličice za kartice proizvoda (packshot 1:1).
add_filter(
	'woocommerce_get_image_size_thumbnail',
	static function () {
		return array(
			'width'  => 600,
			'height' => 600,
			'crop'   => 1,
		);
	}
);
