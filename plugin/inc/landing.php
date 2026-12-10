<?php
/**
 * Landing strane za glavne ključne reči (format kao BearBox): hero, najprodavanije, izbor po nameni,
 * svi proizvodi, "uz šta ide", vodič i FAQ. Kategorija ostaje ista (adresa, proizvodi, filteri);
 * landing izgled se prikazuje samo na prvoj strani bez filtera i sortiranja.
 *
 * Šablon je u temi (woocommerce/archive-product.php + template-parts/landing-*.php), ovde su podaci i izbor proizvoda.
 *
 * @package Carevna
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_LANDING_V = 7;

/**
 * Podešavanja landing strana: slug kategorije => sadržaj.
 *
 * type    'shop' (vrsta nakita) ili 'gift' (pokloni: budžet, koraci, svi proizvodi na kraju)
 * best    naslov reda sa najprodavanijim
 * picks   izbor po nameni: naslov, tekst, pravilo nad činjenicama proizvoda
 * with    "uz šta ide": druga kategorija, naslov, tekst
 * lead    jedna kratka rečenica u heru (umesto dužeg uvoda kategorije)
 * image   slug kategorije čija slika ide u hero (inače tri najprodavanija proizvoda)
 * best_rule (neobavezno) koji proizvodi smeju u red sa najprodavanijim
 */
