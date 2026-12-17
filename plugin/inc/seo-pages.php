<?php
/**
 * SEO strane: kategorije po ključnim rečima, koje se same pune proizvodima po materijalu i vrsti,
 * i popularnost (naša prodaja, pa Lineina prodaja) za „Najpopularnije“ i bedž „Najprodavanije“.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

// Povećaj kad se promene tekstovi u seo-texts.php: migracija ih upiše gde ih niko nije ručno menjao.
const CAREVNA_SEO_PAGES_V = 4;

/**
 * Pravila: slug kategorije => da li proizvod pripada. $p = činjenice o proizvodu (carevna_seo_facts).
 * Kategorije bez pravila (vrste: minđuše, ogrlice...) dolaze iz uvoza i ne diraju se.
 */
function carevna_seo_rules(): array {
	$has   = static fn( array $list, array $any ): bool => (bool) array_intersect( $list, $any );
	$girl  = static fn( array $p ): bool => ! in_array( 'za-njega', $p['cats'], true ) && ! in_array( 'mindjuse-decije', $p['tags'], true );
	return array(
		'alke'                      => static fn( $p ) => in_array( 'mindjuse', $p['cats'], true ) && ( in_array( 'alke', $p['stil'], true ) || in_array( 'mindjuse-alke', $p['tags'], true ) || preg_match( '/\balk[ea]/u', $p['name'] ) ),
		'visece-mindjuse'           => static fn( $p ) => in_array( 'mindjuse', $p['cats'], true ) && ( in_array( 'visece', $p['stil'], true ) || in_array( 'mindjuse-visece', $p['tags'], true ) || preg_match( '/\bvise[cć]/u', $p['name'] ) ),
		'decije-mindjuse'           => static fn( $p ) => in_array( 'mindjuse', $p['cats'], true ) && ( in_array( 'mindjuse-decije', $p['tags'], true ) || preg_match( '/de[cč]ij|za bebe|za devoj[cč]ic/u', $p['name'] ) ),
		'modni-nakit'               => static fn( $p ) => $has( $p['mats'], array( 'hirurski-celik', 'mesing' ) ),
		'nakit-od-hirurskog-celika' => static fn( $p ) => in_array( 'hirurski-celik', $p['mats'], true ),
		'srebrni-nakit'             => static fn( $p ) => in_array( 'srebro-925', $p['mats'], true ),
		'srebrne-mindjuse'          => static fn( $p ) => in_array( 'srebro-925', $p['mats'], true ) && in_array( 'mindjuse', $p['cats'], true ),
		'srebrni-lancici'           => static fn( $p ) => in_array( 'srebro-925', $p['mats'], true ) && in_array( 'ogrlice', $p['cats'], true ),
		'zlatni-nakit'              => static fn( $p ) => in_array( 'zlato', $p['mats'], true ) && ! in_array( 'zlatnici', $p['cats'], true ),
		'zlatne-mindjuse'           => static fn( $p ) => in_array( 'zlato', $p['mats'], true ) && in_array( 'mindjuse', $p['cats'], true ),
		'pokloni'                   => static fn( $p ) => ! in_array( 'pirsing', $p['cats'], true ),
		'poklon-za-devojku'         => static fn( $p ) => $girl( $p ) && $has( $p['cats'], array( 'ogrlice', 'mindjuse', 'narukvice', 'setovi', 'privesci' ) ) && $p['price'] > 0 && $p['price'] <= 6000,
		'poklon-za-mamu'            => static fn( $p ) => $girl( $p ) && $has( $p['cats'], array( 'ogrlice', 'mindjuse', 'narukvice', 'setovi', 'prstenje' ) ) && ( $has( $p['mats'], array( 'srebro-925', 'zlato' ) ) || in_array( 'setovi', $p['cats'], true ) ),
	);
}

/**
 * Kategorije koje nisu „vrsta“ proizvoda (materijal i pokloni): ne služe kao glavna kategorija u putanji.
 */
function carevna_seo_secondary_slugs(): array {
	return array( 'pokloni', 'poklon-za-devojku', 'poklon-za-mamu', 'modni-nakit', 'nakit-od-hirurskog-celika', 'srebrni-nakit', 'srebrne-mindjuse', 'srebrni-lancici', 'zlatni-nakit', 'zlatne-mindjuse' );
}

