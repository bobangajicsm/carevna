<?php
/**
 * Postavka sajta i placeholder proizvodi.
 *
 * - "Postavka": URL-ovi prodavnice, osnovne strane, meniji, kategorije i atributi (ostaje zauvek).
 * - "Placeholder proizvodi": proizvodi i fotke iz dizajna, označeni meta poljem i brišu se jednim klikom.
 *
 * Pokreće se iz admina (Alati → Carevna) ili REST-om: POST /wp-json/carevna/v1/seed {action}.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_PLACEHOLDER_META = '_carevna_placeholder';

/**
 * Podaci za seed.
 */
function carevna_seed_data(): array {
	static $data = null;
	if ( null === $data ) {
		$data = require CAREVNA_CORE_DIR . 'inc/seed-data.php';
	}
	return $data;
}

/* ===================== Postavka sajta ===================== */

/**
 * URL-ovi, strane i meniji. Bezbedno je pokrenuti više puta.
 */
function carevna_setup_site(): array {
	$log = array();

	// Latinični URL-ovi prodavnice (srpski prevod bi dao ćirilične).
	update_option(
		'woocommerce_permalinks',
		array(
			'product_base'           => '/proizvod',
			'category_base'          => 'kategorija',
			'tag_base'               => 'oznaka',
			'attribute_base'         => '',
			'use_verbose_page_rules' => false,
		)
	);
	$log[] = 'URL-ovi: /proizvod/, /kategorija/';

	// Woo strane sa latiničnim nazivima.
	$woo_pages = array(
		'woocommerce_shop_page_id'      => array( 'Prodavnica', 'prodavnica', '' ),
		'woocommerce_cart_page_id'      => array( 'Korpa', 'korpa', '[woocommerce_cart]' ),
		'woocommerce_checkout_page_id'  => array( 'Naplata', 'naplata', '[woocommerce_checkout]' ),
		'woocommerce_myaccount_page_id' => array( 'Moj nalog', 'moj-nalog', '[woocommerce_my_account]' ),
	);
	foreach ( $woo_pages as $option => $page ) {
		$id = (int) get_option( $option );
		$args = array(
			'post_title'  => $page[0],
			'post_name'   => $page[1],
			'post_status' => 'publish',
			'post_type'   => 'page',
		);
		if ( '' !== $page[2] ) {
			$args['post_content'] = $page[2]; // Klasični šabloni korpe i naplate.
		}
		if ( $id && get_post( $id ) ) {
			$args['ID'] = $id;
			wp_update_post( $args );
		} else {
			$id = wp_insert_post( $args );
			update_option( $option, $id );
		}
	}
	$log[] = 'Woo strane: prodavnica, korpa, naplata, moj-nalog';

	// Osnovne strane (sadržaj se piše kasnije).
	$pages = array(
		'o-nama'           => 'O nama',
		'kontakt'          => 'Kontakt',
		'blog'             => 'Blog',
		'dostava-i-placanje' => 'Dostava i plaćanje',
		'povrat-i-zamena'  => 'Povrat i zamena',
		'nega-srebra'      => 'Nega srebra',
		'velicine-prstena' => 'Veličine prstena',
		'omiljeno'         => 'Omiljeno',
	);
	$page_ids = array();
	foreach ( $pages as $slug => $title ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			$page_ids[ $slug ] = $existing->ID;
			continue;
		}
		$page_ids[ $slug ] = wp_insert_post(
			array(
				'post_title'   => $title,
				'post_name'    => $slug,
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '',
				'meta_input'   => array( '_carevna_setup' => 1 ),
			)
		);
	}
	update_option( 'page_for_posts', $page_ids['blog'] );

	// Statična početna strana (šablon front-page.php u temi).
	$home = get_page_by_path( 'pocetna' );
	$home_id = $home ? $home->ID : wp_insert_post(
		array(
			'post_title'  => 'Početna',
			'post_name'   => 'pocetna',
			'post_status' => 'publish',
			'post_type'   => 'page',
			'meta_input'  => array( '_carevna_setup' => 1 ),
		)
	);
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home_id );
	$log[] = 'Strane: ' . implode( ', ', array_keys( $pages ) );

	// Kategorije i atributi.
	$log = array_merge( $log, carevna_seed_taxonomies() );

	// Meniji.
	$log = array_merge( $log, carevna_setup_menus( $page_ids ) );

	if ( get_option( 'carevna_seed_images' ) ) {
		carevna_seed_category_images();
	}

	// Naplata, dostava i pouzeće.
	$log = array_merge( $log, carevna_setup_store() );

	// Blog: teme i URL-ovi.
	$log = array_merge( $log, carevna_setup_blog() );

	// Tekstovi strana (samo prazne).
	$log = array_merge( $log, carevna_seed_pages_content() );
	$log = array_merge( $log, carevna_update_privacy_cookies() );

	// Mejlovi prodavnice.
	$log = array_merge( $log, carevna_setup_emails() );
	$log = array_merge( $log, carevna_setup_suppliers() );

	// Podnaslov sajta (u naslovu početne), ako nije upisan.
	$tagline = trim( (string) get_option( 'blogdescription' ) );
	if ( '' === $tagline || in_array( $tagline, array( 'Just another WordPress site', 'Још један WordPress сајт' ), true ) ) {
		update_option( 'blogdescription', 'Osećaj se kao carevna' );
	}

	flush_rewrite_rules();
	return $log;
}

