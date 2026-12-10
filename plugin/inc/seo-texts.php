<?php
/**
 * SEO strane (kategorije): naslov, meta opis, H1, uvod iznad proizvoda, vodič i FAQ ispod.
 * Svaka strana cilja jednu glavnu ključnu reč iz istraživanja (SE Ranking, dec 2026).
 * U tekstu {dostava} i {besplatno} se zamenjuju podešavanjima sajta.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Link na drugu SEO stranu po slug-u: [[srebrne-mindjuse|srebrne minđuše]].
 */
function carevna_seo_links( string $html ): string {
	return (string) preg_replace_callback(
		'/\[\[([a-z0-9-]+)\|([^\]]+)\]\]/u',
		static function ( $m ) {
			$term = get_term_by( 'slug', $m[1], 'product_cat' );
			$url  = $term ? get_term_link( $term ) : '';
			return ( $url && ! is_wp_error( $url ) ) ? '<a href="' . esc_url( $url ) . '">' . esc_html( $m[2] ) . '</a>' : esc_html( $m[2] );
		},
		$html
	);
}

/**
 * Zameni {dostava} i {besplatno} vrednostima iz podešavanja.
 */
function carevna_seo_fill( string $text ): string {
	$delivery = function_exists( 'carevna_opt' ) ? (string) carevna_opt( 'delivery_time' ) : '2–3 radna dana';
	$free     = function_exists( 'carevna_free_shipping_label' ) ? (string) carevna_free_shipping_label() : '4.000';
	return str_replace( array( '{dostava}', '{besplatno}' ), array( $delivery ?: '2–3 radna dana', $free ), carevna_seo_links( $text ) );
}

/**
 * Zajednička pitanja na kraju svake strane.
 */
function carevna_seo_faq_common(): array {
	return array(
		array( 'Koliko traje dostava i koliko košta?', 'Paket stiže za {dostava} kurirskom službom BEX, širom Srbije. Dostava je besplatna za porudžbine od {besplatno} din, a plaćaš kuriru kad paket stigne.' ),
		array( 'Mogu li da vratim nakit?', 'Možeš. Imaš 14 dana od prijema paketa da odustaneš od kupovine, bez objašnjavanja. Javi nam se na Viber ili mejl i šaljemo ti uputstvo, a trošak slanja nazad plaćamo mi.' ),
	);
}

/**
 * Sve SEO strane: slug => podaci. 'parent' je slug roditelja ('' za glavne kategorije).
 */
