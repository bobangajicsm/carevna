<?php
/**
 * Tekstovi strana: pomoć (dostava, povrat, nega, veličine), pravne strane i O nama.
 * Upisuju se samo u prazne strane (ili one sa privremenim tekstom), pa se izmene u editoru ne gaze.
 * Podaci radnje i dostave idu kroz kratke kodove ([carevna polje="biz_name"], [carevna_dostava]...),
 * da se menjaju na jednom mestu.
 *
 * Pravni tekstovi su napisani prema Zakonu o zaštiti potrošača ("Sl. glasnik RS", br. 35/2026)
 * i Zakonu o zaštiti podataka o ličnosti ("Sl. glasnik RS", br. 87/2018). Pre puštanja sajta
 * treba da ih pregleda pravnik ili knjigovođa.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Strane: slug => [naslov, uvod (izvod), delovi teksta].
 */
function carevna_pages_content(): array {
	$seller = '[carevna polje="biz_name"], [carevna polje="biz_address"], PIB [carevna polje="biz_pib"], matični broj [carevna polje="biz_mb"]';

	return array(
		'dostava-i-placanje' => array(
			'Dostava i plaćanje',
			'Šaljemo širom Srbije, a plaćaš kuriru kad paket stigne. Ništa unapred.',
			array(
				array( 'h2', 'Kako plaćaš' ),
				array( 'p', 'Plaćaš pouzećem: gotovinom kuriru kad ti donese paket. Ništa ne plaćaš unapred i ne treba ti kartica.' ),
				array( 'p', 'Cene na sajtu su u dinarima i konačne. Jedini dodatni trošak je dostava, i vidiš ga pre potvrde porudžbine.' ),
				array( 'h2', 'Koliko košta dostava' ),
				array(
					'ul',
					array(
						'Dostava kurirskom službom BEX: <strong>[carevna_dostava]</strong>.',
						'Za porudžbine od <strong>[carevna_besplatno]</strong> dostava je besplatna.',
						'Poklon kutijica je uvek gratis.',
					),
				),
				array( 'h2', 'Koliko traje dostava' ),
				array( 'p', 'Paket šaljemo kurirskom službom BEX i stiže za [carevna_rok]. Kurir te zove pre dostave, zato upiši broj telefona na koji si dostupna.' ),
				array( 'p', 'Porudžbine primamo 0–24. Šaljemo radnim danima, pa porudžbina iz petka uveče ili vikenda kreće u ponedeljak.' ),
				array( 'h2', 'Porudžbina u dva paketa' ),
				array( 'p', 'Ako naručiš komade iz dva naša magacina, stižu u dva paketa. Dostavu plaćaš jednom, drugu plaćamo mi, a svakom kuriru plaćaš samo stvari iz njegovog paketa. Na naplati i u potvrdi porudžbine piše koliko plaćaš kom kuriru.' ),
				array( 'h2', 'Kad paket stigne' ),
				array( 'p', 'Pre nego što platiš, pogledaj da paket spolja nije oštećen. Ako jeste, ne preuzimaj ga i javi nam se, poslaćemo novi.' ),
				array( 'p', 'Ako te kurir ne zatekne, ostaviće obaveštenje ili te pozvati ponovo. Ako ne možeš da preuzmeš paket, javi nam se na vreme da dogovorimo novu dostavu.' ),
				array( 'h2', 'Šaljem kao poklon' ),
				array( 'p', 'Na naplati upiši adresu osobe kojoj šalješ i označi da je poklon. Poruku za karticu stavljamo u paket.' ),
			),
		),

		'povrat-i-zamena' => array(
			'Povrat i zamena',
			'Imaš 14 dana da vratiš nakit bez objašnjavanja. Evo kako to ide, korak po korak.',
			array(
				array( 'h2', 'Odustanak od kupovine (14 dana)' ),
				array( 'p', 'Pošto si kupila preko interneta, imaš pravo da odustaneš od kupovine u roku od 14 dana od dana kada ti je paket stigao, bez navođenja razloga.' ),
				array(
					'ol',
					array(
						'Javi nam da odustaješ, u roku od 14 dana od prijema paketa. Najlakše je mejlom na [carevna polje="email"], uz obrazac ispod. Može i drugi jasan način, na primer poruka na Viber.',
						'Pošalji nakit nazad najkasnije 14 dana od dana kada si nam javila da odustaješ. Adresu na koju šalješ dobijaš u našem odgovoru, jer zavisi od magacina iz kog je paket stigao.',
						'Novac ti se vraća najkasnije 14 dana od dana kada smo primili tvoju izjavu o odustanku. Pošto si platila pouzećem, novac se uplaćuje na tvoj tekući račun, pa ga upiši u obrazac. Povraćaj može da sačeka da paket stigne ili da pošalješ dokaz da si ga poslala.',
					),
				),
				array( 'p', 'Vraća se ceo iznos koji si platila, uključujući i osnovnu cenu dostave. Trošak slanja paketa nazad plaćamo mi: javi nam se i reći ćemo ti kako da ga pošalješ bez troška.' ),
				array( 'p', 'Nakit možeš da pogledaš i probaš kao u radnji. Ako je nošen ili oštećen više od toga, možemo da umanjimo povraćaj za umanjenu vrednost. Najbolje je da ga vratiš u kutijici u kojoj je stigao.' ),
				array( 'h2', 'Zamena za drugu veličinu ili dužinu' ),
				array( 'p', 'Ako ti prsten ne odgovara ili želiš drugu dužinu ogrlice, javi nam se u roku od 14 dana. Pošalješ nam nakit, a mi tebi drugu veličinu čim stigne, ako je ima na stanju. Ako je cena drugačija, razliku dogovaramo pre slanja.' ),
				array( 'h2', 'Obrazac za odustanak' ),
				array( 'p', 'Kopiraj tekst, popuni i pošalji na [carevna polje="email"]:' ),
				array( 'note', '<strong>Prima:</strong> Carevna, email: [carevna polje="email"] (izjavu prosleđujemo prodavcu iz potvrde porudžbine)<br><br>Ovim obaveštavam da odustajem od ugovora o prodaji sledeće robe: ____________<br>Broj porudžbine: ____________<br>Datum porudžbine: ____________ Datum prijema: ____________<br>Ime i prezime: ____________<br>Adresa: ____________<br>Broj tekućeg računa za povraćaj novca: ____________<br>Razlog (nije obavezno): ____________<br>Datum: ____________ Potpis (samo ako se šalje poštom): ____________' ),
				array( 'h2', 'Reklamacija: ako nakit ima grešku' ),
				array( 'p', 'Prodavac odgovara za saobraznost nakita, odnosno da je onakav kakav je opisan i bez greške, u roku od dve godine od dana isporuke. Ako primetiš grešku, javi nam se mejlom na [carevna polje="email"] ili porukom na Viber i pošalji broj porudžbine i fotografiju. Mi reklamaciju vodimo sa prodavcem umesto tebe.' ),
				array(
					'ul',
					array(
						'Prijem reklamacije potvrđujemo bez odlaganja, mejlom ili porukom.',
						'Odgovor na reklamaciju dobijaš najkasnije za 8 dana.',
						'Reklamaciju rešavamo najkasnije za 15 dana od prijema. Ovaj rok možemo da produžimo samo jednom, iz opravdanog razloga i uz tvoju saglasnost.',
						'Troškove slanja nakita na reklamaciju i nazad snosimo mi.',
					),
				),
				array( 'p', 'Možeš da tražiš popravku ili zamenu, a ako to nije moguće, umanjenje cene ili povraćaj novca, u skladu sa Zakonom o zaštiti potrošača.' ),
				array( 'h2', 'Vansudsko rešavanje sporova' ),
				array( 'p', 'Ako se ne dogovorimo, možeš da pokreneš vansudsko rešavanje potrošačkog spora. Prodavac je po zakonu obavezan da učestvuje u tom postupku. Postupak je besplatan, a listu tela za vansudsko rešavanje sporova objavljuje ministarstvo nadležno za trgovinu.' ),
			),
		),

		'nega-srebra' => array(
			'Nega nakita',
			'Hirurški čelik, srebro i zlato traže malo pažnje. Evo kako da nakit dugo izgleda kao nov.',
			array(
				array( 'h2', 'Svakodnevna nega' ),
				array(
					'ul',
					array(
						'Stavi nakit poslednji, kad se parfem i krema upiju.',
						'Skini ga pre tuširanja, bazena, mora, treninga i spremanja.',
						'Posle nošenja ga prebriši mekom suvom krpicom.',
						'Čuvaj svaki komad posebno, u kesici ili kutijici, da se ne grebe i ne zapliće.',
					),
				),
				array( 'h2', 'Hirurški čelik' ),
				array( 'p', 'Čelik ne tamni i dobro podnosi svakodnevno nošenje. Ako izgubi sjaj, operi ga mlakom vodom i blagim deterdžentom, pa ga dobro osuši. Pozlaćeni čelik ne trljaj grubim sunđerom, da ne ogrebeš zlatnu boju.' ),
				array( 'h2', 'Srebro 925' ),
				array( 'p', 'Srebro reaguje sa sumporom iz vazduha i vremenom potamni. To je normalno i ne znači da nakit nije pravi. Tamnjenje ubrzavaju parfem, krema, znoj, vlaga i hlor iz bazena. Nakit koji se nosi sporije tamni od onog u fioci.' ),
				array( 'h3', 'Blago potamnelo srebro' ),
				array( 'p', 'Mlaka voda i par kapi blagog deterdženta za sudove. Ostavi nakit par minuta, nežno prođi mekom četkicom, isperi i dobro osuši.' ),
				array( 'h3', 'Jače potamnelo srebro' ),
				array( 'p', 'Obloži činiju aluminijumskom folijom, stavi nakit, pospi kašiku sode bikarbone i prelij vrućom vodom. Posle par minuta izvadi, isperi i osuši mekom krpom.' ),
				array( 'h2', 'Zlato' ),
				array( 'p', 'Zlato ne tamni. Povremeno ga operi mlakom vodom i blagim sapunom, isperi i osuši mekom krpom. Čuvaj ga odvojeno od drugog nakita, jer je mekše i lako se ogrebe.' ),
				array( 'note', 'Nakit sa biserima, lepljenim ili poroznim kamenom ne potapaj u vodu i ne čisti sodom. Samo ga prebriši suvom krpicom. Za nakit sa cirkonima dovoljna je mlaka voda i mekana četkica.' ),
				array( 'p', 'Ne koristi pastu za zube, varikinu ni grube sunđere, jer grebu nakit. Ako nisi sigurna kako da očistiš neki komad, piši nam na Viber.' ),
			),
		),

		'velicine-prstena' => array(
			'Veličine prstena',
			'Veličina prstena je obim prsta u milimetrima. Izmeri kod kuće za dva minuta.',
			array(
				array( 'h2', 'Kako da izmeriš prst' ),
				array(
					'ol',
					array(
						'Iseci tanku traku papira, široku oko pola centimetra.',
						'Obmotaj je oko prsta na kom ćeš nositi prsten, preko najdebljeg dela.',
						'Označi mesto gde se traka spaja i izmeri dužinu lenjirom u milimetrima.',
						'Taj broj je tvoja veličina. Na primer, 54 mm je veličina 54.',
					),
				),
				array( 'p', 'Meri uveče, kad su prsti malo deblji, i ne zateži traku. Prsten treba da prođe preko zgloba uz malo otpora.' ),
				array( 'h2', 'Imaš prsten koji ti odgovara?' ),
				array( 'p', 'Izmeri njegov unutrašnji prečnik lenjirom i pronađi veličinu u tabeli.' ),
				array(
					'table',
					array(
						array( 'Veličina', 'Obim prsta', 'Unutrašnji prečnik' ),
						array( '50', '50 mm', '15,9 mm' ),
						array( '51', '51 mm', '16,2 mm' ),
						array( '52', '52 mm', '16,6 mm' ),
						array( '53', '53 mm', '16,9 mm' ),
						array( '54', '54 mm', '17,2 mm' ),
						array( '55', '55 mm', '17,5 mm' ),
						array( '56', '56 mm', '17,8 mm' ),
						array( '57', '57 mm', '18,1 mm' ),
						array( '58', '58 mm', '18,5 mm' ),
					),
				),
				array( 'h2', 'Ako si između dve veličine' ),
				array( 'p', 'Uzmi veću, posebno za širi prsten. Ako ipak ne odgovara, imaš 14 dana da ga zameniš za drugu veličinu.' ),
				array( 'p', 'Kupuješ poklon i ne znaš veličinu? Sigurniji izbor su ogrlica ili minđuše, ili nam piši na Viber pa ćemo pomoći.' ),
			),
		),

		'uslovi-kupovine' => array(
			'Uslovi kupovine',
			'Pravila kupovine u online prodavnici Carevna: ko prodaje, porudžbina, cene, plaćanje, dostava, odustanak i reklamacije.',
			array(
				array( 'h2', '1. Sajt i prodavci' ),
				array( 'p', 'Sajt carevna.rs vodi ' . $seller . ' (u daljem tekstu: Carevna). Carevna prikazuje ponudu, prima porudžbine i odgovara na pitanja kupaca.' ),
				array( 'p', 'Nakit prodaju prodavci navedeni ispod. Svaki prodavac je prodavac za svoje proizvode: izdaje račun, šalje paket i odgovara za saobraznost robe. Ko je prodavac za koji proizvod piše u potvrdi porudžbine i na računu koji dobijaš uz paket.' ),
				array( 'raw', '[carevna_prodavci]' ),
				array( 'p', 'Za sva pitanja, odustanak i reklamacije javi se Carevni: email [carevna polje="email"] ili poruka na [carevna_viber]. Zahtev prosleđujemo prodavcu i vodimo ga do kraja.' ),
				array( 'p', 'Ovi uslovi važe za kupovinu na sajtu carevna.rs. Kupovinom potvrđuješ da si ih pročitala i da se slažeš sa njima. Na odnose koji ovde nisu uređeni primenjuju se Zakon o zaštiti potrošača, Zakon o elektronskoj trgovini i Zakon o obligacionim odnosima.' ),
				array( 'h2', '2. Porudžbina i ugovor' ),
				array( 'p', 'Porudžbinu šalješ klikom na dugme „Potvrdi porudžbinu“ na naplati. Ugovor o prodaji na daljinu zaključuješ sa prodavcem robe, i zaključen je kada ti potvrdimo porudžbinu mejlom, porukom ili telefonom. Ako proizvod u međuvremenu nije dostupan, javićemo ti se i ta stavka se poništava bez troškova za tebe.' ),
				array( 'h2', '3. Proizvodi i cene' ),
				array( 'p', 'Trudimo se da fotografije i opisi verno prikazuju nakit. Male razlike u nijansi su moguće zbog ekrana i osvetljenja.' ),
				array( 'p', 'Cene su izražene u dinarima i konačne su. Pored cene plaća se samo dostava, ako porudžbina ne ispunjava uslov za besplatnu dostavu, i taj iznos vidiš pre potvrde porudžbine. Važi cena koja je bila istaknuta u trenutku slanja porudžbine.' ),
				array( 'h2', '4. Plaćanje' ),
				array( 'p', 'Plaća se pouzećem, gotovinom kurirskoj službi prilikom preuzimanja paketa. Uz paket dobijaš račun prodavca.' ),
				array( 'p', 'Ako porudžbina sadrži proizvode dva prodavca, stiže u dva paketa. Svakom kuriru plaćaš samo stvari iz njegovog paketa, a dostavu plaćaš jednom.' ),
				array( 'h2', '5. Dostava' ),
				array( 'p', 'Dostavljamo na teritoriji Republike Srbije preko kurirske službe BEX. Cena dostave je [carevna_dostava], a za porudžbine od [carevna_besplatno] dostava je besplatna. Rok isporuke je [carevna_rok]. Detalji su na strani Dostava i plaćanje.' ),
				array( 'h2', '6. Pravo na odustanak' ),
				array( 'p', 'Kupac ima pravo da odustane od ugovora zaključenog na daljinu u roku od 14 dana od dana kada je roba dospela u njegovu državinu, bez navođenja razloga. Izjavu o odustanku može dati na obrascu sa strane Povrat i zamena ili na drugi nedvosmislen način, a izjava proizvodi dejstvo od dana kada je poslata.' ),
				array( 'p', 'Kupac vraća robu najkasnije 14 dana od dana slanja izjave o odustanku, na adresu koju dobije u odgovoru. Troškove vraćanja robe plaća Carevna. Prodavac vraća sve što je kupac platio, uključujući osnovne troškove isporuke, najkasnije 14 dana od dana prijema izjave o odustanku, i može da odloži povraćaj dok ne primi robu ili dokaz da je roba poslata. Kupac odgovara za umanjenu vrednost robe koja nastane rukovanjem robom van onoga što je potrebno da se utvrde njena priroda, karakteristike i funkcionalnost.' ),
				array( 'h2', '7. Saobraznost i reklamacije' ),
				array( 'p', 'Prodavac odgovara za nesaobraznost robe ugovoru koja se pojavi u roku od dve godine od dana isporuke. Reklamacija se izjavljuje mejlom na [carevna polje="email"] ili porukom, uz dokaz o kupovini (račun ili broj porudžbine).' ),
				array( 'p', 'Prijem reklamacije potvrđuje se bez odlaganja, odgovor stiže najkasnije u roku od 8 dana od prijema, a reklamacija se rešava najkasnije u roku od 15 dana od dana prijema. Rok za rešavanje može se produžiti samo jednom, iz objektivnih razloga i uz saglasnost kupca. Evidencija primljenih reklamacija se vodi.' ),
				array( 'h2', '8. Vansudsko rešavanje sporova' ),
				array( 'p', 'Prodavac je po zakonu obavezan da učestvuje u postupku vansudskog rešavanja potrošačkih sporova. Ako se reklamacija odbije ili se spor ne reši dogovorom, kupac može da pokrene vansudsko rešavanje spora pred telom sa liste koju objavljuje ministarstvo nadležno za trgovinu. Postupak je za kupca besplatan.' ),
				array( 'h2', '9. Zaštita podataka' ),
				array( 'p', 'Podatke iz porudžbine koristimo samo za isporuku i komunikaciju o porudžbini, a prodavcu i kurirskoj službi dajemo samo ono što im treba za slanje paketa. Više u Politici privatnosti.' ),
				array( 'h2', '10. Izmene uslova' ),
				array( 'p', 'Ovi uslovi mogu da se izmene. Za svaku porudžbinu važe uslovi objavljeni u trenutku njenog slanja.' ),
			),
		),

		'politika-privatnosti' => array(
			'Politika privatnosti',
			'Koje podatke prikupljamo, zašto, koliko ih čuvamo i koja su tvoja prava.',
			array(
				array( 'h2', 'Ko obrađuje podatke' ),
				array( 'p', 'Rukovalac podacima je ' . $seller . '. Za sva pitanja o podacima piši na [carevna polje="email"].' ),
				array( 'h2', 'Koje podatke prikupljamo i zašto' ),
				array(
					'ul',
					array(
						'<strong>Porudžbina:</strong> ime i prezime, adresa, telefon, email (ako ga upišeš), napomena za kurira i poruka za karticu. Koristimo ih da isporučimo porudžbinu i da te obavestimo o njoj. Osnov je izvršenje ugovora.',
						'<strong>Kontakt forma:</strong> ime, email ili telefon i poruka, da bismo ti odgovorili.',
						'<strong>Newsletter:</strong> email adresa, samo ako se prijaviš. Osnov je tvoj pristanak, a odjava je moguća u svakom trenutku.',
						'<strong>Knjigovodstvo:</strong> podaci sa računa čuvaju se onoliko koliko propisi o računovodstvu i porezima zahtevaju.',
						'<strong>Tehnički podaci:</strong> IP adresa i podaci o pregledaču, radi bezbednosti i rada sajta.',
					),
				),
				array( 'h2', 'Kome dajemo podatke' ),
				array( 'p', 'Podatke za dostavu (ime, adresa, telefon, iznos za naplatu i poruka za karticu) dajemo prodavcu čiji je proizvod, jer on pakuje i šalje paket, i kurirskoj službi koja ga dostavlja. Prodavci su navedeni u Uslovima kupovine. Sajt i podaci se čuvaju kod pružaoca hosting usluga, koji ih obrađuje samo po našem nalogu. Podatke ne prodajemo i ne dajemo drugima za njihov marketing.' ),
				array( 'h2', 'Kolačići' ),
				array( 'p', '[carevna_kolacici]' ),
				array( 'h2', 'Koliko čuvamo podatke' ),
				array( 'p', 'Podatke o porudžbini čuvamo dok traje rok za reklamaciju i koliko zahtevaju propisi o računovodstvu. Poruke iz kontakt forme čuvamo dok je potrebno da odgovorimo. Email za newsletter čuvamo dok se ne odjaviš.' ),
				array( 'h2', 'Tvoja prava' ),
				array( 'p', 'Imaš pravo da tražiš uvid u svoje podatke, ispravku, brisanje, ograničenje obrade i prenos podataka, kao i da povučeš pristanak i uložiš prigovor na obradu. Zahtev pošalji na [carevna polje="email"], a odgovorićemo bez odlaganja, najkasnije u roku od 30 dana.' ),
				array( 'p', 'Ako smatraš da podatke obrađujemo suprotno zakonu, možeš da podneseš pritužbu Povereniku za informacije od javnog značaja i zaštitu podataka o ličnosti (www.poverenik.rs).' ),
				array( 'h2', 'Izmene' ),
				array( 'p', 'Ovu politiku možemo da dopunimo, na primer kad uvedemo novi servis. Važeća verzija je uvek na ovoj strani.' ),
			),
		),

		'o-nama' => array(
			'O nama',
			'Nakit za svaki dan i za poklon. Šaljemo širom Srbije.',
			array(
				array( 'p', 'Carevna je online prodavnica nakita za svaki dan i za poklon: ogrlice, minđuše, narukvice i prstenje od hirurškog čelika, srebra 925 i zlata.' ),
				array( 'p', 'Biramo nežne komade koje nosiš svaki dan, na posao, na kafu i na slavu, a ne čuvaš ih za posebne prilike. Nakit stiže iz magacina proverenih domaćih prodavaca, a mi brinemo da porudžbina stigne brzo i lepo upakovana.' ),
				array( 'p', 'Svaki komad stiže u poklon kutijici, a plaćaš kuriru kad paket stigne. Ako nisi sigurna koju veličinu ili dužinu da izabereš, piši nam na Viber pa ćemo pomoći.' ),
			),
		),
	);
}

