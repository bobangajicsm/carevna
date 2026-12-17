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
const CAREVNA_OPIS_V = 5;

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
function carevna_opis_feature( string $text, array $specs, string $color = '' ): string {
	$low   = mb_strtolower( carevna_opis_strip_xref( $text ) . ' ' . implode( ' ', $specs ) );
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
	$labels = array(
		'rose'    => 'u rose gold boji',
		'zlatna'  => 'u zlatnoj boji',
		'srebrna' => 'u srebrnoj boji',
	);
	if ( isset( $labels[ $color ] ) ) {
		$parts[] = $labels[ $color ];
	}
	return implode( ' ', $parts );
}

/**
 * Rečenice kod Linee o drugoj varijanti („Isti model u gold boji“) ne govore o ovom komadu.
 */
function carevna_opis_xref_pattern(): string {
	return '/(?:isti model|dostupn\w* (?:je )?i|postoji i|može i|takođe i?)[^.|•\n]*?u (rose gold|roze zlatnoj|gold|zlatnoj|silver|srebrnoj)\s*boji/iu';
}

function carevna_opis_strip_xref( string $text ): string {
	return (string) preg_replace( carevna_opis_xref_pattern(), ' ', $text );
}

/**
 * Boja ovog komada: zlatna, srebrna, rose ili '' kad nije sigurno.
 * Redom: provereno na fotki, naziv kod Linee (GOLD), opis bez rečenica o drugoj varijanti.
 *
 * @param array  $item  Proizvod iz Store API-ja.
 * @param string $raw   Opis i kratak opis kod Linee, bez HTML-a.
 * @param array  $specs Činjenice.
 */
