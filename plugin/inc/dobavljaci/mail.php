<?php
/**
 * Mejl porudžbine dobavljaču: svaki dobavljač dobija samo svoje stavke, adresu kupca,
 * poruku za karticu i koliko kurir naplaćuje. Šalje se jednom, kad porudžbina pređe
 * u "U obradi" ili "Na čekanju".
 *
 * Bezbednost: dok kod dobavljača nije uključeno "Šalji porudžbine dobavljaču", mejl ide
 * samo na kopiju (nama) sa oznakom PROBA, pa probne porudžbine nikad ne stignu do Linee.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stavke jednog dobavljača u porudžbini.
 *
 * @param WC_Order $order       Porudžbina.
 * @param int      $supplier_id Dobavljač.
 * @return WC_Order_Item_Product[]
 */
function carevna_order_supplier_items( WC_Order $order, int $supplier_id ): array {
	$items = array();
	foreach ( $order->get_items() as $item ) {
		if ( ! $item instanceof WC_Order_Item_Product ) {
			continue;
		}
		$id = (int) $item->get_meta( '_carevna_dobavljac' );
		if ( ! $id && $item->get_product() ) {
			$id = carevna_product_supplier_id( $item->get_product() );
		}
		if ( $id === $supplier_id ) {
			$items[] = $item;
		}
	}
	return $items;
}

/**
 * Dobavljač čiji paket nosi dostavu koju plaća kupac: prvi koji nije naša roba.
 * Drugu dostavu (mešovita korpa) plaćamo mi.
 *
 * @param WC_Order $order Porudžbina.
 */
function carevna_order_shipping_supplier( WC_Order $order ): int {
	$ids = array_keys( carevna_order_suppliers( $order ) );
	foreach ( $ids as $id ) {
		if ( 'yes' !== carevna_supplier_get( $id, 'own_stock' ) ) {
			return (int) $id;
		}
	}
	return (int) ( $ids[0] ?? 0 );
}

/**
 * Koliko kurir ovog dobavljača naplaćuje od kupca (0 kad je plaćeno karticom).
 *
 * @param WC_Order $order       Porudžbina.
 * @param int      $supplier_id Dobavljač.
 */
function carevna_order_supplier_cod( WC_Order $order, int $supplier_id ): float {
	if ( 'cod' !== $order->get_payment_method() ) {
		return 0.0;
	}
	if ( count( carevna_order_suppliers( $order ) ) <= 1 ) {
		return (float) $order->get_total();
	}
	$sum = 0.0;
	foreach ( carevna_order_supplier_items( $order, $supplier_id ) as $item ) {
		$sum += (float) $item->get_total() + (float) $item->get_total_tax();
	}
	if ( carevna_order_shipping_supplier( $order ) === $supplier_id ) {
		$sum += (float) $order->get_shipping_total() + (float) $order->get_shipping_tax();
	}
	return $sum;
}

/**
 * Šifra kod dobavljača: naša šifra bez prefiksa (LN-LCL0010GAM → LCL0010GAM).
 *
 * @param WC_Order_Item_Product $item        Stavka.
 * @param int                   $supplier_id Dobavljač.
 */
function carevna_supplier_item_code( WC_Order_Item_Product $item, int $supplier_id ): string {
	$product = $item->get_product();
	$sku     = $product ? (string) $product->get_sku() : '';
	$prefix  = (string) carevna_supplier_get( $supplier_id, 'prefix' );
	if ( '' !== $prefix && 0 === strpos( $sku, $prefix . '-' ) ) {
		$sku = substr( $sku, strlen( $prefix ) + 1 );
	}
	return (string) preg_replace( '/-\d+$/', '', $sku ); // Dodatak za duplu šifru (LN-ABC-123) nije njihova šifra.
}

/**
 * HTML mejla za dobavljača.
 *
 * @param WC_Order $order       Porudžbina.
 * @param int      $supplier_id Dobavljač.
 * @param bool     $test        Proba (ide samo nama).
 */
