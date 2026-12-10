<?php
/**
 * Strana proizvoda: podaci za šablon (varijante, specifikacije, "Stilizuj uz").
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Atribut po kome se bira varijanta (dužina lanca ili veličina prstena).
 *
 * @param WC_Product $product Proizvod.
 * @return array|null [taxonomy, label, terms[], default_slug]
 */
function carevna_variation_attribute( WC_Product $product ): ?array {
	if ( ! $product->is_type( 'variable' ) ) {
		return null;
	}
	foreach ( $product->get_variation_attributes() as $taxonomy => $options ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}
		$terms = wc_get_product_terms( $product->get_id(), $taxonomy, array( 'fields' => 'all' ) );
		$terms = array_values( array_filter( $terms, static fn( $t ) => in_array( $t->slug, $options, true ) ) );
		usort( $terms, static fn( $a, $b ) => (int) get_term_meta( $a->term_id, 'order', true ) <=> (int) get_term_meta( $b->term_id, 'order', true ) );
		$defaults = $product->get_default_attributes();
		return array(
			'taxonomy' => $taxonomy,
			'label'    => wc_attribute_label( $taxonomy ),
			'terms'    => $terms,
			'default'  => $defaults[ $taxonomy ] ?? ( $terms ? $terms[0]->slug : '' ),
		);
	}
	return null;
}

/**
 * Mapa vrednost → varijanta (ID, cena, na stanju) za JS.
 *
 * @param WC_Product $product  Proizvod.
 * @param string     $taxonomy Atribut.
 */
function carevna_variation_map( WC_Product $product, string $taxonomy ): array {
	$map = array();
	foreach ( $product->get_children() as $child_id ) {
		$variation = wc_get_product( $child_id );
		if ( ! $variation || ! $variation->exists() || 'publish' !== $variation->get_status() ) {
			continue;
		}
		$attrs = $variation->get_attributes();
		$value = $attrs[ $taxonomy ] ?? '';
		if ( '' === $value ) {
			continue;
		}
		$map[ $value ] = array(
			'id'      => $variation->get_id(),
			'price'   => carevna_format_price( (float) $variation->get_price() ),
			'inStock' => $variation->is_in_stock(),
		);
	}
	return $map;
}

/**
 * Kratka objašnjenja za dužinu lanca.
 */
function carevna_variation_hints(): array {
	return array(
		'40-cm' => 'Leži uz vrat, privezak je blizu grla.',
		'45-cm' => 'Najčešći izbor: privezak pada tik ispod ključne kosti.',
		'50-cm' => 'Duža, lepo stoji preko džempera.',
	);
}

/**
 * Lista nabrajanja: "40, 45 ili 50 cm".
 *
 * @param string[] $items Stavke.
 */
function carevna_join_or( array $items ): string {
	if ( count( $items ) < 2 ) {
		return implode( '', $items );
	}
	$last = array_pop( $items );
	return implode( ', ', $items ) . ' ili ' . $last;
}

/**
 * Linije za harmoniku "Specifikacije".
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_spec_lines( WC_Product $product ): array {
	$lines = array();
	$mats  = wc_get_product_terms( $product->get_id(), 'pa_materijal', array( 'fields' => 'names' ) );
	$metal = array_values( array_filter( $mats, static fn( $m ) => (bool) preg_match( '/srebro|zlato|čelik|celik|mesing/iu', $m ) ) );
	$stone = array_values( array_diff( $mats, $metal ) );
	if ( $metal ) {
		$lines[] = 'Materijal: ' . mb_strtolower( implode( ', ', $metal ) );
	}
	if ( $stone ) {
		$lines[] = 'Kamen: ' . implode( ', ', $stone );
	}
	$variation = carevna_variation_attribute( $product );
	if ( $variation ) {
		$names = wp_list_pluck( $variation['terms'], 'name' );
		if ( 'pa_duzina' === $variation['taxonomy'] ) {
			$names   = array_map( static fn( $n ) => trim( str_replace( 'cm', '', $n ) ), $names );
			$lines[] = $variation['label'] . ': ' . carevna_join_or( $names ) . ' cm';
		} else {
			$lines[] = $variation['label'] . ': ' . carevna_join_or( $names );
		}
	}
	if ( $product->has_weight() ) {
		$lines[] = 'Težina: ' . wc_format_weight( $product->get_weight() );
	}
	// Šifru pokazujemo samo za naš lager: kod dobavljača bi otkrila njihov katalog.
	$own = ! function_exists( 'carevna_product_supplier_id' ) || carevna_product_supplier_id( $product->get_id() ) === carevna_default_supplier_id();
	if ( $own && $product->get_sku() ) {
		$lines[] = 'Šifra: ' . $product->get_sku();
	}
	return $lines;
}

/**
 * "Stilizuj uz": unakrsni proizvodi ako su zadati, inače najprodavaniji iz drugih kategorija.
 *
 * @param WC_Product $product Proizvod.
 * @param int        $limit   Broj proizvoda.
 * @return WC_Product[]
 */
function carevna_style_with( WC_Product $product, int $limit = 3 ): array {
	$ids = $product->get_cross_sell_ids();
	if ( $ids ) {
		return array_filter( array_map( 'wc_get_product', array_slice( $ids, 0, $limit ) ) );
	}
	$own   = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
	$own   = array_diff( $own, array( 'pokloni' ) );
	$cats  = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			'fields'     => 'slugs',
		)
	);
	$found = array();
	foreach ( (array) $cats as $slug ) {
		if ( in_array( $slug, $own, true ) || 'pokloni' === $slug ) {
			continue;
		}
		$items = wc_get_products(
			array(
				'category' => array( $slug ),
				'limit'    => 1,
				'orderby'  => 'meta_value_num',
				'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
				'order'    => 'DESC',
				'status'   => 'publish',
				'exclude'  => array( $product->get_id() ),
			)
		);
		if ( $items ) {
			$found[] = $items[0];
		}
		if ( count( $found ) >= $limit ) {
			break;
		}
	}
	return $found;
}