/**
 * Činjenice o proizvodu za pravila.
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_seo_facts( WC_Product $product ): array {
	$managed = array_keys( carevna_seo_rules() );
	$cats    = array();
	foreach ( $product->get_category_ids() as $id ) {
		$term = get_term( (int) $id, 'product_cat' );
		if ( $term && ! is_wp_error( $term ) && ! in_array( $term->slug, $managed, true ) ) {
			$cats[] = $term->slug;
		}
	}
	$mats = wc_get_product_terms( $product->get_id(), 'pa_materijal', array( 'fields' => 'slugs' ) );
	return array(
		'cats'  => $cats,
		'mats'  => is_array( $mats ) ? $mats : array(),
		'tags'  => array_map( 'strval', (array) $product->get_meta( '_carevna_izvor_oznake' ) ),
		'stil'  => array_map( 'strval', (array) $product->get_meta( '_carevna_stil' ) ),
		'name'  => mb_strtolower( $product->get_name() ),
		'price' => (float) $product->get_price(),
	);
}

/**
 * Upiše proizvod u SEO kategorije koje mu pripadaju (i izbaci iz onih koje više ne važe).
 *
 * @param WC_Product $product Proizvod.
 * @param bool       $save    Odmah sačuvaj.
 * @return bool Da li se nešto promenilo.
 */
function carevna_seo_assign( WC_Product $product, bool $save = true ): bool {
	static $ids = null;
	if ( null === $ids ) {
		$ids = array();
		foreach ( array_keys( carevna_seo_rules() ) as $slug ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( $term ) {
				$ids[ $slug ] = (int) $term->term_id;
			}
		}
	}
	if ( ! $ids ) {
		return false;
	}
	$facts   = carevna_seo_facts( $product );
	$current = array_map( 'intval', $product->get_category_ids() );
	$keep    = array_values( array_diff( $current, array_values( $ids ) ) );
	foreach ( carevna_seo_rules() as $slug => $rule ) {
		if ( isset( $ids[ $slug ] ) && $rule( $facts ) ) {
			$keep[] = $ids[ $slug ];
		}
	}
	$keep = array_values( array_unique( $keep ) );
	sort( $keep );
	$before = $current;
	sort( $before );
	if ( $keep === $before ) {
		return false;
	}
	$product->set_category_ids( $keep );
	if ( $save ) {
		$product->save();
	}
	return true;
}

/**
 * Napravi SEO kategorije koje fale i upiše tekstove (samo gde ih niko nije ručno menjao).
 */
function carevna_seo_install(): array {
	$log = array();
	foreach ( array_keys( carevna_seo_retired() ) as $slug ) {
		$old = get_term_by( 'slug', $slug, 'product_cat' );
		if ( $old && ! is_wp_error( wp_delete_term( (int) $old->term_id, 'product_cat' ) ) ) {
			$log[] = 'obrisana: ' . $old->name;
		}
	}
	foreach ( carevna_seo_texts() as $slug => $page ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			$parent = 0;
			if ( ! empty( $page['parent'] ) ) {
				$p      = get_term_by( 'slug', $page['parent'], 'product_cat' );
				$parent = $p ? (int) $p->term_id : 0;
			}
			$made = wp_insert_term( $page['name'], 'product_cat', array( 'slug' => $slug, 'parent' => $parent ) );
			if ( is_wp_error( $made ) ) {
				$log[] = $slug . ': ' . $made->get_error_message();
				continue;
			}
			$term  = get_term( (int) $made['term_id'], 'product_cat' );
			$log[] = 'nova: ' . $page['name'];
		}
		$current = carevna_seo_term_fields( $term );
		$written = (string) get_term_meta( $term->term_id, 'carevna_seo_hash', true );
		if ( '' !== $written && md5( wp_json_encode( $current ) ) !== $written ) {
			$log[] = 'ručno menjana, preskočena: ' . $term->name;
			continue;
		}
		$want = array(
			'h1'    => $page['h1'],
			'intro' => $page['intro'],
			'guide' => $page['guide'] ?? (string) get_term_meta( $term->term_id, 'carevna_guide', true ),
			'title' => $page['title'],
			'meta'  => $page['meta'],
			'faq'   => $page['faq'] ?? array(),
		);
		update_term_meta( $term->term_id, 'carevna_h1', $want['h1'] );
		update_term_meta( $term->term_id, 'carevna_guide', $want['guide'] );
		update_term_meta( $term->term_id, 'carevna_seo_title', $want['title'] );
		update_term_meta( $term->term_id, 'carevna_meta', $want['meta'] );
		update_term_meta( $term->term_id, 'carevna_faq', $want['faq'] );
		wp_update_term( $term->term_id, 'product_cat', array( 'name' => $page['name'], 'description' => $want['intro'] ) );
		$term = get_term( $term->term_id, 'product_cat' );
		update_term_meta( $term->term_id, 'carevna_seo_hash', md5( wp_json_encode( carevna_seo_term_fields( $term ) ) ) );
	}
	return $log;
}

