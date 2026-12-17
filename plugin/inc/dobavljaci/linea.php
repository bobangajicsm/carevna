<?php
/**
 * Linea adapter: javni WooCommerce Store API sa lineanakit.com (bez ključa).
 * Daje proizvode, cene, akcije, "na stanju" i fotke, ali ne i količine.
 *
 * Pravila: cena je ista kao na Linea sajtu; naziv bez brenda (GUESS, LOTUS, SPERANZA, LAURA P, LINEA) i bez šifre;
 * šifra kod nas LN-<šifra>; satovi i broševi se ne uvoze.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_LINEA_API = 'https://lineanakit.com/wp-json/wc/store/v1/products';

/**
 * Jedna stranica kataloga.
 *
 * @param int $page Strana (od 1).
 * @return array|WP_Error ['items' => [...], 'pages' => n]
 */
function carevna_linea_fetch_page( int $page ) {
	$response = wp_remote_get(
		add_query_arg(
			array(
				'per_page' => 50,
				'page'     => $page,
				'orderby'  => 'id',
				'order'    => 'asc',
			),
			CAREVNA_LINEA_API
		),
		array(
			'timeout'    => 45,
			'user-agent' => 'Carevna/1.0 (+https://carevna.rs)',
			'headers'    => array( 'Accept' => 'application/json' ),
		)
	);
	if ( is_wp_error( $response ) ) {
		return $response;
	}
	$code = (int) wp_remote_retrieve_response_code( $response );
	$body = (string) wp_remote_retrieve_body( $response );
	// Neki serveri dodaju BOM ili prazne redove ispred JSON-a.
	$json = ltrim( $body, "\xEF\xBB\xBF \t\r\n" );
	$data = json_decode( $json, true, 512, JSON_INVALID_UTF8_SUBSTITUTE ); // pokvaren znak u jednom opisu ne ruši celu stranu
	if ( 200 !== $code || ! is_array( $data ) ) {
		// Šta je stiglo umesto kataloga (npr. zaštita od botova), da se vidi u istoriji sinhronizacije.
		$type    = (string) wp_remote_retrieve_header( $response, 'content-type' );
		$snippet = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( mb_substr( $body, 0, 2000 ) ) ) );
		return new WP_Error( 'carevna_linea', 'Odgovor ' . $code . ( $type ? ', ' . $type : '' ) . ', ' . strlen( $body ) . ' B' . ( '' !== $snippet ? ': ' . mb_substr( $snippet, 0, 140 ) : '' ) );
	}
	return array(
		'items' => $data,
		'pages' => max( 1, (int) wp_remote_retrieve_header( $response, 'x-wp-totalpages' ) ),
	);
}

/**
 * Putanje Linea kategorija, npr. "hirurski-celik/guess/guess-narukvice".
 *
 * @param array $item Proizvod iz Store API-ja.
 */
function carevna_linea_paths( array $item ): array {
	$paths = array();
	foreach ( (array) ( $item['categories'] ?? array() ) as $cat ) {
		$path    = (string) wp_parse_url( (string) ( $cat['link'] ?? '' ), PHP_URL_PATH );
		$paths[] = trim( preg_replace( '#^/kategorija-proizvoda/#', '', $path ), '/' );
	}
	return array_filter( $paths );
}

/**
 * Gde ide proizvod kod nas: kategorije, materijal i da li se preskače.
 *
 * @param array $item Proizvod iz Store API-ja.
 * @return array ['skip' => razlog|'', 'cats' => [slug], 'materials' => [slug]]
 */
