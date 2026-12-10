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
			'guide'  => '<h2>Kako da izabereš alke minđuše</h2>
<p>Alke su minđuše koje se najređe skidaju. Male nosiš i dok spavaš i dok vežbaš, a veće menjaju ceo izgled. Gledaj prečnik, debljinu i zatvarač.</p>
<h3>Koji prečnik?</h3>
<p>Do 1,5 cm alka stoji uz samu resicu i ide uz sve. Od 2 do 3 cm se vidi i uz raspuštenu kosu, a veće su za izlazak. Prečnik piše u opisu svake alke, pa ga uporedi sa minđušama koje već imaš.</p>
<h3>Glatke, sa cirkonima ili sa priveskom</h3>
<p>Glatke alke su najsigurniji izbor za svaki dan. Red cirkona dodaje sjaj, a alka sa malim priveskom je pola puta do [[visece-mindjuse|visećih minđuša]]. Ako hoćeš nešto što se ne skida, biraj [[nakit-od-hirurskog-celika|hirurški čelik]], koji ne tamni.</p>
<h3>Zatvarač</h3>
<p>Kakav zatvarač ima koji par, piše u opisu. Kod tankih alki zatvarač otvaraj blago, bez sile, da se ne iskrivi.</p>',
			'faq'    => array(
				array( 'Da li alke mogu da se nose stalno?', 'Male alke od hirurškog čelika mogu, i mnoge naše kupice ih ne skidaju. Pozlata duže traje ako ih skineš pre bazena i mora.' ),
				array( 'Koliki prečnik je dobar za svaki dan?', 'Do 1,5 cm. Te stoje uz resicu, ne zapinju za kosu i idu i uz posao i uz trenerku.' ),
				array( 'Da li alke od hirurškog čelika tamne?', 'Ne tamne. Čelik podnosi svakodnevno nošenje, a pozlata duže traje ako alke skidaš pre bazena i mora.' ),
			),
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
			'guide'  => '<h2>Kako da izabereš minđuše za bebe i devojčice</h2>