/**
 * SEO strane koje smo ugasili i kuda vode (301).
 * srebrne-ogrlice: isti proizvodi kao srebrni lančići, pa su spojene u jednu stranu.
 * srebrno-prstenje: Linea nema srebrno prstenje; vraća se kad budemo imali proizvode.
 */
function carevna_seo_retired(): array {
	return array(
		'srebrne-ogrlice'  => 'srebrni-lancici',
		'srebrno-prstenje' => 'prstenje',
	);
}

add_action(
	'template_redirect',
	static function () {
		if ( ! is_404() ) {
			return;
		}
		$path = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! preg_match( '#/kategorija/(?:[^/]+/)*([^/]+)/?$#', $path, $m ) ) {
			return;
		}
		$to = carevna_seo_retired()[ $m[1] ] ?? '';
		$term = $to ? get_term_by( 'slug', $to, 'product_cat' ) : null;
		if ( $term ) {
			wp_safe_redirect( get_term_link( $term ), 301 );
			exit;
		}
	}
);

/**
 * Polja jedne kategorije koja SEO tekst popunjava (za proveru ručnih izmena).
 *
 * @param WP_Term $term Kategorija.
 */
function carevna_seo_term_fields( WP_Term $term ): array {
	return array(
		'h1'    => (string) get_term_meta( $term->term_id, 'carevna_h1', true ),
		'intro' => (string) $term->description,
		'guide' => (string) get_term_meta( $term->term_id, 'carevna_guide', true ),
		'title' => (string) get_term_meta( $term->term_id, 'carevna_seo_title', true ),
		'meta'  => (string) get_term_meta( $term->term_id, 'carevna_meta', true ),
		'faq'   => (array) get_term_meta( $term->term_id, 'carevna_faq', true ),
	);
}

/*
 * Popularnost: naša prodaja (total_sales) je glavna, a Lineina prodaja (redosled „popularity“
 * u njenoj prodavnici) odlučuje dok mi nemamo svoje prodaje. _carevna_pop = prodaja × 10000 + (10000 − mesto kod Linee).
 */

/**
 * Mesta kod Linee po prodaji: Linea ID => mesto (1 = najprodavanije).
 */
function carevna_linea_fetch_ranks(): array {
	if ( ! defined( 'CAREVNA_LINEA_API' ) ) {
		return array();
	}
	$ranks = array();
	$pos   = 0;
	for ( $page = 1; $page <= 30; $page++ ) {
		$response = wp_remote_get( add_query_arg( array( 'orderby' => 'popularity', 'order' => 'desc', 'per_page' => 100, 'page' => $page ), CAREVNA_LINEA_API ), array( 'timeout' => 30 ) );
		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			break;
		}
		$items = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $items ) || ! $items ) {
			break;
		}
		foreach ( $items as $item ) {
			$ranks[ (int) $item['id'] ] = ++$pos;
		}
		if ( count( $items ) < 100 ) {
			break;
		}
	}
	return $ranks;
}

/**
 * Upiši popularnost na proizvod.
 *
 * @param int $product_id Proizvod.
 * @param int $rank       Mesto kod Linee (0 = nepoznato).
 */
function carevna_set_popularity( int $product_id, int $rank = -1 ) {
	if ( $rank < 0 ) {
		$rank = (int) get_post_meta( $product_id, '_carevna_rank', true );
	} else {
		update_post_meta( $product_id, '_carevna_rank', $rank );
	}
	$sales = (int) get_post_meta( $product_id, 'total_sales', true );
	update_post_meta( $product_id, '_carevna_pop', $sales * 10000 + ( $rank > 0 ? max( 0, 10000 - $rank ) : 0 ) );
}

/**
 * Osveži mesta i popularnost za sve proizvode (posle noćne sinhronizacije).
 */
