<?php
/**
 * Tekstovi kategorija (H1, uvod, mali vodič) za katalog od čelika, srebra i zlata.
 * Seed ih koristi za nove instalacije, a migracija menja stare "srebrne" tekstove
 * samo tamo gde ih niko nije ručno menjao.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tekstovi po slug-u kategorije.
 */
function carevna_category_texts(): array {
	$care = '<h3>Kako da čuvaš nakit</h3>
<p>Skini nakit pre tuširanja, bazena i parfema i čuvaj ga u kutijici. Srebro koje potamni prebriši mekom krpicom.</p>';

	return array(
		'ogrlice'   => array(
			'h1'    => 'Ogrlice',
			'desc'  => 'Ogrlice od hirurškog čelika, srebra i zlata: tanki lančići, privesci i ogrlice sa cirkonima. Stižu u poklon kutijici, a plaćaš kuriru kad paket stigne.',
			'guide' => '<h2>Ogrlice za svaki dan</h2>
<p>Tanka ogrlica je komad koji ne skidaš. Ide uz belu majicu, uz džemper i uz haljinu za slavu.</p>
<h3>Koju dužinu lanca da izabereš?</h3>
<div class="guide-cards">
<div class="guide-card"><p class="guide-card__big">40 cm</p><p>Leži uz vrat. Za tanke lančiće i male priveske.</p></div>
<div class="guide-card"><p class="guide-card__big">45 cm</p><p>Najčešći izbor. Privezak pada tik ispod ključne kosti.</p></div>
<div class="guide-card"><p class="guide-card__big">50 cm</p><p>Duža, lepo stoji preko džempera.</p></div>
</div>
<h3>Čelik, srebro ili zlato?</h3>
<p>Hirurški čelik je za svaki dan i najpovoljniji. Srebro 925 je klasika koja ide uz sve. Zlato je za posebne prilike i poklone koji traju.</p>
<h3>Ogrlica kao poklon</h3>
<p>Svaka ogrlica stiže u poklon kutijici. Ako se ne dopadne, ima 14 dana da je vrati.</p>
' . $care,
		),
		'mindjuse'  => array(
			'h1'    => 'Minđuše',
			'desc'  => 'Minđuše od hirurškog čelika, srebra i zlata: male karike za svaki dan, viseće za izlazak i minđuše sa cirkonima. Stižu u poklon kutijici, a plaćaš kuriru.',
			'guide' => '<h2>Minđuše za svaki dan</h2>
<p>Male karike i dugmići su za svaki dan, viseće minđuše za izlazak i slavlja.</p>
<h3>Čelik, srebro ili zlato?</h3>
<p>Hirurški čelik ne menja boju od vode, pa je najbolji za svaki dan. Srebro 925 je klasika, a zlato je za poklone koji traju.</p>
' . $care,
		),
		'narukvice' => array(
			'h1'    => 'Narukvice',
			'desc'  => 'Narukvice od hirurškog čelika, srebra i zlata: tanki lančići, narukvice sa privescima i narukvice od končića. Stižu u poklon kutijici, a plaćaš kuriru kad paket stigne.',
			'guide' => '<h2>Narukvice</h2>
<p>Narukvica je lak poklon. Dužinu i kopču proveri u opisu svakog komada.</p>
' . $care,
		),
		'prstenje'  => array(
			'h1'    => 'Prstenje',
			'desc'  => 'Prstenje od hirurškog čelika, srebra i zlata, tanko za svaki dan ili sa cirkonom. Veličinu proveri u opisu svakog prstena.',
			'guide' => '<h2>Kako da izabereš veličinu prstena</h2>
<p>Obmotaj konac oko prsta, izmeri dužinu u milimetrima i uporedi je sa obimom u opisu prstena. Ako si između dve veličine, uzmi veću.</p>',
		),
		'pokloni'   => array(
			'h1'    => 'Pokloni',
			'desc'  => 'Nakit za poklon za svaki budžet. Svaki komad stiže u poklon kutijici, a plaćaš kuriru kad paket stigne.',
			'guide' => '',
		),
		'za-njega'  => array(
			'h1'    => 'Nakit za njega',
			'desc'  => 'Muški nakit za svaki dan i za poklon: narukvice, lanci i prstenje. Stiže u kutijici, a plaćaš kuriru kad paket stigne.',
			'guide' => '',
		),
		'privesci'  => array(
			'h1'    => 'Privesci',
			'desc'  => 'Privesci za lančić i narukvicu. Stižu u poklon kutijici, a plaćaš kuriru kad paket stigne.',
			'guide' => '',
		),
		'setovi'    => array(
			'h1'    => 'Setovi nakita',
			'desc'  => 'Setovi ogrlice i minđuša koji idu zajedno. Lep poklon, stiže u kutijici, a plaćaš kuriru kad paket stigne.',
			'guide' => '',
		),
		'zlatnici'  => array(
			'h1'    => 'Zlatnici',
			'desc'  => 'Zlatnici u blisteru, poklon za rođenje, krštenje, rođendan ili slavu. Stižu u poklon kutijici, a plaćaš kuriru kad paket stigne.',
			'guide' => '',
		),
		'pirsing'   => array(
			'h1'    => 'Pirsing',
			'desc'  => 'Pirsing nakit. Stiže u kutijici, a plaćaš kuriru kad paket stigne.',
			'guide' => '',
		),
	);
}

