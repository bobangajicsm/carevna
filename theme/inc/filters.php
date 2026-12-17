<?php
/**
 * Filteri u kategoriji: materijal, vrsta, cena, dužina lanca / veličina, sortiranje.
 * Koristi ugrađeno WooCommerce filtriranje (?filter_vrsta=..., ?min_price=..., ?orderby=...).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Atributi po kojima se filtrira, redom kako stoje u panelu.
 */
function carevna_filter_attributes(): array {
	return array(
		'materijal' => 'Materijal',
		'vrsta'    => 'Vrsta',
		'duzina'   => 'Dužina lanca',
		'velicina' => 'Veličina',
	);
}

/**
 * Cenovni rasponi za brze izbore (mobilni panel).
 */
function carevna_price_ranges(): array {
	return array(
		'0-4000'    => 'Do 4.000 din',
		'4000-6000' => '4.000–6.000 din',
		'6000-'     => 'Preko 6.000 din',
	);
}

/*
 * Forma šalje filter_vrsta[]=a&filter_vrsta[]=b i price_range=0-4000.
 * Woo očekuje filter_vrsta=a,b i min_price/max_price, pa to sređujemo pre nego što ga pročita.
 */
add_action(
	'init',
	static function () {
		// phpcs:disable WordPress.Security.NonceVerification -- javni GET filteri.
		foreach ( array_keys( carevna_filter_attributes() ) as $attr ) {
			$key = 'filter_' . $attr;
			if ( isset( $_GET[ $key ] ) && is_array( $_GET[ $key ] ) ) {
				$values        = array_filter( array_map( 'sanitize_title', wp_unslash( $_GET[ $key ] ) ) );
				$_GET[ $key ]  = implode( ',', $values );
				if ( '' === $_GET[ $key ] ) {
					unset( $_GET[ $key ] );
				}
			}
			if ( ! empty( $_GET[ $key ] ) ) {
				$_GET[ 'query_type_' . $attr ] = 'or';
			}
		}
		if ( ! empty( $_GET['price_range'] ) ) {
			$range = sanitize_text_field( wp_unslash( $_GET['price_range'] ) );
			if ( preg_match( '/^(\d*)-(\d*)$/', $range, $m ) ) {
				$_GET['min_price'] = $m[1];
				$_GET['max_price'] = $m[2];
			}
		}
		foreach ( array( 'min_price', 'max_price' ) as $key ) {
			if ( isset( $_GET[ $key ] ) ) {
				$clean = preg_replace( '/\D/', '', (string) wp_unslash( $_GET[ $key ] ) );
				if ( '' === $clean ) {
					unset( $_GET[ $key ] );
				} else {
					$_GET[ $key ] = $clean;
				}
			}
		}
		// phpcs:enable
	},
	1
);

/**
 * ID-jevi proizvoda u trenutnoj kategoriji (bez filtera), za listu dostupnih vrednosti.
 */
function carevna_context_product_ids(): array {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$args = array(
		'status' => 'publish',
		'limit'  => -1,
		'return' => 'ids',
	);
	if ( is_product_category() ) {
		$args['category'] = array( get_queried_object()->slug );
	}
	$ids = wc_get_products( $args );
	return $ids;
}

/**
 * Grupe filtera sa vrednostima koje postoje u ovoj kategoriji.
 */
function carevna_filter_groups(): array {
	$ids = carevna_context_product_ids();
	if ( ! $ids ) {
		return array();
	}
	$chosen = WC_Query::get_layered_nav_chosen_attributes();
	$groups = array();
	foreach ( carevna_filter_attributes() as $attr => $label ) {
		$taxonomy = wc_attribute_taxonomy_name( $attr );
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$terms = wp_get_object_terms( $ids, $taxonomy, array( 'orderby' => 'term_order' ) );
		if ( is_wp_error( $terms ) || ! $terms ) {
			continue;
		}
		usort( $terms, static fn( $a, $b ) => (int) get_term_meta( $a->term_id, 'order', true ) <=> (int) get_term_meta( $b->term_id, 'order', true ) );
		$selected          = $chosen[ $taxonomy ]['terms'] ?? array();
		$groups[ $attr ] = array(
			'label'    => $label,
			'terms'    => $terms,
			'selected' => $selected,
		);
	}
	return $groups;
}

/**
 * Da li u ovoj kategoriji ima proizvoda na akciji.
 */
function carevna_context_has_sale(): bool {
	return (bool) array_intersect( carevna_context_product_ids(), wc_get_product_ids_on_sale() );
}