function carevna_linea_map( array $item ): array {
	$paths = carevna_linea_paths( $item );
	$all   = implode( ' ', $paths );
	$name  = mb_strtolower( (string) ( $item['name'] ?? '' ) );

	foreach ( array( 'satovi' => 'sat', 'srebrni-brosevi' => 'broš' ) as $needle => $why ) {
		if ( false !== strpos( $all, $needle ) ) {
			return array( 'skip' => $why, 'cats' => array(), 'materials' => array() );
		}
	}

	// Zlatnici u blisteru: posebna kategorija, uvek zlato.
	if ( false !== strpos( $all, 'zlatnici' ) || 0 === strpos( $name, 'zlatnik' ) ) {
		return array( 'skip' => '', 'cats' => array( 'zlatnici' ), 'materials' => array( 'zlato' ) );
	}

	$types = array(
		'pirsing'   => array( 'pirsing' ),
		'setovi'    => array( 'setovi', ' set ' ),
		'privesci'  => array( 'privesci', 'privezak', 'privesak' ),
		'mindjuse'  => array( 'mindjus', 'minđuš' ),
		'narukvice' => array( 'narukvic', 'nanogic' ),
		'prstenje'  => array( 'prsten' ),
		'ogrlice'   => array( 'ogrlic', 'lancic', 'lančić' ),
	);
	$type = '';
	foreach ( array( $all, ' ' . $name . ' ' ) as $haystack ) {
		foreach ( $types as $slug => $needles ) {
			foreach ( $needles as $needle ) {
				if ( false !== strpos( $haystack, $needle ) ) {
					$type = $slug;
					break 3;
				}
			}
		}
	}

	$men  = (bool) preg_match( '/muski-nakit|muske-|muski-|dugmad-za-manzetne/', $all ) || (bool) preg_match( '/\bmušk|\bdugmad/u', $name );
	$cats = array_filter( array( $type, $men ? 'za-njega' : '' ) );
	if ( ! $cats ) {
		return array( 'skip' => 'nepoznata vrsta', 'cats' => array(), 'materials' => array() );
	}

	// Materijal: prvo iz opisa ("Materijal: nerđajući čelik 316L", "Mesing sa 18-karatnom pozlatom"), pa iz kategorije.
	$desc      = mb_strtolower( wp_strip_all_tags( (string) ( $item['description'] ?? '' ) ) );
	$materials = array();
	if ( false !== strpos( $desc, 'mesing' ) ) {
		$materials[] = 'mesing';
	} elseif ( preg_match( '/nerđajuć|nerdjajuc|316l|hirurš/u', $desc ) || preg_match( '#(^|\s)hirurski-celik#', $all ) || false !== strpos( $name, 'čelik' ) ) {
		$materials[] = 'hirurski-celik';
	} elseif ( preg_match( '#(^|\s)zlato#', $all ) ) {
		$materials[] = 'zlato';
	} elseif ( preg_match( '#(^|\s)srebro#', $all ) || false !== strpos( $name, 'srebrn' ) || false !== strpos( $desc, 'srebro 925' ) ) {
		$materials[] = 'srebro-925';
	}
	if ( false !== strpos( $all, 'swarovski' ) || false !== strpos( $name, 'swarovski' ) ) {
		$materials[] = 'swarovski-kristal';
	}
	return array( 'skip' => '', 'cats' => array_values( $cats ), 'materials' => $materials );
}

/**
 * Brendovi koji se ne prikazuju.
 */
function carevna_linea_brands(): array {
	return array( 'LAURA P', 'LAURA-P', 'GUESS', 'LOTUS', 'FESTINA', 'SPERANZA', 'LINEA' );
}

/**
 * Šifra proizvoda kod Linee (SKU ili šifra iz naziva, npr. JUBB06194JWYGS).
 *
 * @param array $item Proizvod iz Store API-ja.
 */
function carevna_linea_code( array $item ): string {
	if ( ! empty( $item['sku'] ) ) {
		return strtoupper( preg_replace( '/[^A-Za-z0-9-]/', '', (string) $item['sku'] ) );
	}
	if ( preg_match( '/\b(?=[A-Z0-9\/-]*\d)(?=[A-Z0-9\/-]*[A-Z])[A-Z0-9\/-]{5,}\b/', (string) $item['name'], $m ) ) {
		return str_replace( '/', '-', $m[0] );
	}
	return 'L' . (int) $item['id'];
}

/**
 * Naš naziv: bez brenda i šifre, "Ženska Narukvica" → "Ženska narukvica", "VALORA" → "Valora".
 *
 * @param string $name Naziv kod Linee.
 */
