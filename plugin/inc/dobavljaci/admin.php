<?php
/**
 * Admin za dobavljače: polja dobavljača, polje Dobavljač na proizvodu, kolona i filter u listi proizvoda,
 * izmena dobavljača za više proizvoda odjednom.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Polja dobavljača ---------- */

add_action(
	'add_meta_boxes_' . CAREVNA_SUPPLIER_CPT,
	static function () {
		add_meta_box( 'carevna_supplier', 'Podaci dobavljača', 'carevna_supplier_metabox', CAREVNA_SUPPLIER_CPT, 'normal', 'high' );
	}
);

/**
 * Forma sa poljima dobavljača.
 *
 * @param WP_Post $post Dobavljač.
 */
function carevna_supplier_metabox( $post ) {
	wp_nonce_field( 'carevna_supplier_save', 'carevna_supplier_nonce' );
	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( carevna_supplier_fields() as $key => $field ) {
		list( $label, $type, $help ) = $field;
		$name  = 'cd_' . $key;
		$value = carevna_supplier_get( (int) $post->ID, $key );
		echo '<tr><th scope="row"><label for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td>';
		if ( 'textarea' === $type ) {
			echo '<textarea id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" rows="3" class="large-text">' . esc_textarea( $value ) . '</textarea>';
		} elseif ( 'checkbox' === $type ) {
			echo '<label><input type="checkbox" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="yes"' . checked( 'yes', $value, false ) . '> Da</label>';
		} elseif ( 'select' === $type ) {
			$options = array(
				'dobavljac' => 'Dobavljač (kao Linea)',
				'carevna'   => 'Mi (Carevna)',
			);
			echo '<select id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( $options as $option => $option_label ) {
				echo '<option value="' . esc_attr( $option ) . '"' . selected( $value ? $value : 'dobavljac', $option, false ) . '>' . esc_html( $option_label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'emails' === $type ) {
			echo '<input type="text" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" class="large-text" inputmode="email" autocomplete="off">';
		} else {
			$step = 'number' === $type ? ' step="0.1" min="0" max="100" style="width:90px"' : ' class="regular-text"';
			echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $name ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . $step . '>'; // phpcs:ignore WordPress.Security.EscapeOutput -- statični atributi.
		}
		if ( $help ) {
			echo '<p class="description">' . esc_html( $help ) . '</p>';
		}
		echo '</td></tr>';
	}
	$count = carevna_supplier_product_count( (int) $post->ID );
	echo '<tr><th scope="row">Proizvodi</th><td><a href="' . esc_url( admin_url( 'edit.php?post_type=product&carevna_dobavljac=' . (int) $post->ID ) ) . '">' . esc_html( carevna_count_products( $count ) ) . '</a></td></tr>';
	echo '</tbody></table>';
}

add_action(
	'save_post_' . CAREVNA_SUPPLIER_CPT,
	static function ( $post_id ) {
		if ( ! isset( $_POST['carevna_supplier_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['carevna_supplier_nonce'] ), 'carevna_supplier_save' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		foreach ( carevna_supplier_fields() as $key => $field ) {
			$raw = isset( $_POST[ 'cd_' . $key ] ) ? wp_unslash( $_POST[ 'cd_' . $key ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			switch ( $field[1] ) {
				case 'email':
					$value = sanitize_email( $raw );
					break;
				case 'emails':
					$value = implode( ', ', carevna_parse_emails( $raw ) );
					break;
				case 'number':
					$value = '' === $raw ? '' : (string) min( 100, max( 0, (float) str_replace( ',', '.', $raw ) ) );
					break;
				case 'textarea':
					$value = sanitize_textarea_field( $raw );
					break;
				case 'checkbox':
					$value = 'yes' === $raw ? 'yes' : '';
					break;
				case 'select':
					$value = in_array( $raw, array( 'dobavljac', 'carevna' ), true ) ? $raw : 'dobavljac';
					break;
				default:
					$value = sanitize_text_field( $raw );
			}
			if ( 'prefix' === $key ) {
				$value = strtoupper( preg_replace( '/[^A-Za-z0-9]/', '', $value ) );
			}
			update_post_meta( $post_id, '_cd_' . $key, $value );
		}
	}
);

/**
 * Broj proizvoda dobavljača (podrazumevani dobija i proizvode bez izabranog dobavljača).
 *
 * @param int $supplier_id ID dobavljača.
 */
function carevna_supplier_product_count( int $supplier_id ): int {
	$query = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => carevna_supplier_meta_query( $supplier_id ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	return (int) $query->found_posts;
}

/**
 * Meta upit za proizvode jednog dobavljača.
 *
 * @param int $supplier_id ID dobavljača.
 */
function carevna_supplier_meta_query( int $supplier_id ): array {
	$query = array(
		array(
			'key'   => CAREVNA_SUPPLIER_META,
			'value' => $supplier_id,
		),
	);
	if ( carevna_default_supplier_id() === $supplier_id ) {
		$query = array(
			'relation' => 'OR',
			$query[0],
			array(
				'key'     => CAREVNA_SUPPLIER_META,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'   => CAREVNA_SUPPLIER_META,
				'value' => '',
			),
		);
	}
	return $query;
}

/* ---------- Lista dobavljača ---------- */

add_filter(
	'manage_' . CAREVNA_SUPPLIER_CPT . '_posts_columns',
	static function ( $columns ) {
		return array(
			'cb'       => $columns['cb'],
			'title'    => 'Dobavljač',
			'cd_email' => 'Mejl za porudžbine',
			'cd_rebate' => 'Rabat',
			'cd_prefix' => 'Prefiks',
			'cd_count' => 'Proizvoda',
		);
	}
);

add_action(
	'manage_' . CAREVNA_SUPPLIER_CPT . '_posts_custom_column',
	static function ( $column, $post_id ) {
		switch ( $column ) {
			case 'cd_email':
				echo esc_html( carevna_supplier_get( $post_id, 'email', '—' ) );
				break;
			case 'cd_rebate':
				$rules = carevna_supplier_rebate_rules( $post_id );
				echo esc_html( carevna_supplier_get( $post_id, 'rebate', 0 ) . '%' );
				foreach ( $rules as $rule => $percent ) {
					echo '<br><small>' . esc_html( $rule . ': ' . $percent . '%' ) . '</small>';
				}
				break;
			case 'cd_prefix':
				echo esc_html( carevna_supplier_get( $post_id, 'prefix', '—' ) );
				break;
			case 'cd_count':
				echo esc_html( (string) carevna_supplier_product_count( $post_id ) );
				if ( carevna_default_supplier_id() === (int) $post_id ) {
					echo ' <small>(podrazumevani)</small>';
				}
				break;
		}
	},
	10,
	2
);

/* ---------- Polje Dobavljač na proizvodu ---------- */

add_action(
	'woocommerce_product_options_general_product_data',
	static function () {
		global $post;
		$options = array();
		foreach ( carevna_suppliers() as $id => $title ) {
			$options[ $id ] = $title . ( carevna_default_supplier_id() === $id ? ' (podrazumevani)' : '' );
		}
		echo '<div class="options_group">';
		woocommerce_wp_select(
			array(
				'id'          => CAREVNA_SUPPLIER_META,
				'label'       => 'Dobavljač',
				'options'     => $options,
				'value'       => (string) carevna_product_supplier_id( $post->ID ),
				'desc_tip'    => true,
				'description' => 'Kome ide porudžbina za ovaj proizvod i koji rabat važi.',
			)
		);
		echo '</div>';
	},
	5
);

add_action(
	'woocommerce_admin_process_product_object',
	static function ( $product ) {
		if ( isset( $_POST[ CAREVNA_SUPPLIER_META ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Woo proverava nonce.
			$supplier_id = absint( $_POST[ CAREVNA_SUPPLIER_META ] ); // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! $supplier_id || CAREVNA_SUPPLIER_CPT !== get_post_type( $supplier_id ) ) {
				$supplier_id = carevna_default_supplier_id();
			}
			$product->update_meta_data( CAREVNA_SUPPLIER_META, $supplier_id );
		}
	}
);

/* ---------- Kolona i filter u listi proizvoda ---------- */

add_filter(
	'manage_edit-product_columns',
	static function ( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'sku' === $key ) {
				$new['carevna_dobavljac'] = 'Dobavljač';
			}
		}
		if ( ! isset( $new['carevna_dobavljac'] ) ) {
			$new['carevna_dobavljac'] = 'Dobavljač';
		}
		return $new;
	},
	20
);

add_action(
	'manage_product_posts_custom_column',
	static function ( $column, $post_id ) {
		if ( 'carevna_dobavljac' === $column ) {
			$supplier_id = carevna_product_supplier_id( $post_id );
			echo $supplier_id ? esc_html( get_the_title( $supplier_id ) ) : '—';
		}
	},
	10,
	2
);

add_action(
	'restrict_manage_posts',
	static function ( $post_type ) {
		if ( 'product' !== $post_type ) {
			return;
		}
		$current = isset( $_GET['carevna_dobavljac'] ) ? absint( $_GET['carevna_dobavljac'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		echo '<select name="carevna_dobavljac"><option value="">Svi dobavljači</option>';
		foreach ( carevna_suppliers() as $id => $title ) {
			echo '<option value="' . esc_attr( $id ) . '"' . selected( $current, $id, false ) . '>' . esc_html( $title ) . '</option>';
		}
		echo '</select>';
	}
);

add_action(
	'pre_get_posts',
	static function ( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'product' !== $query->get( 'post_type' ) || empty( $_GET['carevna_dobavljac'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$meta   = (array) $query->get( 'meta_query' );
		$meta[] = carevna_supplier_meta_query( absint( $_GET['carevna_dobavljac'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$query->set( 'meta_query', $meta );
	}
);

/* ---------- Dobavljač za više proizvoda odjednom (Grupne radnje → Uredi) ---------- */

add_action(
	'woocommerce_product_bulk_edit_end',
	static function () {
		echo '<div class="inline-edit-group"><label class="alignleft"><span class="title">Dobavljač</span><span class="input-text-wrap"><select name="carevna_dobavljac_bulk"><option value="">— Bez promene —</option>';
		foreach ( carevna_suppliers() as $id => $title ) {
			echo '<option value="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</option>';
		}
		echo '</select></span></label></div>';
	}
);

add_action(
	'woocommerce_product_bulk_edit_save',
	static function ( $product ) {
		$supplier_id = isset( $_REQUEST['carevna_dobavljac_bulk'] ) ? absint( $_REQUEST['carevna_dobavljac_bulk'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- Woo proverava nonce.
		if ( $supplier_id && CAREVNA_SUPPLIER_CPT === get_post_type( $supplier_id ) ) {
			update_post_meta( $product->get_id(), CAREVNA_SUPPLIER_META, $supplier_id );
		}
	}
);