/**
 * Broj aktivnih filtera (za oznaku na dugmetu).
 */
function carevna_active_filter_count(): int {
	$count = 0;
	foreach ( WC_Query::get_layered_nav_chosen_attributes() as $data ) {
		$count += count( $data['terms'] );
	}
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( ! empty( $_GET['min_price'] ) || ! empty( $_GET['max_price'] ) ) {
		++$count;
	}
	if ( '' !== carevna_filter_za() ) {
		++$count;
	}
	if ( '' !== carevna_filter_tip() ) {
		++$count;
	}
	return $count;
}

/**
 * Osnovni URL trenutne liste (kategorija ili prodavnica), bez filtera.
 */
function carevna_listing_base_url(): string {
	if ( is_product_category() ) {
		return get_term_link( get_queried_object() );
	}
	return get_permalink( wc_get_page_id( 'shop' ) );
}

/**
 * Brzi filteri (čipovi) iznad grida.
 */
function carevna_quick_chips(): array {
	// phpcs:disable WordPress.Security.NonceVerification
	$base     = carevna_listing_base_url();
	$orderby  = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
	$keep     = $orderby ? array( 'orderby' => $orderby ) : array();
	$vrsta    = isset( $_GET['filter_vrsta'] ) ? (string) wp_unslash( $_GET['filter_vrsta'] ) : '';
	$max      = isset( $_GET['max_price'] ) ? (string) wp_unslash( $_GET['max_price'] ) : '';
	$min      = isset( $_GET['min_price'] ) ? (string) wp_unslash( $_GET['min_price'] ) : '';
	$has_attr = (bool) WC_Query::get_layered_nav_chosen_attributes();
	// phpcs:enable

	$mat       = isset( $_GET['filter_materijal'] ) ? (string) wp_unslash( $_GET['filter_materijal'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$sale      = ! empty( $_GET['akcija'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$tip       = carevna_filter_tip();
	$all_label = is_product_category() ? ( function_exists( 'carevna_nav_all_label' ) ? carevna_nav_all_label( get_queried_object() ) : 'Sve ' . mb_strtolower( get_queried_object()->name ) ) : 'Sve';
	$chips     = array(
		array(
			'label'  => $all_label,
			'url'    => add_query_arg( $keep, $base ),
			'active' => ! $has_attr && '' === $max && '' === $min && ! $sale && '' === carevna_filter_za() && '' === $tip,
		),
	);
	// Srodne strane (npr. Viseće, Alke, Srebrne minđuše) kao pravi linkovi, ne filteri: interno linkovanje za SEO.
	$replaced = array();
	$family   = is_product_category() && function_exists( 'carevna_nav_family_of' ) ? carevna_nav_family_of( get_queried_object() ) : null;
	if ( $family ) {
		$current = get_queried_object();
		$is_root = (int) $family['root']->term_id === (int) $current->term_id;
		if ( ! $is_root ) {
			$chips = array(
				array(
					'label'  => carevna_nav_all_label( $family['root'] ),
					'url'    => get_term_link( $family['root'] ),
					'active' => false,
				),
			);
		}
		foreach ( $family['children'] as $child ) {
			$is_current = (int) $child->term_id === (int) $current->term_id;
			$chips[]    = array(
				'label'  => $child->name,
				'url'    => $is_current ? add_query_arg( $keep, $base ) : get_term_link( $child ),
				'active' => $is_current && ! $has_attr && '' === $max && '' === $min && ! $sale && '' === carevna_filter_za() && '' === $tip,
			);
			if ( $is_root && isset( carevna_nav_material_pages()[ $child->slug ] ) ) {
				$replaced[] = carevna_nav_material_pages()[ $child->slug ];
			}
		}
	}
	// Vrsta nakita (Minđuše, Narukvice, Ogrlice...) u kategorijama po materijalu, npr. Modni nakit.
	foreach ( carevna_listing_types( $family ) as $slug => $label ) {
		$chips[] = array(
			'label'  => $label,
			'url'    => add_query_arg( array_merge( $keep, array( 'tip' => $slug ) ), $base ),
			'active' => $tip === $slug,
		);
	}
	$groups = carevna_filter_groups();
	if ( isset( $groups['vrsta'] ) ) {
		foreach ( $groups['vrsta']['terms'] as $term ) {
			$chips[] = array(
				'label'  => $term->name,
				'url'    => add_query_arg( array_merge( $keep, array( 'filter_vrsta' => $term->slug ) ), $base ),
				'active' => $vrsta === $term->slug && '' === $max,
			);
		}
	}
	// Materijali: čelik, mesing, srebro, zlato (samo ako ih ima u ovoj kategoriji).
	if ( isset( $groups['materijal'] ) ) {
		$present = wp_list_pluck( $groups['materijal']['terms'], 'name', 'slug' );
		foreach ( array( 'hirurski-celik', 'mesing', 'srebro-925', 'zlato' ) as $slug ) {
			if ( isset( $present[ $slug ] ) && count( $present ) > 1 && ! in_array( $slug, $replaced, true ) ) {
				$chips[] = array(
					'label'  => $present[ $slug ],
					'url'    => add_query_arg( array_merge( $keep, array( 'filter_materijal' => $slug ) ), $base ),
					'active' => $mat === $slug,
				);
			}
		}
	}
	if ( carevna_context_has_men() ) {
		$za = carevna_filter_za();
		foreach ( array( 'nju' => 'Za nju', 'njega' => 'Za njega' ) as $value => $label ) {
			$chips[] = array(
				'label'  => $label,
				'url'    => add_query_arg( array_merge( $keep, array( 'za' => $value ) ), $base ),
				'active' => $za === $value,
			);
		}
	}
	if ( carevna_context_has_sale() ) {
		$chips[] = array(
			'label'  => 'Na akciji',
			'url'    => add_query_arg( array_merge( $keep, array( 'akcija' => 1 ) ), $base ),
			'active' => $sale,
		);
	}
	return $chips;
}


/* ---------- Vrsta nakita u kategorijama po materijalu (?tip=ogrlice) ---------- */

/**
 * Kategorije koje su vrsta nakita, redom kako idu u čipovima.
 */
function carevna_type_slugs(): array {
	return array(
		'mindjuse'  => 'Minđuše',
		'narukvice' => 'Narukvice',
		'ogrlice'   => 'Ogrlice',
		'prstenje'  => 'Prstenje',
		'privesci'  => 'Privesci',
		'setovi'    => 'Setovi',
		'pirsing'   => 'Pirsing',
	);
}

/**
 * Izabrana vrsta (?tip=), prazno ako nije.
 */
function carevna_filter_tip(): string {
	// phpcs:ignore WordPress.Security.NonceVerification
	$tip = isset( $_GET['tip'] ) ? sanitize_key( wp_unslash( $_GET['tip'] ) ) : '';
	return isset( carevna_type_slugs()[ $tip ] ) ? $tip : '';
}

/**
 * Trenutna kategorija nije vrsta nakita (npr. Modni nakit, Srebrni nakit, Pokloni), pa ima smisla birati vrstu.
 */
function carevna_listing_is_mixed(): bool {
	// Svi proizvodi (prodavnica) imaju sve vrste, pa i tu može da se bira vrsta nakita.
	if ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
		return true;
	}
	if ( ! is_product_category() ) {
		return false;
	}
	$term  = get_queried_object();
	$types = carevna_type_slugs();
	if ( isset( $types[ $term->slug ] ) ) {
		return false;
	}
	foreach ( get_ancestors( $term->term_id, 'product_cat' ) as $id ) {
		$parent = get_term( $id, 'product_cat' );
		if ( $parent && ! is_wp_error( $parent ) && isset( $types[ $parent->slug ] ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Vrste koje postoje u ovoj kategoriji (bar dve), bez onih koje već imaju svoju stranu u čipovima
 * (npr. u Srebrnom nakitu Srebrne minđuše i Srebrni lančići).
 *
 * @param array|null $family Porodica iz carevna_nav_family_of().
 */
function carevna_listing_types( $family = null ): array {
	if ( ! carevna_listing_is_mixed() ) {
		return array();
	}
	$covered = array();
	$pages   = array(
		'srebrne-mindjuse' => 'mindjuse',
		'srebrni-lancici'  => 'ogrlice',
		'zlatne-mindjuse'  => 'mindjuse',
		'visece-mindjuse'  => 'mindjuse',
	);
	foreach ( (array) ( $family['children'] ?? array() ) as $child ) {
		if ( isset( $pages[ $child->slug ] ) ) {
			$covered[] = $pages[ $child->slug ];
		}
	}
	$ids   = carevna_context_product_ids();
	$found = array();
	foreach ( carevna_type_slugs() as $slug => $label ) {
		if ( in_array( $slug, $covered, true ) ) {
			continue;
		}
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		$kids = get_term_children( $term->term_id, 'product_cat' );
		$in   = array_map( 'intval', (array) get_objects_in_term( array_merge( array( $term->term_id ), is_array( $kids ) ? $kids : array() ), 'product_cat' ) );
		if ( array_intersect( $ids, $in ) ) {
			$found[ $slug ] = $label;
		}
	}
	return count( $found ) >= 2 ? $found : array();
}

// ?tip=ogrlice: samo ta vrsta u trenutnoj kategoriji.
add_action(
	'woocommerce_product_query',
	static function ( $query ) {
		$tip = carevna_filter_tip();
		if ( '' === $tip || ! carevna_listing_is_mixed() ) {
			return;
		}
		$tax   = (array) $query->get( 'tax_query' );
		$tax[] = array(
			'taxonomy'         => 'product_cat',
			'field'            => 'slug',
			'terms'            => array( $tip ),
			'include_children' => true,
			'operator'         => 'IN',
		);
		$query->set( 'tax_query', $tax );
	}
);

/* ---------- Za nju / Za njega ---------- */

/**
 * Izabrano "za koga" (?za=nju | ?za=njega), prazno ako nije.
 */
function carevna_filter_za(): string {
	// phpcs:ignore WordPress.Security.NonceVerification
	$za = isset( $_GET['za'] ) ? sanitize_key( wp_unslash( $_GET['za'] ) ) : '';
	return in_array( $za, array( 'nju', 'njega' ), true ) ? $za : '';
}

/**
 * Lista nije kategorija "Za njega" (tamo filter i redosled nemaju smisla).
 */
function carevna_listing_not_men(): bool {
	return ! ( is_product_category() && 'za-njega' === get_queried_object()->slug );
}

/**
 * Da li u ovoj listi ima muškog nakita.
 */
function carevna_context_has_men(): bool {
	$term = get_term_by( 'slug', 'za-njega', 'product_cat' );
	if ( ! $term || ! carevna_listing_not_men() ) {
		return false;
	}
	return (bool) array_intersect( carevna_context_product_ids(), array_map( 'intval', (array) get_objects_in_term( $term->term_id, 'product_cat' ) ) );
}

// ?za=njega samo muški nakit, ?za=nju bez muškog.
add_action(
	'woocommerce_product_query',
	static function ( $query ) {
		$za = carevna_filter_za();
		if ( '' === $za || ! carevna_listing_not_men() ) {
			return;
		}
		$tax   = (array) $query->get( 'tax_query' );
		$tax[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => array( 'za-njega' ),
			'operator' => 'njega' === $za ? 'IN' : 'NOT IN',
		);
		$query->set( 'tax_query', $tax );
		$query->set( 'carevna_za', $za );
	}
);

// U ženskim listama muški nakit ide na kraj (ostaje u Narukvicama, ali bez prioriteta).
add_filter(
	'posts_clauses',
	static function ( $clauses, $query ) {
		global $wpdb;
		if ( is_admin() || ! $query->is_main_query() || $query->is_search() || $query->get( 'carevna_za' ) ) {
			return $clauses;
		}
		if ( ! ( $query->is_post_type_archive( 'product' ) || $query->is_tax( 'product_cat' ) ) ) {
			return $clauses;
		}
		// „Najpopularnije“: naša prodaja, pa Lineina prodaja (_carevna_pop), da top selleri budu na vrhu.
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : apply_filters( 'woocommerce_default_catalog_orderby', get_option( 'woocommerce_default_catalog_orderby', 'popularity' ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'popularity' === $orderby ) {
			$clauses['join']   .= " LEFT JOIN {$wpdb->postmeta} cpop ON ( cpop.post_id = {$wpdb->posts}.ID AND cpop.meta_key = '_carevna_pop' )";
			$clauses['orderby'] = 'CAST( COALESCE( cpop.meta_value, 0 ) AS UNSIGNED ) DESC' . ( trim( (string) $clauses['orderby'] ) ? ', ' . $clauses['orderby'] : '' );
		}
		if ( $query->is_tax( 'product_cat', 'za-njega' ) ) {
			return $clauses;
		}
		$term = get_term_by( 'slug', 'za-njega', 'product_cat' );
		if ( ! $term ) {
			return $clauses;
		}
		$men = $wpdb->prepare( "(SELECT COUNT(*) FROM {$wpdb->term_relationships} cz WHERE cz.object_id = {$wpdb->posts}.ID AND cz.term_taxonomy_id = %d) ASC", (int) $term->term_taxonomy_id );
		$clauses['orderby'] = $men . ( trim( (string) $clauses['orderby'] ) ? ', ' . $clauses['orderby'] : '' );
		return $clauses;
	},
	99,
	2
);
