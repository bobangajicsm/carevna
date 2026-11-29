<?php
/**
 * SVG ikonice iz dizajna (linijske, 1.5 px).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Vraća SVG ikonicu.
 *
 * @param string $name Naziv ikonice.
 * @param int    $size Veličina u px.
 * @param array  $attr Dodatni atributi (npr. stroke boja).
 */
function carevna_icon( string $name, int $size = 18, array $attr = array() ): string {
	$paths = array(
		'search'   => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
		'chat'     => '<path d="M5 5h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-7l-4 3v-3H5a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2z"/>',
		'heart'    => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
		'bag'      => '<path d="M5 8h14l-1.2 12H6.2z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>',
		'menu'     => '<path d="M4 7h16M4 12h16M4 17h10"/>',
		'close'    => '<path d="M6 6l12 12M18 6L6 18"/>',
		'down'     => '<path d="M6 9l6 6 6-6"/>',
		'right'    => '<path d="M9 6l6 6-6 6"/>',
		'left'     => '<path d="M15 6l-6 6 6 6"/>',
		'filter'   => '<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
		'cash'     => '<rect x="3" y="6.5" width="18" height="11" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6.5 9.5v5M17.5 9.5v5"/>',
		'medal'    => '<circle cx="12" cy="9.5" r="6"/><path d="M8.6 14.5L7 21l5-2.6 5 2.6-1.6-6.5"/>',
		'return'   => '<path d="M4 9h11a5 5 0 0 1 0 10h-4"/><path d="M8 5L4 9l4 4"/>',
		'gift'     => '<rect x="4" y="9" width="16" height="11" rx="1.5"/><path d="M3 9h18M12 9v11"/><path d="M12 9c-1.5-3-5-4-5.5-1.8C6 9 12 9 12 9zM12 9c1.5-3 5-4 5.5-1.8C18 9 12 9 12 9z"/>',
		'truck'    => '<path d="M3 6h11v10H3zM14 9h4l3 3v4h-7z"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>',
		'plus'     => '<path d="M12 5v14M5 12h14"/>',
		'minus'    => '<path d="M5 12h14"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	$stroke = $attr['stroke'] ?? 'currentColor';
	$width  = $attr['stroke-width'] ?? ( in_array( $name, array( 'close', 'down', 'right', 'left' ), true ) ? '1.6' : '1.5' );
	return sprintf(
		'<svg class="icon icon-%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="%3$s" stroke-width="%4$s" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%5$s</svg>',
		esc_attr( $name ),
		$size,
		esc_attr( $stroke ),
		esc_attr( $width ),
		$paths[ $name ]
	);
}

/**
 * Znak iz logotipa (krunica iz dizajna sajta).
 *
 * @param int $width Širina u px.
 */
function carevna_logo_mark( int $width = 26 ): string {
	$height = (int) round( $width * 26 / 32 );
	return sprintf(
		'<svg class="logo__mark" width="%1$d" height="%2$d" viewBox="0 0 32 26" fill="none" aria-hidden="true" focusable="false"><path d="M4 19 L5.5 8 L11 13.5 L16 4.5 L21 13.5 L26.5 8 L28 19 Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M4 23 H28" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><circle cx="16" cy="2.6" r="1.6" fill="currentColor"/></svg>',
		$width,
		$height
	);
}
