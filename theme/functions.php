<?php
/**
 * Tema Carevna.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

define( 'CAREVNA_VERSION', '0.7.0' );
define( 'CAREVNA_DIR', get_template_directory() );
define( 'CAREVNA_URI', get_template_directory_uri() );

require_once CAREVNA_DIR . '/inc/setup.php';
require_once CAREVNA_DIR . '/inc/assets.php';
require_once CAREVNA_DIR . '/inc/icons.php';
require_once CAREVNA_DIR . '/inc/customizer.php';
require_once CAREVNA_DIR . '/inc/template-tags.php';
require_once CAREVNA_DIR . '/inc/pages.php';
require_once CAREVNA_DIR . '/inc/blog.php';
require_once CAREVNA_DIR . '/inc/seo.php';
require_once CAREVNA_DIR . '/inc/nav.php';
require_once CAREVNA_DIR . '/inc/tracking.php';

if ( class_exists( 'WooCommerce' ) ) {
	require_once CAREVNA_DIR . '/inc/woocommerce.php';
	require_once CAREVNA_DIR . '/inc/filters.php';
	require_once CAREVNA_DIR . '/inc/product.php';
	require_once CAREVNA_DIR . '/inc/checkout.php';
	require_once CAREVNA_DIR . '/inc/wishlist.php';
	require_once CAREVNA_DIR . '/inc/search.php';
	require_once CAREVNA_DIR . '/inc/home.php';
	require_once CAREVNA_DIR . '/inc/landing.php';
}