function carevna_landing_pages(): array {
	$text  = static fn( array $p, string $re ): bool => (bool) preg_match( $re, $p['name'] . ' ' . $p['text'] );
	$stil  = static fn( array $p, string $flag ): bool => in_array( $flag, $p['stil'], true );
	$cat   = static fn( array $p, string $slug ): bool => in_array( $slug, $p['cats'], true );
	$mat   = static fn( array $p, string $slug ): bool => in_array( $slug, $p['mats'], true );
	$tag   = static fn( array $p, string $slug ): bool => in_array( $slug, $p['tags'], true );
	// Motivi: srpski opis, a Linea nazivi su često na engleskom.
	$heart  = '/\bsrc[ea]\b|\bsrcem|\bsrcima|heart|\blove\b/u';
	$clover = '/detelin|clover/u';
	$star   = '/zvezd|\bstars?\b/u';
	$zirc   = '/cirkon|zircon/u';
	// Oznaka iz Lineinog opisa (stil, upisuje sinhronizacija) ili reč u našem nazivu i opisu.
	$m      = static fn( array $p, string $flag, string $re ): bool => in_array( $flag, $p['stil'], true ) || (bool) preg_match( $re, $p['name'] . ' ' . $p['text'] );

	return array(

		/* ---------- Minđuše ---------- */
		'mindjuse'          => array(
			'type'  => 'shop',
			'lead'  => 'Alke, viseće i minđuše na šraf od hirurškog čelika, srebra 925 i zlata, za svaki dan i za izlazak.',
			'best'  => 'Najprodavanije minđuše',
			'picks' => array(
				array(
					'title' => 'Male alke za svaki dan',
					'text'  => 'Stoje uz uvo, ne zapinju i nose se od jutra do večeri.',
					'rule'  => static fn( $p ) => $stil( $p, 'alke' ) && ! $stil( $p, 'duge' ) && ! $stil( $p, 'visece' ),
				),
				array(
					'title' => 'Viseće, za izlazak',
					'text'  => 'Kad hoćeš da se vidi detalj: kapljice, cirkoni i duže minđuše.',
					'rule'  => static fn( $p ) => $stil( $p, 'visece' ),
				),
				array(
					'title' => 'Diskretne, na šraf',
					'text'  => 'Mali sjaj na resici, za posao, školu i svaki dan.',
					'rule'  => static fn( $p ) => $m( $p, 'sraf', '/na šraf|na sraf/u' ) && ! $stil( $p, 'visece' ) && ! $stil( $p, 'alke' ),
				),
				array(
					'title' => 'Sa Swarovski kristalom',
					'text'  => 'Srebro 925 i kristal koji hvata svetlo iz svakog ugla.',
					'rule'  => static fn( $p ) => $stil( $p, 'kristal' ),
				),
			),
			'with'  => array(
				'cat'   => 'ogrlice',
				'title' => 'Uz njih ide ogrlica',
				'text'  => 'Ogrlica u istoj boji metala zaokruži ceo izgled.',
				'link'  => 'Pogledaj sve ogrlice',
			),
		),
		'alke'              => array(
			'type'  => 'shop',
			'lead'  => 'Alke koje ne skidaš: male uz uvo za svaki dan, veće za izlazak, glatke ili sa cirkonima.',
			'best'  => 'Najprodavanije alke',
			'picks' => array(
				array(
					'title' => 'Glatke, za svaki dan',
					'text'  => 'Bez kamenčića i bez priveska. Idu uz sve, pa ih nosiš svaki dan.',
					'rule'  => static fn( $p ) => ! $stil( $p, 'visece' ) && ! $m( $p, 'cirkon', $zirc ) && ! $stil( $p, 'kristal' ),
				),
				array(
					'title' => 'Sa cirkonima',
					'text'  => 'Mali red cirkona daje sjaj, a alka ostaje diskretna.',
					'rule'  => static fn( $p ) => $m( $p, 'cirkon', $zirc ) && ! $stil( $p, 'visece' ),
				),
				array(
					'title' => 'Alke sa priveskom',
					'text'  => 'Alka sa malim srcem, kapljicom ili cirkonom koji visi. Za dane kad hoćeš malo više.',
					'rule'  => static fn( $p ) => $stil( $p, 'visece' ),
				),
			),
			'with'  => array(
				'cat'   => 'narukvice',
				'title' => 'Uz alke ide narukvica',
				'text'  => 'Tanka narukvica u istoj boji, za ceo izgled bez mnogo truda.',
				'link'  => 'Pogledaj sve narukvice',
			),
		),
		'decije-mindjuse'   => array(
			'type'  => 'shop',
			'lead'  => 'Srebrne minđuše 925 za bebe i devojčice: male, lagane, sa srcem, cvetom ili cirkonom.',
			'best'  => 'Najprodavanije dečije minđuše',
			'picks' => array(
				array(
					'title' => 'Na kopču ili šraf',
					'text'  => 'Zatvarač koji se ne otvara lako, pa minđuša ostaje na uvu i kad se dete igra.',
					'rule'  => static fn( $p ) => ( $m( $p, 'kopca', '/kopč|kopc/u' ) || $m( $p, 'sraf', '/šraf|sraf/u' ) ),
				),
				array(
					'title' => 'Sa srcem, cvetom ili leptirom',
					'text'  => 'Mali motivi koje devojčice vole da pokažu.',
					'rule'  => static fn( $p ) => $m( $p, 'srce', $heart ) || $m( $p, 'cvet', '/cvet|flower/u' ) || $m( $p, 'leptir', '/leptir|butterfly/u' ),
				),
			),
		),

		/* ---------- Narukvice i ogrlice ---------- */
		'narukvice'         => array(
			'type'  => 'shop',
			'lead'  => 'Narukvice od hirurškog čelika i srebra 925: tanke za svaki dan, sa srcem, detelinom ili cirkonima.',
			'best'  => 'Najprodavanije narukvice',
			'picks' => array(
				array(
					'title' => 'Sa srcem ili detelinom',
					'text'  => 'Nežan motiv koji se nosi svaki dan, a najčešće se i poklanja.',
					'rule'  => static fn( $p ) => $m( $p, 'srce', $heart ) || $m( $p, 'detelina', $clover ),
				),
				array(
					'title' => 'Tanke, lančić narukvice',
					'text'  => 'Jedva se osete na ruci i lepo stoje uz sat ili još jednu narukvicu.',
					'rule'  => static fn( $p ) => $m( $p, 'lancic', '/lančić|lancic|veriž|veriz/u' ) && ! $m( $p, 'srce', $heart ) && ! $m( $p, 'detelina', $clover ),
				),
				array(
					'title' => 'Sa cirkonima',
					'text'  => 'Malo sjaja za izlazak, a dovoljno diskretno i za posao.',
					'rule'  => static fn( $p ) => $m( $p, 'cirkon', $zirc ),
				),
				array(
					'title' => 'Od srebra 925',
					'text'  => 'Za one koji vole pravo srebro. Lako se očisti mekom krpicom.',
					'rule'  => static fn( $p ) => $mat( $p, 'srebro-925' ),
				),
			),
			'with'  => array(
				'cat'   => 'mindjuse',
				'title' => 'Uz narukvicu idu minđuše',
				'text'  => 'Male alke ili minđuše na šraf u istoj boji metala.',
				'link'  => 'Pogledaj sve minđuše',
			),
		),
		'ogrlice'           => array(
			'type'  => 'shop',
			'lead'  => 'Ogrlice i lančići od srebra 925 i hirurškog čelika, sa priveskom ili bez, za svaki dan i za poklon.',
			'best'  => 'Najprodavanije ogrlice',
			'picks' => array(
				array(
					'title' => 'Sa srcem',
					'text'  => 'Klasika koja se nosi svaki dan i najčešće poklanja.',
					'rule'  => static fn( $p ) => $m( $p, 'srce', $heart ),
				),
				array(
					'title' => 'Sa detelinom ili zvezdom',
					'text'  => 'Mali privezak za sreću, uz majicu i uz haljinu.',
					'rule'  => static fn( $p ) => $m( $p, 'detelina', $clover ) || $m( $p, 'zvezda', $star ),
				),
				array(
					'title' => 'Sa cirkonom',
					'text'  => 'Jedan kamen na tankom lančiću. Diskretno, a vidi se.',
					'rule'  => static fn( $p ) => $m( $p, 'cirkon', $zirc ),
				),
				array(
					'title' => 'Lančići bez priveska',
					'text'  => 'Sam lančić, za slaganje sa drugim ogrlicama ili za tvoj privezak.',
					'rule'  => static fn( $p ) => $tag( $p, 'lancici-bez-priveska' ),
				),
			),
			'with'  => array(
				'cat'   => 'mindjuse',
				'title' => 'Uz ogrlicu idu minđuše',
				'text'  => 'Male minđuše u istoj boji metala, da ogrlica ostane u prvom planu.',
				'link'  => 'Pogledaj sve minđuše',
			),
		),

		/* ---------- Srebro ---------- */
		'srebrne-mindjuse'  => array(
			'type'  => 'shop',
			'lead'  => 'Minđuše od srebra 925: male za svaki dan, viseće za izlazak i modeli sa Swarovski kristalima.',
			'best'  => 'Najprodavanije srebrne minđuše',
			'picks' => array(
				array(
					'title' => 'Male, za svaki dan',
					'text'  => 'Na šraf, na kopču ili male alke. Ne smetaju ni uz kapu ni uz telefon.',
					'rule'  => static fn( $p ) => ! $stil( $p, 'visece' ) && ! $stil( $p, 'kristal' ) && ( $stil( $p, 'alke' ) || $stil( $p, 'kratke' ) || $m( $p, 'sraf', '/šraf|sraf/u' ) || $m( $p, 'kopca', '/kopč|kopc/u' ) ),
				),
				array(
					'title' => 'Viseće',
					'text'  => 'Za izlaske i slavlja, a ne preteške za ceo dan.',
					'rule'  => static fn( $p ) => $stil( $p, 'visece' ) && ! $stil( $p, 'kristal' ),
				),
				array(
					'title' => 'Sa Swarovski kristalom',
					'text'  => 'Kristal u boji koji menja sjaj na svetlu.',
					'rule'  => static fn( $p ) => $stil( $p, 'kristal' ),
				),
				array(
					'title' => 'Sa srcem ili detelinom',
					'text'  => 'Mali motiv koji se lepo slaže sa istom ogrlicom.',
					'rule'  => static fn( $p ) => $m( $p, 'srce', $heart ) || $m( $p, 'detelina', $clover ),
				),
			),
			'with'  => array(
				'cat'   => 'srebrni-lancici',
				'title' => 'Uz njih ide srebrni lančić',
				'text'  => 'Srebro uz srebro: lančić sa malim priveskom zaokruži izgled.',
				'link'  => 'Pogledaj srebrne lančiće',
			),
		),
		'srebrni-lancici'   => array(
			'type'  => 'shop',
			'lead'  => 'Lančići i ogrlice od srebra 925, tanki za svaki dan ili sa priveskom: srce, detelina, zvezda, cirkon.',
			'best'  => 'Najprodavaniji srebrni lančići',
			'all'   => 'Svi srebrni lančići i ogrlice',
			'picks' => array(
				array(
					'title' => 'Sa srcem',
					'text'  => 'Najčešći poklon među srebrnim lančićima, i s razlogom.',
					'rule'  => static fn( $p ) => $m( $p, 'srce', $heart ),
				),
				array(
					'title' => 'Sa detelinom ili zvezdom',
					'text'  => 'Mali privezak za sreću, za svaki dan.',
					'rule'  => static fn( $p ) => $m( $p, 'detelina', $clover ) || $m( $p, 'zvezda', $star ),
				),
				array(
					'title' => 'Sa cirkonom',
					'text'  => 'Jedan cirkon na tankom lančiću, sjaj bez preterivanja.',
					'rule'  => static fn( $p ) => $m( $p, 'cirkon', $zirc ),
				),
				array(
					'title' => 'Bez priveska',
					'text'  => 'Tanak srebrni lančić, sam ili uz tvoj privezak.',
					'rule'  => static fn( $p ) => $tag( $p, 'lancici-bez-priveska' ),
				),
			),
			'with'  => array(
				'cat'   => 'srebrne-mindjuse',
				'title' => 'Uz lančić idu srebrne minđuše',
				'text'  => 'Male srebrne minđuše, iste boje i sjaja.',
				'link'  => 'Pogledaj srebrne minđuše',
			),
		),

		/* ---------- Čelik i muški nakit ---------- */
		'nakit-od-hirurskog-celika' => array(
			'type'  => 'shop',
			'lead'  => 'Nakit od hirurškog čelika koji ne tamni: minđuše, narukvice i ogrlice u zlatnoj i srebrnoj boji.',
			'best'  => 'Najprodavaniji nakit od hirurškog čelika',
			'all'   => 'Sav nakit od hirurškog čelika',
			'picks' => array(
				array(
					'title' => 'Minđuše',
					'text'  => 'Alke i viseće minđuše od čelika, mnoge sa pozlatom od 18 karata.',
					'rule'  => static fn( $p ) => $cat( $p, 'mindjuse' ),
				),
				array(
					'title' => 'Narukvice',
					'text'  => 'Narukvice koje možeš da nosiš svaki dan, uz sat ili same.',
					'rule'  => static fn( $p ) => $cat( $p, 'narukvice' ),
				),
				array(
					'title' => 'Ogrlice i lančići',
					'text'  => 'Lančići sa priveskom i bez, u zlatnoj i srebrnoj boji.',
					'rule'  => static fn( $p ) => $cat( $p, 'ogrlice' ),
				),
			),
		),
		'za-njega'          => array(
			'type'  => 'shop',
			'lead'  => 'Muški nakit od srebra 925 i hirurškog čelika: lančići i narukvice koje se nose svaki dan.',
			'best'  => 'Najprodavaniji muški nakit',
			'all'   => 'Sav muški nakit',
			'picks' => array(
				array(
					'title' => 'Lančići',
					'text'  => 'Deblji lančići od srebra i čelika, sami ili uz privezak.',
					'rule'  => static fn( $p ) => $cat( $p, 'ogrlice' ),
				),
				array(
					'title' => 'Narukvice',
					'text'  => 'Narukvice koje stoje uz sat i uz košulju.',
					'rule'  => static fn( $p ) => $cat( $p, 'narukvice' ),
				),
			),
		),

		/* ---------- Pokloni ---------- */
		'poklon-za-mamu'    => array(
			'type'    => 'gift',
			'lead'    => 'Srebrni i zlatni nakit i setovi za mamin rođendan, 8. mart ili bez povoda, spakovani u poklon kutijicu.',
			'best'    => 'Ovo mame najčešće dobiju',
			'all'     => 'Svi pokloni za mamu',
			'budgets' => array( 3000, 5000, 8000 ),
			'best_rule' => static fn( $p ) => ! in_array( 'lancici-bez-priveska', $p['tags'], true ),
			'picks'   => array(
				array(
					'title' => 'Srebrna ogrlica sa priveskom',
					'text'  => 'Nosi je svaki dan i uz sve, od posla do slave.',
					'rule'  => static fn( $p ) => $cat( $p, 'ogrlice' ) && ( $m( $p, 'srce', $heart ) || $m( $p, 'detelina', $clover ) || $m( $p, 'cirkon', $zirc ) ),
				),
				array(
					'title' => 'Set: ogrlica i minđuše',
					'text'  => 'Sve se slaže, a izgleda kao pažljivo biran poklon.',
					'rule'  => static fn( $p ) => $cat( $p, 'setovi' ),
				),
				array(
					'title' => 'Minđuše sa Swarovski kristalom',
					'text'  => 'Kristal u boji koji ide i uz elegantnu i uz običnu garderobu.',
					'rule'  => static fn( $p ) => $cat( $p, 'mindjuse' ) && $stil( $p, 'kristal' ),
				),
				array(
					'title' => 'Za posebnu priliku: zlato',
					'text'  => 'Minđuše i narukvice od zlata 585, za godišnjicu ili okrugli rođendan.',
					'rule'  => static fn( $p ) => $mat( $p, 'zlato' ),
				),
			),
		),

		/* ---------- Probne strane (prve dve) ---------- */
		'visece-mindjuse'   => array(
			'type'    => 'shop',
			'lead'    => 'Kratke kapljice za svaki dan i duge minđuše za izlazak, od čelika, srebra 925 i mesinga.',
			'best'    => 'Najprodavanije viseće minđuše',
			'picks'   => array(
				array(
					'title' => 'Male viseće, za svaki dan',
					'text'  => 'Kapljica, mali cirkon ili alka sa priveskom. Ne zapinju za kosu i idu i uz posao i uz kafu.',
					'rule'  => static fn( $p ) => $stil( $p, 'kratke' ) || ( $stil( $p, 'alke' ) && ! $stil( $p, 'duge' ) ),
				),
				array(
					'title' => 'Duge, za izlazak',
					'text'  => 'Od 3,5 cm naviše. Za slave, venčanja i večeri kad hoćeš da se vide.',
					'rule'  => static fn( $p ) => $stil( $p, 'duge' ),
				),
				array(
					'title' => 'Sa biserom ili Swarovski kristalom',
					'text'  => 'Sjaj koji se vidi i uz najjednostavniju haljinu.',
					'rule'  => static fn( $p ) => $stil( $p, 'biser' ) || $stil( $p, 'kristal' ) || $text( $p, '/biser|swarovski/u' ),
				),
			),
			'with'    => array(
				'cat'   => 'ogrlice',
				'title' => 'Uz njih ide ogrlica',
				'text'  => 'Ogrlica u istoj boji metala zaokruži ceo izgled. Uz duge minđuše biraj tanji lančić.',
				'link'  => 'Pogledaj sve ogrlice',
			),
		),
		'poklon-za-devojku' => array(
			'type'    => 'gift',
			'lead'    => 'Ogrlice, minđuše i narukvice koje će nositi svaki dan, spakovane u poklon kutijicu.',
			'best'    => 'Ovo devojke najčešće dobiju',
			// Lančić bez priveska se dobro prodaje, ali nije poklon koji se pokazuje prvi.
			'best_rule' => static fn( $p ) => ! in_array( 'lancici-bez-priveska', $p['tags'], true ),
			'all'     => 'Svi pokloni za devojku',
			'budgets' => array( 2000, 4000, 6000 ),
			'picks'   => array(
				array(
					'title' => 'Ogrlica sa srcem',
					'text'  => 'Klasičan poklon koji kaže sve bez reči. Nosi se svaki dan, uz sve.',
					'rule'  => static fn( $p ) => $cat( $p, 'ogrlice' ) && $m( $p, 'srce', $heart ),
				),
				array(
					'title' => 'Minđuše koje će nositi svaki dan',
					'text'  => 'Male alke i diskretne minđuše su sigurna kombinacija kad ne znaš tačno njen stil.',
					'rule'  => static fn( $p ) => $cat( $p, 'mindjuse' ) && ! $stil( $p, 'duge' ) && ( $stil( $p, 'alke' ) || $m( $p, 'sraf', '/na šraf|na sraf/u' ) ),
				),
				array(
					'title' => 'Narukvica sa detelinom ili srcem',
					'text'  => 'Nežna narukvica koju neće skidati, ni pod satom.',
					'rule'  => static fn( $p ) => $cat( $p, 'narukvice' ) && ( $m( $p, 'detelina', $clover ) || $m( $p, 'srce', $heart ) ),
				),
				array(
					'title' => 'Set: ogrlica i minđuše',
					'text'  => 'Sve se slaže, pa ne moraš da pogađaš kombinaciju.',
					'rule'  => static fn( $p ) => $cat( $p, 'setovi' ),
				),
			),
		),
	);
}