function carevna_linea_clean_name( string $name ): string {
	$name = html_entity_decode( $name, ENT_QUOTES, 'UTF-8' );
	foreach ( carevna_linea_brands() as $brand ) {
		$name = preg_replace( '/\b' . preg_quote( $brand, '/' ) . '\b/iu', ' ', $name );
	}
	$name  = preg_replace( '/\b(?=[A-Z0-9\/-]*\d)(?=[A-Z0-9\/-]*[A-Z])[A-Z0-9\/-]{5,}\b/', ' ', $name );
	$name  = preg_replace( '/\b[A-Z0-9]{2,4}\s\d{3}\b/', ' ', $name ); // Speranza: "ZEB 841".
	$name  = trim( preg_replace( '/\s+/', ' ', $name ), " \t-–,.:" );
	$words = explode( ' ', $name );
	$prev_caps = false;
	foreach ( $words as $i => $word ) {
		$caps = mb_strlen( $word ) > 1 && mb_strtoupper( $word ) === $word && preg_match( '/\p{L}{2}/u', $word );
		if ( $caps || ( $prev_caps && mb_strlen( $word ) === 1 && mb_strtoupper( $word ) === $word && preg_match( '/\p{L}/u', $word ) ) ) {
			// Niz reči velikim slovima ("CVETNI SJAJ", "ISKRICE U POKRETU") postaje "Cvetni sjaj", "Iskrice u pokretu".
			$lower = mb_strtolower( $word );
			$word  = $prev_caps ? $lower : mb_strtoupper( mb_substr( $lower, 0, 1 ) ) . mb_substr( $lower, 1 );
			$caps  = true;
		} elseif ( $i > 0 && preg_match( '/^(Ženska|Ženske|Ženski|Muška|Muške|Muški|Narukvica|Narukvice|Ogrlica|Ogrlice|Minđuše|Mindjuse|Prsten|Prstenje|Lančić|Privezak|Set|Nanogica|Pirsing|Sa|Od|I)$/u', $word ) ) {
			$word = mb_strtolower( $word );
		}
		$prev_caps   = (bool) $caps;
		$words[ $i ] = $word;
	}
	$name = implode( ' ', $words );
	return '' !== $name ? mb_strtoupper( mb_substr( $name, 0, 1 ) ) . mb_substr( $name, 1 ) : 'Nakit';
}

/**
 * Naziv za novi proizvod. Kad posle skidanja brenda i šifre ostane samo vrsta ("Ženska narukvica"),
 * dodaje se model iz opisa („CRYSALIS“ → "Ženske minđuše Crysalis") ili materijal.
 *
 * @param array $item Proizvod iz Store API-ja.
 * @param array $map  Rezultat carevna_linea_map().
 */
function carevna_linea_product_name( array $item, array $map ): string {
	$name = carevna_linea_clean_name( (string) $item['name'] );
	if ( in_array( 'zlatnici', $map['cats'], true ) ) {
		return (string) preg_replace( '/\s+u blisteru\b/iu', '', $name ); // "Zlatnik u blisteru Srećan rođendan" → "Zlatnik Srećan rođendan".
	}
	if ( ! preg_match( '/^((Ženska|Ženske|Ženski|Muška|Muške|Muški|Viseće|Srebrna|Srebrne|Srebrni|Zlatna|Zlatne|Zlatni)\s)?(narukvica|ogrlica|minđuše|prsten|lančić|privezak|set|nanogica|pirsing|alke|nakit)$/iu', $name ) ) {
		return $name;
	}
	$desc = html_entity_decode( wp_strip_all_tags( (string) ( $item['description'] ?? '' ) ), ENT_QUOTES, 'UTF-8' );
	if ( preg_match( '/[„"“]\s*([^„"“”]{2,30}?)\s*[“”"]/u', $desc, $m ) && ! preg_match( '/\d{3,}/', $m[1] ) ) {
		$model = carevna_linea_clean_name( mb_strtoupper( $m[1] ) );
		if ( 'Nakit' !== $model ) {
			return $name . ' ' . $model;
		}
	}
	$gilded  = false !== strpos( mb_strtolower( carevna_opis_strip_xref( $desc ) ), 'pozlat' ) && 'srebrna' !== carevna_opis_color( $item, $desc, array() );
	$phrases = array(
		'hirurski-celik' => 'od hirurškog čelika',
		'mesing'         => $gilded ? 'sa pozlatom' : 'od mesinga',
		'srebro-925'     => 'od srebra',
		'zlato'          => 'od zlata',
	);
	foreach ( $map['materials'] as $material ) {
		if ( isset( $phrases[ $material ] ) ) {
			return $name . ' ' . $phrases[ $material ];
		}
	}
	return $name;
}

