<?php
/**
 * Blog: teme (kategorije) i probne objave iz dizajna.
 * Probne objave imaju oznaku _carevna_placeholder i brišu se jednim klikom (Alati → Carevna).
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Teme bloga: slug => [naziv, opis].
 */
function carevna_blog_topics(): array {
	return array(
		'nega-nakita' => array( 'Nega nakita', 'Kako da srebro ostane sjajno: čišćenje, čuvanje i šta mu škodi.' ),
		'pokloni'     => array( 'Pokloni', 'Ideje za poklone po prilici i budžetu, spremne za poklanjanje.' ),
		'vodici'      => array( 'Vodiči', 'Dužine, veličine i mere, objašnjeno kratko i jasno.' ),
		'stil'        => array( 'Stil', 'Kako da kombinuješ i nosiš nakit svaki dan.' ),
	);
}

/**
 * Tekst objave u blok formatu (da se lepo uređuje u editoru).
 *
 * @param array $parts Delovi: ['p', tekst], ['h2', tekst], ['ul', [stavke]].
 */
function carevna_blocks( array $parts ): string {
	$out = array();
	foreach ( $parts as $part ) {
		list( $type, $value ) = $part;
		if ( 'h2' === $type ) {
			$out[] = "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$value}</h2>\n<!-- /wp:heading -->";
		} elseif ( 'h3' === $type ) {
			$out[] = "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">{$value}</h3>\n<!-- /wp:heading -->";
		} elseif ( 'ul' === $type || 'ol' === $type ) {
			$items = implode( '', array_map( static fn( $i ) => "<!-- wp:list-item -->\n<li>{$i}</li>\n<!-- /wp:list-item -->", $value ) );
			$attrs = 'ol' === $type ? ' {"ordered":true}' : '';
			$out[] = "<!-- wp:list{$attrs} -->\n<{$type} class=\"wp-block-list\">{$items}</{$type}>\n<!-- /wp:list -->";
		} elseif ( 'table' === $type ) {
			$head  = array_shift( $value );
			$thead = '<thead><tr>' . implode( '', array_map( static fn( $c ) => "<th>{$c}</th>", $head ) ) . '</tr></thead>';
			$tbody = '<tbody>' . implode( '', array_map( static fn( $r ) => '<tr>' . implode( '', array_map( static fn( $c ) => "<td>{$c}</td>", $r ) ) . '</tr>', $value ) ) . '</tbody>';
			$out[] = "<!-- wp:table -->\n<figure class=\"wp-block-table\"><table>{$thead}{$tbody}</table></figure>\n<!-- /wp:table -->";
		} elseif ( 'raw' === $type ) {
			$out[] = "<!-- wp:shortcode -->\n{$value}\n<!-- /wp:shortcode -->";
		} elseif ( 'note' === $type ) {
			$out[] = "<!-- wp:paragraph {\"className\":\"is-note\"} -->\n<p class=\"is-note\">{$value}</p>\n<!-- /wp:paragraph -->";
		} else {
			$out[] = "<!-- wp:paragraph -->\n<p>{$value}</p>\n<!-- /wp:paragraph -->";
		}
	}
	return implode( "\n\n", $out );
}

/**
 * Probne objave: slug => podaci. Prva je istaknuta.
 */