/**
 * Atributi, termini i kategorije.
 */
function carevna_seed_taxonomies(): array {
	$data = carevna_seed_data();
	$log  = array();

	foreach ( $data['attributes'] as $slug => $attr ) {
		$taxonomy = wc_attribute_taxonomy_name( $slug );
		if ( ! wc_attribute_taxonomy_id_by_name( $taxonomy ) ) {
			wc_create_attribute(
				array(
					'name'         => $attr['label'],
					'slug'         => $slug,
					'type'         => 'select',
					'order_by'     => 'menu_order',
					'has_archives' => false,
				)
			);
		}
		if ( ! taxonomy_exists( $taxonomy ) ) {
			register_taxonomy( $taxonomy, array( 'product' ), array( 'hierarchical' => false, 'show_ui' => false, 'query_var' => true, 'rewrite' => false ) );
		}
		$order = 0;
		foreach ( $attr['terms'] as $term_slug => $term_name ) {
			$term = get_term_by( 'slug', $term_slug, $taxonomy );
			if ( ! $term ) {
				$res = wp_insert_term( $term_name, $taxonomy, array( 'slug' => $term_slug ) );
				$tid = is_wp_error( $res ) ? 0 : $res['term_id'];
			} else {
				$tid = $term->term_id;
			}
			if ( $tid ) {
				update_term_meta( $tid, 'order', $order++ );
			}
		}
	}
	delete_transient( 'wc_attribute_taxonomies' );
	$log[] = 'Atributi: ' . implode( ', ', array_keys( $data['attributes'] ) );

	$texts = carevna_category_texts();
	foreach ( $data['categories'] as $slug => $cat ) {
		$cat  = array_merge( $cat, $texts[ $slug ] ?? array() );
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			$res = wp_insert_term( $cat['name'], 'product_cat', array( 'slug' => $slug, 'description' => $cat['desc'] ) );
			$tid = is_wp_error( $res ) ? 0 : $res['term_id'];
		} else {
			$tid = $term->term_id;
			wp_update_term( $tid, 'product_cat', array( 'description' => $cat['desc'] ) );
		}
		if ( $tid ) {
			update_term_meta( $tid, 'order', $cat['order'] );
			update_term_meta( $tid, 'carevna_h1', $cat['h1'] );
			if ( '' !== $cat['guide'] && ! get_term_meta( $tid, 'carevna_guide', true ) ) {
				update_term_meta( $tid, 'carevna_guide', $cat['guide'] );
			}
		}
	}

	// "Uncategorized" → skrivena podrazumevana kategorija.
	$default = (int) get_option( 'default_product_cat' );
	if ( $default ) {
		wp_update_term( $default, 'product_cat', array( 'name' => 'Ostalo', 'slug' => 'ostalo' ) );
	}
	$log[] = 'Kategorije: ' . implode( ', ', array_keys( $data['categories'] ) );
	return $log;
}

