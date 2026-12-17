<?php
/**
 * SEO bez dodatnog plugina: naslovi, opisi, Open Graph (Instagram/Facebook deljenje),
 * kanonski URL-ovi, robots za filtere i pretragu, schema (prodavnica, putanja) i mapa sajta.
 * Opis se uzima iz teksta koji već postoji: kratak opis proizvoda, opis kategorije, izvod objave/strane.
 *
 * Od dec 2026 je uključen Rank Math (ocena i ključne reči po proizvodu i kategoriji, kao na opremazaauto):
 * tada naslov, opis, kanonski URL i Open Graph piše Rank Math (naše vrednosti su mu rezerva),
 * robots pravila ostaju naša, a schema i mapa sajta ostaju iz teme (moduli Schema i Sitemap su u RM-u isključeni).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Da li Rank Math piše meta tagove.
 */
function carevna_rank_math(): bool {
	return defined( 'RANK_MATH_VERSION' );
}

/**
 * Opis sajta za početnu (i kad nema ničeg boljeg).
 */
function carevna_seo_site_description(): string {
	return 'Nakit za svaki dan i za poklon: ogrlice, minđuše, narukvice i prstenje od hirurškog čelika, srebra i zlata. Plaćanje pouzećem, dostava širom Srbije.';
}

/**
 * Tekst skraćen na ~155 znakova, na celoj reči.
 *
 * @param string $text Tekst (može HTML).
 * @param int    $max  Najviše znakova.
 */
function carevna_seo_trim( string $text, int $max = 155 ): string {
	$text = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $text ) ) ) );
	if ( mb_strlen( $text ) <= $max ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, $max );
	$pos = mb_strrpos( $cut, ' ' );
	return rtrim( false !== $pos ? mb_substr( $cut, 0, $pos ) : $cut, ' ,.;:' ) . '…';
}

/**
 * Da li je trenutni URL filtrirana/sortirana lista (ne treba u Google).
 */