/**
 * Oznake kod Linee za pravila rabata: sve kategorije iz putanja i brend iz naziva (npr. lotus, zlatne-narukvice).
 *
 * @param array $item Proizvod iz Store API-ja.
 */
function carevna_linea_tags( array $item ): array {
	$tags = array();
	foreach ( carevna_linea_paths( $item ) as $path ) {
		$tags = array_merge( $tags, explode( '/', $path ) );
	}
	foreach ( carevna_linea_brands() as $brand ) {
		if ( preg_match( '/\b' . preg_quote( $brand, '/' ) . '\b/i', (string) ( $item['name'] ?? '' ) ) ) {
			$tags[] = sanitize_title( $brand );
		}
	}
	return array_values( array_unique( array_filter( $tags ) ) );
}

/**
 * Stil minđuša iz Linea teksta: alke i/ili viseće. Linea ih deli po stilu samo kod srebra,
 * pa za čelik i mesing čitamo opis ("Prečnik alke", "viseći privezak", ukupna dužina).
 *
 * @param array $item Proizvod iz Store API-ja.
 * @return string[] Npr. ['alke', 'visece'].
 */
function carevna_linea_stil( array $item ): array {
	$text = (string) ( $item['name'] ?? '' ) . ' ' . (string) ( $item['description'] ?? '' ) . ' ' . (string) ( $item['short_description'] ?? '' );
	$text = mb_strtolower( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) ) );
	$tags = carevna_linea_tags( $item );
	$cm   = static function ( string $label ) use ( $text ) {
		if ( ! preg_match( '/' . $label . '[^:]{0,15}:\s*(\d+(?:[.,]\d+)?)\s*(mm|cm)/u', $text, $m ) ) {
			return null;
		}
		$value = (float) str_replace( ',', '.', $m[1] );
		return 'mm' === $m[2] ? $value / 10 : $value;
	};
	$stil = array();
	if ( in_array( 'mindjuse-alke', $tags, true ) || preg_match( '/\balk(?:a|e|i|ica|ice|ici|icama)\b/u', $text ) ) {
		$stil[] = 'alke';
	}
	$hoop   = $cm( 'pre[cč]nik alke' );
	$length = $cm( '(?:visina cele min[dđ]u[sš]e|du[zž]ina min[dđ]u[sš]e|du[zž]ina)' );
	if ( in_array( 'mindjuse-visece', $tags, true ) || false !== strpos( $text, 'viseć' )
		|| ( null !== $length && $length >= 2.5 && ( null === $hoop || $length >= $hoop + 0.8 ) ) ) {
		$stil[] = 'visece';
	}
	// Za izbor na landing stranama: duge (od 3,5 cm) ili kratke, sa biserom, sa Swarovski kristalom.
	if ( null !== $length ) {
		$stil[] = $length >= 3.5 ? 'duge' : 'kratke';
	}
	if ( preg_match( '/\bbiser/u', $text ) ) {
		$stil[] = 'biser';
	}
	if ( false !== strpos( $text, 'swarovski' ) ) {
		$stil[] = 'kristal';
	}
	// Zatvarač, lanac i motivi iz Lineinog opisa (naš opis ih ne ponavlja uvek), za izbor na landing stranama.
	$motifs = array(
		'sraf'     => '/na šraf|na sraf|šrafom/u',
		'kopca'    => '/kopč|kopc/u',
		'lancic'   => '/lanč|lanac|lanca|veriž|veriz/u',
		'cirkon'   => '/cirkon|zircon/u',
		'srce'     => '/\bsrc[ea]\b|\bsrcem|\bsrcima|\bsrcet|heart/u',
		'detelina' => '/detelin|clover/u',
		'zvezda'   => '/zvezd|\bstars?\b/u',
		'cvet'     => '/cvet|flower/u',
		'leptir'   => '/leptir|butterfly/u',
	);
	foreach ( $motifs as $flag => $re ) {
		if ( preg_match( $re, $text ) ) {
			$stil[] = $flag;
		}
	}
	return $stil;
}

/**
 * Kategorije i materijali koji trebaju za uvoz (napravi ih ako ne postoje).
 */
