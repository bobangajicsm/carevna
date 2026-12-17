<?php
/**
 * Delovi šablona koji se ponavljaju.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Logo "Царевна" (finalni rukopisni logo, SVG iz assets/img/logo.svg).
 * Boja se zadaje u CSS-u (currentColor): akcent u headeru, svetla u footeru.
 *
 * @param string $context header|mobile|footer.
 */
function carevna_logo( string $context = 'header' ): void {
	$svg = sprintf(
		'<svg class="logo__svg" viewBox="0 0 1051 360" aria-hidden="true" focusable="false"><use href="%s#logo"></use></svg><span class="screen-reader-text" lang="sr-Cyrl">Царевна</span>',
		esc_url( CAREVNA_URI . '/assets/img/logo.svg?v=' . carevna_asset_version( 'assets/img/logo.svg' ) )
	);
	if ( 'footer' === $context ) {
		echo '<span class="logo logo--footer">' . $svg . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
		return;
	}
	printf(
		'<a class="logo logo--%1$s" href="%2$s" aria-label="Carevna, početna" rel="home">%3$s</a>',
		esc_attr( $context ),
		esc_url( home_url( '/' ) ),
		$svg // phpcs:ignore WordPress.Security.EscapeOutput
	);
}

/**
 * Samo SVG logotipa (bez linka), za kutijicu i sertifikat u sekciji "Kako stiže".
 */
function carevna_logo_svg(): void {
	printf(
		'<svg class="logo__svg" viewBox="0 0 1051 360" aria-hidden="true" focusable="false"><use href="%s#logo"></use></svg>',
		esc_url( CAREVNA_URI . '/assets/img/logo.svg?v=' . carevna_asset_version( 'assets/img/logo.svg' ) )
	);
}

/**
 * Broj stavki u korpi.
 */
function carevna_cart_count(): int {
	return function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/**
 * URL korpe.
 */
function carevna_cart_url(): string {
	return function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/korpa/' );
}

/**
 * URL strane po slug-u.
 */
function carevna_page_url( string $slug ): string {
	$page = get_page_by_path( $slug );
	return $page ? get_permalink( $page ) : home_url( '/' . $slug . '/' );
}

/**
 * Meni sa rezervom ako lokacija nije podešena.
 *
 * @param string $location Lokacija menija.
 * @param string $class    CSS klasa liste.
 */
function carevna_menu( string $location, string $class ): void {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'menu_class'     => $class,
				'depth'          => 1,
				'fallback_cb'    => false,
			)
		);
		return;
	}
	// Rezerva: kategorije proizvoda.
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'orderby'    => 'meta_value_num',
			'meta_key'   => 'order', // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	echo '<ul class="' . esc_attr( $class ) . '">';
	if ( ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			printf( '<li class="menu-item"><a href="%s">%s</a></li>', esc_url( get_term_link( $term ) ), esc_html( $term->name ) );
		}
	}
	echo '</ul>';
}

/**
 * Putanja (breadcrumb).
 */
function carevna_breadcrumb(): void {
	$items = carevna_breadcrumb_items();

	echo '<nav class="breadcrumb container" aria-label="Putanja"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $i => $item ) {
		if ( $i === $last ) {
			printf( '<li aria-current="page">%s</li>', esc_html( $item[0] ) );
		} else {
			printf( '<li><a href="%s">%s</a></li><li class="breadcrumb__sep" aria-hidden="true">›</li>', esc_url( $item[1] ), esc_html( $item[0] ) );
		}
	}
	echo '</ol></nav>';
}

/**
 * Stavke putanje: [naziv, link] (poslednja bez linka). Koristi se i za BreadcrumbList schema.
 */
function carevna_breadcrumb_items(): array {
	$items = array( array( 'Početna', home_url( '/' ) ) );

	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$term      = get_queried_object();
		$ancestors = array_reverse( get_ancestors( $term->term_id, 'product_cat' ) );
		foreach ( $ancestors as $ancestor_id ) {
			$ancestor = get_term( $ancestor_id, 'product_cat' );
			$items[]  = array( $ancestor->name, get_term_link( $ancestor ) );
		}
		$items[] = array( $term->name, '' );
	} elseif ( function_exists( 'is_product' ) && is_product() ) {
		// Glavna kategorija sa roditeljem, npr. Minđuše › Viseće minđuše (ne Pokloni ni Srebrne minđuše).
		$product = wc_get_product( get_the_ID() );
		$term    = $product && function_exists( 'carevna_primary_category' ) ? carevna_primary_category( $product ) : null;
		if ( $term ) {
			foreach ( array_reverse( get_ancestors( $term->term_id, 'product_cat' ) ) as $ancestor_id ) {
				$ancestor = get_term( $ancestor_id, 'product_cat' );
				if ( $ancestor && ! is_wp_error( $ancestor ) ) {
					$items[] = array( $ancestor->name, get_term_link( $ancestor ) );
				}
			}
			$items[] = array( $term->name, get_term_link( $term ) );
		}
		$items[] = array( get_the_title(), '' );
	} elseif ( is_search() ) {
		$items[] = array( 'Pretraga', '' );
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$items[] = array( carevna_shop_title(), '' );
	} elseif ( is_home() ) {
		$items[] = array( 'Blog', '' );
	} elseif ( is_category() || is_tag() ) {
		$items[] = array( 'Blog', carevna_blog_url() );
		$items[] = array( single_term_title( '', false ), '' );
	} elseif ( is_singular( 'post' ) ) {
		$items[] = array( 'Blog', carevna_blog_url() );
		$items[] = array( get_the_title(), '' );
	} elseif ( is_singular() ) {
		$items[] = array( get_the_title(), '' );
	}
	return $items;
}