function carevna_opis_color( array $item, string $raw, array $specs ): string {
	$checked = function_exists( 'carevna_linea_boje' ) ? carevna_linea_boje() : array();
	if ( isset( $checked[ (int) ( $item['id'] ?? 0 ) ] ) ) {
		return $checked[ (int) $item['id'] ];
	}
	$name = mb_strtoupper( html_entity_decode( (string) ( $item['name'] ?? '' ), ENT_QUOTES, 'UTF-8' ) );
	if ( false !== strpos( $name, 'ROSE GOLD' ) ) {
		return 'rose';
	}
	if ( preg_match( '/\bGOLD\b/u', $name ) ) {
		return 'zlatna';
	}
	$others = array();
	if ( preg_match_all( carevna_opis_xref_pattern(), $raw, $m ) ) {
		foreach ( $m[1] as $word ) {
			$word     = mb_strtolower( $word );
			$others[] = ( false !== strpos( $word, 'rose' ) || false !== strpos( $word, 'roze' ) ) ? 'rose' : ( in_array( $word, array( 'gold', 'zlatnoj' ), true ) ? 'zlatna' : 'srebrna' );
		}
	}
	$low   = mb_strtolower( carevna_opis_strip_xref( $raw ) . ' ' . implode( ' ', $specs ) );
	$color = '';
	if ( preg_match( '/rose gold|roze zlat/u', $low ) ) {
		$color = 'rose';
	} elseif ( false !== strpos( $low, 'mesing' ) && false !== strpos( $low, 'pozlat' ) ) {
		$color = 'zlatna';
	} elseif ( false !== strpos( $low, 'mesing' ) && false !== strpos( $low, 'rodij' ) ) {
		$color = 'srebrna';
	} elseif ( preg_match( '/žutog zlata|boji zlata|zlatna|gold boj|pozlat/u', $low ) && false === strpos( $low, 'srebro 925' ) && false === strpos( $low, 'zlato 585' ) ) {
		$color = 'zlatna';
	} elseif ( preg_match( '/boji srebra|silver/u', $low ) ) {
		$color = 'srebrna';
	}
	// Ako tekst kaže istu boju kao „isti model u ... boji“, tekst je prepisan sa druge varijante.
	return in_array( $color, $others, true ) ? '' : $color;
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
 * Brend komada iz Lineinih kategorija ("LAURA P minđuše" → laura-p, "LINEA narukvice" → linea).
 * Kod Linee nijedan proizvod nema dva brenda; ako se ikad desi, jači brend ide pre LINEA.
 *
 * @param array $item Proizvod iz Store API-ja.
 */
function carevna_opis_brand( array $item ): string {
	$brands = array(
		'SPERANZA' => 'speranza',
		'LAURA P'  => 'laura-p',
		'GUESS'    => 'guess',
		'LOTUS'    => 'lotus',
		'FESTINA'  => 'festina',
		'LINEA'    => 'linea',
	);
	$found = '';
	foreach ( (array) ( $item['categories'] ?? array() ) as $cat ) {
		$name = mb_strtoupper( html_entity_decode( (string) ( $cat['name'] ?? '' ), ENT_QUOTES, 'UTF-8' ) );
		foreach ( $brands as $prefix => $slug ) {
			if ( 0 === strpos( $name, $prefix ) ) {
				if ( 'linea' !== $slug ) {
					return $slug;
				}
				$found = $slug;
			}
		}
	}
	return $found;
}

/**
 * Rečenice o brendu, poreklu i laboratorijskim ispitivanjima, samo kad to piše kod Linee.
 *
 * @param string $brand Brend iz carevna_opis_brand().
 * @param string $raw   Ceo Linea tekst (opis + kratak opis), bez HTML-a.
 * @return array ['origin' => rečenica, 'lab' => rečenica, 'short' => za kratak opis, 'li' => red u listi]
 */
function carevna_opis_brand_lines( string $brand, string $raw ): array {
	$low = mb_strtolower( $raw );
	$out = array( 'origin' => '', 'lab' => '', 'short' => '', 'li' => '' );
	switch ( $brand ) {
		case 'speranza':
			$out['origin'] = 'Proizveden u Italiji: kolekcija Speranza se ručno izrađuje kod italijanskih majstora u gradiću San Zenone degli Ezzelini (Veneto), od prvog dela do gotovog komada, a dizajnirana je u saradnji sa italijanskim dizajnerima.';
			$out['short']  = 'Dizajn i ručna izrada iz Italije.';
			$out['li']     = 'Speranza, dizajn i ručna izrada u Italiji';
			break;
		case 'laura-p':
			$out['origin'] = 'Dizajniran u Italiji: Laura P je italijanski brend nakita nastao u zlatarskom centru Oromare u Napulju, na spoju sveta mode i italijanske zlatarske tradicije, i danas se prodaje u više od 500 zlatara u Italiji i svetu.';
			$out['short']  = 'Dizajn iz Italije.';
			$out['li']     = 'Laura P, Italija';
			break;
		case 'guess':
			$out['origin'] = 'Originalni GUESS nakit.';
			$out['li']     = 'GUESS';
			break;
		case 'lotus':
			$out['origin'] = 'Originalni Lotus nakit.';
			$out['li']     = 'Lotus';
			break;
		case 'festina':
			$out['origin'] = 'Originalni Festina nakit.';
			$out['li']     = 'Festina';
			break;
		case 'linea':
			$out['origin'] = 'Iz kolekcije Linea.';
			$out['li']     = 'Linea';
			break;
	}
	if ( false !== strpos( $low, 'laborator' ) ) {
		if ( 'speranza' === $brand ) {
			$out['lab'] = 'Bezbednost za nošenje potvrđena je ispitivanjima u dve laboratorije, evropskoj i domaćoj, pa nije štetan za kožu.';
		} elseif ( 'laura-p' === $brand ) {
			$out['lab'] = 'Nakit je hipoalergen i ispitan u dve laboratorije, domaćoj i međunarodnoj, u skladu sa standardima Evropske unije, pa nije štetan za kožu.';
		} elseif ( false !== strpos( $low, 'zdravstveni sertifikat' ) ) {
			$out['lab'] = ( 'linea' === $brand ? 'Kolekcija Linea' : 'Kolekcija' ) . ' prošla je analize u dve laboratorije, svetski priznatoj stranoj i našoj nacionalnoj, i ima zdravstveni sertifikat. Nije štetna za kožu i može da se nosi i kad je koža osetljiva.';
		} else {
			$out['lab'] = ( 'linea' === $brand ? 'Kolekcija Linea prošla je' : 'Nakit je prošao' ) . ' ispitivanja u dve laboratorije, domaćoj i stranoj, pa nije štetan za kožu.';
		}
		if ( 'linea' === $brand ) {
			$out['origin'] = ''; // Ime kolekcije je već u rečenici o laboratorijama.
		}
	}
	return $out;
}

/**
 * Činjenice o kvalitetu iz Linea teksta, za opis, bedževe i "Kvalitet i sertifikat" na strani proizvoda.
 * Samo ono što piše kod Linee za ovaj komad (ništa ne izmišljamo).
 *
 * @param string $brand     Brend iz carevna_opis_brand().
 * @param string $raw       Ceo Linea tekst (opis + kratak opis), bez HTML-a.
 * @param array  $materials Naši materijali (slugovi).
 * @return string[] Ključevi: dizajn-italija, izrada-italija, laboratorije, hipoalergen, sertifikat, voda, ne-tamni.
 */
function carevna_opis_quality( string $brand, string $raw, array $materials ): array {
	$low = mb_strtolower( $raw );
	$q   = array();
	if ( in_array( $brand, array( 'laura-p', 'speranza' ), true ) ) {
		$q[] = 'dizajn-italija';
	}
	if ( 'speranza' === $brand ) {
		$q[] = 'izrada-italija';
	}
	if ( false !== strpos( $low, 'laborator' ) ) {
		$q[] = 'laboratorije';
	}
	if ( false !== strpos( $low, 'hipoalerg' ) ) {
		$q[] = 'hipoalergen';
	}
	if ( false !== strpos( $low, 'zdravstveni sertifikat' ) || false !== strpos( $low, 'sertifikovan' ) ) {
		$q[] = 'sertifikat';
	}
	if ( in_array( 'hirurski-celik', $materials, true ) && preg_match( '/otpor\w*(?: je)? na vodu|vodootpor/u', $low ) ) {
		$q[] = 'voda';
	}
	if ( in_array( 'hirurski-celik', $materials, true ) && false !== strpos( $low, 'ne tamni' ) ) {
		$q[] = 'ne-tamni';
	}
	return $q;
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
	$full  = wp_strip_all_tags( (string) ( $item['description'] ?? '' ) . ' ' . $short );
	$brand = carevna_opis_brand_lines( carevna_opis_brand( $item ), $full );
	if ( false !== stripos( $short, 'STAINLESS STEEL' ) ) {
		$short = ''; // Opšti Linea tekst o kolekciji, ne govori ništa o ovom komadu.
	}
	$raw   = wp_strip_all_tags( (string) ( $item['description'] ?? '' ) . ' ' . $short );
	$color = carevna_opis_color( $item, $raw, $specs );
	$feat  = carevna_opis_feature( $raw, $specs, $color );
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

	$low      = mb_strtolower( carevna_opis_strip_xref( $raw ) . ' ' . implode( ' ', $specs ) );
	$material = array();
	$mesing   = 'Mesing';
	if ( false !== strpos( $low, 'pozlat' ) && 'srebrna' !== $color ) {
		$mesing = 'Mesing sa pozlatom';
	} elseif ( false !== strpos( $low, 'rodij' ) && ! in_array( $color, array( 'zlatna', 'rose' ), true ) ) {
		$mesing = 'Mesing sa rodijumskom prevlakom';
	}
	$quality = carevna_opis_quality( carevna_opis_brand( $item ), $full, (array) $map['materials'] );
	if ( in_array( 'hirurski-celik', $map['materials'], true ) ) {
		$material[] = carevna_opis_pick(
			array(
				'Hirurški čelik ne tamni, ne zeleni kožu i ne smetaju mu voda ni parfem, pa može da se nosi svaki dan.',
				'Od hirurškog čelika je, pa ne menja boju i ne izaziva alergiju ni posle više meseci nošenja.',
			),
			$seed,
			2
		);
		if ( in_array( 'voda', $quality, true ) ) {
			$material[] = 'Otporan je na vodu, pa sme da se kvasi: ne moraš da ga skidaš kad pereš ruke, tuširaš se ili ideš na bazen i more.';
		}
		if ( false !== strpos( $low, 'pozlata 18' ) && in_array( $color, array( '', 'zlatna' ), true ) ) {
			$material[] = 'Pozlata od 18 karata daje mu topao zlatni sjaj.';
		}
	} elseif ( in_array( 'mesing', $map['materials'], true ) ) {
		$shine = array(
			'Mesing sa pozlatom'              => 'Materijal je mesing sa pozlatom, pa ima topao zlatni sjaj.',
			'Mesing sa rodijumskom prevlakom' => 'Materijal je mesing sa rodijumskom prevlakom, pa ima hladan srebrni sjaj.',
			'Mesing'                          => 'Materijal je mesing' . ( array( 'srebrna' => ' srebrne boje.', 'zlatna' => ' zlatne boje.', 'rose' => ' u rose gold boji.' )[ $color ] ?? '.' ),
		);
		$material[] = $shine[ $mesing ] . ' Da sjaj potraje, skini ga pre tuširanja, plivanja i teretane.';
	} elseif ( in_array( 'srebro-925', $map['materials'], true ) ) {
		$material[] = false !== strpos( $low, 'rodinir' ) && ! in_array( $color, array( 'zlatna', 'rose' ), true )
			? 'Srebro 925 je rodinirano, pa duže zadržava sjaj. Ako vremenom potamni, obriši ga mekom krpicom.'
			: 'Srebro 925. Ako vremenom potamni, obriši ga mekom krpicom i vratiće sjaj.';
		$material[] = 'Srebro je finoće 925 i ima državni žig i garanciju autentičnosti.';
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
		'mesing'            => $mesing,
		'srebro-925'        => 'Srebro 925',
		'zlato'             => 'Zlato',
		'swarovski-kristal' => 'Swarovski kristal',
	);
	$mats = array_values( array_intersect_key( $mat_names, array_flip( $map['materials'] ) ) );
	if ( $brand['li'] ) {
		$list[] = '<li><strong>Brend:</strong> ' . esc_html( $brand['li'] ) . '</li>';
	}
	if ( $mats ) {
		// Materijal vodi na Vikipediju (pouzdan spoljni izvor, i za Rank Math ocenu).
		$wiki  = array(
			'hirurski-celik' => 'https://sr.wikipedia.org/wiki/Нерђајући_челик',
			'mesing'         => 'https://sr.wikipedia.org/wiki/Месинг',
			'srebro-925'     => 'https://sr.wikipedia.org/wiki/Сребро',
			'zlato'          => 'https://sr.wikipedia.org/wiki/Злато',
		);
		$parts = array();
		foreach ( array_intersect_key( $mat_names, array_flip( $map['materials'] ) ) as $slug => $label ) {
			$parts[] = isset( $wiki[ $slug ] ) ? '<a href="' . esc_url( $wiki[ $slug ] ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>' : esc_html( $label );
		}
		$list[] = '<li><strong>Materijal:</strong> ' . implode( ', ', $parts ) . '</li>';
	}
	if ( in_array( 'izrada-italija', $quality, true ) ) {
		$list[] = '<li><strong>Poreklo:</strong> dizajniran i ručno izrađen u Italiji</li>';
	} elseif ( in_array( 'dizajn-italija', $quality, true ) ) {
		$list[] = '<li><strong>Dizajn:</strong> Italija</li>';
	}
	if ( in_array( 'laboratorije', $quality, true ) ) {
		$list[] = '<li><strong>Ispitan:</strong> u dve laboratorije, domaćoj i stranoj' . ( in_array( 'sertifikat', $quality, true ) ? ', sa sertifikatom' : '' ) . '</li>';
	}
	if ( in_array( 'hipoalergen', $quality, true ) ) {
		$list[] = '<li><strong>Hipoalergen:</strong> da, nije štetan za kožu</li>';
	}
	if ( in_array( 'voda', $quality, true ) ) {
		$list[] = '<li><strong>Otporan na vodu:</strong> da, može da se kvasi</li>';
	}
	$used = array();
	foreach ( $specs as $key => $value ) {
		if ( isset( $labels[ $key ] ) && ! isset( $used[ $labels[ $key ] ] ) && ( 'boja' === $key || preg_match( '/\d/', $value ) ) ) {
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

	// Kako se nosi: jedna rečenica po vrsti nakita, da opis ne bude štur.
	$styling = array(
		'mindjuse'  => array(
			'Uz kosu skupljenu u rep ili punđu minđuše dolaze do izražaja, a uz raspuštenu kosu daju diskretan sjaj.',
			'Lepo stoje i same i uz još jednu manju minđušu, ako imaš više rupica.',
		),
		'ogrlice'   => array(
			'Najlepše stoji uz V izrez i košulju otkopčanu do grudi, a uz rolku je nosi preko džempera.',
			'Može da se nosi sama ili u slojevima, uz jedan kraći ili duži lančić.',
		),
		'lancic'    => array(
			'Najlepše stoji uz V izrez, a može da se kombinuje sa još jednim kraćim ili dužim lančićem.',
			'Nosi ga sam za minimalistički izgled ili u slojevima sa privescima.',
		),
		'narukvice' => array(
			'Kombinuj je sa satom ili sa još jednom tanjom narukvicom na istoj ruci.',
			'Nosi je samu za nežan izgled ili u kombinaciji sa još dve-tri narukvice.',
		),
		'prstenje'  => array(
			'Nosi ga sam na kažiprstu ili srednjem prstu, ili u kombinaciji sa još jednim tanjim prstenom.',
			'Lepo se slaže sa drugim prstenjem iste boje, za moderan izgled.',
		),
		'privesci'  => array( 'Stavi ga na tanak lančić ili narukvicu, sam ili uz još jedan privezak.' ),
		'setovi'    => array( 'Komadi mogu da se nose i zajedno i posebno, pa dobijaš više kombinacija.' ),
		'pirsing'   => array( 'Mali je i diskretan, pa se nosi i za posao i za svaki dan.' ),
	);
	$style_line = carevna_opis_pick( $styling[ $type ] ?? $styling['ogrlice'], $seed, 4 );

	// Veza ka kategoriji (interna veza): "Pogledaj još modela u kategoriji Minđuše."
	$cat_link = '';
	$cat_term = get_term_by( 'slug', 'lancic' === $type ? 'ogrlice' : $type, 'product_cat' );
	if ( $men ) {
		$cat_term = get_term_by( 'slug', 'za-njega', 'product_cat' );
	}
	if ( $cat_term && ! is_wp_error( $cat_term ) ) {
		$link = get_term_link( $cat_term );
		if ( ! is_wp_error( $link ) ) {
			$cat_link = ' Pogledaj još modela u kategoriji <a href="' . esc_url( $link ) . '">' . esc_html( $cat_term->name ) . '</a>.';
		}
	}

	$extra = trim( $brand['origin'] . ' ' . $brand['lab'] );
	$html  = '<p>' . esc_html( $intro ) . ( $material ? ' ' . esc_html( implode( ' ', $material ) ) : '' ) . '</p>';
	$html .= '' !== $extra ? '<p>' . esc_html( $extra ) . '</p>' : '';
	$html .= '<h3>{{NAZIV}}: detalji</h3>';
	$html .= $list ? '<ul>' . implode( '', $list ) . '</ul>' : '';
	$html .= '<p>' . esc_html( $style_line ) . '</p>';
	$html .= '<p>' . esc_html( $closing ) . $cat_link . '</p>';

	$short_extra = $brand['short'];
	if ( in_array( 'laboratorije', $quality, true ) ) {
		$short_extra .= ' Ispitano u dve laboratorije' . ( in_array( 'hipoalergen', $quality, true ) ? ' i hipoalergeno' : '' ) . '.';
	}
	if ( in_array( 'voda', $quality, true ) ) {
		$short_extra .= ' Otporno na vodu, sme da se kvasi.';
	}

	return array(
		'description' => $html,
		'short'       => '<p>' . esc_html( trim( $intro . ' ' . trim( $short_extra ) ) ) . '</p>',
		'quality'     => $quality,
	);
}

/**
 * Upiši naš opis na proizvod (i zapamti da je automatski, da znamo kad ga je neko ručno menjao).
 *
 * @param WC_Product $product Proizvod.
 * @param array      $opis    Rezultat carevna_opis_build().
 */
function carevna_opis_apply( WC_Product $product, array $opis ) {
	// Opis počinje nazivom proizvoda (glavna ključna reč strane, za Rank Math i Google).
	$name = trim( (string) $product->get_name() );
	if ( '' !== $name && 0 === strpos( $opis['description'], '<p>' ) ) {
		$rest  = substr( $opis['description'], 3 );
		$first = mb_substr( $rest, 0, 1 );
		$rest  = ( mb_strtoupper( $first ) === $first && mb_strtolower( $first ) !== $first && ! preg_match( '/^[A-ZČĆŠŽĐ]{2}/u', $rest ) ) ? mb_strtolower( $first ) . mb_substr( $rest, 1 ) : $rest;
		$opis['description'] = '<p><strong>' . esc_html( $name ) . '</strong> – ' . $rest;
	}
	$opis['description'] = str_replace( '{{NAZIV}}', esc_html( '' !== $name ? $name : 'Komad' ), $opis['description'] );
	$product->set_description( $opis['description'] );
	$product->update_meta_data( '_carevna_kvalitet', array_values( (array) ( $opis['quality'] ?? array() ) ) );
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