function carevna_linea_ensure_terms() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	$cats = array(
		'ogrlice'   => 'Ogrlice',
		'mindjuse'  => 'Minđuše',
		'narukvice' => 'Narukvice',
		'prstenje'  => 'Prstenje',
		'za-njega'  => 'Za njega',
		'privesci'  => 'Privesci',
		'setovi'    => 'Setovi',
		'pirsing'   => 'Pirsing',
		'zlatnici'  => 'Zlatnici',
	);
	$texts = function_exists( 'carevna_category_texts' ) ? carevna_category_texts() : array();
	foreach ( $cats as $slug => $name ) {
		if ( ! get_term_by( 'slug', $slug, 'product_cat' ) ) {
			$res = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug, 'description' => $texts[ $slug ]['desc'] ?? '' ) );
			if ( ! is_wp_error( $res ) && isset( $texts[ $slug ] ) ) {
				update_term_meta( $res['term_id'], 'carevna_h1', $texts[ $slug ]['h1'] );
			}
		}
	}
	if ( taxonomy_exists( 'pa_materijal' ) ) {
		$materials = array(
			'hirurski-celik'    => 'Hirurški čelik',
			'srebro-925'        => 'Srebro 925',
			'zlato'             => 'Zlato',
			'mesing'            => 'Mesing',
			'swarovski-kristal' => 'Swarovski kristal',
		);
		foreach ( $materials as $slug => $name ) {
			if ( ! get_term_by( 'slug', $slug, 'pa_materijal' ) ) {
				wp_insert_term( $name, 'pa_materijal', array( 'slug' => $slug ) );
			}
		}
	}
}

/**
 * ID Linee kao dobavljača kod nas.
 */
function carevna_linea_supplier_id(): int {
	foreach ( carevna_suppliers() as $id => $title ) {
		if ( 'Linea' === $title ) {
			return (int) $id;
		}
	}
	return 0;
}

/**
 * Upari ili napravi proizvod.
 *
 * @param array $item       Proizvod iz Store API-ja.
 * @param int   $product_id Postojeći proizvod kod nas (0 = novi).
 * @param array $state      Stanje sinhronizacije (limit novih, broj novih).
 * @return array ['status' => ..., 'stats' => [...], 'note' => '', 'product_id' => n]
 */
