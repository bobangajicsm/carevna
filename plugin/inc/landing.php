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

const CAREVNA_LANDING_V = 4;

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

	return array(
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
					'rule'  => static fn( $p ) => $cat( $p, 'ogrlice' ) && $text( $p, '/\bsrc[ea]|\bsrcem|\bsrce/u' ),
				),
				array(
					'title' => 'Minđuše koje će nositi svaki dan',
					'text'  => 'Male alke i diskretne minđuše su sigurna kombinacija kad ne znaš tačno njen stil.',
					'rule'  => static fn( $p ) => $cat( $p, 'mindjuse' ) && ! $stil( $p, 'duge' ) && ( $stil( $p, 'alke' ) || $text( $p, '/na šraf|na sraf/u' ) ),
				),
				array(
					'title' => 'Narukvica sa detelinom ili srcem',
					'text'  => 'Nežna narukvica koju neće skidati, ni pod satom.',
					'rule'  => static fn( $p ) => $cat( $p, 'narukvice' ) && $text( $p, '/detelin|\bsrc[ea]|\bsrcem|\bsrce/u' ),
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
	$free = static function ( int $id, ?array $f ) use ( &$used, &$models, $model ): bool {
		return $f && ! isset( $used[ $id ] ) && ! isset( $models[ $model( $f ) ] );
	};

	$best_rule = $config['best_rule'] ?? null;
	foreach ( $ids as $id ) {
		if ( count( $out['best'] ) >= 4 ) {
			break;
		}
		$f = $fact( $id );
		if ( $free( $id, $f ) && ( ! $best_rule || $best_rule( $f ) ) ) {
			if ( empty( $config['image'] ) && count( $out['hero'] ) < 3 ) {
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
