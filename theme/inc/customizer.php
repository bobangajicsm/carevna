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
		'free_shipping' => array( 'Besplatna dostava od (din, samo broj)', '', 'text' ),
		'viber'         => array( 'Viber broj (npr. +38164...)', '', 'text' ),
		'phone'         => array( 'Telefon za prikaz', '[Telefon]', 'text' ),
		'email'         => array( 'Email', '[Email]', 'text' ),
		'hours'         => array( 'Radno vreme', '[Radno vreme]', 'text' ),
		'instagram'     => array( 'Instagram URL', '', 'url' ),
		'tiktok'        => array( 'TikTok URL', '', 'url' ),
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
 * Iznos za besplatnu dostavu, formatiran ("6.000"), ili "[IZNOS]" dok nije upisan.
 */
function carevna_free_shipping_label(): string {
	$amount = (int) preg_replace( '/\D/', '', carevna_opt( 'free_shipping' ) );
	return $amount ? number_format( $amount, 0, ',', '.' ) : '[IZNOS]';
}

/**
 * Link za Viber razgovor (ili stranica Kontakt dok broj nije upisan).
 */
function carevna_viber_url(): string {
	$number = preg_replace( '/[^\d+]/', '', carevna_opt( 'viber' ) );
	if ( $number ) {
		return 'viber://chat?number=' . rawurlencode( $number );
	}
	$contact = get_page_by_path( 'kontakt' );
	return $contact ? get_permalink( $contact ) : home_url( '/' );
}

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $wp_customize ) {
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