function carevna_linea_upsert( array $item, int $product_id, array $state ): array {
	$map = carevna_linea_map( $item );
	if ( $map['skip'] ) {
		return array( 'status' => 'preskoceno' );
	}

	$minor   = (int) ( $item['prices']['currency_minor_unit'] ?? 2 );
	$div     = 10 ** $minor;
	$regular = round( (int) ( $item['prices']['regular_price'] ?? 0 ) / $div );
	$sale    = round( (int) ( $item['prices']['sale_price'] ?? 0 ) / $div );
	$on_sale = ! empty( $item['on_sale'] ) && $sale > 0 && $sale < $regular;
	$stock   = ! empty( $item['is_in_stock'] ) ? 'instock' : 'outofstock';
	if ( $regular <= 0 || empty( $item['is_purchasable'] ) ) {
		// Linea ga ne prodaje (cena 0): kod nas nema na stanju, a novi se ne pravi.
		$stock = 'outofstock';
		if ( ! $product_id ) {
			return array( 'status' => 'preskoceno' );
		}
		$product = wc_get_product( $product_id );
		if ( $product && 'instock' === $product->get_stock_status() ) {
			$product->set_stock_status( 'outofstock' );
			$product->save();
			return array( 'status' => 'upareno', 'stats' => array( 'upareno', 'ugaseno' ), 'product_id' => $product_id );
		}
		return array( 'status' => 'upareno', 'product_id' => $product_id );
	}

	/* ---------- Postojeći: cena, akcija, stanje ---------- */
	if ( $product_id ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return array( 'status' => 'greske', 'note' => 'Proizvod #' . $product_id . ' ne postoji.' );
		}
		$stats = array( 'upareno' );
		$note  = '';
		if ( carevna_opis_needs_update( $product ) ) {
			carevna_opis_apply( $product, carevna_opis_build( $item, $map ) );
			$stats[] = 'opis';
		}
		if ( ! $product->get_meta( '_carevna_izvor_oznake' ) ) {
			$product->update_meta_data( '_carevna_izvor_oznake', carevna_linea_tags( $item ) );
			$stats[] = 'oznake';
		}
		// Kvalitet (Italija, laboratorije, voda…) i za ručno prepravljene opise, za bedževe na strani proizvoda.
		$kvalitet = carevna_opis_quality( carevna_opis_brand( $item ), wp_strip_all_tags( (string) ( $item['description'] ?? '' ) . ' ' . (string) ( $item['short_description'] ?? '' ) ), (array) $map['materials'] );
		if ( (array) $product->get_meta( '_carevna_kvalitet' ) !== $kvalitet ) {
			$product->update_meta_data( '_carevna_kvalitet', $kvalitet );
			$stats[] = 'kvalitet';
		}
		$stil = carevna_linea_stil( $item );
		if ( (array) $product->get_meta( '_carevna_stil' ) !== $stil ) {
			$product->update_meta_data( '_carevna_stil', $stil );
			$stats[] = 'stil';
		}
		$old   = (float) $product->get_regular_price();
		if ( $old > 0 && abs( $regular - $old ) / $old > 0.5 ) {
			$note = sprintf( 'Cena bi se promenila sa %s na %s din (više od 50%%), nije upisana.', wc_format_decimal( $old, 0 ), wc_format_decimal( $regular, 0 ) );
		} elseif ( (float) $regular !== $old || ( $on_sale ? (float) $sale : 0.0 ) !== (float) $product->get_sale_price() ) {
			$product->set_regular_price( (string) $regular );
			$product->set_sale_price( $on_sale ? (string) $sale : '' );
			$stats[] = 'cena';
		}
		if ( $product->get_stock_status() !== $stock ) {
			$stats[] = 'instock' === $stock ? 'vraceno' : 'ugaseno';
			$product->set_stock_status( $stock );
		}
		if ( function_exists( 'carevna_seo_assign' ) && carevna_seo_assign( $product, false ) ) {
			$stats[] = 'kategorije';
		}
		if ( count( $stats ) > 1 ) {
			$product->save();
		}
		return array( 'status' => 'upareno', 'stats' => $stats, 'note' => $note, 'product_id' => $product_id );
	}

	/* ---------- Novi proizvod (samo ako je na stanju, da ne vučemo fotke za ono što se ne prodaje) ---------- */
	if ( 'instock' !== $stock ) {
		return array( 'status' => 'preskoceno' );
	}
	if ( ! empty( $state['limit_new'] ) && (int) ( $state['stats']['novo'] ?? 0 ) >= (int) $state['limit_new'] ) {
		return array( 'status' => 'preskoceno' );
	}
	carevna_linea_ensure_terms();

	$code = carevna_linea_code( $item );
	$sku  = 'LN-' . $code;
	if ( wc_get_product_id_by_sku( $sku ) ) {
		$sku .= '-' . (int) $item['id'];
	}

	$product = new WC_Product_Simple();
	$product->set_name( carevna_linea_unique_name( carevna_linea_product_name( $item, $map ), (int) $item['id'] ) );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'hidden' ); // U katalogu tek kad stignu fotke (carevna_sync_import_images).
	carevna_opis_apply( $product, carevna_opis_build( $item, $map ) ); // Naš tekst, ne Linea opis (SEO).
	$product->set_sku( $sku );
	$product->set_regular_price( (string) $regular );
	$product->set_sale_price( $on_sale ? (string) $sale : '' );
	$product->set_manage_stock( false );
	$product->set_stock_status( $stock );
	$product->set_category_ids( carevna_term_ids( 'product_cat', $map['cats'] ) );
	if ( $map['materials'] && taxonomy_exists( 'pa_materijal' ) ) {
		$product->set_attributes( array( carevna_product_attribute( 'materijal', carevna_term_ids( 'pa_materijal', $map['materials'] ), false, 0 ) ) );
	}

	// Fotke: sve osim banera brenda; uvoze se posebno (sporo je), redom kao kod Linee.
	$images = array();
	foreach ( (array) ( $item['images'] ?? array() ) as $image ) {
		$src = (string) ( $image['src'] ?? '' );
		if ( $src && ! preg_match( '/(guess|lotus|speranza|laura-?p|linea)[-_]?slika/i', $src ) ) {
			$images[] = esc_url_raw( $src );
		}
	}

	$product->update_meta_data( CAREVNA_SUPPLIER_META, carevna_linea_supplier_id() );
	$product->update_meta_data( '_carevna_linea_id', (int) $item['id'] );
	$product->update_meta_data( '_carevna_izvor_url', esc_url_raw( (string) ( $item['permalink'] ?? '' ) ) );
	$product->update_meta_data( '_carevna_izvor_naziv', sanitize_text_field( (string) $item['name'] ) );
	$product->update_meta_data( '_carevna_izvor_slike', array_values( array_unique( $images ) ) );
	$product->update_meta_data( '_carevna_izvor_oznake', carevna_linea_tags( $item ) );
	$product->update_meta_data( '_carevna_stil', carevna_linea_stil( $item ) );
	$product->update_meta_data( '_carevna_novo_od', time() );
	$product_id = $product->save();
	if ( function_exists( 'carevna_seo_assign' ) ) {
		carevna_seo_assign( $product );
	}

	if ( $images ) {
		carevna_sync_queue_images( $product_id );
	}

	$note = '';
	if ( 'variable' === ( $item['type'] ?? '' ) ) {
		$note = 'Kod Linee ima varijacije (veličine ili boje), uvezen je kao jedan proizvod sa najnižom cenom. Proveri.';
	} elseif ( ! $map['materials'] ) {
		$note = 'Materijal nije prepoznat, upiši ga ručno.';
	} elseif ( ! $images ) {
		$note = 'Nema fotke kod Linee.';
	}
	return array( 'status' => 'novo', 'stats' => array( 'novo' ), 'note' => $note, 'product_id' => $product_id );
}

