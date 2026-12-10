<?php
/**
 * Dobavljači: svaki proizvod pripada jednom dobavljaču (Linea, sledeći, ili Carevna za sopstvenu robu).
 * Od toga zavise mejl porudžbine, rabat (provizija), podaci prodavca u Uslovima kupovine i pošiljke.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_SUPPLIER_CPT  = 'carevna_dobavljac';
const CAREVNA_SUPPLIER_META = '_carevna_dobavljac';

/**
 * Polja dobavljača: ključ => [naziv, tip, pomoć].
 */
function carevna_supplier_fields(): array {
	return array(
		'legal_name'     => array( 'Pravni naziv', 'text', 'Kako piše u APR-u. Ide u Uslove kupovine kao prodavac.' ),
		'address'        => array( 'Adresa', 'text', 'Ulica i broj, poštanski broj i mesto.' ),
		'pib'            => array( 'PIB', 'text', '' ),
		'mb'             => array( 'Matični broj', 'text', '' ),
		'email'          => array( 'Mejl za porudžbine', 'email', 'Ovde stiže porudžbina sa stavkama ovog dobavljača.' ),
		'email_cc'       => array( 'Kopija mejla', 'email', 'Npr. kontakt@carevna.rs, da Tijana vidi svaku porudžbinu.' ),
		'prefix'         => array( 'Prefiks šifre', 'text', 'Npr. LN. Šifra proizvoda postaje LN-LCL0010GAM, pa se šifre dva dobavljača nikad ne sudare.' ),
		'rebate'         => array( 'Rabat (%)', 'number', 'Naš procenat od prodaje, osim kad važi izuzetak ispod.' ),
		'rebate_rules'   => array( 'Izuzeci rabata', 'textarea', 'Po jedan u redu: materijal ili kategorija = procenat. Npr. "zlato = 10".' ),
		'shipping_payer' => array( 'Dostavu plaća', 'select', '' ),
		'ship_time'      => array( 'Rok slanja', 'text', 'Npr. 2–3 radna dana. Prikazuje se kupcu.' ),
		'own_stock'      => array( 'Sopstvena roba', 'checkbox', 'Robu smo sami uvezli: stanje se vodi ručno, mejl porudžbine stiže nama.' ),
	);
}

/**
 * Tip dobavljača (CPT), u meniju WooCommerce → Dobavljači.
 */