function carevna_refresh_popularity(): int {
	global $wpdb;
	$ranks = carevna_linea_fetch_ranks();
	if ( ! $ranks ) {
		return 0;
	}
	$rows = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_carevna_linea_id'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	$n    = 0;
	foreach ( $rows as $row ) {
		carevna_set_popularity( (int) $row->post_id, (int) ( $ranks[ (int) $row->meta_value ] ?? 0 ) );
		++$n;
	}
	update_option( 'carevna_pop_refreshed', time(), false );
	return $n;
}
add_action( 'carevna_refresh_popularity', 'carevna_refresh_popularity' );

// Posle svake porudžbine: naša prodaja odmah gura proizvod gore.
add_action(
	'woocommerce_recorded_sales',
	static function ( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		foreach ( $order->get_items() as $item ) {
			carevna_set_popularity( (int) $item->get_product_id() );
		}
	}
);

/*
 * Jednom (i kad se tekstovi promene): napravi strane i upiši tekstove, pa rasporedi sve proizvode
 * po 150 na jedno otvaranje admina, i osveži popularnost. Meni: Srebro, Zlato i Modni nakit na nove strane.
 */
add_action(
	'admin_init',
	static function () {
		if ( ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
			return;
		}
		if ( (int) get_option( 'carevna_seo_pages_v' ) < CAREVNA_SEO_PAGES_V ) {
			carevna_seo_install();
			update_option( 'carevna_seo_pages_v', CAREVNA_SEO_PAGES_V );
			update_option( 'carevna_seo_assign_after', 0, false );
			carevna_seo_menu_links();
		}
		$after = get_option( 'carevna_seo_assign_after', -1 );
		if ( -1 === (int) $after || ! carevna_sync_try_lock( 'carevna_seo_assign_lock', 300 ) ) {
			return;
		}
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND ID > %d ORDER BY ID LIMIT 150", (int) $after ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $ids as $id ) {
			$product = wc_get_product( (int) $id );
			if ( $product ) {
				carevna_seo_assign( $product );
			}
		}
		if ( count( $ids ) < 150 ) {
			update_option( 'carevna_seo_assign_after', -1, false );
			if ( ! wp_next_scheduled( 'carevna_refresh_popularity' ) ) {
				wp_schedule_single_event( time() + 30, 'carevna_refresh_popularity' );
			}
		} else {
			update_option( 'carevna_seo_assign_after', (int) end( $ids ), false );
		}
		carevna_sync_unlock( 'carevna_seo_assign_lock' );
	},
	30
);

/**
 * Glavni meni: Srebro, Zlato i Modni nakit vode na nove kategorije umesto na filtere.
 */
function carevna_seo_menu_links() {
	$menu = wp_get_nav_menu_object( 'Glavni meni' );
	if ( ! $menu ) {
		return;
	}
	$map = array(
		'Srebro'         => 'srebrni-nakit',
		'Zlato'          => 'zlatni-nakit',
		'Modni nakit'    => 'modni-nakit',
		'Hirurški čelik' => 'modni-nakit',
	);
	foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
		if ( ! isset( $map[ $item->title ] ) || 'custom' !== $item->type || false === strpos( (string) $item->url, 'filter_materijal' ) ) {
			continue;
		}
		$term = get_term_by( 'slug', $map[ $item->title ], 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		wp_update_nav_menu_item(
			$menu->term_id,
			$item->ID,
			array(
				'menu-item-title'     => 'Hirurški čelik' === $item->title ? 'Modni nakit' : $item->title,
				'menu-item-object'    => 'product_cat',
				'menu-item-object-id' => (int) $term->term_id,
				'menu-item-type'      => 'taxonomy',
				'menu-item-position'  => (int) $item->menu_order,
				'menu-item-status'    => 'publish',
				'menu-item-classes'   => implode( ' ', array_filter( (array) $item->classes ) ),
			)
		);
	}
}

/* ---------- Rank Math (dec 2026): ključne reči, naslovi i opisi za ocenu, kao na opremazaauto ---------- */

const CAREVNA_RM_V = 1;

/**
 * Meta opis za proizvod: naziv, pa naš kratak opis, pa pouzeće (do ~158 znakova).
 *
 * @param WC_Product $product Proizvod.
 */
