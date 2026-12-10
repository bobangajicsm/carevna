<?php
/**
 * Naši opisi proizvoda: Linea tekst se ne kopira (isti tekst na dva sajta Google ne voli).
 * Iz Linea podataka uzimamo samo činjenice (vrsta, materijal, mere, boja, kamen, motiv)
 * i od njih pravimo svoj tekst. Kad Tijana prepravi opis u adminu, sinhronizacija ga više ne dira.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

// Povećaj kad se promene šabloni: sinhronizacija tada prepiše automatske opise (ne i ručne).
const CAREVNA_OPIS_V = 1;

/**
 * Činjenice iz Linea opisa: "Materijal: Srebro 925 / Dužina: 40+5cm" → ['materijal' => 'Srebro 925', 'duzina' => '40+5cm'].
 *
 * @param string $html Opis kod Linee.
 */
function carevna_opis_specs( string $html ): array {
	$text  = html_entity_decode( wp_strip_all_tags( str_replace( array( '<br', '</p>', '</li>', '</div>' ), array( "\n<br", "</p>\n", "</li>\n", "</div>\n" ), $html ) ), ENT_QUOTES, 'UTF-8' );
	$specs = array();
	foreach ( preg_split( '/\R|•/u', $text ) as $line ) {
		if ( preg_match( '/^\s*([\p{L} ]{3,40}?)\s*:\s*(.{1,60}?)\s*$/u', $line, $m ) ) {
			$key = sanitize_title( $m[1] );
			if ( ! isset( $specs[ $key ] ) && '' !== trim( $m[2] ) ) {
				$specs[ $key ] = trim( preg_replace( '/\s+/', ' ', $m[2] ) );
			}
		}
	}
	return $specs;
}

/**
 * Detalji za rečenicu: motiv, kamen i boja ("u obliku deteline sa cirkonima u zlatnoj boji").
 *
 * @param string $text Opis i kratak opis kod Linee, bez HTML-a.
 * @param array  $specs Činjenice.
 */
function carevna_opis_feature( string $text, array $specs ): string {
	$low   = mb_strtolower( $text . ' ' . implode( ' ', $specs ) );
	$parts = array();
	$second = '(?: (?!ukrašen|optočen|sa\b|i\b|od\b|u\b)[\p{L}]{3,12})?';
	if ( preg_match( '/u obliku ([\p{L}]{3,20}' . $second . ')/u', $low, $m ) ) {
		$parts[] = 'u obliku ' . $m[1];
	} elseif ( preg_match( '/(?:sa |s )?motivom ([\p{L}]{3,20}' . $second . ')/u', $low, $m ) ) {
		$parts[] = 'sa motivom ' . $m[1];
	} elseif ( preg_match( '/simbol(?:om)? (beskonačnosti|ljubavi|sreće|večnosti)/u', $low, $m ) ) {
		$parts[] = 'sa simbolom ' . $m[1];
	}
	if ( false !== strpos( $low, 'swarovski' ) ) {
		$parts[] = 'sa Swarovski kristalom';
	} elseif ( false !== strpos( $low, 'cirkon' ) ) {
		$parts[] = 'sa cirkonima';
	} elseif ( false !== strpos( $low, 'sedef' ) ) {
		$parts[] = 'sa sedefom';
	} elseif ( false !== strpos( $low, 'emajl' ) ) {
		$parts[] = 'sa emajlom';
	}
	if ( preg_match( '/rose gold|roze zlat/u', $low ) ) {
		$parts[] = 'u rose gold boji';
	} elseif ( preg_match( '/žutog zlata|boji zlata|zlatna|gold boj|pozlat/u', $low ) && false === strpos( $low, 'srebro 925' ) && false === strpos( $low, 'zlato 585' ) ) {
		$parts[] = 'u zlatnoj boji';
	} elseif ( preg_match( '/boji srebra|silver/u', $low ) ) {
		$parts[] = 'u srebrnoj boji';
	}
	return implode( ' ', $parts );
}

/**
 * Bira varijantu teksta stabilno po proizvodu (isti proizvod uvek dobija isti tekst).
 *
 * @param array $options Varijante.
 * @param int   $seed    ID proizvoda kod dobavljača.
 * @param int   $salt    Za različite rečenice istog proizvoda.
 */
function carevna_opis_pick( array $options, int $seed, int $salt = 0 ): string {
	return $options[ abs( crc32( $seed . '-' . $salt ) ) % count( $options ) ];
}

/**
 * Naš opis i kratak opis.
 *
 * @param array $item Proizvod iz Store API-ja.
 * @param array $map  Rezultat carevna_linea_map() (kategorije i materijali).
 * @return array ['description' => html, 'short' => html]
 */
