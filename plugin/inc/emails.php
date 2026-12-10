<?php
/**
 * Mejlovi prodavnice: pošiljalac, izgled (logo i boje) i tekstovi na srpskom.
 * Tekstovi se upisuju samo prvi put, pa izmene u WooCommerce → Podešavanja → Imejlovi ostaju.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_SHOP_EMAIL = 'kontakt@carevna.rs';

/**
 * Pošiljalac, izgled i tekstovi mejlova.
 */
function carevna_setup_emails(): array {
	$email = CAREVNA_SHOP_EMAIL;
	if ( (int) get_option( 'carevna_emails_setup' ) >= 1 ) {
		return array( 'Mejlovi: već podešeni (menjaju se u WooCommerce → Podešavanja → Imejlovi)' );
	}

	// Kontakt email u podacima radnje (forma, pravne strane), ako nije upisan drugi.
	if ( '' === trim( (string) get_theme_mod( 'carevna_email', '' ) ) ) {
		set_theme_mod( 'carevna_email', $email );
	}

	// Ko šalje i kome se odgovara.
	$options = array(
		'woocommerce_email_from_name'          => 'Carevna',
		'woocommerce_email_from_address'       => $email,
		'woocommerce_email_reply_to_enabled'   => 'yes',
		'woocommerce_email_reply_to_name'      => 'Carevna',
		'woocommerce_email_reply_to_address'   => $email,
		// Izgled: bordo logo, boje sajta, bez preuzimanja boja iz blok teme.
		'woocommerce_email_auto_sync_with_theme' => 'no',
		'woocommerce_email_header_image'       => get_template_directory_uri() . '/assets/img/logo-email.png',
		'woocommerce_email_header_image_width' => '180',
		'woocommerce_email_header_alignment'   => 'center',
		'woocommerce_email_font_family'        => 'Helvetica',
		'woocommerce_email_base_color'         => '#A63D5B',
		'woocommerce_email_background_color'   => '#F3EEE9',
		'woocommerce_email_body_background_color' => '#FFFCF9',
		'woocommerce_email_text_color'         => '#1E1A1B',
		'woocommerce_email_footer_text_color'  => '#6E6266',
		'woocommerce_email_footer_text'        => 'Carevna · Osećaj se kao carevna<br />Pitanja? Odgovori na ovaj mejl ili piši na ' . $email,
	);
	foreach ( $options as $key => $value ) {
		update_option( $key, $value );
	}
	$log = array( 'Mejlovi: šalje Carevna <' . $email . '>, logo i boje sajta' );

	// Tekstovi.
	{
		$texts = array(
			'woocommerce_new_order_settings'                 => array(
				'recipient'          => $email,
				'subject'            => '[Carevna] Nova porudžbina #{order_number}',
				'heading'            => 'Nova porudžbina #{order_number}',
				'additional_content' => 'Proveri adresu i telefon, spakuj u poklon kutijicu (i karticu, ako je poklon) i predaj kuriru. Kad paket krene, označi porudžbinu kao „Završeno“ i kupac dobija mejl da je poslata.',
			),
			'woocommerce_cancelled_order_settings'           => array( 'recipient' => $email ),
			'woocommerce_failed_order_settings'              => array( 'recipient' => $email ),
			'woocommerce_customer_processing_order_settings' => array(
				'subject'            => 'Primili smo tvoju porudžbinu #{order_number}',
				'heading'            => 'Hvala, porudžbina je primljena',
				'additional_content' => 'Pakujemo je u poklon kutijicu i javljamo ti se kad krene. Kurir te zove pre dostave, a plaćaš kad paket stigne. Ako nešto treba da promenimo, samo odgovori na ovaj mejl.',
			),
			'woocommerce_customer_completed_order_settings'  => array(
				'subject'            => 'Porudžbina #{order_number} je poslata',
				'heading'            => 'Paket je na putu',
				'additional_content' => 'Predali smo paket kurirskoj službi. Kurir te zove pre dostave, a plaćaš kad paket stigne. Hvala što si izabrala Carevnu.',
			),
			'woocommerce_customer_on_hold_order_settings'    => array(
				'subject' => 'Primili smo tvoju porudžbinu #{order_number}',
				'heading' => 'Porudžbina čeka potvrdu',
			),
		);
		foreach ( $texts as $option => $values ) {
			$current = (array) get_option( $option, array() );
			update_option( $option, array_merge( array( 'enabled' => 'yes', 'email_type' => 'html' ), $current, $values ) );
		}
		update_option( 'carevna_emails_setup', 1 );
		$log[] = 'Mejlovi: tekstovi za novu, primljenu i poslatu porudžbinu';
	}

	return $log;
}

/*
 * Nekoliko rečenica u mejlovima na "ti", kao i ceo sajt. Menjaju se samo dok se mejl sastavlja,
 * a "Adresa za naplatu" je kod nas i adresa za dostavu.
 */
add_action(
	'woocommerce_email_header',
	static function () {
		$GLOBALS['carevna_in_email'] = true;
	},
	1
);
add_action(
	'woocommerce_email_footer',
	static function () {
		$GLOBALS['carevna_in_email'] = false;
	},
	999
);
add_filter(
	'gettext_woocommerce',
	static function ( $translation, $text ) {
		if ( empty( $GLOBALS['carevna_in_email'] ) ) {
			return $translation;
		}
		$texts = array(
			'Just to let you know &mdash; we’ve received your order, and it is now being processed.'   => 'Primili smo tvoju porudžbinu i već je pripremamo.',
			'Just to let you know &mdash; we\'ve received your order #%s, and it is now being processed:' => 'Primili smo tvoju porudžbinu #%s i već je pripremamo:',
			'Here’s a reminder of what you’ve ordered:'                                                 => 'Evo šta je u porudžbini:',
			'We have finished processing your order.'                                                   => 'Porudžbina je spakovana i predata kuriru.',
			'Billing address'                                                                           => 'Adresa za dostavu',
		);
		return $texts[ $text ] ?? $translation;
	},
	20,
	2
);

// Footer mejla: slogan umesto starog "srebrni nakit za svaki dan" (za već podešene sajtove).
add_action(
	'admin_init',
	static function () {
		$text = (string) get_option( 'woocommerce_email_footer_text', '' );
		if ( false !== strpos( $text, 'srebrni nakit za svaki dan' ) ) {
			update_option( 'woocommerce_email_footer_text', str_replace( 'srebrni nakit za svaki dan', 'Osećaj se kao carevna', $text ) );
		}
	}
);