/* ---------- Jedinstveni nazivi ---------- */

/**
 * Imena modela za komade bez svog naziva (kao Ana Luisa: "Minđuše Mila").
 * Samo ženska imena, da naziv ne obeća oblik koji komad nema.
 */
function carevna_linea_name_pool(): array {
	return array(
		'Mila', 'Lena', 'Sara', 'Iva', 'Nina', 'Tara', 'Maja', 'Vera', 'Zora', 'Lara', 'Mia', 'Ela', 'Dora', 'Kaja', 'Lea',
		'Nora', 'Una', 'Vida', 'Jana', 'Ina', 'Teodora', 'Milica', 'Jelena', 'Marija', 'Sofija', 'Katarina', 'Nevena', 'Danica',
		'Ljubica', 'Vesna', 'Jasmina', 'Lana', 'Petra', 'Eva', 'Hana', 'Neda', 'Olga', 'Bojana', 'Zlata', 'Dunja', 'Sanja',
		'Mina', 'Lola', 'Ivona', 'Anja', 'Klara', 'Ema', 'Irena', 'Natalija', 'Andrea', 'Vanja', 'Mira', 'Jovana', 'Gorana',
		'Iskra', 'Kosara', 'Milena', 'Rada', 'Sena', 'Stana', 'Tamara', 'Leja', 'Bianka', 'Cveta', 'Daria', 'Elena', 'Filipa',
		'Gala', 'Helena', 'Ilinka', 'Jagoda', 'Kristina', 'Ljilja', 'Magda', 'Nadica', 'Ognjena', 'Paula', 'Roksanda', 'Simona',
		'Tea', 'Anika', 'Valentina', 'Siena', 'Žaklina', 'Ariana', 'Bella', 'Jara', 'Delia', 'Emilija', 'Flora', 'Vila',
		'Ida', 'Julija', 'Kalina', 'Leona', 'Marta', 'Nikoleta', 'Oliva', 'Pavla', 'Rea', 'Sonja', 'Tina', 'Viktorija', 'Zoja',
		'Aida', 'Nika', 'Dana', 'Edita', 'Fani', 'Gordana', 'Isidora', 'Jelka', 'Kata', 'Lucija', 'Mara', 'Nela', 'Ruta',
		'Sava', 'Rina', 'Vasilija', 'Zana', 'Adriana', 'Branka', 'Desa', 'Ena', 'Gaja', 'Ivka', 'Kiara', 'Livija', 'Mona',
	);
}

/**
 * Vrsta na početku naziva ("Ženske minđuše", "Narukvica"...). Vraća [vrsta, ostatak] ili null.
 *
 * @param string $name Naziv.
 */