function carevna_opis_build( array $item, array $map ): array {
	$seed  = (int) ( $item['id'] ?? 0 );
	$specs = carevna_opis_specs( (string) ( $item['description'] ?? '' ) );
	$short = (string) ( $item['short_description'] ?? '' );
	if ( false !== stripos( $short, 'STAINLESS STEEL' ) ) {
		$short = ''; // Opšti Linea tekst o kolekciji, ne govori ništa o ovom komadu.
	}
	$raw   = wp_strip_all_tags( (string) ( $item['description'] ?? '' ) . ' ' . $short );
	$feat  = carevna_opis_feature( $raw, $specs );
	$cats  = (array) $map['cats'];
	$type  = $cats[0] ?? 'ogrlice';
	$men   = in_array( 'za-njega', $cats, true );
	$name  = mb_strtolower( (string) ( $item['name'] ?? '' ) );
	if ( 'ogrlice' === $type && false !== strpos( $name, 'lanč' ) ) {
		$type = 'lancic';
	}

	$intros = array(
		'mindjuse'  => array(
			'Minđuše %s koje idu i uz farmerke i uz haljinu.',
			'Nežne minđuše %s, upadljive taman koliko treba i lagane za ceo dan.',
			'Minđuše %s za posao, kafu i izlazak, bez razmišljanja šta uz šta ide.',
		),
		'ogrlice'   => array(
			'Ogrlica %s koja se nosi sama ili uz još jedan tanji lančić.',
			'Ogrlica %s koja daje završni detalj svakom izrezu.',
			'Ogrlica %s koju ćeš nositi više nego što misliš.',
		),
		'lancic'    => array(
			'Lančić %s koji se nosi sam ili u slojevima sa još jednim.',
			'Tanak lančić %s, lep detalj uz košulju, majicu ili haljinu.',
			'Lančić %s koji se ne skida, od jutra do večeri.',
		),
		'narukvice' => array(
			'Narukvica %s koja se lepo slaže uz sat ili druge narukvice.',
			'Narukvica %s za svaki dan, dovoljno nežna da se nosi uz sve.',
			'Narukvica %s koja ruku čini sređenom i bez prstenja i sata.',
		),
		'prstenje'  => array(
			'Prsten %s za svakodnevno nošenje.',
			'Prsten %s koji se nosi sam ili uz još jedan tanji.',
			'Prsten %s, mali detalj koji se primeti na svakoj fotki.',
		),
		'privesci'  => array(
			'Privezak %s koji staviš na svoj omiljeni lančić.',
			'Privezak %s, lep i kao mali poklon sa značenjem.',
		),
		'setovi'    => array(
			'Set %s: komadi koji se slažu, pa ne moraš ništa da kombinuješ.',
			'Set %s, spreman za poklon u jednoj kutijici.',
		),
		'pirsing'   => array(
			'Pirsing %s, mali i diskretan.',
			'Pirsing %s za svakodnevno nošenje.',
		),
	);
	$intro = sprintf( carevna_opis_pick( $intros[ $type ] ?? $intros['ogrlice'], $seed, 1 ), $feat );
	if ( $men ) {
		$intro = sprintf( carevna_opis_pick( array( 'Muški nakit %s, jednostavan i muževan.', 'Muški komad %s koji se nosi svaki dan, i kao poklon za njega.' ), $seed, 1 ), $feat );
	}
	$intro = trim( preg_replace( '/\s+([,.:])/', '$1', preg_replace( '/\s+/', ' ', $intro ) ) );

	$low      = mb_strtolower( $raw . ' ' . implode( ' ', $specs ) );
	$material = array();
	if ( in_array( 'hirurski-celik', $map['materials'], true ) ) {
		$material[] = carevna_opis_pick(
			array(
				'Hirurški čelik ne tamni, ne zeleni kožu i ne smetaju mu voda ni parfem, pa može da se nosi svaki dan.',
				'Od hirurškog čelika je, pa ne menja boju i ne izaziva alergiju ni posle više meseci nošenja.',
			),
			$seed,
			2
		);
		if ( false !== strpos( $low, 'pozlata 18' ) ) {
			$material[] = 'Pozlata od 18 karata daje mu topao zlatni sjaj.';
		}
	} elseif ( in_array( 'mesing', $map['materials'], true ) ) {
		$material[] = 'Materijal je mesing sa pozlatom, pa ima topao zlatni sjaj. Da sjaj potraje, skini ga pre tuširanja, plivanja i teretane.';
	} elseif ( in_array( 'srebro-925', $map['materials'], true ) ) {
		$material[] = false !== strpos( $low, 'rodinir' )
			? 'Srebro 925 je rodinirano, pa duže zadržava sjaj. Ako vremenom potamni, obriši ga mekom krpicom.'
			: 'Srebro 925. Ako vremenom potamni, obriši ga mekom krpicom i vratiće sjaj.';
	} elseif ( in_array( 'zlato', $map['materials'], true ) ) {
		$material[] = preg_match( '/585|14 ?k/u', $low )
			? 'Zlato 585 (14 karata), komad koji traje godinama.'
			: 'Pravo zlato, komad koji traje godinama.';
	}
	if ( in_array( 'swarovski-kristal', $map['materials'], true ) || false !== strpos( $low, 'swarovski' ) ) {
		$material[] = 'Swarovski kristal se lepo presijava na dnevnom svetlu.';
	}

	// Mere, našim rečima.
	$labels = array(
		'duzina'             => 'Dužina',
		'duzina-minduse'     => 'Dužina minđuše',
		'duzina-cele-minduse' => 'Dužina minđuše',
		'duzina-narukvice'   => 'Dužina',
		'precnik'            => 'Prečnik',
		'precnik-alke'       => 'Prečnik alke',
		'sirina'             => 'Širina',
		'sirina-alke'        => 'Širina alke',
		'sirina-narukvice'   => 'Širina',
		'sirina-prednjeg-dela' => 'Širina',
		'sirina-prednjeg-najsireg-dela' => 'Širina',
		'velicina'           => 'Veličina',
		'velicina-priveska'  => 'Privezak',
		'velicina-priveska-na-minduse' => 'Privezak',
		'velicina-kristala'  => 'Kristal',
		'unutrasnji-obim'    => 'Unutrašnji obim (veličina)',
		'unutrasnji-obim-narukvice' => 'Unutrašnji obim',
		'tezina'             => 'Težina',
		'gramaza'            => 'Težina',
		'debljina'           => 'Debljina',
		'boja'               => 'Boja',
	);
	$list = array();
	$mat_names = array(
		'hirurski-celik'    => 'Hirurški čelik',
		'mesing'            => 'Mesing sa pozlatom',
		'srebro-925'        => 'Srebro 925',
		'zlato'             => 'Zlato',
		'swarovski-kristal' => 'Swarovski kristal',
	);
	$mats = array_values( array_intersect_key( $mat_names, array_flip( $map['materials'] ) ) );
	if ( $mats ) {
		$list[] = '<li><strong>Materijal:</strong> ' . esc_html( implode( ', ', $mats ) ) . '</li>';
	}
	$used = array();
	foreach ( $specs as $key => $value ) {
		if ( isset( $labels[ $key ] ) && ! isset( $used[ $labels[ $key ] ] ) ) {
			$used[ $labels[ $key ] ] = true;
			$value  = preg_replace( '/(\d)\s*(cm|mm|gr|g)\b/u', '$1 $2', $value );
			$list[] = '<li><strong>' . esc_html( $labels[ $key ] ) . ':</strong> ' . esc_html( $value ) . '</li>';
		}
	}

	$closing = carevna_opis_pick(
		array(
			'Stiže u Carevna poklon kutijici, pa je spremno za poklon.',
			'Pakujemo ga u poklon kutijicu, bez doplate.',
			'Dolazi u našoj poklon kutijici, za tebe ili za nekog posebnog.',
		),
		$seed,
		3
	);

	$html  = '<p>' . esc_html( $intro ) . ( $material ? ' ' . esc_html( implode( ' ', $material ) ) : '' ) . '</p>';
	$html .= $list ? '<ul>' . implode( '', $list ) . '</ul>' : '';
	$html .= '<p>' . esc_html( $closing ) . '</p>';

	return array(
		'description' => $html,
		'short'       => '<p>' . esc_html( $intro ) . '</p>',
	);
}

