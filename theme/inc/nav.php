<?php
/**
 * Interno linkovanje SEO strana: podmeniji u glavnom meniju i dugmići ka srodnim stranama.
 *
 * Porodica = glavna kategorija i njene SEO podstrane. Podstrana bez proizvoda se ne prikazuje.
 *
 * @package Carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Glavna kategorija => podstrane (slugovi), redom kako se prikazuju.
 */
function carevna_nav_families(): array {
	return array(
		'mindjuse'      => array( 'visece-mindjuse', 'alke', 'decije-mindjuse', 'srebrne-mindjuse', 'zlatne-mindjuse', 'pirsing' ),
		'ogrlice'       => array( 'srebrni-lancici', 'privesci', 'setovi' ),
		'modni-nakit'   => array( 'nakit-od-hirurskog-celika' ),
		'srebrni-nakit' => array( 'srebrne-mindjuse', 'srebrni-lancici' ),
		'zlatni-nakit'  => array( 'zlatne-mindjuse', 'zlatnici' ),
		'pokloni'       => array( 'poklon-za-devojku', 'poklon-za-mamu' ),
	);
}

/**
 * Podstrane jedne glavne kategorije koje imaju proizvode.
 *
 * @param string $slug Glavna kategorija.
 * @return WP_Term[]
 */
function carevna_nav_children( string $slug ): array {
	static $cache = array();
	if ( ! isset( $cache[ $slug ] ) ) {
		$cache[ $slug ] = array();
		foreach ( carevna_nav_families()[ $slug ] ?? array() as $child ) {
			$term = get_term_by( 'slug', $child, 'product_cat' );
			if ( $term && ! is_wp_error( $term ) && (int) $term->count > 0 ) {
				$cache[ $slug ][] = $term;
			}
		}
	}
	return $cache[ $slug ];
}

/**
 * Natpis za vezu "sve" u podmeniju.
 *
 * @param WP_Term $term Glavna kategorija.
 */
function carevna_nav_all_label( WP_Term $term ): string {
	$labels = array(
		'srebrni-nakit' => 'Sav srebrni nakit',
		'zlatni-nakit'  => 'Sav zlatni nakit',
		'modni-nakit'   => 'Sav modni nakit',
		'pokloni'       => 'Svi pokloni',
	);
	return $labels[ $term->slug ] ?? 'Sve ' . mb_strtolower( $term->name );
}

/**
 * Porodica u kojoj je kategorija: glavna kategorija i njene podstrane.
 * Podstrana pripada porodici svog roditelja; ako roditelj nema porodicu, prvoj u kojoj se pojavljuje.
 *
 * @param WP_Term $term Kategorija koja se gleda.
 * @return array{root: WP_Term, children: WP_Term[]}|null
 */
function carevna_nav_family_of( WP_Term $term ): ?array {
	$families = carevna_nav_families();
	$root     = null;
	if ( isset( $families[ $term->slug ] ) ) {
		$root = $term;
	} else {
		$parent = $term->parent ? get_term( (int) $term->parent, 'product_cat' ) : null;
		if ( $parent && ! is_wp_error( $parent ) && in_array( $term->slug, $families[ $parent->slug ] ?? array(), true ) ) {
			$root = $parent;
		} else {
			foreach ( $families as $slug => $children ) {
				if ( in_array( $term->slug, $children, true ) ) {
					$root = get_term_by( 'slug', $slug, 'product_cat' );
					break;
				}
			}
		}
	}
	if ( ! $root || is_wp_error( $root ) ) {
		return null;
	}
	$children = carevna_nav_children( $root->slug );
	return $children ? array( 'root' => $root, 'children' => $children ) : null;
}

/**
 * Podstrane koje zamenjuju filter materijala na glavnoj kategoriji (link na stranu umesto ?filter_materijal).
 */
function carevna_nav_material_pages(): array {
	return array(
		'srebrne-mindjuse'          => 'srebro-925',
		'zlatne-mindjuse'           => 'zlato',
		'srebrni-lancici'           => 'srebro-925',
		'nakit-od-hirurskog-celika' => 'hirurski-celik',
	);
}

/* ---------- Podmeni u glavnom meniju ---------- */

add_filter(
	'nav_menu_css_class',
	static function ( $classes, $item, $args, $depth ) {
		if ( 0 === (int) $depth && isset( $args->theme_location ) && 'primary' === $args->theme_location && 'product_cat' === $item->object ) {
			$term = get_term( (int) $item->object_id, 'product_cat' );
			if ( $term && ! is_wp_error( $term ) && carevna_nav_children( $term->slug ) ) {
				$classes[] = 'has-sub';
			}
		}
		return $classes;
	},
	10,
	4
);

add_filter(
	'walker_nav_menu_start_el',
	static function ( $output, $item, $depth, $args ) {
		if ( 0 !== (int) $depth || ! isset( $args->theme_location ) || 'primary' !== $args->theme_location || 'product_cat' !== $item->object ) {
			return $output;
		}
		$term = get_term( (int) $item->object_id, 'product_cat' );
		if ( ! $term || is_wp_error( $term ) ) {
			return $output;
		}
		$children = carevna_nav_children( $term->slug );
		if ( ! $children ) {
			return $output;
		}
		$id    = 'sub-' . (int) $item->ID . ( false !== strpos( (string) $args->menu_class, 'mobile' ) ? '-m' : '-d' );
		$html  = '<button type="button" class="sub-toggle js-sub-toggle" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '">';
		$html .= '<span class="screen-reader-text">Otvori podmeni: ' . esc_html( $item->title ) . '</span></button>';
		$html .= '<ul class="sub-menu" id="' . esc_attr( $id ) . '">';
		$html .= '<li class="sub-menu__all"><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( carevna_nav_all_label( $term ) ) . '</a></li>';
		foreach ( $children as $child ) {
			$current = is_tax( 'product_cat', $child->term_id ) ? ' aria-current="page"' : '';
			$html   .= '<li><a href="' . esc_url( get_term_link( $child ) ) . '"' . $current . '>' . esc_html( $child->name ) . '</a></li>';
		}
		$html .= '</ul>';
		return $output . $html;
	},
	10,
	4
);

/**
 * Veze za kolonu "Popularno" u footeru: strane za glavne ključne reči (natpis = ključna reč).
 *
 * @return array<int, array{0: string, 1: string}> [natpis, link]
 */
function carevna_popular_links(): array {
	$pages = array(
		'visece-mindjuse'           => 'Viseće minđuše',
		'alke'                      => 'Alke minđuše',
		'decije-mindjuse'           => 'Minđuše za bebe',
		'srebrne-mindjuse'          => 'Srebrne minđuše',
		'srebrni-lancici'           => 'Srebrni lančići',
		'nakit-od-hirurskog-celika' => 'Nakit od hirurškog čelika',
		'za-njega'                  => 'Muški nakit',
		'poklon-za-devojku'         => 'Poklon za devojku',
		'poklon-za-mamu'            => 'Poklon za mamu',
	);
	$links = array();
	foreach ( $pages as $slug => $label ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $term && ! is_wp_error( $term ) && (int) $term->count > 0 ) {
			$links[] = array( $label, get_term_link( $term ) );
		}
	}
	return $links;
}