/**
 * Da li je sadržaj strane prazan ili privremen (može da se upiše novi tekst).
 *
 * @param string $content Sadržaj.
 */
function carevna_page_is_blank( string $content ): bool {
	$text = trim( wp_strip_all_tags( $content ) );
	return '' === $text || '[Tekst stiže pre puštanja sajta.]' === $text;
}

/**
 * Upisuje tekstove u strane (samo prazne ili privremene).
 */
function carevna_seed_pages_content(): array {
	$done = array();
	foreach ( carevna_pages_content() as $slug => $page ) {
		$post = get_page_by_path( $slug );
		$args = array(
			'post_title'   => $page[0],
			'post_excerpt' => $page[1],
			'post_content' => carevna_blocks( $page[2] ),
		);
		if ( $post ) {
			if ( ! carevna_page_is_blank( (string) $post->post_content ) ) {
				continue;
			}
			$args['ID'] = $post->ID;
			wp_update_post( $args );
		} else {
			wp_insert_post(
				$args + array(
					'post_name'   => $slug,
					'post_status' => 'publish',
					'post_type'   => 'page',
					'meta_input'  => array( '_carevna_setup' => 1 ),
				)
			);
		}
		$done[] = $slug;
	}
	return array( $done ? 'Tekstovi strana: ' . implode( ', ', $done ) : 'Tekstovi strana: sve strane već imaju tekst, nije menjano' );
}