add_action(
	'init',
	static function () {
		register_post_type(
			CAREVNA_SUPPLIER_CPT,
			array(
				'labels'          => array(
					'name'          => 'Dobavljači',
					'singular_name' => 'Dobavljač',
					'add_new'       => 'Dodaj dobavljača',
					'add_new_item'  => 'Novi dobavljač',
					'edit_item'     => 'Izmeni dobavljača',
					'search_items'  => 'Pretraži dobavljače',
					'not_found'     => 'Nema dobavljača',
					'menu_name'     => 'Dobavljači',
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'woocommerce',
				'show_in_rest'    => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'product',
				'map_meta_cap'    => true,
			)
		);
	}
);

/**
 * Vrednost polja dobavljača.
 *
 * @param int    $supplier_id ID dobavljača.
 * @param string $key         Ključ iz carevna_supplier_fields().
 * @param mixed  $fallback    Ako polje nije upisano.
 */
function carevna_supplier_get( int $supplier_id, string $key, $fallback = '' ) {
	$value = get_post_meta( $supplier_id, '_cd_' . $key, true );
	return ( '' === $value || null === $value ) ? $fallback : $value;
}

/**
 * Svi dobavljači: ID => naziv.
 */
function carevna_suppliers(): array {
	$list = array();
	foreach ( get_posts(
		array(
			'post_type'      => CAREVNA_SUPPLIER_CPT,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	) as $post ) {
		$list[ (int) $post->ID ] = $post->post_title;
	}
	return $list;
}

/**
 * Dobavljač za proizvod bez izabranog (Carevna, sopstvena roba).
 */
function carevna_default_supplier_id(): int {
	return (int) get_option( 'carevna_default_supplier', 0 );
}

/**
 * Dobavljač proizvoda (varijacija nasleđuje roditelja).
 *
 * @param int|WC_Product $product Proizvod.
 */
function carevna_product_supplier_id( $product ): int {
	$product = wc_get_product( $product );
	if ( ! $product ) {
		return carevna_default_supplier_id();
	}
	$id          = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	$supplier_id = (int) get_post_meta( $id, CAREVNA_SUPPLIER_META, true );
	if ( $supplier_id && CAREVNA_SUPPLIER_CPT === get_post_type( $supplier_id ) ) {
		return $supplier_id;
	}
	return carevna_default_supplier_id();
}

/**
 * Izuzeci rabata, npr. ["zlato" => 10.0].
 *
 * @param int $supplier_id ID dobavljača.
 */
function carevna_supplier_rebate_rules( int $supplier_id ): array {
	$rules = array();
	foreach ( preg_split( '/\R/', (string) carevna_supplier_get( $supplier_id, 'rebate_rules' ) ) as $line ) {
		if ( preg_match( '/^\s*(.+?)\s*[=:]\s*([\d.,]+)\s*%?\s*$/u', $line, $m ) ) {
			$rules[ sanitize_title( $m[1] ) ] = (float) str_replace( ',', '.', $m[2] );
		}
	}
	return $rules;
}

/**
 * Rabat (%) za proizvod: izuzetak po materijalu ili kategoriji, inače osnovni rabat dobavljača.
 *
 * @param int|WC_Product $product Proizvod.
 */
function carevna_product_rebate( $product ): float {
	$product = wc_get_product( $product );
	if ( ! $product ) {
		return 0.0;
	}
	$supplier_id = carevna_product_supplier_id( $product );
	if ( ! $supplier_id ) {
		return 0.0;
	}
	$id    = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
	$rules = carevna_supplier_rebate_rules( $supplier_id );
	if ( $rules ) {
		$slugs = array_merge(
			wc_get_product_terms( $id, 'pa_materijal', array( 'fields' => 'slugs' ) ),
			wp_get_post_terms( $id, 'product_cat', array( 'fields' => 'slugs' ) )
		);
		foreach ( $slugs as $slug ) {
			if ( isset( $rules[ $slug ] ) ) {
				return $rules[ $slug ];
			}
			// Koren reči: "zlato" važi i za "zlatne-ogrlice", "zlatni-nakit", "zlato-14k".
			foreach ( $rules as $rule => $percent ) {
				$stem = strlen( $rule ) > 4 ? substr( $rule, 0, -1 ) : $rule;
				if ( 0 === strpos( $slug, $stem ) ) {
					return $percent;
				}
			}
		}
	}
	return (float) carevna_supplier_get( $supplier_id, 'rebate', 0 );
}

/**
 * Dobavljači čija je roba u korpi (jedinstveni ID-jevi).
 */
function carevna_cart_supplier_ids(): array {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return array();
	}
	$ids = array();
	foreach ( WC()->cart->get_cart() as $item ) {
		if ( ! empty( $item['data'] ) ) {
			$ids[ carevna_product_supplier_id( $item['data'] ) ] = true;
		}
	}
	return array_keys( $ids );
}

/**
 * Korpa ima robu od dva ili više dobavljača (stiže u više paketa, plaća se samo pouzećem).
 */
function carevna_cart_is_mixed(): bool {
	return count( carevna_cart_supplier_ids() ) > 1;
}

/**
 * Podaci prodavaca za Uslove kupovine: [carevna_prodavci].
 */
add_shortcode(
	'carevna_prodavci',
	static function () {
		$rows = array();
		foreach ( array_keys( carevna_suppliers() ) as $id ) {
			$name = carevna_supplier_get( $id, 'legal_name' );
			if ( ! $name ) {
				continue;
			}
			$parts = array_filter(
				array(
					esc_html( carevna_supplier_get( $id, 'address' ) ),
					carevna_supplier_get( $id, 'pib' ) ? 'PIB ' . esc_html( carevna_supplier_get( $id, 'pib' ) ) : '',
					carevna_supplier_get( $id, 'mb' ) ? 'MB ' . esc_html( carevna_supplier_get( $id, 'mb' ) ) : '',
				)
			);
			$rows[] = '<li><strong>' . esc_html( $name ) . '</strong>' . ( $parts ? ', ' . implode( ', ', $parts ) : '' ) . '</li>';
		}
		return $rows ? '<ul class="carevna-prodavci">' . implode( '', $rows ) . '</ul>' : '';
	}
);

/**
 * Početni dobavljači: Carevna (sopstvena roba) i Linea. Pokreće se jednom, iz postavke ili posle ažuriranja plugina.
 */
function carevna_setup_suppliers(): array {
	if ( (int) get_option( 'carevna_suppliers_setup' ) >= 1 ) {
		return array( 'Dobavljači: već postoje (WooCommerce → Dobavljači)' );
	}
	$create = static function ( string $title, array $meta ): int {
		$existing = get_posts(
			array(
				'post_type'      => CAREVNA_SUPPLIER_CPT,
				'title'          => $title,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);
		$id       = $existing ? (int) $existing[0] : (int) wp_insert_post(
			array(
				'post_type'   => CAREVNA_SUPPLIER_CPT,
				'post_title'  => $title,
				'post_status' => 'publish',
			)
		);
		foreach ( $meta as $key => $value ) {
			update_post_meta( $id, '_cd_' . $key, $value );
		}
		return $id;
	};

	$carevna = $create(
		'Carevna',
		array(
			'email'          => 'kontakt@carevna.rs',
			'prefix'         => 'CR',
			'rebate'         => 0,
			'shipping_payer' => 'carevna',
			'ship_time'      => '2–3 radna dana',
			'own_stock'      => 'yes',
		)
	);
	$create(
		'Linea',
		array(
			'legal_name'     => 'NADA SLOVIĆ PR VELEPRODAJA I MALOPRODAJA NAKITA LINEA JEWELRY NOVI SAD',
			'address'        => 'Narodnog fronta 31, 21000 Novi Sad',
			'pib'            => '110994128',
			'mb'             => '65119617',
			'email'          => 'linea.zeleznicka11@gmail.com',
			'email_cc'       => 'kontakt@carevna.rs',
			'prefix'         => 'LN',
			'rebate'         => 30,
			'rebate_rules'   => 'zlato = 10',
			'shipping_payer' => 'dobavljac',
			'ship_time'      => '2–3 radna dana',
		)
	);
	update_option( 'carevna_default_supplier', $carevna );
	update_option( 'carevna_suppliers_setup', 1 );
	return array( 'Dobavljači: Carevna (sopstvena roba, podrazumevani) i Linea (rabat 30%, zlato 10%)' );
}

// Posle deploya: napravi dobavljače bez ručnog pokretanja postavke.
add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_suppliers_setup' ) < 1 && current_user_can( 'manage_woocommerce' ) ) {
			carevna_setup_suppliers();
		}
	}
);