/**
 * Upiši naš opis na proizvod (i zapamti da je automatski, da znamo kad ga je neko ručno menjao).
 *
 * @param WC_Product $product Proizvod.
 * @param array      $opis    Rezultat carevna_opis_build().
 */
function carevna_opis_apply( WC_Product $product, array $opis ) {
	$product->set_description( $opis['description'] );
	$product->set_short_description( $opis['short'] );
	$product->update_meta_data( '_carevna_opis_v', CAREVNA_OPIS_V );
	$product->update_meta_data( '_carevna_opis_hash', md5( $opis['description'] ) );
}

/**
 * Automatski opis koji niko nije ručno menjao i čiji je šablon stariji (sinhronizacija ga obnavlja).
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_opis_needs_update( WC_Product $product ): bool {
	return ! $product->get_meta( '_carevna_opis_rucno' ) && (int) $product->get_meta( '_carevna_opis_v' ) < CAREVNA_OPIS_V;
}

// Kad se opis ručno promeni u adminu, sinhronizacija ga više ne dira.
add_action(
	'woocommerce_admin_process_product_object',
	static function ( $product ) {
		$hash = (string) $product->get_meta( '_carevna_opis_hash' );
		if ( $hash && md5( (string) $product->get_description() ) !== $hash ) {
			$product->update_meta_data( '_carevna_opis_rucno', 1 );
		}
	},
	50
);