function carevna_linea_split_type( string $name ): ?array {
	if ( preg_match( '/^((?:Ženske |Ženska |Ženski |Muška |Muške |Muški |Srebrne |Srebrna |Srebrni |Zlatne |Zlatna |Zlatni )?(?:minđuše|narukvica|ogrlica|lančić|prsten|privezak|set|nanogica|pirsing|alke))(.*)$/iu', $name, $m ) ) {
		return array( $m[1], $m[2] );
	}
	return null;
}

/**
 * Da li je naziv samo vrsta i materijal, bez modela ("Minđuše sa pozlatom").
 *
 * @param string $name Naziv.
 */
function carevna_linea_is_generic_name( string $name ): bool {
	$parts = carevna_linea_split_type( $name );
	return $parts && (bool) preg_match( '/^( (sa pozlatom|od mesinga|od hirurškog čelika|od srebra|od zlata))?$/u', $parts[1] );
}

/**
 * Naziv koji već nosi neki drugi proizvod?
 *
 * @param string $name    Naziv.
 * @param int    $exclude Proizvod koji se ne računa.
 */
function carevna_linea_name_taken( string $name, int $exclude = 0 ): bool {
	global $wpdb;
	return (bool) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status <> 'trash' AND post_title = %s AND ID <> %d LIMIT 1", $name, $exclude ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Opšti naziv dobija ime modela, da u gridu ne stoji 79 puta "Minđuše sa pozlatom".
 * Ime se bira stabilno po ID-ju kod dobavljača i preskače već zauzeta.
 *
 * @param string $name     Naziv posle čišćenja.
 * @param int    $linea_id ID kod dobavljača.
 * @param int    $exclude  Proizvod koji se preimenuje (ne računa se kao zauzet).
 */
function carevna_linea_unique_name( string $name, int $linea_id, int $exclude = 0 ): string {
	if ( ! carevna_linea_is_generic_name( $name ) ) {
		return $name;
	}
	$parts = carevna_linea_split_type( $name );
	$pool  = carevna_linea_name_pool();
	$start = abs( crc32( 'naziv-' . $linea_id ) ) % count( $pool );
	for ( $i = 0; $i < count( $pool ); $i++ ) {
		$candidate = $parts[0] . ' ' . $pool[ ( $start + $i ) % count( $pool ) ] . $parts[1];
		if ( ! carevna_linea_name_taken( $candidate, $exclude ) ) {
			return $candidate;
		}
	}
	return $name;
}

/**
 * Proizvodi koji dele opšti naziv dobijaju ime modela (i nov slug), najviše $limit po pozivu.
 *
 * @param int $limit Koliko najviše u jednom zahtevu (hosting prekida duge zahteve).
 */
function carevna_linea_dedupe_names( int $limit = 30 ): int {
	global $wpdb;
	$rows    = $wpdb->get_results( "SELECT p.ID, p.post_title, m.meta_value AS linea FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_carevna_linea_id' WHERE p.post_type = 'product' AND p.post_status <> 'trash' ORDER BY p.ID" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$count   = array_count_values( wp_list_pluck( $rows, 'post_title' ) );
	$renamed = 0;
	foreach ( $rows as $row ) {
		if ( $count[ $row->post_title ] < 2 || ! carevna_linea_is_generic_name( $row->post_title ) ) {
			continue;
		}
		$new = carevna_linea_unique_name( $row->post_title, (int) $row->linea, (int) $row->ID );
		if ( $new === $row->post_title ) {
			continue;
		}
		wp_update_post(
			array(
				'ID'         => (int) $row->ID,
				'post_title' => $new,
				'post_name'  => sanitize_title( $new ),
			)
		);
		++$renamed;
		if ( $renamed >= $limit ) {
			break;
		}
	}
	return $renamed;
}

add_action(
	'admin_init',
	static function () {
		// Po 30 na svako otvaranje admina, dok ima posla (prvi pokušaj sa svima odjednom je hosting prekinuo).
		if ( (int) get_option( 'carevna_names_v', 0 ) >= 2 || wp_doing_ajax() ) {
			return;
		}
		if ( ! carevna_sync_try_lock( 'carevna_names_lock', 120 ) ) {
			return;
		}
		$renamed = carevna_linea_dedupe_names( 30 );
		carevna_sync_unlock( 'carevna_names_lock' );
		if ( $renamed < 30 ) {
			update_option( 'carevna_names_v', 2 );
		}
	}
);
