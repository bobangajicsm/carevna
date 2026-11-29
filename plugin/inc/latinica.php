<?php
/**
 * Srpski prevod WordPress-a i WooCommerce-a je na ćirilici.
 * Sajt je na latinici, pa svaki prevedeni tekst prebacujemo u latinicu.
 * Logo (Царевна) je u šablonu teme i ne prolazi kroz prevod, pa ostaje ćirilica.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ćirilica → latinica.
 */
function carevna_to_latin( string $text ): string {
	static $map = null;
	if ( null === $map ) {
		$map = array(
			'Љ' => 'Lj', 'Њ' => 'Nj', 'Џ' => 'Dž', 'љ' => 'lj', 'њ' => 'nj', 'џ' => 'dž',
			'А' => 'A', 'Б' => 'B', 'В' => 'V', 'Г' => 'G', 'Д' => 'D', 'Ђ' => 'Đ', 'Е' => 'E', 'Ж' => 'Ž',
			'З' => 'Z', 'И' => 'I', 'Ј' => 'J', 'К' => 'K', 'Л' => 'L', 'М' => 'M', 'Н' => 'N', 'О' => 'O',
			'П' => 'P', 'Р' => 'R', 'С' => 'S', 'Т' => 'T', 'Ћ' => 'Ć', 'У' => 'U', 'Ф' => 'F', 'Х' => 'H',
			'Ц' => 'C', 'Ч' => 'Č', 'Ш' => 'Š',
			'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'ђ' => 'đ', 'е' => 'e', 'ж' => 'ž',
			'з' => 'z', 'и' => 'i', 'ј' => 'j', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n', 'о' => 'o',
			'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'ћ' => 'ć', 'у' => 'u', 'ф' => 'f', 'х' => 'h',
			'ц' => 'c', 'ч' => 'č', 'ш' => 'š',
		);
	}
	// Brza provera: ako nema ćirilice, vrati odmah.
	if ( ! preg_match( '/[\x{0400}-\x{04FF}]/u', $text ) ) {
		return $text;
	}
	return strtr( $text, $map );
}

/**
 * Prevod samo za srpski jezik sajta.
 */
function carevna_latin_enabled(): bool {
	return 0 === strpos( determine_locale(), 'sr' );
}

add_filter(
	'gettext',
	static function ( $translation ) {
		return carevna_latin_enabled() ? carevna_to_latin( (string) $translation ) : $translation;
	},
	20
);
add_filter(
	'gettext_with_context',
	static function ( $translation ) {
		return carevna_latin_enabled() ? carevna_to_latin( (string) $translation ) : $translation;
	},
	20
);
add_filter(
	'ngettext',
	static function ( $translation ) {
		return carevna_latin_enabled() ? carevna_to_latin( (string) $translation ) : $translation;
	},
	20
);
add_filter(
	'ngettext_with_context',
	static function ( $translation ) {
		return carevna_latin_enabled() ? carevna_to_latin( (string) $translation ) : $translation;
	},
	20
);

// Nazivi država i okruga u WooCommerce-u (npr. "Србија - Срем").
add_filter(
	'woocommerce_countries',
	static function ( $countries ) {
		return array_map( 'carevna_to_latin', (array) $countries );
	}
);
add_filter(
	'woocommerce_states',
	static function ( $states ) {
		foreach ( (array) $states as $cc => $list ) {
			if ( is_array( $list ) ) {
				$states[ $cc ] = array_map( 'carevna_to_latin', $list );
			}
		}
		return $states;
	}
);