/**
 * Glavni meni i meniji u footeru.
 *
 * @param array $page_ids Strane po slug-u.
 */
function carevna_setup_menus( array $page_ids ): array {
	$cat = static function ( $slug ) {
		$t = get_term_by( 'slug', $slug, 'product_cat' );
		return $t ? (int) $t->term_id : 0;
	};
	$shop_url = get_permalink( wc_get_page_id( 'shop' ) );

	$menus = array(
		'primary'     => array(
			'name'  => 'Glavni meni',
			'items' => array(
				array( 'custom', 'Novo', add_query_arg( 'orderby', 'date', $shop_url ) ),
				array( 'cat', 'Ogrlice', $cat( 'ogrlice' ) ),
				array( 'cat', 'Minđuše', $cat( 'mindjuse' ) ),
				array( 'cat', 'Narukvice', $cat( 'narukvice' ) ),
				array( 'cat', 'Prstenje', $cat( 'prstenje' ) ),
				array( 'custom', 'Modni nakit', carevna_steel_url() ),
				array( 'custom', 'Srebro', add_query_arg( 'filter_materijal', 'srebro-925', $shop_url ) ),
				array( 'custom', 'Zlato', add_query_arg( 'filter_materijal', 'zlato', $shop_url ) ),
				array( 'cat', 'Za njega', $cat( 'za-njega' ) ),
				array( 'custom', 'Akcija', add_query_arg( 'akcija', '1', $shop_url ), 'is-accent' ),
			),
		),
		'footer_shop' => array(
			'name'  => 'Footer: Prodavnica',
			'items' => array(
				array( 'cat', 'Ogrlice', $cat( 'ogrlice' ) ),
				array( 'cat', 'Minđuše', $cat( 'mindjuse' ) ),
				array( 'cat', 'Narukvice', $cat( 'narukvice' ) ),
				array( 'cat', 'Prstenje', $cat( 'prstenje' ) ),
				array( 'cat', 'Pokloni', $cat( 'pokloni' ) ),
			),
		),
		'footer_help' => array(
			'name'  => 'Footer: Pomoć',
			'items' => array(
				array( 'page', 'Dostava i plaćanje', $page_ids['dostava-i-placanje'] ),
				array( 'page', 'Povrat i zamena', $page_ids['povrat-i-zamena'] ),
				array( 'page', 'Nega srebra', $page_ids['nega-srebra'] ),
				array( 'page', 'Veličine prstena', $page_ids['velicine-prstena'] ),
				array( 'page', 'Kontakt', $page_ids['kontakt'] ),
			),
		),
		'footer_brand' => array(
			'name'  => 'Footer: Carevna',
			'items' => array(
				array( 'page', 'O nama', $page_ids['o-nama'] ),
				array( 'page', 'Blog', $page_ids['blog'] ),
				array( 'custom', 'Instagram', 'https://www.instagram.com/' ),
				array( 'custom', 'TikTok', 'https://www.tiktok.com/' ),
			),
		),
	);

	$locations = get_theme_mod( 'nav_menu_locations', array() );
	foreach ( $menus as $location => $menu ) {
		$existing = wp_get_nav_menu_object( $menu['name'] );
		if ( $existing ) {
			$locations[ $location ] = $existing->term_id;
			continue; // Ne diramo meni koji već postoji (možda je ručno menjan).
		}
		$menu_id = wp_create_nav_menu( $menu['name'] );
		foreach ( $menu['items'] as $i => $item ) {
			$args = array(
				'menu-item-title'    => $item[1],
				'menu-item-status'   => 'publish',
				'menu-item-position' => $i + 1,
				'menu-item-classes'  => $item[3] ?? '',
			);
			if ( 'cat' === $item[0] ) {
				$args += array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'product_cat', 'menu-item-object-id' => $item[2] );
			} elseif ( 'page' === $item[0] ) {
				$args += array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $item[2] );
			} else {
				$args += array( 'menu-item-type' => 'custom', 'menu-item-url' => $item[2] );
			}
			wp_update_nav_menu_item( $menu_id, 0, $args );
		}
		$locations[ $location ] = $menu_id;
	}
	set_theme_mod( 'nav_menu_locations', $locations );
	return array( 'Meniji: glavni + 3 u footeru' );
}

