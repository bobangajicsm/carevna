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
						'Dostava kurirskom službom: <strong>[carevna_dostava]</strong>.',
						'Za porudžbine preko <strong>[carevna_besplatno]</strong> dostava je besplatna.',
						'Poklon kutijica i kartica su uvek gratis.',
					),
				),
				array( 'h2', 'Koliko traje dostava' ),
				array( 'p', 'Porudžbinu pakujemo i predajemo kurirskoj službi [NAZIV KURIRSKE SLUŽBE], a paket stiže za [carevna_rok]. Kurir te zove pre dostave, zato upiši broj telefona na koji si dostupna.' ),
				array( 'p', 'Porudžbine primamo 0–24. Šaljemo radnim danima, pa porudžbina iz petka uveče ili vikenda kreće u ponedeljak.' ),
				array( 'h2', 'Kad paket stigne' ),
				array( 'p', 'Pre nego što platiš, pogledaj da paket spolja nije oštećen. Ako jeste, ne preuzimaj ga i javi nam se, poslaćemo novi.' ),
				array( 'p', 'Ako te kurir ne zatekne, ostaviće obaveštenje ili te pozvati ponovo. Ako ne možeš da preuzmeš paket, javi nam se na vreme da dogovorimo novu dostavu.' ),
				array( 'h2', 'Šaljem kao poklon' ),
				array( 'p', 'Na naplati upiši adresu osobe kojoj šalješ i označi da je poklon. Poruku za karticu napišemo rukom i stavimo u paket.' ),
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
						'Pošalji nakit nazad najkasnije 14 dana od dana kada si nam javila da odustaješ, na adresu: [carevna polje="biz_address"].',
						'Novac ti vraćamo najkasnije 14 dana od dana kada smo primili tvoju izjavu o odustanku. Pošto si platila pouzećem, novac uplaćujemo na tvoj tekući račun, pa ga upiši u obrazac. Možemo da sačekamo da paket stigne ili da nam pošalješ dokaz da si ga poslala.',
					),
				),
				array( 'p', 'Vraćamo ceo iznos koji si platila, uključujući i osnovnu cenu dostave. Trošak slanja paketa nazad snosiš ti.' ),
				array( 'p', 'Nakit možeš da pogledaš i probaš kao u radnji. Ako je nošen ili oštećen više od toga, možemo da umanjimo povraćaj za umanjenu vrednost. Najbolje je da ga vratiš u kutijici u kojoj je stigao.' ),
				array( 'h2', 'Zamena za drugu veličinu ili dužinu' ),
				array( 'p', 'Ako ti prsten ne odgovara ili želiš drugu dužinu ogrlice, javi nam se u roku od 14 dana. Pošalješ nam nakit, a mi tebi drugu veličinu čim stigne. Ako je cena drugačija, razliku dogovaramo pre slanja.' ),
				array( 'h2', 'Obrazac za odustanak' ),
				array( 'p', 'Kopiraj tekst, popuni i pošalji na [carevna polje="email"]:' ),
				array( 'note', '<strong>Prima:</strong> ' . $seller . ', email: [carevna polje="email"]<br><br>Ovim obaveštavam da odustajem od ugovora o prodaji sledeće robe: ____________<br>Broj porudžbine: ____________<br>Datum porudžbine: ____________ Datum prijema: ____________<br>Ime i prezime: ____________<br>Adresa: ____________<br>Broj tekućeg računa za povraćaj novca: ____________<br>Razlog (nije obavezno): ____________<br>Datum: ____________ Potpis (samo ako se šalje poštom): ____________' ),
				array( 'h2', 'Reklamacija: ako nakit ima grešku' ),
				array( 'p', 'Odgovaramo za saobraznost nakita, odnosno da je onakav kakav je opisan i bez greške, u roku od dve godine od dana isporuke. Ako primetiš grešku, javi nam se mejlom na [carevna polje="email"], telefonom ili porukom, i pošalji broj porudžbine i fotografiju.' ),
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
				array( 'p', 'Ako se ne dogovorimo, možeš da pokreneš vansudsko rešavanje potrošačkog spora. Po zakonu smo obavezni da učestvujemo u tom postupku. Postupak je besplatan, a listu tela za vansudsko rešavanje sporova objavljuje ministarstvo nadležno za trgovinu.' ),
			),
		),

		'nega-srebra' => array(
			'Nega srebra',
			'Srebro 925 vremenom potamni, to je normalno. Evo kako da ostane sjajno i kako da ga očistiš kod kuće.',
			array(
				array( 'h2', 'Zašto srebro tamni' ),
				array( 'p', 'Srebro reaguje sa sumporom iz vazduha i na površini se stvara tanak tamni sloj. Srebro 925 ima 92,5% čistog srebra, a ostatak je najčešće bakar koji ga čini čvršćim. Tamnjenje ne znači da nakit nije pravi.' ),
				array( 'p', 'Tamnjenje ubrzavaju parfem, krema i lak za kosu, znoj, vlaga, hlor iz bazena i sredstva za čišćenje.' ),
				array( 'h2', 'Svakodnevna nega' ),
				array(
					'ul',
					array(
						'Stavi nakit poslednji, kad se parfem i krema upiju.',
						'Skini ga pre tuširanja, bazena, mora, treninga i spremanja.',
						'Posle nošenja ga prebriši mekom suvom krpicom.',
						'Čuvaj svaki komad posebno, u kesici ili kutijici, da se ne grebe i ne zapliće.',
						'Nosi ga često. Nakit koji se nosi sporije tamni od onog u fioci.',
					),
				),
				array( 'h2', 'Čišćenje kod kuće' ),
				array( 'h3', 'Blago potamnelo srebro' ),
				array( 'p', 'Mlaka voda i par kapi blagog deterdženta za sudove. Ostavi nakit par minuta, nežno prođi mekom četkicom, isperi i dobro osuši.' ),
				array( 'h3', 'Jače potamnelo srebro' ),
				array( 'p', 'Obloži činiju aluminijumskom folijom, stavi nakit, pospi kašiku sode bikarbone i prelij vrućom vodom. Posle par minuta izvadi, isperi i osuši mekom krpom.' ),
				array( 'note', 'Nakit sa biserima, lepljenim ili poroznim kamenom ne potapaj u vodu i ne čisti sodom. Samo ga prebriši suvom krpicom. Za nakit sa cirkonima dovoljna je mlaka voda i mekana četkica.' ),
				array( 'p', 'Ne koristi pastu za zube, varikinu ni grube sunđere, jer grebu i oštećuju srebro. Ako nisi sigurna kako da očistiš neki komad, piši nam na Viber.' ),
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
			'Pravila kupovine u online prodavnici Carevna: porudžbina, cene, plaćanje, dostava, odustanak i reklamacije.',
			array(
				array( 'h2', '1. Prodavac' ),
				array( 'p', 'Prodavac je ' . $seller . ' (u daljem tekstu: Carevna ili prodavac). Kontakt: email [carevna polje="email"], telefon [carevna polje="phone"].' ),
				array( 'p', 'Ovi uslovi važe za kupovinu na sajtu carevna.rs. Kupovinom potvrđuješ da si ih pročitala i da se slažeš sa njima. Na odnose koji ovde nisu uređeni primenjuju se Zakon o zaštiti potrošača, Zakon o elektronskoj trgovini i Zakon o obligacionim odnosima.' ),
				array( 'h2', '2. Porudžbina i ugovor' ),
				array( 'p', 'Porudžbinu šalješ klikom na dugme „Potvrdi porudžbinu“ na naplati. Ugovor o prodaji na daljinu je zaključen kada ti potvrdimo porudžbinu mejlom, porukom ili telefonom. Ako proizvod u međuvremenu nije dostupan, javićemo ti se i porudžbina se poništava bez troškova za tebe.' ),
				array( 'h2', '3. Proizvodi i cene' ),
				array( 'p', 'Trudimo se da fotografije i opisi verno prikazuju nakit. Male razlike u nijansi su moguće zbog ekrana i osvetljenja.' ),
				array( 'p', 'Cene su izražene u dinarima i konačne su. Pored cene plaća se samo dostava, ako porudžbina ne ispunjava uslov za besplatnu dostavu, i taj iznos vidiš pre potvrde porudžbine. Važi cena koja je bila istaknuta u trenutku slanja porudžbine.' ),
				array( 'h2', '4. Plaćanje' ),
				array( 'p', 'Plaća se pouzećem, gotovinom kurirskoj službi prilikom preuzimanja paketa. Uz paket dobijaš račun.' ),
				array( 'h2', '5. Dostava' ),
				array( 'p', 'Dostavljamo na teritoriji Republike Srbije preko kurirske službe. Cena dostave je [carevna_dostava], a za porudžbine preko [carevna_besplatno] dostava je besplatna. Rok isporuke je [carevna_rok] od slanja. Detalji su na strani Dostava i plaćanje.' ),
				array( 'h2', '6. Pravo na odustanak' ),
				array( 'p', 'Kupac ima pravo da odustane od ugovora zaključenog na daljinu u roku od 14 dana od dana kada je roba dospela u njegovu državinu, bez navođenja razloga. Izjavu o odustanku može dati na obrascu sa strane Povrat i zamena ili na drugi nedvosmislen način, a izjava proizvodi dejstvo od dana kada je poslata prodavcu.' ),
				array( 'p', 'Kupac vraća robu najkasnije 14 dana od dana slanja izjave o odustanku i snosi direktne troškove vraćanja robe. Prodavac vraća sve što je kupac platio, uključujući osnovne troškove isporuke, najkasnije 14 dana od dana prijema izjave o odustanku. Prodavac može da odloži povraćaj dok ne primi robu ili dokaz da je roba poslata. Kupac odgovara za umanjenu vrednost robe koja nastane rukovanjem robom van onoga što je potrebno da se utvrde njena priroda, karakteristike i funkcionalnost.' ),
				array( 'h2', '7. Saobraznost i reklamacije' ),
				array( 'p', 'Prodavac odgovara za nesaobraznost robe ugovoru koja se pojavi u roku od dve godine od dana isporuke. Reklamacija se izjavljuje mejlom na [carevna polje="email"], telefonom ili porukom, uz dokaz o kupovini (račun ili broj porudžbine).' ),
				array( 'p', 'Prodavac bez odlaganja potvrđuje prijem reklamacije, odgovara najkasnije u roku od 8 dana od prijema, a reklamaciju rešava najkasnije u roku od 15 dana od dana prijema. Rok za rešavanje može se produžiti samo jednom, iz objektivnih razloga i uz saglasnost kupca. Prodavac vodi evidenciju primljenih reklamacija.' ),
				array( 'h2', '8. Vansudsko rešavanje sporova' ),
				array( 'p', 'Prodavac je po zakonu obavezan da učestvuje u postupku vansudskog rešavanja potrošačkih sporova. Ako prodavac odbije reklamaciju ili se spor ne reši dogovorom, kupac može da pokrene vansudsko rešavanje spora pred telom sa liste koju objavljuje ministarstvo nadležno za trgovinu. Postupak je za kupca besplatan.' ),
				array( 'h2', '9. Zaštita podataka' ),
				array( 'p', 'Podatke iz porudžbine koristimo samo za isporuku i komunikaciju o porudžbini. Više u Politici privatnosti.' ),
				array( 'h2', '10. Izmene uslova' ),
				array( 'p', 'Prodavac može da izmeni ove uslove. Za svaku porudžbinu važe uslovi objavljeni u trenutku njenog slanja.' ),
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
				array( 'p', 'Podatke za dostavu (ime, adresa, telefon, iznos za naplatu) dajemo kurirskoj službi koja dostavlja paket. Sajt i podaci se čuvaju kod pružaoca hosting usluga, koji ih obrađuje samo po našem nalogu. Podatke ne prodajemo i ne dajemo drugima za njihov marketing.' ),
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
			'Srebrni nakit za svaki dan i za poklon. Šaljemo širom Srbije.',
			array(
				array( 'p', 'Carevna je online prodavnica srebrnog nakita. Biramo nežne komade od srebra 925 koje možeš da nosiš svaki dan: ogrlice, minđuše, narukvice i prstenje.' ),
				array( 'p', '[Ovde ide kratka priča: ko stoji iza Carevne, kako je počelo i šta ti je važno kad biraš nakit. Dve-tri rečenice, iskreno i lično.]' ),
				array( 'p', 'Svaki komad pakujemo u poklon kutijicu, a plaćaš kuriru kad paket stigne. Ako nisi sigurna koju veličinu ili dužinu da izabereš, piši nam na Viber pa ćemo pomoći.' ),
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
