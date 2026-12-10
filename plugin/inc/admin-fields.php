<?php
/**
 * Dodatna polja u adminu: bedž proizvoda i "mali vodič" za kategorije.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Bedž proizvoda ---------- */

add_action(
	'woocommerce_product_options_general_product_data',
	static function () {
		echo '<div class="options_group">';
		woocommerce_wp_text_input(
			array(
				'id'          => '_carevna_badge',
				'label'       => 'Bedž na kartici',
				'placeholder' => 'npr. Najprodavanije, Novo, Idealan poklon',
				'desc_tip'    => true,
				'description' => 'Kratka oznaka u uglu slike. Ostavi prazno ako ne treba.',
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => '_carevna_video',
				'label'       => 'Video (mp4)',
				'placeholder' => 'https://carevna.rs/wp-content/uploads/...mp4',
				'desc_tip'    => true,
				'description' => 'Adresa našeg videa iz Medija. Na kartici se pušta na hover umesto druge fotke, a u galeriji je poslednji.',
			)
		);
		echo '</div>';
	}
);

add_action(
	'woocommerce_admin_process_product_object',
	static function ( $product ) {
		if ( isset( $_POST['_carevna_video'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Woo proverava nonce.
			$product->update_meta_data( '_carevna_video', esc_url_raw( wp_unslash( $_POST['_carevna_video'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( isset( $_POST['_carevna_badge'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Woo proverava nonce.
			$product->update_meta_data( '_carevna_badge', sanitize_text_field( wp_unslash( $_POST['_carevna_badge'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
);

/* ---------- Mali vodič (SEO tekst ispod grida) za kategorije ---------- */

/**
 * Polje na ekranu za izmenu kategorije.
 *
 * @param WP_Term $term Kategorija.
 */
function carevna_cat_guide_field( $term ) {
	$guide = get_term_meta( $term->term_id, 'carevna_guide', true );
	$h1    = get_term_meta( $term->term_id, 'carevna_h1', true );
	?>
	<tr class="form-field">
		<th scope="row"><label for="carevna_h1">Naslov na strani (H1)</label></th>
		<td>
			<input type="text" id="carevna_h1" name="carevna_h1" value="<?php echo esc_attr( $h1 ); ?>" placeholder="npr. Srebrne ogrlice">
			<p class="description">Ako je prazno, koristi se naziv kategorije.</p>
		</td>
	</tr>
	<tr class="form-field">
		<th scope="row"><label for="carevna_guide">Mali vodič (ispod proizvoda)</label></th>
		<td>
			<?php
			wp_editor(
				$guide,
				'carevna_guide',
				array(
					'textarea_name' => 'carevna_guide',
					'textarea_rows' => 10,
					'media_buttons' => false,
				)
			);
			?>
			<p class="description">Tekst za Google i za kupce: dileme, poklon, nega. Prvi pasus ide ispod naslova "mali vodič".</p>
		</td>
	</tr>
	<?php
}
add_action( 'product_cat_edit_form_fields', 'carevna_cat_guide_field', 20 );

add_action(
	'edited_product_cat',
	static function ( $term_id ) {
		if ( ! current_user_can( 'manage_product_terms' ) ) {
			return;
		}
		if ( isset( $_POST['carevna_h1'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- core proverava nonce za izmenu termina.
			update_term_meta( $term_id, 'carevna_h1', sanitize_text_field( wp_unslash( $_POST['carevna_h1'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( isset( $_POST['carevna_guide'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- core proverava nonce za izmenu termina.
			update_term_meta( $term_id, 'carevna_guide', wp_kses_post( wp_unslash( $_POST['carevna_guide'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
);