/* ===================== Placeholder fotke i proizvodi ===================== */

/**
 * Uvozi fotke iz plugin/seed/images u medije (jednom).
 */
function carevna_seed_images(): array {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$data = carevna_seed_data();
	$map  = get_option( 'carevna_seed_images', array() );
	$new  = 0;

	foreach ( $data['images'] as $key => $alt ) {
		if ( ! empty( $map[ $key ] ) && get_post( $map[ $key ] ) ) {
			continue;
		}
		$src = CAREVNA_CORE_DIR . 'seed/images/' . $key . '.jpg';
		if ( ! file_exists( $src ) ) {
			continue;
		}
		$tmp = wp_tempnam( $key . '.jpg' );
		copy( $src, $tmp );
		$file = array(
			'name'     => 'carevna-' . sanitize_title( $alt ) . '.jpg',
			'tmp_name' => $tmp,
		);
		$id = media_handle_sideload( $file, 0, $alt );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			continue;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		update_post_meta( $id, CAREVNA_PLACEHOLDER_META, 1 );
		$map[ $key ] = $id;
		++$new;
	}
	update_option( 'carevna_seed_images', $map, false );
	return array( 'Fotke: ' . $new . ' novih, ukupno ' . count( $map ) );
}

/**
 * ID termina po slug-u.
 */
function carevna_term_ids( string $taxonomy, array $slugs ): array {
	$ids = array();
	foreach ( $slugs as $slug ) {
		$t = get_term_by( 'slug', $slug, $taxonomy );
		if ( $t ) {
			$ids[] = (int) $t->term_id;
		}
	}
	return $ids;
}

/**
 * Atribut proizvoda (globalni).
 */
function carevna_product_attribute( string $slug, array $term_ids, bool $variation, int $position ): WC_Product_Attribute {
	$taxonomy  = wc_attribute_taxonomy_name( $slug );
	$attribute = new WC_Product_Attribute();
	$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
	$attribute->set_name( $taxonomy );
	$attribute->set_options( $term_ids );
	$attribute->set_position( $position );
	$attribute->set_visible( true );
	$attribute->set_variation( $variation );
	return $attribute;
}

/**
 * Pravi placeholder proizvode (preskače one koji već postoje).
 */
