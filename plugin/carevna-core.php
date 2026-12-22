<?php
/**
 * Plugin Name: Carevna Core
 * Description: Srpska podešavanja za WooCommerce (latinica, din), dobavljači, bedž proizvoda, vodič za kategorije i placeholder proizvodi za carevna.rs.
 * Version: 0.7.0
 * Author: 2M Web Studio
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Requires Plugins: woocommerce
 * Text Domain: carevna-core
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

define( 'CAREVNA_CORE_VERSION', '0.7.0' );
define( 'CAREVNA_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'CAREVNA_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once CAREVNA_CORE_DIR . 'inc/helpers.php';
require_once CAREVNA_CORE_DIR . 'inc/latinica.php';
require_once CAREVNA_CORE_DIR . 'inc/woocommerce-sr.php';
require_once CAREVNA_CORE_DIR . 'inc/admin-fields.php';
require_once CAREVNA_CORE_DIR . 'inc/checkout.php';
require_once CAREVNA_CORE_DIR . 'inc/dobavljaci/model.php';
require_once CAREVNA_CORE_DIR . 'inc/dobavljaci/admin.php';
require_once CAREVNA_CORE_DIR . 'inc/dobavljaci/orders.php';
require_once CAREVNA_CORE_DIR . 'inc/dobavljaci/mail.php';
require_once CAREVNA_CORE_DIR . 'inc/dobavljaci/sync.php';
require_once CAREVNA_CORE_DIR . 'inc/dobavljaci/opis.php';
require_once CAREVNA_CORE_DIR . 'inc/dobavljaci/boje.php';
require_once CAREVNA_CORE_DIR . 'inc/dobavljaci/linea.php';
require_once CAREVNA_CORE_DIR . 'inc/emails.php';
require_once CAREVNA_CORE_DIR . 'inc/ocene.php';
require_once CAREVNA_CORE_DIR . 'inc/blog-seed.php';
require_once CAREVNA_CORE_DIR . 'inc/pages-seed.php';
require_once CAREVNA_CORE_DIR . 'inc/category-texts.php';
require_once CAREVNA_CORE_DIR . 'inc/seo-texts.php';
require_once CAREVNA_CORE_DIR . 'inc/seo-pages.php';
require_once CAREVNA_CORE_DIR . 'inc/landing.php';
require_once CAREVNA_CORE_DIR . 'inc/seed.php';
require_once CAREVNA_CORE_DIR . 'inc/newsletter.php';
require_once CAREVNA_CORE_DIR . 'inc/contact.php';
require_once CAREVNA_CORE_DIR . 'inc/launch.php';
require_once CAREVNA_CORE_DIR . 'inc/izvestaj.php';
require_once CAREVNA_CORE_DIR . 'inc/security.php';
require_once CAREVNA_CORE_DIR . 'inc/feed-cache.php';
require_once CAREVNA_CORE_DIR . 'inc/meta-feed.php';
require_once CAREVNA_CORE_DIR . 'inc/google-feed.php';
