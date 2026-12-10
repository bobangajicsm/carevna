<?php
/**
 * Dobavljač u porudžbini: svaka stavka pamti dobavljača i rabat u trenutku kupovine,
 * a korpa sa robom od dva dobavljača plaća se samo pouzećem (kartica ide na nalog jednog prodavca).
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/*
 * Stavka porudžbine: dobavljač, naziv i rabat. Radi za svaku novu stavku (naplata, admin, Store API),
 * a kasnija promena rabata ili dobavljača ne menja stare porudžbine.
 */
add_action(
	'woocommerce_new_order_item',
	static function ( $item_id, $item ) {
		if ( ! $item instanceof WC_Order_Item_Product || '' !== (string) wc_get_order_item_meta( $item_id, '_carevna_dobavljac', true ) ) {
			return;
		}
		$product = $item->get_product();
		if ( ! $product ) {
			return;
		}
		$supplier_id = carevna_product_supplier_id( $product );
		wc_add_order_item_meta( $item_id, '_carevna_dobavljac', $supplier_id, true );
		wc_add_order_item_meta( $item_id, '_carevna_dobavljac_naziv', $supplier_id ? get_the_title( $supplier_id ) : '', true );
		wc_add_order_item_meta( $item_id, '_carevna_rabat', carevna_product_rebate( $product ), true );
	},
	10,
	2
);

/**
 * Dobavljači u porudžbini (iz stavki): ID => naziv.
 *
 * @param WC_Order $order Porudžbina.
 */
function carevna_order_suppliers( WC_Order $order ): array {
	$list = array();
	foreach ( $order->get_items() as $item ) {
		$id = (int) $item->get_meta( '_carevna_dobavljac' );
		if ( ! $id && $item instanceof WC_Order_Item_Product && $item->get_product() ) {
			$id = carevna_product_supplier_id( $item->get_product() );
		}
		if ( $id ) {
			$list[ $id ] = (string) ( $item->get_meta( '_carevna_dobavljac_naziv' ) ? $item->get_meta( '_carevna_dobavljac_naziv' ) : get_the_title( $id ) );
		}
	}
	return $list;
}

// U adminu ispod stavke: "Dobavljač: Linea · rabat 30%".
add_action(
	'woocommerce_after_order_itemmeta',
	static function ( $item_id, $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			return;
		}
		$name = (string) $item->get_meta( '_carevna_dobavljac_naziv' );
		if ( '' === $name ) {
			return;
		}
		$rebate = $item->get_meta( '_carevna_rabat' );
		echo '<p style="margin:4px 0 0;color:#6E6266">Dobavljač: <strong>' . esc_html( $name ) . '</strong>' . ( '' !== $rebate ? ' · rabat ' . esc_html( wc_format_decimal( $rebate ) ) . '%' : '' ) . '</p>';
	},
	10,
	2
);

// Porudžbina zna da li je mešovita (više paketa), za mejlove, pošiljke i izveštaj.
add_action(
	'woocommerce_checkout_create_order',
	static function ( $order ) {
		$ids = carevna_cart_supplier_ids();
		$order->update_meta_data( '_carevna_dobavljaci', $ids );
		$order->update_meta_data( '_carevna_paketa', max( 1, count( $ids ) ) );
	}
);

/* ---------- Mešovita korpa: samo pouzeće ---------- */

add_filter(
	'woocommerce_available_payment_gateways',
	static function ( $gateways ) {
		if ( is_admin() || ! function_exists( 'WC' ) || ! WC()->cart || ! carevna_cart_is_mixed() ) {
			return $gateways;
		}
		return isset( $gateways['cod'] ) ? array( 'cod' => $gateways['cod'] ) : $gateways;
	},
	50
);

add_action(
	'woocommerce_after_checkout_validation',
	static function ( $data, $errors ) {
		if ( carevna_cart_is_mixed() && 'cod' !== ( $data['payment_method'] ?? '' ) ) {
			$errors->add( 'payment', 'Porudžbina stiže u 2 paketa iz dva magacina, pa se plaća samo pouzećem.' );
		}
	},
	10,
	2
);
