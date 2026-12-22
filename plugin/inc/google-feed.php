<?php
/**
 * Google Merchant Center feed u RSD (RSS 2.0 XML).
 *
 * Feed: https://carevna.rs/wp-json/carevna/v1/google-feed
 * ID = WooCommerce ID proizvoda, isto kao u Meta feedu.
 * Cena, dostava i brend moraju da se slažu sa podacima na strani proizvoda (theme/inc/product.php),
 * jer Google poredi feed i stranu.
 * Šifra dobavljača se ne šalje. Politika povrata se podešava u samom Merchant Center nalogu.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tekst za XML: bez HTML-a, entiteta i kontrolnih znakova, skraćen na $max znakova.
 */
function carevna_google_feed_text( string $html, int $max ): string {
	$text = preg_replace( '/<[^>]+>/', ' ', strip_shortcodes( $html ) );
	$text = html_entity_decode( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = preg_replace( '/[\x00-\x1F\x7F\s\x{00A0}]+/u', ' ', $text );
	$text = preg_replace( '/ ([.,:;!?])/u', '$1', (string) $text );
	return mb_substr( trim( (string) $text ), 0, $max );
}

/**
 * RSD iznos u Google formatu ("6990.00 RSD").
 */
function carevna_google_feed_price( $amount ): string {
	return number_format( (float) $amount, 2, '.', '' ) . ' RSD';
}

/**
 * Google kategorija i naš tip proizvoda, po slugovima kategorija.
 *
 * @param array $slugs Slugovi kategorija proizvoda.
 * @return array [google_product_category, product_type]
 */
function carevna_google_feed_category( array $slugs ): array {
	$jewelry = 'Apparel & Accessories > Jewelry';
	$map     = array(
		'zlatnici'        => array( 'Arts & Entertainment > Hobbies & Creative Arts > Collectibles > Collectible Coins & Currency > Collectible Coins', 'Zlatnici' ),
		'setovi'          => array( $jewelry . ' > Jewelry Sets', 'Nakit > Setovi' ),
		'pirsing'         => array( $jewelry . ' > Body Jewelry', 'Nakit > Pirsing' ),
		'privesci'        => array( $jewelry . ' > Charms & Pendants', 'Nakit > Privesci' ),
		'decije-mindjuse' => array( $jewelry . ' > Earrings', 'Nakit > Minđuše > Dečije minđuše' ),
		'visece-mindjuse' => array( $jewelry . ' > Earrings', 'Nakit > Minđuše > Viseće minđuše' ),
		'alke'            => array( $jewelry . ' > Earrings', 'Nakit > Minđuše > Alke' ),
		'mindjuse'        => array( $jewelry . ' > Earrings', 'Nakit > Minđuše' ),
		'narukvice'       => array( $jewelry . ' > Bracelets', 'Nakit > Narukvice' ),
		'prstenje'        => array( $jewelry . ' > Rings', 'Nakit > Prstenje' ),
		'ogrlice'         => array( $jewelry . ' > Necklaces', 'Nakit > Ogrlice' ),
	);
	foreach ( $map as $slug => $row ) {
		if ( in_array( $slug, $slugs, true ) ) {
			return $row;
		}
	}
	return array( $jewelry, 'Nakit' );
}

/**
 * Brend samo kad je poznat (isti spisak kao u podacima za Google na strani proizvoda).
 */
function carevna_google_feed_brand( WC_Product $product ): string {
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
			return $name;
		}
	}
	return '';
}

/**
 * Podaci jednog artikla, ili null ako nema cenu ili sliku.
 *
 * @param WC_Product      $product Proizvod ili varijacija.
 * @param WC_Product|null $parent  Roditelj, za varijacije.
 */
