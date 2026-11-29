<?php
/**
 * WooCommerce podešavanja za Srbiju.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

// "4.490 din" umesto "4.490 рсд".
add_filter(
	'woocommerce_currency_symbol',
	static function ( $symbol, $currency ) {
		return 'RSD' === $currency ? 'din' : $symbol;
	},
	10,
	2
);

// 12 proizvoda po strani (dizajn: 3 reda po 4).
add_filter(
	'loop_shop_per_page',
	static function () {
		return 12;
	},
	20
);

// Nazivi sortiranja kao u dizajnu.
add_filter(
	'woocommerce_catalog_orderby',
	static function () {
		return array(
			'popularity' => 'Najpopularnije',
			'date'       => 'Najnovije',
			'price'      => 'Cena: od najniže',
			'price-desc' => 'Cena: od najviše',
		);
	}
);

// Podrazumevano sortiranje: najpopularnije.
add_filter(
	'woocommerce_default_catalog_orderby',
	static function () {
		return 'popularity';
	}
);