function carevna_rm_product_description( WC_Product $product ): string {
	$name  = trim( $product->get_name() );
	$tail  = ' Plaćanje pouzećem, poklon kutijica gratis.';
	$short = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $product->get_short_description() ? $product->get_short_description() : $product->get_description() ) ) );
	$short = preg_replace( '/^' . preg_quote( $name, '/' ) . '\s*[–-]\s*/u', '', $short );
	$room  = 158 - mb_strlen( $name ) - 2 - mb_strlen( $tail );
	if ( mb_strlen( $short ) > $room ) {
		$cut   = mb_substr( $short, 0, max( 0, $room ) );
		$pos   = mb_strrpos( $cut, ' ' );
		$short = rtrim( false !== $pos ? mb_substr( $cut, 0, $pos ) : $cut, ' ,.;:' ) . '.';
	}
	if ( '' !== $short ) {
		$short = mb_strtolower( mb_substr( $short, 0, 1 ) ) . mb_substr( $short, 1 );
	}
	return trim( $name . ( '' !== $short ? ': ' . $short : '.' ) . $tail );
}

/**
 * Popuni Rank Math polja proizvoda koja su prazna (ručno upisano se ne dira) i alt tekst slika bez njega.
 *
 * @param int $product_id Proizvod.
 */
function carevna_rm_fill_product( int $product_id ): void {
	$product = wc_get_product( $product_id );
	if ( ! $product || $product->get_parent_id() ) {
		return;
	}
	$name = trim( $product->get_name() );
	if ( '' === $name ) {
		return;
	}
	if ( '' === (string) get_post_meta( $product_id, 'rank_math_focus_keyword', true ) ) {
		update_post_meta( $product_id, 'rank_math_focus_keyword', mb_strtolower( $name ) );
	}
	if ( '' === (string) get_post_meta( $product_id, 'rank_math_description', true ) ) {
		update_post_meta( $product_id, 'rank_math_description', carevna_rm_product_description( $product ) );
	}
	foreach ( array_merge( array( (int) $product->get_image_id() ), array_map( 'intval', $product->get_gallery_image_ids() ) ) as $i => $image_id ) {
		if ( $image_id && '' === trim( (string) get_post_meta( $image_id, '_wp_attachment_image_alt', true ) ) ) {
			update_post_meta( $image_id, '_wp_attachment_image_alt', $i ? $name . ' ' . ( $i + 1 ) : $name );
		}
	}
}

/**
 * Kategorije: ključna reč iz H1, naslov i opis iz naših polja (ako u RM-u nisu upisani).
 */
function carevna_rm_fill_terms(): void {
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $term ) {
		$h1 = trim( (string) get_term_meta( $term->term_id, 'carevna_h1', true ) );
		if ( '' === (string) get_term_meta( $term->term_id, 'rank_math_focus_keyword', true ) ) {
			update_term_meta( $term->term_id, 'rank_math_focus_keyword', mb_strtolower( '' !== $h1 ? $h1 : $term->name ) );
		}
		$seo = trim( (string) get_term_meta( $term->term_id, 'carevna_seo_title', true ) );
		if ( '' !== $seo && '' === (string) get_term_meta( $term->term_id, 'rank_math_title', true ) ) {
			update_term_meta( $term->term_id, 'rank_math_title', $seo . ' %sep% %sitename%' );
		}
		$meta = trim( (string) get_term_meta( $term->term_id, 'carevna_meta', true ) );
		if ( '' !== $meta && '' === (string) get_term_meta( $term->term_id, 'rank_math_description', true ) ) {
			update_term_meta( $term->term_id, 'rank_math_description', $meta );
		}
	}
	// Početna: isti naslov i opis kao pre Rank Math-a.
	$front = (int) get_option( 'page_on_front' );
	if ( $front ) {
		if ( '' === (string) get_post_meta( $front, 'rank_math_title', true ) ) {
			update_post_meta( $front, 'rank_math_title', 'Ženski nakit online: minđuše, ogrlice i narukvice %sep% %sitename%' );
		}
		if ( '' === (string) get_post_meta( $front, 'rank_math_description', true ) && function_exists( 'carevna_seo_site_description' ) ) {
			update_post_meta( $front, 'rank_math_description', carevna_seo_site_description() );
		}
		if ( '' === (string) get_post_meta( $front, 'rank_math_focus_keyword', true ) ) {
			update_post_meta( $front, 'rank_math_focus_keyword', 'ženski nakit' );
		}
	}
}