function carevna_google_feed_item( WC_Product $product, ?WC_Product $parent = null ): ?array {
	$base    = $parent ? $parent : $product;
	$price   = $product->get_price();
	$regular = $product->get_regular_price();
	if ( '' === (string) $regular ) {
		$regular = $price;
	}
	$img_id = $product->get_image_id() ? $product->get_image_id() : $base->get_image_id();
	$image  = $img_id ? (string) wp_get_attachment_url( $img_id ) : '';
	if ( (float) $price <= 0 || '' === $image ) {
		return null;
	}

	$cats      = wc_get_product_terms( $base->get_id(), 'product_cat', array( 'fields' => 'slugs' ) );
	$materials = wc_get_product_terms( $base->get_id(), 'pa_materijal', array( 'fields' => 'names' ) );
	$cats      = is_array( $cats ) ? $cats : array();
	$materials = is_array( $materials ) ? array_slice( $materials, 0, 3 ) : array();
	$brand     = carevna_google_feed_brand( $base );
	list( $google_cat, $type ) = carevna_google_feed_category( $cats );

	// Materijal u naslov kad ga nema, jer se tako traži ("narukvica hirurški čelik").
	$title = carevna_google_feed_text( $product->get_name(), 110 );
	if ( $materials && ! preg_match( '/srebr|zlat|čelik|mesing/iu', $title ) ) {
		$title .= ' - ' . mb_strtolower( carevna_google_feed_text( $materials[0], 38 ) );
	}
	$desc = carevna_google_feed_text( $base->get_description(), 5000 );
	if ( '' === $desc ) {
		$desc = carevna_google_feed_text( $base->get_short_description(), 5000 );
	}

	$extra = array();
	foreach ( $base->get_gallery_image_ids() as $gid ) {
		if ( (int) $gid !== (int) $img_id && wp_attachment_is_image( $gid ) ) {
			$extra[] = (string) wp_get_attachment_url( $gid );
		}
	}

	$free_min = carevna_free_shipping_min();
	$shipping = ( $free_min > 0 && (float) $price >= $free_min ) ? 0 : carevna_flat_shipping_cost();

	$item = array(
		'g:id'                      => (string) $product->get_id(),
		'g:title'                   => $title,
		'g:description'             => '' !== $desc ? $desc : $title,
		'g:link'                    => $product->get_permalink(),
		'g:image_link'              => $image,
		'g:additional_image_link'   => array_slice( array_filter( $extra ), 0, 10 ),
		'g:availability'            => $product->is_in_stock() ? 'in_stock' : 'out_of_stock',
		'g:condition'               => 'new',
		'g:price'                   => carevna_google_feed_price( $regular ),
		'g:sale_price'              => ( $product->is_on_sale() && (float) $price < (float) $regular ) ? carevna_google_feed_price( $price ) : '',
		'g:brand'                   => $brand,
		'g:identifier_exists'       => '' === $brand ? 'no' : '',
		'g:item_group_id'           => $parent ? (string) $parent->get_id() : '',
		'g:google_product_category' => $google_cat,
		'g:product_type'            => $type,
		'g:material'                => implode( '/', $materials ),
		'g:shipping'                => array(
			'g:country'           => 'RS',
			'g:price'             => carevna_google_feed_price( $shipping ),
			'g:min_handling_time' => '0',
			'g:max_handling_time' => '1',
			'g:min_transit_time'  => '2',
			'g:max_transit_time'  => '3',
		),
	);
	if ( ! in_array( 'zlatnici', $cats, true ) ) {
		$item['g:gender']    = in_array( 'za-njega', $cats, true ) ? 'male' : 'female';
		$item['g:age_group'] = in_array( 'decije-mindjuse', $cats, true ) ? 'kids' : 'adult';
	}
	return $item;
}

/**
 * Artikal kao XML.
 */
function carevna_google_feed_xml( array $item ): string {
	$tag = static function ( string $name, string $value ): string {
		return '<' . $name . '>' . htmlspecialchars( $value, ENT_XML1 | ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' ) . '</' . $name . '>';
	};
	$out = '<item>';
	foreach ( $item as $name => $value ) {
		if ( 'g:shipping' === $name ) {
			$out .= '<g:shipping>';
			foreach ( $value as $sub => $v ) {
				$out .= $tag( $sub, $v );
			}
			$out .= '</g:shipping>';
			continue;
		}
		foreach ( (array) $value as $v ) {
			if ( '' !== $v ) {
				$out .= $tag( $name, $v );
			}
		}
	}
	return $out . "</item>\n";
}

/**
 * Ispis celog feeda.
 */
function carevna_google_feed_print() {
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0"><channel><title>Carevna</title><link>https://carevna.rs/</link><description>Carevna nakit</description>' . "\n";
	$ids = wc_get_products( array( 'status' => 'publish', 'limit' => -1, 'return' => 'ids', 'visibility' => 'visible' ) );
	foreach ( $ids as $id ) {
		$p = wc_get_product( $id );
		if ( ! $p || $p->is_type( 'grouped' ) || $p->is_type( 'external' ) ) {
			continue;
		}
		$items = array();
		if ( $p->is_type( 'variable' ) ) {
			foreach ( $p->get_children() as $vid ) {
				$v = wc_get_product( $vid );
				if ( $v && $v->variation_is_visible() ) {
					$items[] = carevna_google_feed_item( $v, $p );
				}
			}
		} else {
			$items[] = carevna_google_feed_item( $p );
		}
		foreach ( array_filter( $items ) as $item ) {
			echo carevna_google_feed_xml( $item ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}
	echo '</channel></rss>';
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'carevna/v1', '/google-feed', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			do_action( 'litespeed_control_set_nocache', 'carevna google feed' );
			nocache_headers();
			header( 'X-LiteSpeed-Cache-Control: no-cache' );
			header( 'Content-Type: application/xml; charset=utf-8' );
			carevna_feed_cache_output( 'google.xml', 'carevna_google_feed_print' );
			exit;
		},
	) );
} );