function carevna_seo_is_filtered(): bool {
	foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( in_array( $key, array( 'orderby', 'min_price', 'max_price', 'price_range', 'prijava', 'poslato', 'tip', 'za', 'akcija' ), true ) || 0 === strpos( (string) $key, 'filter_' ) || 0 === strpos( (string) $key, 'query_type_' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Podaci za trenutnu stranu: [opis, slika (ID ili URL), tip, kanonski URL].
 */
function carevna_seo_context(): array {
	$desc  = '';
	$image = 0;
	$type  = 'website';
	$url   = '';

	if ( is_front_page() ) {
		$desc  = carevna_seo_site_description();
		$image = function_exists( 'carevna_home_image_id' ) ? carevna_home_image_id( 'hero' ) : 0;
		$url   = home_url( '/' );
	} elseif ( function_exists( 'is_product' ) && is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( $product ) {
			$desc = $product->get_short_description() ? $product->get_short_description() : $product->get_description();
			// Opis za Google: kratak tekst, pa cena i ono što kupca zanima pre klika.
			$price = (float) $product->get_price();
			$tail  = ( $price > 0 ? ' Cena ' . number_format( $price, 0, ',', '.' ) . ' din.' : '' ) . ' Plaćanje pouzećem, poklon kutijica gratis.';
			$desc  = carevna_seo_trim( (string) $desc, 155 - mb_strlen( $tail ) ) . $tail;
			$image = (int) $product->get_image_id();
			$type  = 'product';
			$url   = get_permalink( $product->get_id() );
		}
	} elseif ( function_exists( 'is_product_category' ) && ( is_product_category() || is_product_tag() ) ) {
		$term  = get_queried_object();
		$desc  = (string) get_term_meta( $term->term_id, 'carevna_meta', true ) ?: $term->description;
		$image = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$url   = get_term_link( $term );
	} elseif ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
		$desc = 'Sav nakit na jednom mestu: ogrlice, minđuše, narukvice i prstenje od hirurškog čelika, srebra i zlata. Plaćanje pouzećem, dostava gratis od 4.000 din.';
		$url  = get_permalink( wc_get_page_id( 'shop' ) );
	} elseif ( is_home() ) {
		$desc = 'Kako da čuvaš nakit, koju dužinu ogrlice da izabereš i šta da pokloniš. Saveti o nakitu, kratko i jasno.';
		$url  = carevna_blog_url();
	} elseif ( is_category() || is_tag() ) {
		$term = get_queried_object();
		$desc = $term->description;
		$url  = get_term_link( $term );
	} elseif ( is_singular() ) {
		$post  = get_queried_object();
		$desc  = has_excerpt( $post ) ? get_the_excerpt( $post ) : $post->post_content;
		$image = (int) get_post_thumbnail_id( $post );
		$type  = is_singular( 'post' ) ? 'article' : 'website';
		$url   = get_permalink( $post );
	}

	$desc = carevna_seo_trim( (string) $desc );
	if ( '' === $desc ) {
		$desc = carevna_seo_site_description();
	}
	if ( ! $image && function_exists( 'carevna_home_image_id' ) ) {
		$image = carevna_home_image_id( 'brand' );
	}
	return array( $desc, $image, $type, is_wp_error( $url ) ? '' : (string) $url );
}

// Naslov kartice: kategorija po svom H1 ("Ogrlice"), prodavnica i pretraga na srpskom.
add_filter(
	'document_title_parts',
	static function ( $parts ) {
		if ( is_front_page() ) {
			$parts = array(
				'title' => 'Ženski nakit online: minđuše, ogrlice i narukvice',
				'site'  => get_bloginfo( 'name' ),
			);
		} elseif ( function_exists( 'is_product_category' ) && is_product_category() ) {
			$seo = (string) get_term_meta( get_queried_object_id(), 'carevna_seo_title', true );
			$h1  = (string) get_term_meta( get_queried_object_id(), 'carevna_h1', true );
			if ( '' !== $seo ) {
				$parts['title'] = $seo;
			} elseif ( '' !== $h1 ) {
				$parts['title'] = $h1;
			}
		} elseif ( function_exists( 'is_shop' ) && is_shop() && ! is_search() ) {
			$parts['title'] = 'Novo' === carevna_shop_title() ? 'Novo u ponudi' : carevna_shop_title();
		} elseif ( is_search() ) {
			$parts['title'] = 'Pretraga: ' . get_search_query( false );
		} elseif ( is_home() ) {
			$parts['title'] = 'Blog o nakitu';
		} elseif ( is_404() ) {
			$parts['title'] = 'Stranica ne postoji';
		}
		if ( isset( $parts['page'] ) ) {
			$parts['page'] = 'strana ' . (int) max( get_query_var( 'paged' ), get_query_var( 'page' ) );
		}
		return $parts;
	}
);

/**
 * Strane koje ne treba u Google: filtrirane liste, pretraga, prazna kategorija, proizvod bez fotke ili stanja, nalog, omiljeno.
 */
function carevna_seo_noindex(): bool {
	$empty_cat = function_exists( 'is_product_category' ) && is_product_category() && 0 === (int) $GLOBALS['wp_query']->found_posts;
	$weak_prod = function_exists( 'carevna_seo_product_indexable' ) && function_exists( 'is_product' ) && is_product() && ! carevna_seo_product_indexable( wc_get_product( get_queried_object_id() ) );
	return is_search() || is_404() || $empty_cat || $weak_prod || carevna_seo_is_filtered() || ( function_exists( 'is_account_page' ) && is_account_page() ) || is_page( 'omiljeno' );
}

// Filtrirane liste i pretraga: ne indeksirati (linkovi se i dalje prate).
add_filter(
	'wp_robots',
	static function ( $robots ) {
		if ( carevna_seo_noindex() ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
			unset( $robots['max-image-preview'] );
		}
		return $robots;
	}
);

// Isto pravilo kad robots piše Rank Math.
add_filter(
	'rank_math/frontend/robots',
	static function ( $robots ) {
		if ( carevna_seo_noindex() ) {
			$robots['index']  = 'noindex';
			$robots['follow'] = 'follow';
			unset( $robots['max-image-preview'], $robots['max-snippet'], $robots['max-video-preview'] );
		}
		return $robots;
	}
);

// Rank Math: ako strana nema svoj opis u RM-u, ide naš (kratak opis + pouzeće, opis kategorije…).
add_filter(
	'rank_math/frontend/description',
	static function ( $desc ) {
		$id     = get_queried_object_id();
		$custom = '';
		if ( is_singular() ) {
			$custom = (string) get_post_meta( $id, 'rank_math_description', true );
		} elseif ( is_category() || is_tag() || is_tax() ) {
			$custom = (string) get_term_meta( $id, 'rank_math_description', true );
		}
		if ( '' !== trim( $custom ) || is_front_page() && '' !== trim( (string) $desc ) ) {
			return $desc;
		}
		return carevna_seo_context()[0];
	}
);

// Rank Math: naslov kategorije iz našeg polja kad u RM-u nije upisan.
add_filter(
	'rank_math/frontend/title',
	static function ( $title ) {
		if ( function_exists( 'is_product_category' ) && is_product_category() && ! is_paged() ) {
			$id = get_queried_object_id();
			if ( '' === (string) get_term_meta( $id, 'rank_math_title', true ) ) {
				$seo = (string) get_term_meta( $id, 'carevna_seo_title', true );
				if ( '' !== $seo ) {
					return $seo . ' – ' . get_bloginfo( 'name' );
				}
			}
		}
		return $title;
	}
);

add_action(
	'wp_head',
	static function () {
		if ( is_feed() || is_robots() ) {
			return;
		}
		list( $desc, $image, $type, $url ) = carevna_seo_context();
		$title = wp_get_document_title();
		$rm    = carevna_rank_math();

		if ( ! $rm ) :
		printf( '<meta name="description" content="%s">' . "\n", esc_attr( $desc ) );

		// Kanonski URL za liste (WordPress ga sam dodaje samo za pojedinačne strane).
		$paged = (int) get_query_var( 'paged' );
		if ( $url && ! is_singular() && ! is_search() && ! carevna_seo_is_filtered() ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $paged > 1 ? get_pagenum_link( $paged ) : $url ) );
		}

		$image_url = is_numeric( $image ) ? (string) wp_get_attachment_image_url( (int) $image, 'large' ) : (string) $image;
		$tags      = array(
			'og:site_name'   => 'Carevna',
			'og:locale'      => 'sr_RS',
			'og:type'        => $type,
			'og:title'       => $title,
			'og:description' => $desc,
			'og:url'         => $url ? $url : home_url( add_query_arg( array() ) ),
			'og:image'       => $image_url,
		);
		foreach ( array_filter( $tags ) as $property => $content ) {
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
		}
		if ( 'product' === $type ) {
			$product = wc_get_product( get_queried_object_id() );
			if ( $product ) {
				$price = $product->is_type( 'variable' ) ? $product->get_variation_price( 'min' ) : $product->get_price();
				printf( '<meta property="product:price:amount" content="%s">' . "\n", esc_attr( (string) $price ) );
				echo '<meta property="product:price:currency" content="RSD">' . "\n";
				printf( '<meta property="product:availability" content="%s">' . "\n", $product->is_in_stock() ? 'in stock' : 'out of stock' );
			}
		}
		if ( 'article' === $type ) {
			printf( '<meta property="article:published_time" content="%s">' . "\n", esc_attr( (string) get_the_date( 'c', get_queried_object_id() ) ) );
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		endif; // Bez Rank Math-a.

		// Schema: prodavnica i sajt (početna), putanja (ostale strane).
		$schema = array();
		if ( is_front_page() ) {
			$same_as = array_values( array_filter( array( carevna_opt( 'instagram' ), carevna_opt( 'facebook' ), carevna_opt( 'tiktok' ) ) ) );
			$store   = array(
				'@type'       => 'OnlineStore',
				'@id'         => home_url( '/#store' ),
				'name'        => 'Carevna',
				'url'         => home_url( '/' ),
				'logo'        => CAREVNA_URI . '/assets/img/logo-email.png',
				'description' => carevna_seo_site_description(),
				'areaServed'  => 'RS',
			);
			if ( $same_as ) {
				$store['sameAs'] = $same_as;
			}
			$schema[] = $store;
			$schema[] = array(
				'@type'           => 'WebSite',
				'@id'             => home_url( '/#website' ),
				'name'            => 'Carevna',
				'url'             => home_url( '/' ),
				'inLanguage'      => 'sr-Latn',
				'potentialAction' => array(
					'@type'       => 'SearchAction',
					'target'      => home_url( '/?s={search_term_string}&post_type=product' ),
					'query-input' => 'required name=search_term_string',
				),
			);
		} elseif ( ! is_404() && ! is_search() ) {
			$items = carevna_breadcrumb_items();
			if ( count( $items ) > 1 ) {
				$list = array();
				foreach ( $items as $i => $item ) {
					$list[] = array_filter(
						array(
							'@type'    => 'ListItem',
							'position' => $i + 1,
							'name'     => $item[0],
							'item'     => $item[1] ? $item[1] : null,
						)
					);
				}
				$schema[] = array(
					'@type'           => 'BreadcrumbList',
					'itemListElement' => $list,
				);
			}
		}
		if ( $schema ) {
			printf(
				'<script type="application/ld+json">%s</script>' . "\n",
				wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $schema ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
			);
		}
	},
	3
);

// Mapa sajta (WordPress /wp-sitemap.xml): bez korisnika i bez korpe, naplate, naloga i omiljenog.
add_filter(
	'wp_sitemaps_add_provider',
	static function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_posts_query_args',
	static function ( $args, $post_type ) {
		if ( 'page' !== $post_type ) {
			return $args;
		}
		$skip = array();
		foreach ( array( 'korpa', 'naplata', 'moj-nalog', 'omiljeno' ) as $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page ) {
				$skip[] = $page->ID;
			}
		}
		$args['post__not_in'] = array_merge( $args['post__not_in'] ?? array(), $skip );
		return $args;
	},
	10,
	2
);
/**
 * Da li proizvod treba u Google: vidljiv u katalogu, sa fotkom i na stanju.
 * Proizvod bez fotke čeka uvoz slika, a onaj kog nema na stanju je prazna strana za kupca.
 *
 * @param WC_Product|false|null $product Proizvod.
 */