function carevna_supplier_mail_html( WC_Order $order, int $supplier_id, bool $test ): string {
	$items    = carevna_order_supplier_items( $order, $supplier_id );
	$cod      = carevna_order_supplier_cod( $order, $supplier_id );
	$mixed    = count( carevna_order_suppliers( $order ) ) > 1;
	$gift     = function_exists( 'carevna_order_gift' ) ? carevna_order_gift( $order ) : array( 'gift' => false, 'message' => '' );
	$shipping = carevna_order_shipping_supplier( $order ) === $supplier_id ? (float) $order->get_shipping_total() + (float) $order->get_shipping_tax() : 0.0;
	$price    = static fn( float $v ): string => number_format( $v, 0, ',', '.' ) . ' din';
	$e        = static fn( $v ): string => esc_html( (string) $v );

	$name    = trim( $order->get_shipping_first_name() . ' ' . $order->get_shipping_last_name() );
	$address = $order->get_shipping_address_1();
	$city    = $order->get_shipping_city();
	$zip     = $order->get_shipping_postcode();
	if ( '' === $name ) {
		$name    = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$address = $order->get_billing_address_1();
		$city    = $order->get_billing_city();
		$zip     = $order->get_billing_postcode();
	}
	$address2 = $order->get_shipping_address_2() ? $order->get_shipping_address_2() : $order->get_billing_address_2();

	$td  = 'padding:8px 10px;border-bottom:1px solid #ECE4DE;vertical-align:top;';
	$out = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#1E1A1B;max-width:640px">';
	if ( $test ) {
		$out .= '<p style="padding:10px 12px;background:#FFF3CD;border:1px solid #E0C36A"><strong>PROBA:</strong> ovaj mejl NIJE poslat dobavljaču (' . $e( get_the_title( $supplier_id ) ) . '). Uključi "Šalji porudžbine dobavljaču" kod dobavljača kad pustimo sajt.</p>';
	}
	$out .= '<h2 style="font-size:20px;margin:0 0 4px">Nova porudžbina #' . $e( $order->get_order_number() ) . ' sa carevna.rs</h2>';
	$out .= '<p style="margin:0 0 16px;color:#6E6266">' . $e( wc_format_datetime( $order->get_date_created(), 'j.n.Y. H:i' ) ) . '</p>';

	if ( 'cod' === $order->get_payment_method() ) {
		$out .= '<p style="padding:12px 14px;background:#F5E5E2;font-size:16px"><strong>Pouzeće: naplatiti od kupca ' . $e( $price( $cod ) ) . '</strong>';
		if ( $shipping > 0 ) {
			$out .= '<br><span style="font-size:13px">U iznos je uračunata dostava ' . $e( $price( $shipping ) ) . '.</span>';
		}
		$out .= '</p>';
	} else {
		$out .= '<p style="padding:12px 14px;background:#E3F1E7;font-size:16px"><strong>Plaćeno karticom. Kurir ne naplaćuje ništa.</strong></p>';
	}
	if ( $mixed ) {
		$out .= '<p style="font-size:13px">Kupac je naručio i robu iz drugog magacina, koja stiže posebno. Vama šaljemo samo vaše stavke.</p>';
	}

	$out .= '<h3 style="font-size:16px;margin:20px 0 6px">Stavke</h3><table cellspacing="0" cellpadding="0" style="border-collapse:collapse;width:100%">';
	$out .= '<tr><th align="left" style="' . $td . 'font-size:12px;color:#6E6266">Vaša šifra</th><th align="left" style="' . $td . 'font-size:12px;color:#6E6266">Artikal</th><th align="center" style="' . $td . 'font-size:12px;color:#6E6266">Kom.</th><th align="right" style="' . $td . 'font-size:12px;color:#6E6266">Cena</th></tr>';
	foreach ( $items as $item ) {
		$product = $item->get_product();
		$source  = $product ? (string) $product->get_meta( '_carevna_izvor_naziv' ) : '';
		$url     = $product ? (string) $product->get_meta( '_carevna_izvor_url' ) : '';
		$label   = '' !== $source ? $source : $item->get_name();
		$out    .= '<tr><td style="' . $td . 'font-family:monospace">' . $e( carevna_supplier_item_code( $item, $supplier_id ) ) . '</td>';
		$out    .= '<td style="' . $td . '">' . ( $url ? '<a href="' . esc_url( $url ) . '" style="color:#1E1A1B">' . $e( $label ) . '</a>' : $e( $label ) );
		if ( '' !== $source && $source !== $item->get_name() ) {
			$out .= '<br><span style="font-size:12px;color:#6E6266">kod nas: ' . $e( $item->get_name() ) . '</span>';
		}
		$out .= '</td><td align="center" style="' . $td . '">' . (int) $item->get_quantity() . '</td>';
		$out .= '<td align="right" style="' . $td . '">' . $e( $price( (float) $item->get_total() + (float) $item->get_total_tax() ) ) . '</td></tr>';
	}
	$out .= '</table>';
	$out .= '<p style="margin:10px 0 0">Pakovanje: <strong>Carevna poklon kutijica</strong>.</p>';
	if ( $gift['gift'] ) {
		$out .= '<p style="margin:6px 0 0">Poklon, poruka na kartici: <strong>' . ( '' !== $gift['message'] ? '„' . $e( $gift['message'] ) . '“' : 'bez poruke' ) . '</strong></p>';
	}

	$out .= '<h3 style="font-size:16px;margin:20px 0 6px">Dostava na adresu</h3><p style="margin:0">';
	$out .= '<strong>' . $e( $name ) . '</strong><br>' . $e( $address ) . ( $address2 ? ', ' . $e( $address2 ) : '' ) . '<br>' . $e( trim( $zip . ' ' . $city ) );
	$out .= '<br>Telefon: <strong>' . $e( $order->get_billing_phone() ) . '</strong>';
	if ( $order->get_billing_email() ) {
		$out .= '<br>Email: ' . $e( $order->get_billing_email() );
	}
	$out .= '</p>';
	if ( $order->get_customer_note() ) {
		$out .= '<p style="margin:10px 0 0">Napomena kupca: <em>' . $e( $order->get_customer_note() ) . '</em></p>';
	}

	$out .= '<p style="margin:24px 0 0;font-size:13px;color:#6E6266">Pitanja o porudžbini: kontakt@carevna.rs. Kad pošaljete paket, pošaljite nam broj pošiljke.</p></div>';
	return $out;
}