/**
 * Politika privatnosti: pasus o kolačićima postaje kratki kod koji prati uključene servise
 * (za strane napravljene pre nego što je kod postojao).
 */
function carevna_update_privacy_cookies(): array {
	$page = get_page_by_path( 'politika-privatnosti' );
	if ( ! $page ) {
		return array();
	}
	$old = 'Sajt koristi neophodne kolačiće da bi korpa i naplata radile. Omiljeni proizvodi se čuvaju samo u tvom pregledaču. Ako uvedemo kolačiće za analitiku ili oglase, pre toga ćemo te pitati za saglasnost i dopuniti ovu stranu.';
	if ( false === strpos( (string) $page->post_content, $old ) ) {
		return array();
	}
	wp_update_post(
		array(
			'ID'           => $page->ID,
			'post_content' => str_replace( $old, '[carevna_kolacici]', (string) $page->post_content ),
		)
	);
	return array( 'Politika privatnosti: pasus o kolačićima prati uključene servise' );
}

/**
 * Tekstovi za Linea model (dec 2026): menja strane samo ako su još uvek tačno prvi seed tekst
 * (niko ih nije ručno menjao). Dostava je posle BEX migracije, zato je njen hash sa "BEX".
 */
function carevna_update_pages_linea(): array {
	$old  = array(
		'dostava-i-placanje'   => '528d995da99fa4ebf9cb6b0f000ec8cb46b7e0a0445614df5eddd6f7d0649c15',
		'povrat-i-zamena'      => '8577a029636976786029e3a1a8bbbfd9723ed1ac977463b4f70be43922bbef94',
		'nega-srebra'          => '5ecd2eced76382a164ced1a8137652fea349e8341e0cf01d258244b478ba6be5',
		'uslovi-kupovine'      => '62f208bbc9acb2672b8b78324e12df3ed43c2d7c27757ea399105e7e3652b53d',
		'politika-privatnosti' => '383c481d9d9f5e2a61cd1175a62e2a02e53bac073be01262de5743711b518bae',
		'o-nama'               => 'c12e185f3dbd04935cae70e3ede0baf91ef433eb8ed165a38a74ef422daf0ee2',
	);
	$new  = carevna_pages_content();
	$done = array();
	$kept = array();
	foreach ( $old as $slug => $hash ) {
		$post = get_page_by_path( $slug );
		if ( ! $post || ! isset( $new[ $slug ] ) ) {
			continue;
		}
		if ( hash( 'sha256', (string) $post->post_content ) !== $hash ) {
			$kept[] = $slug;
			continue;
		}
		wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_title'   => $new[ $slug ][0],
				'post_excerpt' => $new[ $slug ][1],
				'post_content' => carevna_blocks( $new[ $slug ][2] ),
			)
		);
		$done[] = $slug;
	}
	return array( 'Strane za Linea model: ' . ( $done ? implode( ', ', $done ) : 'ništa' ) . ( $kept ? ' · ručno menjane, nisu dirane: ' . implode( ', ', $kept ) : '' ) );
}

add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_pages_v', 0 ) >= 2 ) {
			return;
		}
		update_option( 'carevna_pages_v', 2 );
		set_transient( 'carevna_pages_v2_log', carevna_update_pages_linea(), DAY_IN_SECONDS );
	}
);

// Broj se više ne ispisuje u Uslovima (spam): umesto broja link „Viber“.
add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_pages_v', 0 ) >= 3 ) {
			return;
		}
		update_option( 'carevna_pages_v', 3 );
		$page = get_page_by_path( 'uslovi-kupovine' );
		$old  = 'email [carevna polje="email"], Viber [carevna polje="phone"].';
		if ( $page && false !== strpos( (string) $page->post_content, $old ) ) {
			wp_update_post(
				array(
					'ID'           => $page->ID,
					'post_content' => str_replace( $old, 'email [carevna polje="email"] ili poruka na [carevna_viber].', (string) $page->post_content ),
				)
			);
		}
	}
);
