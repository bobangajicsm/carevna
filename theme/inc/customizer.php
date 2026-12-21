<?php
/**
 * Podaci prodavnice u Izgled → Prilagodi → Carevna.
 * Dok radnja nije registrovana, prikazuju se placeholderi u uglastim zagradama.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Polja: ključ => [naziv, podrazumevana vrednost, tip].
 */
function carevna_settings_fields(): array {
	return array(
		'delivery_time' => array( 'Rok isporuke (npr. 2–3 radna dana)', '2–3 radna dana', 'text' ),
		'viber'         => array( 'Viber broj (npr. +38164...)', '', 'text' ),
		'phone'         => array( 'Telefon za prikaz', '[Telefon]', 'text' ),
		'email'         => array( 'Email', '[Email]', 'text' ),
		'hours'         => array( 'Radno vreme', '[Radno vreme]', 'text' ),
		'instagram'     => array( 'Instagram URL', '', 'url' ),
		'facebook'      => array( 'Facebook URL', '', 'url' ),
		'tiktok'        => array( 'TikTok URL', '', 'url' ),
		'meta_pixel'    => array( 'Meta piksel ID (Facebook/Instagram oglasi, samo broj)', '', 'text' ),
		'meta_capi'     => array( 'Meta Conversions API token (Events Manager → Podešavanja → Conversions API)', '', 'text' ),
		'ga4'           => array( 'Google Analytics 4 ID (G-XXXXXXX)', '', 'text' ),
		'biz_name'      => array( 'Naziv preduzetnika', '[Naziv preduzetnika]', 'text' ),
		'biz_pib'       => array( 'PIB', '[PIB]', 'text' ),
		'biz_mb'        => array( 'Matični broj', '[MB]', 'text' ),
		'biz_address'   => array( 'Adresa', '[Adresa]', 'text' ),
	);
}

/**
 * Vrednost podešavanja (ili placeholder).
 */
function carevna_opt( string $key ): string {
	$fields  = carevna_settings_fields();
	$default = $fields[ $key ][1] ?? '';
	$value   = trim( (string) get_theme_mod( 'carevna_' . $key, '' ) );
	return '' !== $value ? $value : $default;
}

/**
 * Iznos za besplatnu dostavu ("6.000") iz Woo zone dostave, ili "[IZNOS]" dok nije podešen.
 */
function carevna_free_shipping_label(): string {
	$amount = function_exists( 'carevna_free_shipping_min' ) ? carevna_free_shipping_min() : 0.0;
	return $amount > 0 ? number_format( $amount, 0, ',', '.' ) : '[IZNOS]';
}

/**
 * Pravi cilj kontakt linka: viber://, tel: ili mailto: (prazno ako podatak nije upisan).
 *
 * @param string $kind viber | poziv | mejl.
 */
function carevna_contact_target( string $kind ): string {
	$number = preg_replace( '/[^\d+]/', '', carevna_opt( 'viber' ) );
	$email  = carevna_opt( 'email' );
	switch ( $kind ) {
		case 'viber':
			return $number ? 'viber://chat?number=' . rawurlencode( $number ) : '';
		case 'poziv':
			return $number ? 'tel:' . $number : '';
		case 'mejl':
			return is_email( $email ) ? 'mailto:' . $email : '';
	}
	return '';
}

/**
 * Link za Viber, poziv ili mejl. Broj i adresa nisu u HTML-u (zbog spama): link vodi na
 * /?carevna_go=viber, a sajt tek na klik preusmerava na viber://, tel: ili mailto:.
 *
 * @param string $kind viber | poziv | mejl.
 */
function carevna_contact_link( string $kind ): string {
	if ( '' !== carevna_contact_target( $kind ) ) {
		return add_query_arg( 'carevna_go', $kind, home_url( '/' ) );
	}
	$contact = get_page_by_path( 'kontakt' );
	return $contact ? get_permalink( $contact ) . '#kontakt-forma' : home_url( '/' );
}

/**
 * Link za Viber razgovor (ili forma na Kontaktu dok broj nije upisan).
 */
function carevna_viber_url(): string {
	return carevna_contact_link( 'viber' );
}