function carevna_blog_seed_posts(): array {
	return array(
		'zasto-srebro-tamni' => array(
			'title'   => 'Zašto srebro tamni i kako da ga vratiš da sija',
			'topic'   => 'nega-nakita',
			'image'   => 'b7dae95bd64c9f44ff85e8a42e2ffc55',
			'excerpt' => 'Srebro 925 vremenom potamni, to je normalno i ne znači da nije pravo. Evo šta ga ubrzava i kako da ga očistiš kod kuće za par minuta.',
			'sticky'  => true,
			'body'    => array(
				array( 'p', 'Ako je tvoja omiljena ogrlica posle nekoliko meseci dobila žućkast ili sivkast ton, ne brini. To se dešava svakom pravom srebru i ne znači da je nakit loš. Naprotiv, to je jedan od znakova da je srebro pravo.' ),
				array( 'h2', 'Zašto srebro tamni' ),
				array( 'p', 'Srebro reaguje sa sumporom iz vazduha i na površini se stvara tanak sloj koji mu menja boju. Srebro 925 ima 92,5% čistog srebra, a ostatak je najčešće bakar, koji ga čini čvršćim. Zato potamni malo brže od čistog srebra, ali je zato otporno na svakodnevno nošenje.' ),
				array( 'p', 'Tamnjenje ubrzavaju:' ),
				array( 'ul', array( 'parfem, losion i lak za kosu', 'znoj i vlaga u kupatilu', 'hlor iz bazena i sredstva za čišćenje', 'čuvanje na otvorenom, u istoj kutiji sa drugim nakitom' ) ),
				array( 'h2', 'Kako da ga očistiš kod kuće' ),
				array( 'p', 'Za blago potamnelo srebro dovoljna je mlaka voda sa par kapi blagog deterdženta. Ostavi nakit u vodi nekoliko minuta, pa ga nežno prođi mekom četkicom, isperi i dobro osuši mekanom krpom.' ),
				array( 'p', 'Ako je tamnjenje jače, obloži činiju aluminijumskom folijom, stavi nakit, pospi kašiku sode bikarbone i prelij vrućom vodom. Posle par minuta izvadi, isperi i osuši. Ovaj način ne koristi za nakit sa biserima ili lepljenim kamenčićima.' ),
				array( 'h2', 'Kako da duže ostane sjajno' ),
				array( 'ul', array( 'stavi nakit poslednji, posle parfema i šminke', 'skini ga pre tuširanja, bazena i treninga', 'čuvaj svaki komad posebno, u kesici ili kutijici', 'nosi ga često, jer nošenje usporava tamnjenje' ) ),
				array( 'p', 'Svaki komad iz Carevne stiže u kutijici u kojoj može i da se čuva. Ako nisi sigurna kako da očistiš neki komad, piši nam na Viber.' ),
			),
		),
		'duzina-ogrlice' => array(
			'title'   => 'Koja dužina ogrlice ti stoji: 40, 45 ili 50 cm',
			'topic'   => 'vodici',
			'image'   => '4605a5713056c9af4b6fffe5bbf114a4',
			'excerpt' => 'Kako da izmeriš koncem kod kuće i koja dužina ide uz koji izrez.',
			'body'    => array(
				array( 'p', 'Ista ogrlica izgleda potpuno drugačije na 40 i na 50 cm. Dobra vest je da ne moraš da pogađaš: treba ti samo konac i ogledalo.' ),
				array( 'h2', 'Šta znači koja dužina' ),
				array( 'ul', array( '<strong>40 cm</strong> leži blizu vrata, iznad ključnih kostiju. Lepo stoji uz otvorene izreze i košulje.', '<strong>45 cm</strong> pada na ključne kosti. Najčešći izbor i najsigurniji ako kupuješ poklon.', '<strong>50 cm</strong> pada ispod ključnih kostiju. Dobra je uz majice sa okruglim izrezom i za nošenje više ogrlica zajedno.' ) ),
				array( 'h2', 'Kako da izmeriš kod kuće' ),
				array( 'p', 'Stavi konac oko vrata i pusti ga da padne tamo gde želiš da ti stoji privezak. Označi mesto gde se krajevi spajaju, pa izmeri konac lenjirom. To je dužina koju tražiš.' ),
				array( 'p', 'Ako si između dve dužine, uzmi dužu. Kraća ogrlica može da žulja, a duža uvek lepo pada.' ),
			),
		),
		'pokloni-za-8-mart' => array(
			'title'   => 'Pokloni za 8. mart do 4.000 dinara',
			'topic'   => 'pokloni',
			'image'   => '20fa76d608851980506a6b0e86737727',
			'excerpt' => 'Nežni komadi koje će nositi svaki dan, upakovani i spremni za poklanjanje.',
			'body'    => array(
				array( 'p', 'Dobar poklon za 8. mart ne mora da bude skup. Mora da bude nešto što će nositi, a ne držati u fioci.' ),
				array( 'h2', 'Šta da izabereš' ),
				array( 'ul', array( 'Tanak lančić sa malim priveskom, koji ide uz sve.', 'Male minđuše karike, za svaki dan.', 'Prsten koji se nosi sam ili uz druge.' ) ),
				array( 'p', 'Ako ne znaš njenu veličinu prstena, sigurniji izbor su ogrlica ili minđuše. Za ogrlicu uzmi 45 cm, to je dužina koja stoji većini.' ),
				array( 'p', 'Svaki komad stiže u poklon kutijici, a na naplati možeš da upišeš poruku za karticu.' ),
			),
		),
		'velicina-prstena' => array(
			'title'   => 'Kako da izmeriš veličinu prstena kod kuće',
			'topic'   => 'vodici',
			'image'   => 'f5cbc041ffb130c638fa08954501470b',
			'excerpt' => 'Treba ti samo papir i lenjir. Plus šta da radiš ako si između dve veličine.',
			'body'    => array(
				array( 'p', 'Veličina prstena kod nas je obim prsta u milimetrima. Ako ti je obim 54 mm, treba ti veličina 54.' ),
				array( 'h2', 'Merenje papirom' ),
				array( 'ul', array( 'Iseci tanku traku papira, široku oko pola centimetra.', 'Obmotaj je oko prsta na kom ćeš nositi prsten, tamo gde je najdeblji.', 'Označi mesto gde se traka spaja i izmeri dužinu lenjirom.' ) ),
				array( 'p', 'Meri uveče, kad su prsti malo deblji, i ne zateži traku previše. Prsten treba da prođe preko zgloba uz malo otpora.' ),
				array( 'h2', 'Ako si između dve veličine' ),
				array( 'p', 'Uzmi veću. Ako ti ipak ne odgovara, imaš 14 dana za zamenu.' ),
			),
		),
		'vise-ogrlica-zajedno' => array(
			'title'   => 'Kako da nosiš više ogrlica zajedno',
			'topic'   => 'stil',
			'image'   => '179fd7b25695ecce266ac899a218297d',
			'excerpt' => 'Tri dužine, jedan metal i jedan privezak koji je glavni. Pravilo koje uvek radi.',
			'body'    => array(
				array( 'p', 'Slojevi ogrlica izgledaju kao da su slučajno složeni, ali iza toga stoji jednostavno pravilo.' ),
				array( 'ul', array( 'Različite dužine, sa razmakom od oko 5 cm, na primer 40, 45 i 50 cm.', 'Jedan metal, da sve izgleda kao komplet.', 'Jedan glavni privezak, a ostali lančići neka budu tanki i jednostavni.' ) ),
				array( 'p', 'Počni sa dve ogrlice, pa dodaj treću kad se navikneš. Najlakše je sa tankim lančićem i jednom ogrlicom sa priveskom.' ),
			),
		),
		'srebro-925-zig' => array(
			'title'   => 'Srebro 925: šta znači žig i kako da prepoznaš pravo srebro',
			'topic'   => 'nega-nakita',
			'image'   => '08b94720ccfaac826d68ee95ea8483c3',
			'excerpt' => 'Šta piše na žigu, zašto 925 a ne 1000 i na šta da paziš kad kupuješ online.',
			'body'    => array(
				array( 'p', 'Broj 925 znači da je u nakitu 92,5% čistog srebra. Ostatak je drugi metal, najčešće bakar, jer je čisto srebro previše mekano za nakit koji se nosi svaki dan.' ),
				array( 'h2', 'Gde je žig' ),
				array( 'p', 'Na ogrlicama je obično na kopči ili pločici pored nje, na prstenju sa unutrašnje strane, a na minđušama na zatvaraču ili iglici. Žig je sitan, pa ti može zatrebati lupa.' ),
				array( 'h2', 'Na šta da paziš kad kupuješ online' ),
				array( 'ul', array( 'da u opisu jasno piše srebro 925, a ne samo „srebrna boja“', 'da prodavac navodi materijal svakog kamena', 'da možeš da vratiš nakit ako nisi zadovoljna' ) ),
			),
		),
		'poklon-za-godisnjicu' => array(
			'title'   => 'Šta pokloniti devojci za godišnjicu',
			'topic'   => 'pokloni',
			'image'   => '20b14a030c1222ac74a2f70dcd0b4a1b',
			'excerpt' => 'Ideje po budžetu, od tankog lančića do kompleta ogrlica i minđuše.',
			'body'    => array(
				array( 'p', 'Nakit za godišnjicu treba da bude nešto što će nositi i podsećati je na vas, a ne komad za posebne prilike.' ),
				array( 'ul', array( '<strong>Do 4.000 din:</strong> tanak lančić ili male minđuše.', '<strong>Do 6.000 din:</strong> ogrlica sa priveskom koji ima značenje, na primer srce ili kap.', '<strong>Preko 6.000 din:</strong> komplet ogrlice i minđuša.' ) ),
				array( 'p', 'Ako niste sigurni koju dužinu ogrlice nosi, uzmi 45 cm. Poruku za karticu upisuješ na naplati.' ),
			),
		),
	);
}