/**
 * Stari tekstovi iz prvog seed-a (md5), da migracija ne pregazi ručne izmene.
 */
function carevna_category_old_hashes(): array {
	return array(
		'ogrlice'   => array( '2eaa5a4816557732d9b983f695f889d7', '0886bd355aa8b0db3ea7532466bbdc7a', 'e73756b262b662128ee4b77cf4dd1681' ),
		'mindjuse'  => array( '338124dc0a8ca66fd8242a229b194d98', 'dade610f77d843478548baf307b4b7f4', '7f9c4afb2420a6cfd8a1ddd41e8e97ed' ),
		'narukvice' => array( 'bde754ba49ba3019270e24399497efed', '14beafa3735ab8f4fe62804c25a0e549', '8142fe7f00084a71455768c9401e799e' ),
		'prstenje'  => array( '9a58315407cedc5cd752c04a9152f90f', '759eade4bbb37bee70934950bbe38067', '455b1f7b84053fe7b9857342259ac533' ),
		'pokloni'   => array( 'e21ff0e1b24c3377408d53c5b6daa919', 'ad13441aec60c73931b640a2d9864b4f', '' ),
	);
}

/**
 * Upiše nove tekstove gde je polje prazno ili još uvek stari seed tekst.
 */
function carevna_category_texts_migrate(): array {
	$old = carevna_category_old_hashes();
	$log = array();
	foreach ( carevna_category_texts() as $slug => $text ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		$hashes = $old[ $slug ] ?? array( '', '', '' );
		$is_old = static fn( string $value, string $hash ): bool => '' === trim( $value ) || ( '' !== $hash && md5( $value ) === $hash );

		$changed = array();
		if ( $is_old( (string) get_term_meta( $term->term_id, 'carevna_h1', true ), $hashes[0] ) ) {
			update_term_meta( $term->term_id, 'carevna_h1', $text['h1'] );
			$changed[] = 'naslov';
		}
		if ( $is_old( (string) $term->description, $hashes[1] ) ) {
			wp_update_term( $term->term_id, 'product_cat', array( 'description' => $text['desc'] ) );
			$changed[] = 'uvod';
		}
		if ( '' !== $text['guide'] && $is_old( (string) get_term_meta( $term->term_id, 'carevna_guide', true ), $hashes[2] ) ) {
			update_term_meta( $term->term_id, 'carevna_guide', $text['guide'] );
			$changed[] = 'vodič';
		}
		if ( $changed ) {
			$log[] = $term->name . ': ' . implode( ', ', $changed );
		}
	}
	return $log;
}

add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_cat_texts_v', 0 ) >= 1 ) {
			return;
		}
		carevna_category_texts_migrate();
		update_option( 'carevna_cat_texts_v', 1 );
	}
);