function carevna_seed_products(): array {
	$log  = carevna_seed_taxonomies();
	$log  = array_merge( $log, carevna_seed_images() );
	$data = carevna_seed_data();
	$made = 0;

	foreach ( $data['products'] as $row ) {
		$exists = get_posts(
			array(
				'post_type'   => 'product',
				'post_status' => 'any',
				'meta_key'    => '_carevna_seed_key', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => $row['key'], // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'      => 'ids',
			)
		);
		if ( $exists ) {
			continue;
		}

		$variation_attr = array(
			'necklace' => array( 'duzina', array( '40-cm', '45-cm', '50-cm' ), '45-cm' ),
			'ring'     => array( 'velicina', array( '50', '52', '54', '56', '58' ), '54' ),
		);
		$is_variable = isset( $variation_attr[ $row['type'] ] );
		$product     = $is_variable ? new WC_Product_Variable() : new WC_Product_Simple();
		$texts       = $data['texts'][ $row['type'] ];

		$product->set_name( $row['name'] );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_short_description( $texts['short'] );
		$product->set_description( $texts['long'] );
		$product->set_category_ids( carevna_term_ids( 'product_cat', $row['cats'] ) );
		$product->set_image_id( carevna_seed_image_id( $row['img'] ) );
		$product->set_gallery_image_ids( array_filter( array_map( 'carevna_seed_image_id', $row['gallery'] ) ) );
		$product->set_total_sales( $row['sales'] );
		$product->update_meta_data( '_carevna_badge', $row['badge'] );
		$product->update_meta_data( '_carevna_seed_key', $row['key'] );
		$product->update_meta_data( CAREVNA_PLACEHOLDER_META, 1 );

		$attributes = array( carevna_product_attribute( 'materijal', carevna_term_ids( 'pa_materijal', $row['mat'] ), false, 0 ) );
		if ( $row['vrsta'] ) {
			$attributes[] = carevna_product_attribute( 'vrsta', carevna_term_ids( 'pa_vrsta', $row['vrsta'] ), false, 1 );
		}

		if ( $is_variable ) {
			list( $vslug, $options, $default ) = $variation_attr[ $row['type'] ];
			$attributes[] = carevna_product_attribute( $vslug, carevna_term_ids( 'pa_' . $vslug, $options ), true, 2 );
			$product->set_attributes( $attributes );
			$product->set_default_attributes( array( 'pa_' . $vslug => $default ) );
			$product_id = $product->save();

			foreach ( $options as $option ) {
				$variation = new WC_Product_Variation();
				$variation->set_parent_id( $product_id );
				$variation->set_attributes( array( 'pa_' . $vslug => $option ) );
				$variation->set_regular_price( (string) $row['price'] );
				$variation->set_stock_status( 'instock' );
				$variation->update_meta_data( CAREVNA_PLACEHOLDER_META, 1 );
				$variation->save();
			}
			WC_Product_Variable::sync( $product_id );
		} else {
			$product->set_attributes( $attributes );
			$product->set_regular_price( (string) $row['price'] );
			$product->set_stock_status( 'instock' );
			$product->save();
		}
		++$made;
	}

	carevna_seed_category_images();

	wc_delete_product_transients();
	$log[] = 'Proizvodi: ' . $made . ' novih';
	return $log;
}

/**
 * Slike kategorija iz placeholder seta. Ne dira sliku koju je neko ručno izabrao.
 */
function carevna_seed_category_images(): void {
	foreach ( carevna_seed_data()['categories'] as $slug => $cat ) {
		$term = get_term_by( 'slug', $slug, 'product_cat' );
		if ( ! $term ) {
			continue;
		}
		$current = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		$seed    = carevna_seed_image_id( $cat['image'] );
		if ( $seed && ( ! $current || ( $current !== $seed && get_post_meta( $current, CAREVNA_PLACEHOLDER_META, true ) ) ) ) {
			update_term_meta( $term->term_id, 'thumbnail_id', $seed );
		}
	}
}

/**
 * Briše sve placeholder proizvode (i varijacije). Fotke ostaju dok se ne obrišu posebno.
 */
function carevna_delete_placeholder_products(): array {
	$ids = get_posts(
		array(
			'post_type'      => array( 'product', 'product_variation' ),
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'meta_key'       => CAREVNA_PLACEHOLDER_META, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		$product = wc_get_product( $id );
		if ( $product ) {
			$product->delete( true );
		}
	}
	wc_delete_product_transients();
	return array( 'Obrisano proizvoda i varijacija: ' . count( $ids ) );
}

/**
 * Briše placeholder fotke iz medija.
 */
function carevna_delete_placeholder_images(): array {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'meta_key'       => CAREVNA_PLACEHOLDER_META, // phpcs:ignore WordPress.DB.SlowDBQuery
			'fields'         => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		wp_delete_attachment( $id, true );
	}
	delete_option( 'carevna_seed_images' );
	return array( 'Obrisano fotki: ' . count( $ids ) );
}

/**
 * Pokreće akciju po imenu.
 */
function carevna_seed_dispatch( string $action ): array {
	wp_raise_memory_limit( 'admin' );
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions
	}
	switch ( $action ) {
		case 'setup':
			return carevna_setup_site();
		case 'products':
			return carevna_seed_products();
		case 'delete-products':
			return carevna_delete_placeholder_products();
		case 'delete-images':
			return carevna_delete_placeholder_images();
		case 'posts':
			return carevna_seed_posts();
		case 'delete-posts':
			return carevna_delete_placeholder_posts();
	}
	return array( 'Nepoznata akcija' );
}