function carevna_seo_texts(): array {
	$care = '<h3>Kako da nakit dugo izgleda kao nov</h3>
<p>Skini ga pre tuširanja, bazena i parfema i čuvaj svaki komad posebno, u kutijici u kojoj je stigao. Srebro koje potamni prebriši mekom krpicom.</p>';

	return array(

		/* ---------- Minđuše ---------- */
		'mindjuse'                  => array(
			'name'   => 'Minđuše',
			'parent' => '',
			'h1'     => 'Minđuše',
			'title'  => 'Minđuše – ženske minđuše od čelika, srebra i zlata',
			'meta'   => 'Ženske minđuše za svaki dan i za izlazak: alke, viseće, sa cirkonima i biserima. Hirurški čelik, srebro 925 i zlato. Pouzećem, poklon kutijica gratis.',
			'intro'  => 'Ženske minđuše od hirurškog čelika, srebra 925 i zlata: male alke za svaki dan, viseće za izlazak i minđuše sa cirkonima i biserima. Svaki par stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.',
			'guide'  => '<h2>Kako da izabereš minđuše</h2>
<p>Minđuše su nakit koji se najviše nosi, pa je najbitnije da ti budu udobne ceo dan. Gledaj tri stvari: oblik, materijal i zatvarač.</p>
<h3>Alke, dugmići ili viseće minđuše?</h3>
<p>Male minđuše na šraf i dugmići su za svaki dan, posao i spavanje bez skidanja. [[alke|Alke minđuše]] su između: male stoje uz uvo, veće se vide i uz raspuštenu kosu. [[visece-mindjuse|Viseće minđuše]] su za izlazak, slavlja i dane kad hoćeš da se vidi detalj. Za najmlađe imamo posebne [[decije-mindjuse|minđuše za bebe i decu]].</p>
<h3>Hirurški čelik, srebro ili zlato?</h3>
<p>[[nakit-od-hirurskog-celika|Minđuše od hirurškog čelika]] ne tamne i ne smetaju im voda ni parfem, pa su najbolje za svaki dan. [[srebrne-mindjuse|Srebrne minđuše]] od srebra 925 su klasika koja ide uz sve, a [[zlatne-mindjuse|zlatne minđuše]] od zlata 585 su za poklone koji traju. Kod svakog para u opisu piše od čega je napravljen.</p>
<h3>Zatvarač: šraf, klapna ili kukica</h3>
<p>Minđuše na šraf se ne otvaraju same, pa su najsigurnije za decu i za spavanje. Alke se zatvaraju klapnom koja „klikne“. Viseće minđuše najčešće imaju kukicu ili čep, a koji tačno, piše u opisu svakog para.</p>
<h3>Minđuše kao poklon</h3>
<p>Ako ne znaš šta nosi, male alke ili minđuše sa jednim cirkonom su siguran izbor. Ideje po budžetu imaš na strani [[poklon-za-devojku|poklon za devojku]], a sve stiže spakovano u poklon kutijici.</p>
' . $care,
			'faq'    => array(
				array( 'Da li minđuše od hirurškog čelika izazivaju alergiju?', 'Hirurški čelik 316L ne tamni i kod većine ljudi ne iritira kožu, pa ga mnogi biraju baš zbog osetljivih ušiju. Ako znaš da si alergična na nikl, piši nam na Viber pre kupovine i preporučićemo ti minđuše od srebra 925.' ),
				array( 'Kakve minđuše da nosim svaki dan?', 'Male minđuše na šraf, dugmići i male alke. Ne zapinju za kosu i odeću, a hirurški čelik možeš da nosiš i pod tušem.' ),
				array( 'Kakve minđuše da poklonim kad ne znam njen ukus?', 'Male alke ili minđuše sa jednim cirkonom idu uz sve stilove. Biraj boju koju već nosi: srebrnu ili zlatnu.' ),
			),
		),
		'alke'                      => array(
			'name'   => 'Alke minđuše',
			'parent' => 'mindjuse',
			'h1'     => 'Alke minđuše',
			'title'  => 'Alke minđuše – male i velike alke od čelika i srebra',
			'meta'   => 'Alke minđuše za svaki dan: male, srednje i velike alke od hirurškog čelika, srebra 925 i mesinga, glatke ili sa cirkonima. Pouzećem, u poklon kutijici.',
			'intro'  => 'Alke su minđuše koje se ne skidaju: male stoje uz uvo za svaki dan, veće se vide i uz raspuštenu kosu. Glatke, sa cirkonima ili sa malim priveskom.',
		),
		'visece-mindjuse'           => array(
			'name'   => 'Viseće minđuše',
			'parent' => 'mindjuse',
			'h1'     => 'Viseće minđuše',
			'title'  => 'Viseće minđuše – duge i elegantne minđuše za izlazak',
			'meta'   => 'Viseće minđuše od hirurškog čelika, srebra 925 i mesinga: kapljice, cirkoni, biseri i duge minđuše za izlazak i slavlja. Pouzećem, u poklon kutijici.',
			'intro'  => 'Viseće minđuše za izlazak, slavlja i dane kad hoćeš da se vidi detalj. Kraće kapljice nosiš i svaki dan, a duže i upadljivije čuvaš za veče.',
			'guide'  => '<h2>Kako da izabereš viseće minđuše</h2>
<p>Viseće minđuše prave veliku razliku uz malo truda: obična majica i farmerke odmah izgledaju sređeno. Kod izbora gledaj dužinu, težinu i uz šta ćeš ih nositi.</p>
<h3>Kratke ili duge viseće minđuše?</h3>
<p>Kratke, do 3 cm, kao kapljica ili mali cirkon, idu i uz posao i uz kafu. Duge, od 4 cm naviše, su za izlazak, venčanja i slave. Tačna dužina piše u opisu svakog para, pa je uporedi sa minđušama koje već imaš.</p>
<h3>Težina i udobnost</h3>
<p>Ako nisi navikla na viseće minđuše, kreni od lakših modela od hirurškog čelika ili srebra 925. Mesing sa cirkonima je malo teži, ali izgleda kao skuplji nakit.</p>
<h3>Uz šta se nose</h3>
<p>Viseće minđuše najlepše stoje uz skupljenu kosu i otvoren izrez. Ako nosiš upadljivu ogrlicu, biraj diskretnije minđuše, ili uzmi [[setovi|set nakita]] u kom se sve slaže. Za svaki dan su praktičnije [[alke|alke minđuše]], a sve modele imaš na strani [[mindjuse|minđuše]].</p>
' . $care,
			'faq'    => array(
				array( 'Da li su viseće minđuše teške?', 'Većina naših visećih minđuša je lagana i nosi se ceo dan. Najlakše su od hirurškog čelika i srebra 925. Dužina i dimenzije pišu u opisu svakog para.' ),
				array( 'Mogu li viseće minđuše da nosim svaki dan?', 'Kratke viseće minđuše, kao kapljica ili mali cirkon, mogu. Duže i upadljive čuvaj za izlaske, da ne zapinju za kosu i šal.' ),
				array( 'Kako se zatvaraju viseće minđuše?', 'Najčešće imaju kukicu, čep ili šraf. Koji zatvarač ima koji par, piše u opisu proizvoda.' ),
			),
		),
		'decije-mindjuse'           => array(
			'name'   => 'Dečije minđuše',
			'parent' => 'mindjuse',
			'h1'     => 'Minđuše za bebe i dečije minđuše',
			'title'  => 'Minđuše za bebe i dečije minđuše od srebra 925',
			'meta'   => 'Minđuše za bebe i decu od srebra 925: male, lagane, sa srcima, cvetićima i životinjama. Lep poklon za krštenje i rođendan. Pouzećem, u poklon kutijici.',
			'intro'  => 'Male, lagane minđuše za bebe i devojčice, najviše od srebra 925: srca, cvetići, zvezdice i životinje. Kod svakog para u opisu piše kakav je zatvarač. Lep poklon za krštenje i prvi rođendan.',
		),

		/* ---------- Ostale vrste ---------- */
		'narukvice'                 => array(
			'name'   => 'Narukvice',
			'parent' => '',
			'h1'     => 'Narukvice',
			'title'  => 'Narukvice – ženske narukvice od čelika, srebra i zlata',
			'meta'   => 'Ženske narukvice za svaki dan i za poklon: lančići, narukvice sa privescima, krute narukvice i narukvice sa koncem. Pouzećem, poklon kutijica gratis.',
			'intro'  => 'Ženske narukvice od hirurškog čelika, srebra 925 i zlata: tanki lančići, narukvice sa privescima, krute narukvice i narukvice sa koncem. Svaka stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.',
		),
		'ogrlice'                   => array(
			'name'   => 'Ogrlice',
			'parent' => '',
			'h1'     => 'Ogrlice',
			'title'  => 'Ogrlice i lančići sa privescima – čelik, srebro i zlato',
			'meta'   => 'Ženske ogrlice i lančići sa privescima: srca, detelina, inicijali i cirkoni. Hirurški čelik, srebro 925 i zlato. Pouzećem, u poklon kutijici.',
			'intro'  => 'Ženske ogrlice i lančići od hirurškog čelika, srebra 925 i zlata: tanki lančići za svaki dan, privesci sa značenjem i ogrlice sa cirkonima. Stižu u poklon kutijici, a plaćaš kuriru kad paket stigne.',
		),
		'prstenje'                  => array(
			'name'   => 'Prstenje',
			'parent' => '',
			'h1'     => 'Prstenje',
			'title'  => 'Prstenje – ženski prsten od čelika, srebra i zlata',
			'meta'   => 'Ženski prsten za svaki dan ili poseban dan: tanko prstenje, prsten sa cirkonom i podesivo prstenje. Veličina piše kod svakog prstena. Pouzećem.',
			'intro'  => 'Prstenje od hirurškog čelika, srebra 925 i zlata: tanko za svaki dan, sa cirkonom za posebne dane. Veličina (unutrašnji obim) piše u opisu svakog prstena.',
		),
		'privesci'                  => array(
			'name'   => 'Privesci',
			'parent' => '',
			'h1'     => 'Privesci',
			'title'  => 'Privesci za lančić i narukvicu – srca, slova, simboli',
			'meta'   => 'Privesci za lančić i narukvicu od srebra 925 i hirurškog čelika: srca, inicijali, deteline i simboli. Lep mali poklon, pouzećem, u poklon kutijici.',
			'intro'  => 'Privesci za lančić ili narukvicu: srca, slova, deteline i mali simboli sa značenjem. Dodaj ga na lančić koji već nosiš ili ga pokloni uz novi.',
		),
		'pirsing'                   => array(
			'name'   => 'Pirsing',
			'parent' => '',
			'h1'     => 'Pirsing minđuše',
			'title'  => 'Pirsing minđuše na komad – za drugu rupu i pirsing na uvu',
			'meta'   => 'Pirsing minđuše koje se kupuju na komad, za drugu rupu ili pirsing na uvu. Male, diskretne, sa cirkonom ili biserom. Pouzećem, u poklon kutijici.',
			'intro'  => 'Minđuše koje se kupuju na komad, za drugu rupu ili pirsing na uvu. Male i diskretne, pa se lepo slažu uz minđuše koje već nosiš.',
		),
		'setovi'                    => array(
			'name'   => 'Setovi',
			'parent' => '',
			'h1'     => 'Setovi nakita',
			'title'  => 'Setovi nakita – ogrlica i minđuše u kompletu',
			'meta'   => 'Setovi nakita: ogrlica i minđuše, neki i sa narukvicom, koji idu zajedno. Najlakši poklon, stiže spakovan u kutijici. Pouzećem.',
			'intro'  => 'Setovi u kojima se ogrlica i minđuše slažu, pa ne moraš ništa da kombinuješ. Najlakši poklon: stiže spakovan u jednoj kutijici.',
		),

		/* ---------- Materijali ---------- */
		'modni-nakit'               => array(
			'name'   => 'Modni nakit',
			'parent' => '',
			'h1'     => 'Modni nakit',
			'title'  => 'Modni nakit i bižuterija od hirurškog čelika i mesinga',
			'meta'   => 'Modni nakit od hirurškog čelika i mesinga: minđuše, ogrlice, narukvice i prstenje za svaki dan. Izgleda kao skuplji nakit, a ne tamni kao bižuterija. Pouzećem.',
			'intro'  => 'Modni nakit od hirurškog čelika i mesinga sa pozlatom: komadi za svaki dan koji izgledaju kao skuplji nakit. Kod svakog piše od čega je napravljen.',
		),
		'nakit-od-hirurskog-celika' => array(
			'name'   => 'Nakit od hirurškog čelika',
			'parent' => '',
			'h1'     => 'Nakit od hirurškog čelika',
			'title'  => 'Nakit od hirurškog čelika – minđuše, ogrlice, narukvice',
			'meta'   => 'Nakit od hirurškog čelika 316L koji ne tamni i ne zeleni kožu: minđuše, ogrlice, narukvice i prstenje za svaki dan. Pouzećem, poklon kutijica gratis.',
			'intro'  => 'Hirurški čelik je nakit za svaki dan: ne tamni, ne zeleni kožu i ne smetaju mu voda ni parfem. Minđuše, ogrlice, narukvice i prstenje u srebrnoj, zlatnoj i rose gold boji.',
		),
		'srebrni-nakit'             => array(
			'name'   => 'Srebrni nakit',
			'parent' => '',
			'h1'     => 'Srebrni nakit',
			'title'  => 'Srebrni nakit 925 – minđuše, lančići, prstenje, ogrlice',
			'meta'   => 'Srebrni nakit od srebra 925: minđuše, lančići, ogrlice, narukvice i prstenje, mnogi sa cirkonima i Swarovski kristalima. Pouzećem, u poklon kutijici.',
			'intro'  => 'Nakit od srebra 925: minđuše, lančići, ogrlice, narukvice i prstenje, mnogi sa cirkonima i Swarovski kristalima. Svaki komad stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.',
		),
		'srebrne-mindjuse'          => array(
			'name'   => 'Srebrne minđuše',
			'parent' => 'srebrni-nakit',
			'h1'     => 'Srebrne minđuše',
			'title'  => 'Srebrne minđuše 925 – alke, viseće i sa kristalima',
			'meta'   => 'Srebrne minđuše od srebra 925: male alke, minđuše na šraf, viseće i sa Swarovski kristalima. Za svaki dan i za poklon. Pouzećem, u poklon kutijici.',
			'intro'  => 'Minđuše od srebra 925 za svaki dan i za poklon: male alke, minđuše na šraf, viseće i sa Swarovski kristalima.',
		),
		'srebrni-lancici'           => array(
			'name'   => 'Srebrni lančići i ogrlice',
			'parent' => 'srebrni-nakit',
			'h1'     => 'Srebrni lančići i ogrlice',
			'title'  => 'Srebrni lančići i ogrlice 925 – sa priveskom i bez',
			'meta'   => 'Srebrni lančići i ogrlice od srebra 925: tanki lančići za svaki dan i ogrlice sa priveskom, srca, deteline, cirkoni. Pouzećem, u poklon kutijici.',
			'intro'  => 'Lančići i ogrlice od srebra 925, tanki za svaki dan ili sa priveskom: srce, detelina, cirkon, Swarovski kristal. Dužina lanca piše u opisu svakog komada.',
		),
		'zlatni-nakit'              => array(
			'name'   => 'Zlatni nakit',
			'parent' => '',
			'h1'     => 'Zlatni nakit',
			'title'  => 'Zlatni nakit od zlata 585 – minđuše i narukvice',
			'meta'   => 'Nakit od pravog zlata 585: minđuše, narukvice i privesci za poklone koji traju. Pouzećem, u poklon kutijici.',
			'intro'  => 'Nakit od pravog zlata, za poklone koji traju: minđuše, narukvice sa koncem i privesci. Finoća zlata piše u opisu svakog komada.',
		),
		'zlatne-mindjuse'           => array(
			'name'   => 'Zlatne minđuše',
			'parent' => 'zlatni-nakit',
			'h1'     => 'Zlatne minđuše',
			'title'  => 'Zlatne minđuše od zlata 585 (14 karata)',
			'meta'   => 'Zlatne minđuše od zlata 585: male minđuše za svaki dan, srca, simbol beskonačnosti i cirkoni. Poklon koji traje, u poklon kutijici. Pouzećem.',
			'intro'  => 'Minđuše od zlata 585 (14 karata), male i lagane, za svaki dan i za poklon koji traje.',
		),
		'zlatnici'                  => array(
			'name'   => 'Zlatnici',
			'parent' => '',
			'h1'     => 'Zlatnici',
			'title'  => 'Zlatnici za krštenje, rođenje i rođendan',
			'meta'   => 'Zlatnici u blisteru za krštenje, rođenje, venčanje i rođendan. Poklon koji traje, stiže u poklon kutijici. Pouzećem.',
			'intro'  => 'Zlatnici u blisteru, poklon za krštenje, rođenje, venčanje ili rođendan. Poklon koji traje i posle mnogo godina.',
		),
		'za-njega'                  => array(
			'name'   => 'Za njega',
			'parent' => '',
			'h1'     => 'Muški nakit',
			'title'  => 'Muški nakit – muške narukvice, lanci i prstenje',
			'meta'   => 'Muški nakit za svaki dan i za poklon: muške narukvice, lanci i prstenje od hirurškog čelika i srebra 925. Pouzećem, u kutijici.',
			'intro'  => 'Muški nakit od hirurškog čelika i srebra 925: narukvice, lanci i prstenje, jednostavni i muževni. Najčešće ga kupuju žene za poklon, pa svaki komad stiže spakovan.',
		),

		/* ---------- Pokloni ---------- */
		'pokloni'                   => array(
			'name'   => 'Pokloni',
			'parent' => '',
			'h1'     => 'Nakit za poklon',
			'title'  => 'Nakit za poklon – pokloni za ženu za svaki budžet',
			'meta'   => 'Nakit za poklon za svaki budžet: do 2.000, 4.000 i 6.000 dinara. Svaki komad stiže u poklon kutijici, sa porukom ako želiš. Pouzećem.',
			'intro'  => 'Pokloni za ženu za svaki budžet. Svaki komad stiže u poklon kutijici, a na naplati možeš da upišeš poruku za karticu.',
		),
		'poklon-za-devojku'         => array(
			'name'   => 'Poklon za devojku',
			'parent' => 'pokloni',
			'h1'     => 'Poklon za devojku',
			'title'  => 'Poklon za devojku – nakit koji će nositi svaki dan',
			'meta'   => 'Poklon za devojku za rođendan, godišnjicu ili bez povoda: ogrlice, minđuše i narukvice, u poklon kutijici i sa porukom. Pouzećem.',
			'intro'  => 'Nakit je poklon koji devojka nosi svaki dan i koji je podseća na tebe. Izabrali smo ogrlice, minđuše i narukvice koje se lako kombinuju, a sve stiže spakovano u poklon kutijici.',
			'guide'  => '<h2>Kako da izabereš poklon za devojku</h2>
<p>Kad ne znaš šta da kupiš, nakit je siguran izbor: nosi ga svaki dan, ne zauzima mesto i podseća je na tebe. Gledaj tri stvari: šta već nosi, koju boju metala voli i koliko želiš da potrošiš.</p>
<h3>Zlatna ili srebrna boja?</h3>
<p>Pogledaj nakit koji već nosi: sat, prsten, minđuše. Ako nosi žuto, uzmi zlatnu boju, a ako nosi belo, srebrnu. Ako ne možeš da proveriš, ogrlica sa malim priveskom ide uz obe.</p>
<h3>Šta je najsigurnije</h3>
<p>Ogrlica sa malim priveskom i male [[alke|alke minđuše]] idu uz svaki stil. Prsten je rizičniji jer moraš da znaš veličinu. Ako hoćeš vredniji poklon, izaberi [[srebrni-nakit|srebrni nakit]] od srebra 925, a za svaki dan su odlični komadi od [[nakit-od-hirurskog-celika|hirurškog čelika]], koji ne tamni.</p>
<h3>Koliko da potrošiš</h3>
<p>Lep poklon nađeš i do 2.000 dinara. Do 4.000 su ogrlice, narukvice i minđuše od srebra i čelika, a iznad toga [[setovi|setovi nakita]] i komadi sa Swarovski kristalima. Dostava je besplatna za porudžbine od {besplatno} din.</p>',
			'faq'    => array(
				array( 'Da li poklon stiže spakovan?', 'Da. Svaki komad stiže u Carevna poklon kutijici, sa mašnicom i karticom, bez doplate. U porudžbini napiši poruku i stavićemo je na karticu.' ),
				array( 'Šta da joj kupim ako ne znam njen stil?', 'Ogrlicu sa malim priveskom ili male alke. Idu uz svaki stil, nose se svaki dan i ne moraš da znaš veličinu.' ),
				array( 'Stiže li poklon na vreme za rođendan?', 'Paket stiže za {dostava}. Ako je rođendan za dan-dva, piši nam na Viber pre porudžbine pa ćemo ti reći da li stiže na vreme.' ),
			),
		),
		'poklon-za-mamu'            => array(
			'name'   => 'Poklon za mamu',
			'parent' => 'pokloni',
			'h1'     => 'Poklon za mamu',
			'title'  => 'Poklon za mamu – srebrni i zlatni nakit, setovi',
			'meta'   => 'Poklon za mamu za rođendan ili 8. mart: srebrni i zlatni nakit, setovi ogrlice i minđuša, klasični komadi koji idu uz sve. U poklon kutijici. Pouzećem.',
			'intro'  => 'Za mamu biramo klasične komade koji idu uz sve: srebrni i zlatni nakit, setove i ogrlice sa značenjem. Sve stiže spakovano, sa porukom ako želiš.',
		),
	);
}
