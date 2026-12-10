<?php
/**
 * Sadržajne strane (Kontakt, a kasnije Blog i pravne strane): podaci i stilovi.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Česta pitanja: [pitanje, odgovor (HTML)].
 */
function carevna_faq(): array {
	$free     = carevna_free_shipping_label();
	$delivery = carevna_opt( 'delivery_time' );
	$rings    = carevna_page_url( 'velicine-prstena' );

	return array(
		array( 'Kako se plaća?', 'Plaćaš pouzećem, kuriru kad ti donese paket. Ništa ne plaćaš unapred.' ),
		array( 'Koliko traje dostava?', sprintf( 'Šaljemo širom Srbije, paket stiže za %s. Dostava je besplatna za porudžbine od %s din.', esc_html( $delivery ), esc_html( $free ) ) ),
		array( 'Mogu li da vratim ili zamenim nakit?', 'Možeš, imaš 14 dana, bez objašnjavanja. Piši nam na Viber ili email i šaljemo ti uputstvo.' ),
		array( 'Od čega je nakit?', 'Od hirurškog čelika, srebra 925, zlata i mesinga. Materijal piše kod svakog proizvoda, ispod naziva.' ),
		array( 'Kako da znam koja mi veličina prstena treba?', sprintf( 'Pogledaj <a href="%s">vodič za veličine prstena</a> ili nam pošalji obim prsta u milimetrima na Viber, pa ćemo ti reći koju da izabereš.', esc_url( $rings ) ) ),
		array( 'Mogu li da pošaljem nakit kao poklon na drugu adresu?', 'Možeš. Na naplati upiši adresu osobe kojoj šalješ i poruku za karticu. Paket stiže u poklon kutijici.' ),
	);
}

/**
 * "@carevna.rs" iz Instagram linka (ili prazno).
 */
function carevna_instagram_handle(): string {
	$url = carevna_opt( 'instagram' );
	if ( '' === $url ) {
		return '';
	}
	$path = trim( (string) wp_parse_url( $url, PHP_URL_PATH ), '/' );
	$user = explode( '/', $path )[0] ?? '';
	return '' !== $user ? '@' . $user : '';
}

/**
 * Da li je podešavanje još placeholder ("[Email]").
 */
function carevna_is_placeholder( string $value ): bool {
	return '' === $value || 0 === strpos( $value, '[' );
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		$woo = function_exists( 'is_woocommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() );
		if ( ! $woo && ( is_page() || is_home() || is_singular( 'post' ) || is_archive() || is_search() || is_404() ) && ! is_front_page() ) {
			wp_enqueue_style( 'carevna-pages', CAREVNA_URI . '/assets/css/pages.css', array( 'carevna' ), carevna_asset_version( 'assets/css/pages.css' ) );
		}
	},
	30
);

/* ===================== Kratki kodovi za tekstove strana ===================== */

// [carevna polje="biz_name"] — podatak iz Izgled → Prilagodi → Carevna.
add_shortcode(
	'carevna',
	static function ( $atts ) {
		$key    = sanitize_key( (string) ( $atts['polje'] ?? '' ) );
		$fields = carevna_settings_fields();
		if ( ! isset( $fields[ $key ] ) ) {
			return '';
		}
		$value = carevna_opt( $key );
		// Mejl vidljiv ljudima, ali kodiran za robote koji skupljaju adrese; broj se ne ispisuje, samo link.
		if ( 'email' === $key && is_email( $value ) ) {
			return antispambot( $value );
		}
		if ( in_array( $key, array( 'phone', 'viber' ), true ) && ! carevna_is_placeholder( $value ) ) {
			return '<a href="' . esc_url( carevna_contact_link( 'viber' ) ) . '">Viber</a>';
		}
		return esc_html( $value );
	}
);

// [carevna_viber] — link „Viber“ bez broja u HTML-u.
add_shortcode(
	'carevna_viber',
	static function () {
		return '<a href="' . esc_url( carevna_contact_link( 'viber' ) ) . '">Viber</a>';
	}
);

// [carevna_dostava] — cena kurirske dostave iz WooCommerce-a.
add_shortcode(
	'carevna_dostava',
	static function () {
		$cost = function_exists( 'carevna_flat_shipping_cost' ) ? carevna_flat_shipping_cost() : 0.0;
		return esc_html( $cost > 0 ? carevna_format_price( $cost ) : '[CENA] din' );
	}
);

// [carevna_besplatno] — iznos od kog je dostava besplatna.
add_shortcode(
	'carevna_besplatno',
	static function () {
		return esc_html( carevna_free_shipping_label() . ' din' );
	}
);

// [carevna_rok] — rok isporuke.
add_shortcode(
	'carevna_rok',
	static function () {
		return esc_html( carevna_opt( 'delivery_time' ) );
	}
);

/**
 * Strane pomoći (meni sa strane): slug => kratak natpis iznad naslova.
 */
function carevna_help_pages(): array {
	return array(
		'dostava-i-placanje'   => 'plaćaš kad stigne',
		'povrat-i-zamena'      => '14 dana bez brige',
		'nega-srebra'          => 'da dugo sija',
		'velicine-prstena'     => 'izmeri za dva minuta',
		'uslovi-kupovine'      => 'pravila kupovine',
		'politika-privatnosti' => 'tvoji podaci',
	);
}