// Preusmerenje na klik: pre svega ostalog (i pre strane „Uskoro“), bez keša, bez indeksiranja.
add_action(
	'init',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification
		$kind = isset( $_GET['carevna_go'] ) ? sanitize_key( wp_unslash( $_GET['carevna_go'] ) ) : '';
		if ( '' === $kind ) {
			return;
		}
		$target = carevna_contact_target( $kind );
		if ( '' === $target ) {
			return;
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		header( 'Location: ' . $target, true, 302 );
		exit;
	},
	0
);

add_filter(
	'robots_txt',
	static function ( $output ) {
		$rule = "Disallow: /*carevna_go=\n";
		return false !== strpos( $output, "Disallow: /wp-admin/\n" ) ? str_replace( "Disallow: /wp-admin/\n", "Disallow: /wp-admin/\n" . $rule, $output ) : $output . $rule;
	}
);

/**
 * Fotke na početnoj: podešavanje => [naziv, rezervna fotka iz placeholder seta].
 */
function carevna_home_images(): array {
	return array(
		'hero'        => array( 'Glavna fotka, desktop (nakit na materijalu, nakit desno)', '' ),
		'hero_mobile' => array( 'Glavna fotka, telefon (uspravna, nakit gore)', '' ),
		'brand'      => array( 'Poruka brenda (preko cele širine)', 'b7dae95bd64c9f44ff85e8a42e2ffc55' ),
		'newsletter' => array( 'Newsletter', '20fa76d608851980506a6b0e86737727' ),
		'insta_1'    => array( 'Nosi se ovako 1', '20b14a030c1222ac74a2f70dcd0b4a1b' ),
		'insta_2'    => array( 'Nosi se ovako 2 (Reel)', 'f1e02b3633eb126493c3b46846e0f950' ),
		'insta_3'    => array( 'Nosi se ovako 3', '15be210d52c76249a2e25b68db7e91fc' ),
		'insta_4'    => array( 'Nosi se ovako 4 (TikTok)', 'd5ec0cc5cb8f7eb6efd70bba4ab152b0' ),
	);
}

/**
 * ID fotke za početnu: izabrana u Prilagodi, inače placeholder.
 */
function carevna_home_image_id( string $key ): int {
	$id = (int) get_theme_mod( 'carevna_img_' . $key, 0 );
	if ( $id ) {
		return $id;
	}
	$images = carevna_home_images();
	return isset( $images[ $key ] ) && function_exists( 'carevna_seed_image_id' ) ? carevna_seed_image_id( $images[ $key ][1] ) : 0;
}

/**
 * HTML fotke za početnu.
 *
 * @param string $key  Ključ.
 * @param string $size Veličina.
 * @param array  $attr Atributi.
 */
function carevna_home_image( string $key, string $size = 'large', array $attr = array() ): string {
	$id = carevna_home_image_id( $key );
	return $id ? wp_get_attachment_image( $id, $size, false, $attr ) : '';
}

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $wp_customize ) {
		$wp_customize->add_section(
			'carevna_home',
			array(
				'title'       => 'Početna: fotke',
				'description' => 'Ako fotka nije izabrana, prikazuje se placeholder iz dizajna. Fotke kategorija se menjaju u Proizvodi → Kategorije.',
				'priority'    => 31,
			)
		);
		foreach ( carevna_home_images() as $key => $image ) {
			$wp_customize->add_setting( 'carevna_img_' . $key, array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
			$wp_customize->add_control(
				new WP_Customize_Media_Control(
					$wp_customize,
					'carevna_img_' . $key,
					array(
						'label'     => $image[0],
						'section'   => 'carevna_home',
						'mime_type' => 'image',
					)
				)
			);
		}

		$wp_customize->add_section(
			'carevna',
			array(
				'title'       => 'Carevna',
				'description' => 'Podaci koji se prikazuju u traci, footeru, kontaktu i na naplati.',
				'priority'    => 30,
			)
		);
		foreach ( carevna_settings_fields() as $key => $field ) {
			$wp_customize->add_setting(
				'carevna_' . $key,
				array(
					'default'           => '',
					'sanitize_callback' => 'url' === $field[2] ? 'esc_url_raw' : 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				'carevna_' . $key,
				array(
					'label'       => $field[0],
					'section'     => 'carevna',
					'type'        => $field[2],
					'input_attrs' => array( 'placeholder' => $field[1] ),
				)
			);
		}
	}
);