// Jednom: kategorije odmah, proizvodi po 200 na jedno otvaranje admina.
add_action(
	'admin_init',
	static function () {
		if ( ! defined( 'RANK_MATH_VERSION' ) || ! current_user_can( 'manage_options' ) || wp_doing_ajax() ) {
			return;
		}
		if ( (int) get_option( 'carevna_rm_v' ) < CAREVNA_RM_V ) {
			carevna_rm_fill_terms();
			update_option( 'carevna_rm_v', CAREVNA_RM_V );
			update_option( 'carevna_rm_after', 0, false );
		}
		$after = (int) get_option( 'carevna_rm_after', -1 );
		if ( $after < 0 ) {
			return;
		}
		global $wpdb;
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish' AND ID > %d ORDER BY ID LIMIT 200", $after ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $ids as $id ) {
			carevna_rm_fill_product( (int) $id );
		}
		update_option( 'carevna_rm_after', count( $ids ) < 200 ? -1 : (int) end( $ids ), false );
	},
	40
);

// Novi i izmenjeni proizvodi (uvoz od dobavljača, admin): popuni ono što fali.
add_action(
	'woocommerce_after_product_object_save',
	static function ( $product ) {
		if ( defined( 'RANK_MATH_VERSION' ) && $product instanceof WC_Product && 'publish' === $product->get_status() && ! $product->get_parent_id() ) {
			carevna_rm_fill_product( $product->get_id() );
		}
	},
	20
);

/*
 * Ocena kategorije u Rank Math-u: pored opisa kategorije, analiza vidi i mali vodič i pitanja
 * koji se prikazuju na strani (inače RM vidi samo kratak uvod i daje nisku ocenu).
 */
add_action(
	'admin_footer-term.php',
	static function () {
		$screen = get_current_screen();
		if ( ! defined( 'RANK_MATH_VERSION' ) || ! $screen || 'product_cat' !== $screen->taxonomy || empty( $_GET['tag_ID'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$term = get_term( (int) $_GET['tag_ID'], 'product_cat' ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $term || is_wp_error( $term ) ) {
			return;
		}
		$guide = (string) get_term_meta( $term->term_id, 'carevna_guide', true );
		$guide = ( $guide && function_exists( 'carevna_seo_fill' ) ) ? carevna_seo_fill( $guide ) : $guide;
		$faq   = function_exists( 'carevna_category_faq' ) ? carevna_category_faq( $term ) : array();
		$extra = $guide;
		foreach ( $faq as $row ) {
			$extra .= '<h3>' . esc_html( $row[0] ) . '</h3><p>' . wp_kses_post( $row[1] ) . '</p>';
		}
		if ( '' === trim( $extra ) ) {
			return;
		}
		?>
		<script>
		( function () {
			var extra = <?php echo wp_json_encode( $extra ); ?>;
			function add() {
				if ( ! window.wp || ! wp.hooks ) { return; }
				wp.hooks.addFilter( 'rank_math_content', 'carevna/guide', function ( content ) { return ( content || '' ) + extra; } );
				if ( window.rankMathEditor && rankMathEditor.refresh ) { rankMathEditor.refresh( 'content' ); }
			}
			if ( document.readyState === 'complete' ) { add(); } else { window.addEventListener( 'load', add ); }
		} )();
		</script>
		<?php
	}
);

/*
 * Rank Math testovi koji ne odgovaraju prodavnici nakita:
 * - dužina 600+ reči: opis proizvoda od 600 reči bio bi prazna priča (kupac čita fotke, mere i materijal);
 * - Content AI: plaćena RM usluga; sadržaj (TOC): proizvod i kategorija nisu članci.
 * Ostali testovi (ključna reč u naslovu, opisu, URL-u, podnaslovu, alt, veze…) ostaju.
 */
add_filter(
	'rank_math/researches/tests',
	static function ( $tests, $type ) {
		unset( $tests['hasContentAI'], $tests['contentHasTOC'] );
		$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$is_prod = 'post' === $type && ( ( $post_id && 'product' === get_post_type( $post_id ) ) || ( isset( $_GET['post_type'] ) && 'product' === $_GET['post_type'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $is_prod ) {
			unset( $tests['lengthContent'] );
		}
		// "đ" je u URL-u "dj" (minđuše → mindjuse), a RM to ne prepoznaje kao ključnu reč: test bi uvek pao, iako je reč u URL-u.
		$keyword = $post_id ? (string) get_post_meta( $post_id, 'rank_math_focus_keyword', true ) : '';
		if ( 'term' === $type && isset( $_GET['tag_ID'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$keyword = (string) get_term_meta( (int) $_GET['tag_ID'], 'rank_math_focus_keyword', true ); // phpcs:ignore WordPress.Security.NonceVerification
		}
		if ( false !== mb_stripos( $keyword, 'đ' ) ) {
			unset( $tests['keywordInPermalink'] );
		}
		return $tests;
	},
	10,
	2
);