/**
 * Teme, osnova URL-a (/tema/...) i sklanjanje probne objave iz instalacije.
 */
function carevna_setup_blog(): array {
	$log = array();

	global $wp_rewrite;
	if ( 'tema' !== get_option( 'category_base' ) ) {
		$wp_rewrite->set_category_base( 'tema' ); // Čuva podešavanje i odmah pravi nova pravila za URL.
	}

	$default = (int) get_option( 'default_category' );
	if ( $default ) {
		$term = get_term( $default, 'category' );
		if ( $term && ! is_wp_error( $term ) && 'ostalo' !== $term->slug ) {
			wp_update_term( $default, 'category', array( 'name' => 'Ostalo', 'slug' => 'ostalo' ) );
		}
	}

	$order = 1;
	foreach ( carevna_blog_topics() as $slug => $topic ) {
		$term = get_term_by( 'slug', $slug, 'category' );
		if ( ! $term ) {
			$res = wp_insert_term( $topic[0], 'category', array( 'slug' => $slug, 'description' => $topic[1] ) );
			$tid = is_wp_error( $res ) ? 0 : (int) $res['term_id'];
		} else {
			$tid = (int) $term->term_id;
		}
		if ( $tid ) {
			update_term_meta( $tid, 'order', $order++ );
		}
	}
	$log[] = 'Blog: teme ' . implode( ', ', array_keys( carevna_blog_topics() ) ) . ' (URL /tema/...)';

	// "Hello world" iz instalacije ide u otpad (može da se vrati).
	$hello = get_post( 1 );
	if ( $hello && 'post' === $hello->post_type && 'publish' === $hello->post_status
		&& in_array( $hello->post_title, array( 'Hello world!', 'Здраво свете!', 'Zdravo svete!' ), true ) ) {
		wp_trash_post( 1 );
		$log[] = 'Blog: probna objava iz instalacije je u otpadu';
	}

	return $log;
}