/**
 * Pošalje mejl jednom dobavljaču za ovu porudžbinu.
 *
 * @param WC_Order $order       Porudžbina.
 * @param int      $supplier_id Dobavljač.
 * @param bool     $force       Pošalji ponovo i ako je već poslat.
 */
function carevna_send_supplier_mail( WC_Order $order, int $supplier_id, bool $force = false ): bool {
	$flag = '_carevna_mejl_dobavljac_' . $supplier_id;
	if ( ! $force && $order->get_meta( $flag ) ) {
		return false;
	}
	if ( ! carevna_order_supplier_items( $order, $supplier_id ) ) {
		return false;
	}

	$live = 'yes' === carevna_supplier_get( $supplier_id, 'mail_live' );
	$to   = carevna_parse_emails( (string) carevna_supplier_get( $supplier_id, 'email' ) );
	$cc   = carevna_parse_emails( (string) carevna_supplier_get( $supplier_id, 'email_cc' ) );
	$ours = $cc ? $cc[0] : (string) get_option( 'woocommerce_email_from_address', get_option( 'admin_email' ) );
	if ( ! $live || ! $to ) {
		$recipients = $cc ? $cc : array( $ours );
		$test       = true;
	} else {
		$recipients = carevna_parse_emails( implode( ',', array_merge( $to, $cc ) ) );
		$test       = false;
	}

	$count   = array_sum( array_map( static fn( $i ) => (int) $i->get_quantity(), carevna_order_supplier_items( $order, $supplier_id ) ) );
	$cod     = carevna_order_supplier_cod( $order, $supplier_id );
	$subject = sprintf(
		'%sCarevna porudžbina #%s · %d %s · %s',
		$test ? '[PROBA] ' : '',
		$order->get_order_number(),
		$count,
		1 === $count ? 'artikal' : 'artikla',
		$cod > 0 ? 'pouzeće ' . number_format( $cod, 0, ',', '.' ) . ' din' : 'plaćeno karticom'
	);
	$headers = array(
		'Content-Type: text/html; charset=UTF-8',
		'Reply-To: Carevna <' . $ours . '>',
	);

	$sent = wp_mail( $recipients, $subject, carevna_supplier_mail_html( $order, $supplier_id, $test ), $headers );
	if ( $sent ) {
		$order->update_meta_data( $flag, time() );
		$order->save();
		$order->add_order_note(
			sprintf(
				'%s: mejl sa stavkama %s na %s.',
				get_the_title( $supplier_id ),
				$test ? 'poslat samo nama (PROBA, dobavljaču nije poslat)' : 'poslat dobavljaču',
				implode( ', ', $recipients )
			)
		);
	} else {
		$order->add_order_note( get_the_title( $supplier_id ) . ': mejl dobavljaču NIJE poslat (greška pri slanju). Pošalji ponovo iz akcija porudžbine.' );
	}
	return $sent;
}

/**
 * Mejlovi svim dobavljačima iz porudžbine (osim naše robe: za nju stiže obična Woo "Nova porudžbina").
 *
 * @param WC_Order $order Porudžbina.
 * @param bool     $force Ponovo.
 */
function carevna_send_supplier_mails( WC_Order $order, bool $force = false ): void {
	foreach ( array_keys( carevna_order_suppliers( $order ) ) as $supplier_id ) {
		if ( 'yes' === carevna_supplier_get( $supplier_id, 'own_stock' ) ) {
			continue;
		}
		carevna_send_supplier_mail( $order, (int) $supplier_id, $force );
	}
}

add_action(
	'woocommerce_order_status_changed',
	static function ( $order_id, $from, $to, $order ) {
		if ( in_array( $to, array( 'processing', 'on-hold' ), true ) && $order instanceof WC_Order ) {
			carevna_send_supplier_mails( $order );
		}
	},
	20,
	4
);

// Akcija u porudžbini: "Pošalji ponovo mejl dobavljaču".
add_filter(
	'woocommerce_order_actions',
	static function ( $actions ) {
		$actions['carevna_supplier_mail'] = 'Pošalji ponovo mejl dobavljaču';
		return $actions;
	}
);
add_action(
	'woocommerce_order_action_carevna_supplier_mail',
	static function ( $order ) {
		carevna_send_supplier_mails( $order, true );
	}
);