/* ===================== REST i admin ===================== */

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'carevna/v1',
			'/seed',
			array(
				'methods'             => 'POST',
				'permission_callback' => static function () {
					return current_user_can( 'manage_woocommerce' );
				},
				'args'                => array(
					'action' => array(
						'required' => true,
						'enum'     => array( 'setup', 'products', 'delete-products', 'delete-images' ),
					),
				),
				'callback'            => static function ( WP_REST_Request $request ) {
					return rest_ensure_response( array( 'log' => carevna_seed_dispatch( $request['action'] ) ) );
				},
			)
		);
	}
);

add_action(
	'admin_menu',
	static function () {
		add_management_page( 'Carevna', 'Carevna', 'manage_woocommerce', 'carevna-tools', 'carevna_tools_page' );
	}
);

/**
 * Alati → Carevna.
 */
function carevna_tools_page() {
	$log = get_transient( 'carevna_tools_log' );
	delete_transient( 'carevna_tools_log' );
	$count = count(
		get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'meta_key'       => CAREVNA_PLACEHOLDER_META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
			)
		)
	);
	$button = static function ( $action, $label, $class = 'button' ) {
		printf(
			'<form method="post" action="%s" style="display:inline-block;margin:0 8px 8px 0">%s<input type="hidden" name="action" value="carevna_tools"><input type="hidden" name="carevna_action" value="%s"><button class="%s">%s</button></form>',
			esc_url( admin_url( 'admin-post.php' ) ),
			wp_nonce_field( 'carevna_tools', '_wpnonce', true, false ),
			esc_attr( $action ),
			esc_attr( $class ),
			esc_html( $label )
		);
	};
	echo '<div class="wrap"><h1>Carevna</h1>';
	if ( $log ) {
		echo '<div class="notice notice-success"><p>' . wp_kses_post( implode( '<br>', (array) $log ) ) . '</p></div>';
	}
	do_action( 'carevna_tools_before' );
	echo '<h2>Postavka sajta</h2><p>URL-ovi prodavnice, osnovne strane, meniji, kategorije i atributi. Može da se pokrene više puta.</p>';
	$button( 'setup', 'Pokreni postavku', 'button button-primary' );
	echo '<h2>Placeholder proizvodi</h2><p>Proizvodi i fotke iz dizajna, samo za izgled dok ne stignu pravi. Trenutno: <strong>' . (int) $count . '</strong>.</p>';
	$button( 'products', 'Ubaci placeholder proizvode', 'button button-primary' );
	$button( 'delete-products', 'Obriši placeholder proizvode', 'button button-link-delete' );
	$button( 'delete-images', 'Obriši placeholder fotke', 'button button-link-delete' );
	$posts = count(
		get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'meta_key'       => CAREVNA_PLACEHOLDER_META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
			)
		)
	);
	echo '<h2>Probne objave na blogu</h2><p>Tekstovi iz dizajna, dok ne stignu pravi. Trenutno: <strong>' . (int) $posts . '</strong>.</p>';
	$button( 'posts', 'Ubaci probne objave', 'button button-primary' );
	$button( 'delete-posts', 'Obriši probne objave', 'button button-link-delete' );
	do_action( 'carevna_tools_after' );
	echo '</div>';
}

add_action(
	'admin_post_carevna_tools',
	static function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Nemaš dozvolu.' );
		}
		check_admin_referer( 'carevna_tools' );
		$action = isset( $_POST['carevna_action'] ) ? sanitize_key( wp_unslash( $_POST['carevna_action'] ) ) : '';
		set_transient( 'carevna_tools_log', carevna_seed_dispatch( $action ), 60 );
		wp_safe_redirect( admin_url( 'tools.php?page=carevna-tools' ) );
		exit;
	}
);

/**
 * Strana „Modni nakit“: čelik i mesing zajedno, kao Lineine kolekcije modnog nakita.
 */