/**
 * Glavna kategorija proizvoda (bez "Pokloni").
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_primary_category( WC_Product $product ): ?WP_Term {
	$terms = wc_get_product_terms( $product->get_id(), 'product_cat', array( 'orderby' => 'parent', 'order' => 'DESC' ) );
	$skip = function_exists( 'carevna_seo_secondary_slugs' ) ? carevna_seo_secondary_slugs() : array( 'pokloni' );
	foreach ( $terms as $term ) {
		if ( ! in_array( $term->slug, $skip, true ) ) {
			return $term;
		}
	}
	return $terms[0] ?? null;
}

/**
 * Tekst o recenzijama ispod naslova.
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_review_summary( WC_Product $product ): string {
	$count = $product->get_review_count();
	if ( ! $count ) {
		return 'Još nema recenzija · budi prva';
	}
	return sprintf( '%s od 5 · %d %s', number_format( (float) $product->get_average_rating(), 1, ',', '' ), $count, carevna_plural( $count, 'recenzija', 'recenzije', 'recenzija' ) );
}

// Ni u podacima za Google ne šaljemo šifru dobavljača (isto pravilo kao u Specifikacijama).
add_filter(
	'woocommerce_structured_data_product',
	static function ( $markup, $product ) {
		if ( function_exists( 'carevna_product_supplier_id' ) && carevna_product_supplier_id( $product->get_id() ) !== carevna_default_supplier_id() ) {
			unset( $markup['sku'] );
		}

		// Brend samo kad je poznat (Guess, Laura P…), iz Lineine kategorije proizvoda.
		$brands = array(
			'guess'    => 'GUESS',
			'laura-p'  => 'LAURA P',
			'lotus'    => 'LOTUS',
			'festina'  => 'FESTINA',
			'speranza' => 'SPERANZA',
		);
		$tags   = array_map( 'strval', (array) $product->get_meta( '_carevna_izvor_oznake' ) );
		foreach ( $brands as $slug => $name ) {
			if ( in_array( $slug, $tags, true ) ) {
				$markup['brand'] = array(
					'@type' => 'Brand',
					'name'  => $name,
				);
				break;
			}
		}

		// Dostava i povrat (Google traži ovo za besplatne oglase u Shopping kartici).
		if ( ! empty( $markup['offers'] ) && is_array( $markup['offers'] ) ) {
			$price    = (float) $product->get_price();
			$free_min = function_exists( 'carevna_free_shipping_min' ) ? (float) carevna_free_shipping_min() : 0.0;
			$flat     = function_exists( 'carevna_flat_shipping_cost' ) ? (float) carevna_flat_shipping_cost() : 0.0;
			$cost     = ( $free_min > 0 && $price >= $free_min ) ? 0 : $flat;
			$shipping = array(
				'@type'               => 'OfferShippingDetails',
				'shippingRate'        => array(
					'@type'    => 'MonetaryAmount',
					'value'    => $cost,
					'currency' => 'RSD',
				),
				'shippingDestination' => array(
					'@type'          => 'DefinedRegion',
					'addressCountry' => 'RS',
				),
				'deliveryTime'        => array(
					'@type'        => 'ShippingDeliveryTime',
					'handlingTime' => array(
						'@type'    => 'QuantitativeValue',
						'minValue' => 0,
						'maxValue' => 1,
						'unitCode' => 'DAY',
					),
					'transitTime'  => array(
						'@type'    => 'QuantitativeValue',
						'minValue' => 2,
						'maxValue' => 3,
						'unitCode' => 'DAY',
					),
				),
			);
			$returns  = array(
				'@type'                => 'MerchantReturnPolicy',
				'applicableCountry'    => 'RS',
				'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
				'merchantReturnDays'   => 14,
				'returnMethod'         => 'https://schema.org/ReturnByMail',
				'returnFees'           => 'https://schema.org/FreeReturn',
			);
			foreach ( $markup['offers'] as $i => $offer ) {
				if ( is_array( $offer ) ) {
					$markup['offers'][ $i ]['shippingDetails']         = $shipping;
					$markup['offers'][ $i ]['hasMerchantReturnPolicy'] = $returns;
				}
			}
		}
		return $markup;
	},
	10,
	2
);

// Recenzije: kraća saglasnost za pamćenje imena (bez "sajta" i "komentarišem").
add_filter(
	'comment_form_default_fields',
	static function ( $fields ) {
		if ( isset( $fields['cookies'] ) && function_exists( 'is_product' ) && is_product() ) {
			$fields['cookies'] = '<p class="comment-form-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"> <label for="wp-comment-cookies-consent">Zapamti moje ime i email za sledeću recenziju.</label></p>';
		}
		unset( $fields['url'] );
		return $fields;
	}
);

// Alt tekst za fotke proizvoda bez alt-a: naziv proizvoda (Google slike i čitači ekrana).
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr, $attachment ) {
		if ( ! empty( $attr['alt'] ) || ( isset( $attr['class'] ) && false !== strpos( (string) $attr['class'], 'product-card__hover' ) ) ) {
			return $attr;
		}
		$parent = get_post_parent( $attachment );
		if ( $parent && 'product' === $parent->post_type ) {
			$attr['alt'] = get_the_title( $parent );
		} elseif ( isset( $GLOBALS['product'] ) && is_a( $GLOBALS['product'], 'WC_Product' ) ) {
			$attr['alt'] = $GLOBALS['product']->get_name();
		}
		return $attr;
	},
	10,
	2
);