/**
 * Ubacuje probne objave (preskače one koje već postoje).
 */
function carevna_seed_posts(): array {
	carevna_setup_blog();
	$created = 0;
	$time    = time();
	foreach ( carevna_blog_seed_posts() as $slug => $post ) {
		if ( get_page_by_path( $slug, OBJECT, 'post' ) ) {
			continue;
		}
		$term = get_term_by( 'slug', $post['topic'], 'category' );
		$id   = wp_insert_post(
			array(
				'post_type'     => 'post',
				'post_status'   => 'publish',
				'post_name'     => $slug,
				'post_title'    => $post['title'],
				'post_excerpt'  => $post['excerpt'],
				'post_content'  => carevna_blocks( $post['body'] ),
				'post_category' => $term ? array( (int) $term->term_id ) : array(),
				'post_date'     => wp_date( 'Y-m-d H:i:s', $time - $created * DAY_IN_SECONDS * 4 ),
				'meta_input'    => array( CAREVNA_PLACEHOLDER_META => 1 ),
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			continue;
		}
		$image = carevna_seed_image_id( $post['image'] );
		if ( $image ) {
			set_post_thumbnail( $id, $image );
		}
		if ( ! empty( $post['sticky'] ) ) {
			stick_post( $id );
		}
		++$created;
	}
	return array( 'Probne objave: ubačeno ' . $created );
}

/**
 * Briše probne objave (pravi tekstovi ostaju).
 */
function carevna_delete_placeholder_posts(): array {
	$ids = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'meta_key'       => CAREVNA_PLACEHOLDER_META, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		unstick_post( $id );
		wp_delete_post( $id, true );
	}
	return array( 'Probne objave: obrisano ' . count( $ids ) );
}