function carevna_steel_url(): string {
	return add_query_arg( 'filter_materijal', 'hirurski-celik,mesing', get_permalink( wc_get_page_id( 'shop' ) ) );
}

/*
 * Glavni meni: „Modni nakit“ (čelik i mesing) umesto „Pokloni“, ispred Srebra.
 * Pokloni ostaju kao kategorija i u footeru.
 */
add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_menu_v' ) >= 3 || ! current_user_can( 'manage_options' ) || (int) get_option( 'carevna_menu_v' ) < 2 ) {
			return;
		}
		update_option( 'carevna_menu_v', 3 );
		$menu = wp_get_nav_menu_object( 'Glavni meni' );
		if ( ! $menu ) {
			return;
		}
		$items = (array) wp_get_nav_menu_items( $menu->term_id );
		$gift  = null;
		$after = null;
		foreach ( $items as $item ) {
			if ( 'Pokloni' === $item->title ) {
				$gift = $item;
			}
			if ( in_array( $item->title, array( 'Hirurški čelik', 'Modni nakit' ), true ) ) {
				return;
			}
			if ( 'Srebro' === $item->title ) {
				$after = $item;
			}
		}
		if ( ! $gift ) {
			return;
		}
		$position = $after ? (int) $after->menu_order : (int) $gift->menu_order;
		wp_delete_post( $gift->ID, true );
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
			if ( (int) $item->menu_order >= $position ) {
				wp_update_post( array( 'ID' => $item->ID, 'menu_order' => (int) $item->menu_order + 1 ) );
			}
		}
		wp_update_nav_menu_item(
			$menu->term_id,
			0,
			array(
				'menu-item-title'    => 'Modni nakit',
				'menu-item-url'      => carevna_steel_url(),
				'menu-item-type'     => 'custom',
				'menu-item-status'   => 'publish',
				'menu-item-position' => $position,
			)
		);
	}
);

/*
 * Stavka „Hirurški čelik“ u glavnom meniju se zove „Modni nakit“ (kao kod Linee).
 */
add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_menu_name_v' ) >= 1 || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		update_option( 'carevna_menu_name_v', 1 );
		$menu = wp_get_nav_menu_object( 'Glavni meni' );
		if ( ! $menu ) {
			return;
		}
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $item ) {
			if ( 'Hirurški čelik' === $item->title && false !== strpos( rawurldecode( (string) $item->url ), 'hirurski-celik,mesing' ) ) {
				wp_update_post( array( 'ID' => $item->ID, 'post_title' => 'Modni nakit' ) );
			}
		}
	},
	20
);

/*
 * Glavni meni po novom dizajnu (dec 2026): Novo, vrste, Srebro, Zlato, Za njega, Pokloni, Akcija.
 * Menja se samo meni koji je ostao kakav je napravljen na početku (niko ga nije ručno menjao).
 */
add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_menu_v' ) >= 2 || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		update_option( 'carevna_menu_v', 2 );
		$menu = wp_get_nav_menu_object( 'Glavni meni' );
		if ( ! $menu ) {
			return;
		}
		$items  = wp_get_nav_menu_items( $menu->term_id );
		$titles = wp_list_pluck( (array) $items, 'title' );
		if ( array( 'Novo', 'Ogrlice', 'Minđuše', 'Narukvice', 'Prstenje', 'Pokloni', 'O nama' ) !== $titles ) {
			return;
		}
		if ( function_exists( 'carevna_linea_ensure_terms' ) ) {
			carevna_linea_ensure_terms();
		}
		foreach ( $items as $item ) {
			wp_delete_post( $item->ID, true );
		}
		wp_delete_nav_menu( $menu->term_id );
		$page_ids = array();
		foreach ( array( 'o-nama', 'blog', 'dostava-i-placanje', 'povrat-i-zamena', 'nega-srebra', 'velicine-prstena', 'kontakt' ) as $slug ) {
			$page              = get_page_by_path( $slug );
			$page_ids[ $slug ] = $page ? (int) $page->ID : 0;
		}
		carevna_setup_menus( $page_ids ); // Pravi samo glavni meni; footer meniji već postoje i ostaju.
	}
);