/**
 * Traka "Zašto kod nas" (4 straha kupca).
 */
function carevna_trust_strip(): void {
	$items = array(
		array( 'cash', 'Plaćanje pouzećem' ),
		array( 'truck', 'Dostava gratis od 4.000 din' ),
		array( 'return', 'Povrat 14 dana' ),
		array( 'gift', 'Poklon kutijica gratis' ),
	);
	echo '<section class="trust" aria-label="Zašto kod nas"><div class="container trust__inner">';
	foreach ( $items as $item ) {
		printf( '<div class="trust__item">%s<span>%s</span></div>', carevna_icon( $item[0], 22, array( 'stroke' => 'var(--c-accent)' ) ), esc_html( $item[1] ) ); // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</div></section>';
}

/**
 * Naslov prodavnice (sve kategorije / Novo).
 */
/**
 * Izabrani materijali iz filtera, sortirani ("hirurski-celik,mesing").
 */
function carevna_shop_material(): string {
	$raw = isset( $_GET['filter_materijal'] ) ? (string) wp_unslash( $_GET['filter_materijal'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$all = array_filter( array_map( 'sanitize_title', explode( ',', $raw ) ) );
	$order = array( 'hirurski-celik', 'mesing', 'srebro-925', 'zlato' );
	usort( $all, static fn( $a, $b ) => (int) array_search( $a, $order, true ) - (int) array_search( $b, $order, true ) );
	return implode( ',', array_unique( $all ) );
}

/**
 * Uvodni tekst prodavnice za izabrani materijal (ili opšti).
 */
function carevna_shop_intro(): string {
	$intros = array(
		'hirurski-celik,mesing' => 'Modni nakit od hirurškog čelika i mesinga sa pozlatom, iz kolekcija za svaki dan i za poklon. Kod svakog komada piše od čega je napravljen. Stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.',
		'hirurski-celik'        => 'Nakit od hirurškog čelika za svaki dan i za poklon. Stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.',
		'mesing'                => 'Nakit od mesinga sa pozlatom, za svaki dan i za poklon. Stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.',
	);
	$mat = carevna_shop_material();
	return '<p>' . ( $intros[ $mat ] ?? 'Nakit od hirurškog čelika, srebra i zlata, za svaki dan i za poklon. Stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.' ) . '</p>';
}

function carevna_shop_title(): string {
	// phpcs:disable WordPress.Security.NonceVerification
	if ( ! empty( $_GET['akcija'] ) ) {
		return 'Akcija';
	}
	$titles = array(
		'srebro-925'            => 'Srebrni nakit',
		'zlato'                 => 'Zlatni nakit',
		'hirurski-celik'        => 'Nakit od hirurškog čelika',
		'mesing'                => 'Nakit od mesinga',
		'hirurski-celik,mesing' => 'Modni nakit',
	);
	$mat = carevna_shop_material();
	if ( isset( $titles[ $mat ] ) ) {
		return $titles[ $mat ];
	}
	if ( isset( $_GET['orderby'] ) && 'date' === $_GET['orderby'] ) {
		return 'Novo';
	}
	// phpcs:enable
	return 'Sav nakit';
}

/*
 * Na strani proizvoda podvuci njegovu kategoriju u glavnom meniju.
 */
add_filter(
	'nav_menu_css_class',
	static function ( $classes, $item ) {
		if ( function_exists( 'is_product' ) && is_product() && 'product_cat' === $item->object ) {
			$product = wc_get_product( get_queried_object_id() );
			$cat     = $product ? carevna_primary_category( $product ) : null;
			if ( $cat && (int) $item->object_id === $cat->term_id ) {
				$classes[] = 'current-menu-item';
			}
		}
		return $classes;
	},
	10,
	2
);