function carevna_seo_product_indexable( $product ): bool {
	return $product instanceof WC_Product
		&& 'publish' === $product->get_status()
		&& in_array( $product->get_catalog_visibility(), array( 'visible', 'catalog' ), true )
		&& $product->get_image_id()
		&& $product->is_in_stock();
}

// Mapa sajta: samo proizvodi koje Google treba da vidi (isto pravilo kao noindex iznad).
add_filter(
	'wp_sitemaps_posts_query_args',
	static function ( $args, $post_type ) {
		if ( 'product' !== $post_type ) {
			return $args;
		}
		$args['tax_query']   = $args['tax_query'] ?? array(); // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['tax_query'][] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => array( 'exclude-from-catalog', 'outofstock' ),
			'operator' => 'NOT IN',
		);
		$args['meta_query']   = $args['meta_query'] ?? array(); // phpcs:ignore WordPress.DB.SlowDBQuery
		$args['meta_query'][] = array(
			'key'     => '_thumbnail_id',
			'compare' => 'EXISTS',
		);
		return $args;
	},
	10,
	2
);

// Mapa sajta: bez strana koje su noindex (ocenjivanje, utisci dok nema nijedne ocene).
add_filter(
	'wp_sitemaps_posts_query_args',
	static function ( $args, $post_type ) {
		if ( 'page' !== $post_type ) {
			return $args;
		}
		$skip = array();
		$slugs = array( 'oceni' );
		if ( function_exists( 'carevna_shop_rating' ) && 0 === (int) ( carevna_shop_rating()[1] ?? 0 ) ) {
			$slugs[] = 'utisci-kupaca';
		}
		foreach ( $slugs as $slug ) {
			$page = get_page_by_path( $slug );
			if ( $page ) {
				$skip[] = $page->ID;
			}
		}
		$args['post__not_in'] = array_merge( $args['post__not_in'] ?? array(), $skip );
		return $args;
	},
	11,
	2
);