/**
 * Da li je trenutna strana landing: kategorija sa podešavanjem, prva strana, bez filtera i sortiranja.
 */
function carevna_is_landing(): bool {
	if ( ! function_exists( 'is_product_category' ) || ! is_product_category() || is_paged() ) {
		return false;
	}
	$term = get_queried_object();
	if ( ! $term instanceof WP_Term || ! isset( carevna_landing_pages()[ $term->slug ] ) ) {
		return false;
	}
	foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification
		if ( 0 !== strpos( (string) $key, 'utm_' ) && ! in_array( $key, array( 'gclid', 'fbclid', 'msclkid', 'srsltid' ), true ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Podešavanje landing strane za kategoriju (prazno ako je nema).
 *
 * @param WP_Term $term Kategorija.
 */
function carevna_landing_config( WP_Term $term ): array {
	return carevna_landing_pages()[ $term->slug ] ?? array();
}

/**
 * Proizvodi iz kategorije na stanju i vidljivi, po popularnosti (naša prodaja, pa Lineina).
 *
 * @param int $term_id Kategorija.
 * @param int $limit   Najviše.
 * @return int[]
 */
function carevna_landing_candidates( int $term_id, int $limit = 400 ): array {
	$query = new WP_Query(
		array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'fields'         => 'ids',
			'posts_per_page' => $limit,
			'no_found_rows'  => true,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $term_id,
				),
				array(
					'taxonomy' => 'product_visibility',
					'field'    => 'name',
					'terms'    => array( 'exclude-from-catalog', 'outofstock' ),
					'operator' => 'NOT IN',
				),
			),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				'pop'      => array(
					'key'  => '_carevna_pop',
					'type' => 'NUMERIC',
				),
				array(
					'key'     => '_carevna_pop',
					'compare' => 'NOT EXISTS',
				),
			),
			'orderby'        => array(
				'pop' => 'DESC',
				'ID'  => 'DESC',
			),
		)
	);
	return array_map( 'intval', $query->posts );
}