<p>Za decu biramo male i lagane minđuše od srebra 925, sa zatvaračem koji se ne otvara sam. Važne su veličina, zatvarač i to da minđuša nema oštre ivice.</p>
<h3>Koja veličina?</h3>
<p>Za bebe i manju decu su najbolje minđuše do 6 mm, koje stoje na samoj resici. Starije devojčice vole motive: srce, cvet, leptir ili životinjice. Dimenzije pišu u opisu svakog para.</p>
<h3>Kopča ili šraf?</h3>
<p>Minđuše na kopču se lako stavljaju i drže se čvrsto. Šraf se zavrne i ne može slučajno da spadne, pa je dobar za aktivnu decu. Za prve minđuše posle bušenja pitaj onoga ko je bušio uši kada smeš da ih zameniš.</p>
<h3>Nega</h3>
<p>Srebro vremenom potamni, pa ga prebriši mekom krpicom. Skidaj minđuše pre kupanja u bazenu. Za veću devojčicu možeš da uzmeš i [[srebrne-mindjuse|obične srebrne minđuše]] u maloj veličini.</p>',
			'faq'    => array(
				array( 'Od čega su dečije minđuše?', 'Sve naše dečije minđuše su od srebra 925 i rodinirane su, pa duže zadržavaju sjaj.' ),
				array( 'Da li su dobre za bebe?', 'Male minđuše na kopču ili šraf su pravljene baš za bebe i malu decu. Dimenzije svakog para pišu u opisu.' ),
				array( 'Da li se pakuju kao poklon?', 'Da, svaki par stiže u poklon kutijici, bez doplate. Lep poklon za krštenje ili prvi rođendan.' ),
			),
		),

		/* ---------- Ostale vrste ---------- */
		'narukvice'                 => array(
			'name'   => 'Narukvice',
			'parent' => '',
			'h1'     => 'Narukvice',
			'title'  => 'Narukvice – ženske narukvice od čelika, srebra i zlata',
			'meta'   => 'Ženske narukvice za svaki dan i za poklon: lančići, narukvice sa privescima, krute narukvice i narukvice sa koncem. Pouzećem, poklon kutijica gratis.',
			'intro'  => 'Ženske narukvice od hirurškog čelika, srebra 925 i zlata: tanki lančići, narukvice sa privescima, krute narukvice i narukvice sa koncem. Svaka stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.',
			'guide'  => '<h2>Kako da izabereš narukvicu</h2>
<p>Narukvica je komad koji se najviše vidi, jer ti je ruka stalno ispred očiju. Gledaj materijal, dužinu i to da li ćeš je nositi samu ili uz sat i druge narukvice.</p>
<h3>Hirurški čelik ili srebro 925?</h3>
<p>Narukvice od [[nakit-od-hirurskog-celika|hirurškog čelika]] ne tamne i podnose svakodnevno nošenje, pa su dobre za stalno. Srebrne narukvice su nežnije i imaju lepši sjaj, ali ih treba skinuti pre tuširanja. Veliki izbor imaš i u [[srebrni-nakit|srebrnom nakitu]].</p>
<h3>Dužina</h3>
<p>Za većinu žena odgovara narukvica od 16 do 18 cm. Izmeri ruku krojačkim metrom i dodaj 1 do 2 cm da narukvica ne steže. Dužina svake narukvice piše u opisu.</p>
<h3>Sama ili u kombinaciji</h3>
<p>Tanka lančić narukvica lepo stoji uz sat. Ako slažeš više komada, drži se iste boje metala. Uz narukvicu se lepo slažu male [[alke|alke minđuše]] u istoj boji.</p>',
			'faq'    => array(
				array( 'Koja dužina narukvice mi treba?', 'Za većinu žena od 16 do 18 cm. Izmeri ruku i dodaj 1 do 2 cm, pa uporedi sa dužinom u opisu narukvice.' ),
				array( 'Da li narukvice od hirurškog čelika tamne?', 'Ne, hirurški čelik ne tamni. Pozlata duže traje ako narukvicu skineš pre bazena, mora i parfema.' ),
				array( 'Mogu li da nosim narukvicu uz sat?', 'Možeš. Najlepše izgleda tanka narukvica u istoj boji kao sat.' ),
			),
		),
		'ogrlice'                   => array(
			'name'   => 'Ogrlice',
			'parent' => '',
			'h1'     => 'Ogrlice',
			'title'  => 'Ogrlice i lančići sa privescima – čelik, srebro i zlato',
			'meta'   => 'Ženske ogrlice i lančići sa privescima: srca, detelina, inicijali i cirkoni. Hirurški čelik, srebro 925 i zlato. Pouzećem, u poklon kutijici.',
			'intro'  => 'Ženske ogrlice i lančići od hirurškog čelika, srebra 925 i zlata: tanki lančići za svaki dan, privesci sa značenjem i ogrlice sa cirkonima. Stižu u poklon kutijici, a plaćaš kuriru kad paket stigne.',
			'guide'  => '<h2>Kako da izabereš ogrlicu</h2>
<p>Ogrlica je prvo što se vidi uz izrez. Kod izbora gledaj dužinu lanca, privezak i uz šta ćeš je najčešće nositi.</p>
<h3>Dužina lanca</h3>
<p>Lanac od 40 do 45 cm stoji na ključnoj kosti i ide uz majice i košulje. Od 50 cm naviše ogrlica pada niže i lepo stoji uz V izrez i džemper. Dužina svake ogrlice piše u opisu.</p>
<h3>Sa priveskom ili bez</h3>
<p>Ogrlica sa malim priveskom, srcem, detelinom ili cirkonom, nosi se svaki dan i najčešće poklanja. Sam lančić je dobar za slaganje više ogrlica ili za privezak koji već imaš. Ako voliš pravo srebro, pogledaj [[srebrni-lancici|srebrne lančiće i ogrlice]].</p>
<h3>Uz šta se nosi</h3>
<p>Uz upadljivu ogrlicu biraj diskretne minđuše, a uz tanak lančić možeš i nešto veće. Ako ne želiš da kombinuješ, uzmi [[setovi|set nakita]] u kom se sve slaže.</p>',
			'faq'    => array(
				array( 'Koja dužina ogrlice je najbolja?', 'Za svaki dan od 40 do 45 cm, tako da ogrlica stoji na ključnoj kosti. Dužina svake ogrlice piše u opisu.' ),
				array( 'Kako da znam koja dužina mi odgovara?', 'Izmeri ogrlicu koju već nosiš i uporedi sa dužinom u opisu. Ako nemaš nijednu, 45 cm je najsigurniji izbor.' ),
				array( 'Mogu li da se tuširam sa ogrlicom?', 'Bolje je da je skineš. Čelik ne tamni, ali pozlata i srebro duže lepo izgledaju kad ih čuvaš od vode i parfema.' ),
			),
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
			'guide'  => '<h2>Šta treba da znaš o nakitu od hirurškog čelika</h2>
<p>Hirurški čelik je metal koji ne tamni i podnosi svakodnevno nošenje. Zato je dobar za nakit koji ne skidaš: alke, narukvice i lančiće.</p>
<h3>Zašto hirurški čelik?</h3>
<p>Ne menja boju, lako se održava i jeftiniji je od srebra i zlata, a izgleda kao skuplji nakit. Mnogi naši komadi imaju pozlatu od 18 karata, pa imaš i zlatnu boju za manje novca.</p>
<h3>Kako da pozlata dugo traje</h3>
<p>Skini nakit pre bazena, mora i parfema, i čuvaj ga posebno da se ne grebe. Ako se zaprlja, operi ga mlakom vodom i blagim sapunom pa dobro osuši.</p>
<h3>Šta da uzmeš</h3>
<p>Za svaki dan su odlične male [[alke|alke minđuše]] i tanke [[narukvice|narukvice]]. Ako voliš mesing sa pozlatom i cirkonima, pogledaj ceo [[modni-nakit|modni nakit]].</p>',
			'faq'    => array(
				array( 'Da li nakit od hirurškog čelika tamni?', 'Ne tamni. Pozlata vremenom može da izbledi ako je stalno u vodi, pa nakit skidaj pre bazena i mora.' ),
				array( 'Da li mogu da se tuširam sa čeličnim nakitom?', 'Čelik to podnosi, ali pozlata duže traje ako ga skineš. Kod nakita bez pozlate nema problema.' ),
				array( 'Koja je razlika između hirurškog čelika i srebra?', 'Čelik ne tamni i jeftiniji je, a srebro 925 ima nežniji sjaj i plemeniti je metal. Oba su dobra za svakodnevno nošenje.' ),
			),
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
			'guide'  => '<h2>Kako da izabereš srebrne minđuše</h2>
<p>Srebro 925 je klasika: lepo stoji uz svaku boju kože i lako se kombinuje. Kod izbora gledaj veličinu, zatvarač i da li hoćeš nešto za svaki dan ili za izlazak.</p>
<h3>Za svaki dan ili za izlazak?</h3>
<p>Male minđuše na šraf, na kopču i male [[alke|alke]] nosiš svaki dan, od posla do kafe. Za izlazak su bolje [[visece-mindjuse|viseće minđuše]] i modeli sa Swarovski kristalom, koji menjaju sjaj na svetlu.</p>
<h3>Rodinirano srebro</h3>
<p>Mnoge naše srebrne minđuše su rodinirane. Tanak sloj rodijuma daje jači beli sjaj i usporava tamnjenje. Ako srebro ipak potamni, prebriši ga mekom krpicom.</p>
<h3>Uz šta se nose</h3>
<p>Srebrne minđuše najlepše stoje uz srebrnu ogrlicu sličnog motiva. Uz njih pogledaj [[srebrni-lancici|srebrne lančiće]], a ceo izbor srebra imaš u [[srebrni-nakit|srebrnom nakitu]].</p>',
			'faq'    => array(
				array( 'Da li srebrne minđuše tamne?', 'Srebro vremenom može da potamni, naročito uz parfem i vodu. Rodinirane minđuše tamne mnogo sporije, a sjaj vraćaš mekom krpicom.' ),
				array( 'Šta znači srebro 925?', 'To znači da je 92,5 posto srebra, a ostatak je metal koji ga čini čvršćim. To je standard za kvalitetan srebrni nakit.' ),
				array( 'Koje srebrne minđuše su za svaki dan?', 'Male minđuše na šraf ili kopču i male alke. Ne zapinju i ne smetaju ni uz kapu ni uz telefon.' ),
			),
		),
		'srebrni-lancici'           => array(
			'name'   => 'Srebrni lančići i ogrlice',
			'parent' => 'srebrni-nakit',
			'h1'     => 'Srebrni lančići i ogrlice',
			'title'  => 'Srebrni lančići i ogrlice 925 – sa priveskom i bez',
			'meta'   => 'Srebrni lančići i ogrlice od srebra 925: tanki lančići za svaki dan i ogrlice sa priveskom, srca, deteline, cirkoni. Pouzećem, u poklon kutijici.',
			'intro'  => 'Lančići i ogrlice od srebra 925, tanki za svaki dan ili sa priveskom: srce, detelina, cirkon, Swarovski kristal. Dužina lanca piše u opisu svakog komada.',
			'guide'  => '<h2>Kako da izabereš srebrni lančić</h2>
<p>Srebrni lančić je komad koji se nosi godinama. Kod izbora gledaj dužinu, debljinu lanca i privezak.</p>
<h3>Dužina i debljina</h3>
<p>Lančić od 40 do 45 cm stoji na ključnoj kosti i ide uz sve. Tanki lanci su nežniji i lepi uz mali privezak, a deblji izgledaju dobro i sami. Dužina piše u opisu svakog lančića.</p>
<h3>Koji privezak?</h3>
<p>Srce i detelina su najčešći poklon, a cirkon na tankom lancu je diskretan sjaj za svaki dan. Ako već imaš privezak, uzmi lančić bez priveska. Za muški lančić pogledaj [[za-njega|muški nakit]].</p>
<h3>Nega srebra</h3>
<p>Skini lančić pre tuširanja, bazena i parfema i čuvaj ga u kutijici da se lanac ne zapetlja. Ako potamni, prebriši ga mekom krpicom. Uz lančić se lepo slažu [[srebrne-mindjuse|srebrne minđuše]].</p>',
			'faq'    => array(
				array( 'Koja dužina srebrnog lančića je najbolja?', 'Za većinu žena od 40 do 45 cm. Ako voliš da ogrlica pada niže, uzmi od 50 cm naviše.' ),
				array( 'Da li srebrni lančić tamni?', 'Može vremenom, naročito uz vodu i parfem. Rodinirani lančići tamne sporije, a sjaj vraćaš mekom krpicom.' ),
				array( 'Da li lančić sa priveskom ide u poklon kutijici?', 'Da, svaki lančić stiže u poklon kutijici, bez doplate.' ),
			),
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
			'guide'  => '<h2>Kako da izabereš muški nakit</h2>
<p>Muški nakit treba da bude jednostavan i čvrst: lančić ili narukvica koja se nosi svaki dan i uz košulju i uz majicu. Ako biraš poklon, gledaj šta već nosi.</p>
<h3>Srebro ili čelik?</h3>
<p>Srebro 925 je klasika za muški lančić i narukvicu. Hirurški čelik ne tamni i podnosi i teretanu i posao, pa je dobar za one koji nakit ne skidaju.</p>
<h3>Dužina lančića i narukvice</h3>
<p>Muški lančić je najčešće od 50 do 60 cm, a narukvica od 20 do 22 cm. Dužina piše u opisu svakog komada, pa je uporedi sa nakitom koji već nosi.</p>
<h3>Za poklon</h3>
<p>Ako ne znaš njegov stil, uzmi srednje debeo lančić bez priveska. Svaki komad stiže u poklon kutijici. Za nju pogledaj [[ogrlice|ogrlice]] i [[narukvice|narukvice]].</p>',
			'faq'    => array(
				array( 'Koja dužina muškog lančića je najčešća?', 'Od 50 do 60 cm. Tačna dužina svakog lančića piše u opisu.' ),
				array( 'Da li muški nakit od čelika tamni?', 'Ne, hirurški čelik ne tamni i podnosi svakodnevno nošenje.' ),
				array( 'Da li stiže spakovano za poklon?', 'Da, svaki komad stiže u poklon kutijici, bez doplate.' ),
			),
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
			'guide'  => '<h2>Kako da izabereš poklon za mamu</h2>
<p>Mama će najradije nositi nešto što ide uz sve: srebrnu ogrlicu, minđuše ili set u kom se sve slaže. Gledaj šta već nosi i koju boju metala voli.</p>
<h3>Srebro ili zlato?</h3>
<p>Ako nosi beli nakit, uzmi [[srebrni-nakit|srebrni nakit]] od srebra 925. Za veliki rođendan ili godišnjicu pogledaj [[zlatni-nakit|zlatni nakit]] od zlata 585. Kad ne znaš, srebrni set je siguran izbor.</p>
<h3>Šta je najsigurnije</h3>
<p>Ogrlica sa priveskom i minđuše na šraf idu uz svaki stil i ne moraš da znaš veličinu. [[setovi|Set nakita]] izgleda kao pažljivo biran poklon, a minđuše sa Swarovski kristalom su za mame koje vole malo sjaja.</p>
<h3>Koliko da potrošiš</h3>
<p>Lep srebrni poklon nađeš do 3.000 dinara, setove do 5.000, a zlatne minđuše i narukvice su iznad toga. Dostava je besplatna za porudžbine od {besplatno} din.</p>',
			'faq'    => array(
				array( 'Šta da kupim mami za rođendan?', 'Srebrnu ogrlicu sa priveskom, minđuše sa kristalom ili set ogrlice i minđuša. Sve ide uz svaki stil i ne moraš da znaš veličinu.' ),
				array( 'Da li poklon stiže spakovan?', 'Da. Svaki komad stiže u Carevna poklon kutijici, sa mašnicom i karticom, bez doplate. U porudžbini napiši poruku i stavićemo je na karticu.' ),
				array( 'Šta ako mami ne odgovara?', 'Ima 14 dana da vrati ili zameni nakit, bez objašnjavanja.' ),
			),
		),
	);
}