add_filter(
	'wp_sitemaps_taxonomies',
	static function ( $taxonomies ) {
		unset( $taxonomies['post_tag'], $taxonomies['product_tag'], $taxonomies['post_format'] );
		return $taxonomies;
	}
);

/**
 * Pitanja i odgovori za kategoriju: njena pitanja, pa zajednička (dostava, povrat).
 *
 * @param WP_Term $term Kategorija.
 */
function carevna_category_faq( WP_Term $term ): array {
	$faq = get_term_meta( $term->term_id, 'carevna_faq', true );
	$faq = is_array( $faq ) ? $faq : array();
	if ( ! $faq && '' === (string) get_term_meta( $term->term_id, 'carevna_seo_title', true ) ) {
		return array();
	}
	if ( function_exists( 'carevna_seo_faq_common' ) ) {
		$faq = array_merge( $faq, carevna_seo_faq_common() );
	}
	$out = array();
	foreach ( $faq as $row ) {
		if ( ! empty( $row[0] ) && ! empty( $row[1] ) ) {
			$out[] = array( (string) $row[0], function_exists( 'carevna_seo_fill' ) ? carevna_seo_fill( (string) $row[1] ) : (string) $row[1] );
		}
	}
	return $out;
}

// FAQ schema na kategorijama (Google može da prikaže pitanja ispod rezultata).
add_action(
	'wp_head',
	static function () {
		if ( ! function_exists( 'is_product_category' ) || ! is_product_category() || carevna_seo_is_filtered() || is_paged() ) {
			return;
		}
		$faq = carevna_category_faq( get_queried_object() );
		if ( ! $faq ) {
			return;
		}
		$items = array();
		foreach ( $faq as $row ) {
			$items[] = array(
				'@type'          => 'Question',
				'name'           => $row[0],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => wp_strip_all_tags( $row[1] ),
				),
			);
		}
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $items ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "</script>\n";
	},
	30
);