/**
 * Činjenice o proizvodu za pravila izbora: kategorije, materijali, stil, naziv i tekst opisa.
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_landing_facts( WC_Product $product ): array {
	$facts         = function_exists( 'carevna_seo_facts' ) ? carevna_seo_facts( $product ) : array( 'cats' => array(), 'mats' => array(), 'stil' => array(), 'name' => mb_strtolower( $product->get_name() ) );
	$facts['stil'] = $facts['stil'] ?? array();
	$facts['text'] = mb_strtolower( wp_strip_all_tags( $product->get_description() ) . ' ' . (string) $product->get_meta( '_carevna_izvor_naziv' ) );
	return $facts;
}

/**
 * Izbor proizvoda za landing stranu: ['hero' => [ID…], 'best' => [ID…], 'picks' => [[ID…], …], 'with' => [ID…]].
 * Hero dobija tri najprodavanija (na telefonu slajder), a red "Najprodavanije" sledeća četiri, da se isti komad ne vidi dva puta.
 * Svaki proizvod se pojavljuje samo jednom (najprodavanije, pa izbori redom). Kešira se 6 sati.
 *
 * @param WP_Term $term Kategorija.
 */
function carevna_landing_products( WP_Term $term ): array {
	$config = carevna_landing_config( $term );
	if ( ! $config ) {
		return array();
	}
	$key    = 'carevna_lp_' . CAREVNA_LANDING_V . '_' . $term->term_id;
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$ids  = carevna_landing_candidates( (int) $term->term_id );
	$used = array();
	$out  = array(
		'hero'  => array(),
		'best'  => array(),
		'picks' => array(),
		'with'  => array(),
	);
	$facts = array();
	$fact  = static function ( int $id ) use ( &$facts ) {
		if ( ! array_key_exists( $id, $facts ) ) {
			$product      = wc_get_product( $id );
			$facts[ $id ] = ( $product && $product->get_image_id() ) ? carevna_landing_facts( $product ) : null;
		}
		return $facts[ $id ];
	};

	// Isti model u drugoj dužini ("Forzentina" i "Forzentina 40") prikazujemo samo jednom.
	$models = array();
	$model  = static fn( array $f ): string => trim( (string) preg_replace( '/\s+\d+(?:[.,]\d+)?\s*(?:cm|mm)?$/u', '', $f['name'] ) );
	$take   = static function ( int $id, array $f, array &$list ) use ( &$used, &$models, $model ) {
		$used[ $id ]           = true;
		$models[ $model( $f ) ] = true;
		$list[]                = $id;
	};
	$men  = 'za-njega' === $term->slug;
	$free = static function ( int $id, ?array $f ) use ( &$used, &$models, $model, $men ): bool {
		// Muški nakit se ne prikazuje na ženskim stranama (u listi ostaje, ali bez prioriteta).
		return $f && ! isset( $used[ $id ] ) && ! isset( $models[ $model( $f ) ] ) && ( $men || ! in_array( 'za-njega', $f['cats'], true ) );
	};

	$best_rule = $config['best_rule'] ?? null;
	foreach ( $ids as $id ) {
		if ( count( $out['best'] ) >= 4 ) {
			break;
		}
		$f = $fact( $id );
		if ( $free( $id, $f ) && ( ! $best_rule || $best_rule( $f ) ) ) {
			// U heru ne prikazujemo sam lančić bez priveska: na velikoj slici izgleda prazno.
			$plain = in_array( 'lancici-bez-priveska', $f['tags'], true ) && ! $men;
			if ( empty( $config['image'] ) && count( $out['hero'] ) < 3 && ! $plain ) {
				$take( $id, $f, $out['hero'] );
			} else {
				$take( $id, $f, $out['best'] );
			}
		}
	}
	foreach ( (array) ( $config['picks'] ?? array() ) as $i => $pick ) {
		$out['picks'][ $i ] = array();
		foreach ( $ids as $id ) {
			if ( count( $out['picks'][ $i ] ) >= 4 ) {
				break;
			}
			$f = isset( $used[ $id ] ) ? null : $fact( $id );
			if ( $free( $id, $f ) && $pick['rule']( $f ) ) {
				$take( $id, $f, $out['picks'][ $i ] );
			}
		}
	}
	if ( ! empty( $config['with']['cat'] ) ) {
		$with = get_term_by( 'slug', $config['with']['cat'], 'product_cat' );
		if ( $with ) {
			foreach ( carevna_landing_candidates( (int) $with->term_id, 40 ) as $id ) {
				if ( count( $out['with'] ) >= 4 ) {
					break;
				}
				$f = isset( $used[ $id ] ) ? null : $fact( $id );
				if ( $free( $id, $f ) && ! in_array( 'za-njega', $f['cats'], true ) ) {
					$take( $id, $f, $out['with'] );
				}
			}
		}
	}

	set_transient( $key, $out, 6 * HOUR_IN_SECONDS );
	return $out;
}

// Posle sinhronizacije i promene popularnosti izbor se pravi iz početka.
add_action(
	'carevna_refresh_popularity',
	static function () {
		foreach ( array_keys( carevna_landing_pages() ) as $slug ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term ) {
				delete_transient( 'carevna_lp_' . CAREVNA_LANDING_V . '_' . $term->term_id );
			}
		}
	},
	20
);
