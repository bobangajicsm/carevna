<?php
/**
 * Lista za puštanje sajta: Alati → Carevna i kutija na kontrolnoj tabli.
 * Većina stavki se proverava sama; ostale se označe ručno ("Urađeno").
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_LAUNCH_OPTION = 'carevna_launch_done';

/**
 * Da li je podešavanje iz Prilagodi → Carevna upisano (nije prazno ni placeholder u zagradama).
 *
 * @param string $key Ključ.
 */
function carevna_launch_filled( string $key ): bool {
	$value = trim( (string) get_theme_mod( 'carevna_' . $key, '' ) );
	return '' !== $value && 0 !== strpos( $value, '[' );
}

/**
 * Da li strana sadrži tekst (npr. placeholder u zagradama).
 *
 * @param string $slug   Strana.
 * @param string $needle Tekst.
 */
function carevna_launch_page_has( string $slug, string $needle ): bool {
	$page = get_page_by_path( $slug );
	return $page && false !== strpos( (string) $page->post_content, $needle );
}

/**
 * Broj objava/proizvoda sa oznakom probnog sadržaja.
 *
 * @param string $type Tip.
 */
function carevna_launch_placeholder_count( string $type ): int {
	return count(
		get_posts(
			array(
				'post_type'      => $type,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'meta_key'       => CAREVNA_PLACEHOLDER_META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
			)
		)
	);
}

/**
 * Da li je kod svih spoljnih dobavljača uključeno slanje porudžbina.
 */
function carevna_launch_supplier_mail_live(): bool {
	if ( ! function_exists( 'carevna_suppliers' ) ) {
		return true;
	}
	foreach ( array_keys( carevna_suppliers() ) as $id ) {
		if ( 'yes' !== carevna_supplier_get( $id, 'own_stock' ) && 'yes' !== carevna_supplier_get( $id, 'mail_live' ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Stavke: [ključ, naziv, objašnjenje, link, status (true/false, null = ručno), opciono].
 */
function carevna_launch_items(): array {
	$admin = admin_url();

	// Fotke: sve fotke početne izabrane i nijedna kategorija nema placeholder fotku.
	$photos = true;
	if ( function_exists( 'carevna_home_images' ) ) {
		foreach ( array_keys( carevna_home_images() ) as $key ) {
			if ( ! get_theme_mod( 'carevna_img_' . $key ) ) {
				$photos = false;
			}
		}
	}
	foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) as $term ) {
		$thumb = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
		if ( $thumb && get_post_meta( $thumb, CAREVNA_PLACEHOLDER_META, true ) ) {
			$photos = false;
		}
	}

	$real_products = count(
		get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_query'     => array( array( 'key' => CAREVNA_PLACEHOLDER_META, 'compare' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		)
	);
	$placeholder_products = carevna_launch_placeholder_count( 'product' );

	$updates_core    = get_site_transient( 'update_core' );
	$updates_plugins = get_site_transient( 'update_plugins' );
	$core_ok         = ! ( $updates_core && ! empty( $updates_core->updates ) && 'upgrade' === ( $updates_core->updates[0]->response ?? '' ) );
	$plugins_ok      = ! ( $updates_plugins && ! empty( $updates_plugins->response ) );

	$customize = admin_url( 'customize.php?autofocus[section]=carevna' );

	return array(
		array( 'biz', 'Podaci radnje', 'Naziv preduzetnika, PIB, matični broj i adresa. Pojavljuju se u footeru, na Kontaktu i u pravnim tekstovima.', $customize, carevna_launch_filled( 'biz_name' ) && carevna_launch_filled( 'biz_pib' ) && carevna_launch_filled( 'biz_mb' ) && carevna_launch_filled( 'biz_address' ), false ),
		array( 'contact', 'Viber i Instagram', 'Dugmad „Piši na Viber“ rade tek kad je upisan Viber broj. Radno vreme nije obavezno.', $customize, carevna_launch_filled( 'phone' ) && carevna_launch_filled( 'viber' ) && carevna_launch_filled( 'instagram' ), false ),
		array( 'courier', 'Kurirska služba i cena dostave', 'Upiši naziv kurira na strani Dostava i plaćanje i proveri cenu i iznos za besplatnu dostavu u WooCommerce → Podešavanja → Dostava.', $admin . 'admin.php?page=wc-settings&tab=shipping', ! carevna_launch_page_has( 'dostava-i-placanje', '[NAZIV KURIRSKE SLUŽBE]' ) && ( ! function_exists( 'carevna_flat_shipping_cost' ) || carevna_flat_shipping_cost() > 0 ), false ),
		array( 'about', 'Priča na strani O nama', 'Dve-tri rečenice umesto teksta u zagradama.', $admin . 'post.php?action=edit&post=' . (int) ( get_page_by_path( 'o-nama' )->ID ?? 0 ), ! carevna_launch_page_has( 'o-nama', '[Ovde ide' ), false ),
		array( 'products', 'Pravi proizvodi', 'Ubaci prave proizvode, pa obriši probne (dugme ispod). Probnih trenutno: ' . $placeholder_products . '.', $admin . 'edit.php?post_type=product', 0 === $placeholder_products && $real_products > 0, false ),
		array( 'sync', 'Ceo Linea katalog i noćna sinhronizacija', 'WooCommerce → Sinhronizacija: cela sinhronizacija završena (sa fotkama) i uključeno „Svako veče u 21h“.', $admin . 'admin.php?page=carevna-sync', 'yes' === get_option( 'carevna_sync_auto_linea' ) && $real_products > 0, false ),
		array( 'featured', 'Izdvojeni proizvodi za „Najomiljenije“', 'Proizvodi → zvezdica kod 4–8 komada koje želimo na početnoj.', $admin . 'edit.php?post_type=product', count( wc_get_featured_product_ids() ) >= 4, false ),
		array( 'suppliermail', 'Mejl porudžbina Lineji uključen', 'WooCommerce → Dobavljači → Linea → „Šalji porudžbine dobavljaču“. Uključi tek posle probne porudžbine.', $admin . 'edit.php?post_type=' . CAREVNA_SUPPLIER_CPT, carevna_launch_supplier_mail_live(), false ),
		array( 'posts', 'Probne objave na blogu', 'Obriši ih ili prepravi u svoje tekstove (dugme ispod briše samo probne).', $admin . 'edit.php', 0 === carevna_launch_placeholder_count( 'post' ) ? true : null, false ),
		array( 'legal', 'Pravni tekstovi pregledani', 'Neka pravnik ili knjigovođa pogleda Uslove kupovine, Politiku privatnosti i Povrat i zamenu.', get_permalink( (int) get_option( 'woocommerce_terms_page_id' ) ), null, false ),
		array( 'pixel', 'Meta piksel', 'ID piksela iz Meta Events Managera, ako ćete oglašavati na Instagramu i Facebooku. Traka za kolačiće se tada pojavljuje sama.', $customize, carevna_launch_filled( 'meta_pixel' ) ? true : null, true ),
		array( 'test', 'Probna porudžbina', 'Naruči nešto kao kupac (na svoj email): proveri mejl kupcu i mejl na kontakt@carevna.rs, pa porudžbinu otkaži i obriši.', home_url( '/' ), null, false ),
		array( 'updates', 'WordPress i dodaci ažurirani', 'Kontrolna tabla → Ažuriranja.', $admin . 'update-core.php', $core_ok && $plugins_ok, false ),
		array( 'comingsoon', 'Isključen režim „Uskoro“', 'WooCommerce → Podešavanja → Vidljivost sajta → Uživo. Od tog trenutka sajt vide svi.', $admin . 'admin.php?page=wc-settings&tab=site-visibility', 'yes' !== get_option( 'woocommerce_coming_soon' ), false ),
		array( 'search', 'Dozvoljeni pretraživači', 'Podešavanja → Čitanje → skini kvačicu „Odvrati pretraživače…“.', $admin . 'options-reading.php', '1' === (string) get_option( 'blog_public' ), false ),
		array( 'cache', 'Očišćen keš posle puštanja', 'LiteSpeed Cache → Kontrolna tabla → „Očisti sve“, da posetioci ne dobiju staru stranu „Uskoro“.', $admin . 'admin.php?page=litespeed', null, false ),
		array( 'gsc', 'Google Search Console', 'Dodaj carevna.rs u search.google.com/search-console i pošalji mapu sajta: /wp-sitemap.xml.', 'https://search.google.com/search-console', null, false ),
	);
}

/**
 * Stavke sa konačnim statusom (ručne iz opcije).
 */
function carevna_launch_status(): array {
	$done  = (array) get_option( CAREVNA_LAUNCH_OPTION, array() );
	$items = array();
	foreach ( carevna_launch_items() as $item ) {
		list( $key, $label, $help, $link, $auto, $optional ) = $item;
		$items[] = array(
			'key'      => $key,
			'label'    => $label,
			'help'     => $help,
			'link'     => $link,
			'manual'   => null === $auto,
			'done'     => null === $auto ? ! empty( $done[ $key ] ) : (bool) $auto,
			'optional' => $optional,
		);
	}
	return $items;
}

// Ručno označavanje.
add_action(
	'admin_post_carevna_launch',
	static function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Nemaš dozvolu.' );
		}
		check_admin_referer( 'carevna_launch' );
		$key  = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
		$done = (array) get_option( CAREVNA_LAUNCH_OPTION, array() );
		if ( $key ) {
			$done[ $key ] = empty( $done[ $key ] ) ? gmdate( 'Y-m-d' ) : '';
			update_option( CAREVNA_LAUNCH_OPTION, array_filter( $done ), false );
		}
		wp_safe_redirect( admin_url( 'tools.php?page=carevna-tools#pustanje' ) );
		exit;
	}
);

// Lista na vrhu Alati → Carevna.
add_action(
	'carevna_tools_before',
	static function () {
		$items = carevna_launch_status();
		$need  = array_filter( $items, static fn( $i ) => ! $i['optional'] );
		$done  = count( array_filter( $need, static fn( $i ) => $i['done'] ) );
		echo '<h2 id="pustanje">Pre puštanja sajta <span style="font-weight:400;color:#646970">(' . (int) $done . ' od ' . count( $need ) . ')</span></h2>';
		echo '<table class="widefat striped" style="max-width:980px"><tbody>';
		foreach ( $items as $item ) {
			$icon = $item['done'] ? '<span style="color:#00a32a;font-size:18px">✓</span>' : '<span style="color:#c3c4c7;font-size:18px">○</span>';
			echo '<tr><td style="width:28px;text-align:center">' . $icon . '</td><td><strong>' . esc_html( $item['label'] ) . '</strong>' . ( $item['optional'] ? ' <em>(po želji)</em>' : '' ) . '<br><span style="color:#646970">' . esc_html( $item['help'] ) . '</span></td><td style="width:200px;text-align:right;white-space:nowrap">';
			if ( $item['link'] ) {
				echo '<a class="button button-small" href="' . esc_url( $item['link'] ) . '">Otvori</a> ';
			}
			if ( $item['manual'] ) {
				printf(
					'<form method="post" action="%s" style="display:inline">%s<input type="hidden" name="action" value="carevna_launch"><input type="hidden" name="key" value="%s"><button class="button button-small%s">%s</button></form>',
					esc_url( admin_url( 'admin-post.php' ) ),
					wp_nonce_field( 'carevna_launch', '_wpnonce', true, false ),
					esc_attr( $item['key'] ),
					$item['done'] ? '' : ' button-primary',
					$item['done'] ? 'Poništi' : 'Urađeno'
				);
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}
);

// Kutija na kontrolnoj tabli.
add_action(
	'wp_dashboard_setup',
	static function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'carevna_launch',
			'Carevna: pre puštanja sajta',
			static function () {
				$items = carevna_launch_status();
				$need  = array_filter( $items, static fn( $i ) => ! $i['optional'] );
				$done  = count( array_filter( $need, static fn( $i ) => $i['done'] ) );
				$pct   = $need ? (int) round( $done / count( $need ) * 100 ) : 100;
				echo '<p><strong>' . (int) $done . ' od ' . count( $need ) . '</strong> urađeno.</p>';
				echo '<div style="height:6px;background:#f0f0f1;border-radius:3px;overflow:hidden"><div style="height:6px;width:' . $pct . '%;background:#A63D5B"></div></div>';
				echo '<ul style="margin:12px 0">';
				foreach ( $items as $item ) {
					if ( ! $item['done'] && ! $item['optional'] ) {
						echo '<li>○ ' . esc_html( $item['label'] ) . '</li>';
					}
				}
				echo '</ul><p><a class="button button-primary" href="' . esc_url( admin_url( 'tools.php?page=carevna-tools#pustanje' ) ) . '">Otvori listu</a></p>';
			}
		);
	}
);

/*
 * Podaci za lansiranje (dec 2026): Viber, mreže, mejl za porudžbine. Upisuje samo prazna polja
 * ili placeholdere u zagradama, pa se ništa ručno upisano ne gazi.
 */
add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_launch_v', 0 ) >= 1 ) {
			return;
		}
		update_option( 'carevna_launch_v', 1 );

		if ( 'carevna' === get_stylesheet() ) {
			$mods = array(
				'viber'     => '+381606645525',
				'phone'     => '060 664 5525',
				'email'     => 'kontakt@carevna.rs',
				'instagram' => 'https://www.instagram.com/carevna.rs/',
				'facebook'  => 'https://www.facebook.com/carevna.rs',
				'tiktok'    => 'https://www.tiktok.com/@carevna.rs',
			);
			foreach ( $mods as $key => $value ) {
				$current = trim( (string) get_theme_mod( 'carevna_' . $key, '' ) );
				if ( '' === $current || 0 === strpos( $current, '[' ) ) {
					set_theme_mod( 'carevna_' . $key, $value );
				}
			}
		}

		// Footer: prave adrese mreža umesto opštih, i Facebook posle Instagrama.
		$menu = wp_get_nav_menu_object( 'footer-carevna' );
		if ( $menu ) {
			$items = wp_get_nav_menu_items( $menu->term_id );
			$urls  = array(
				'https://www.instagram.com/' => 'https://www.instagram.com/carevna.rs/',
				'https://www.tiktok.com/'    => 'https://www.tiktok.com/@carevna.rs',
			);
			$has_fb = false;
			$insta  = null;
			foreach ( (array) $items as $item ) {
				if ( isset( $urls[ $item->url ] ) ) {
					update_post_meta( $item->ID, '_menu_item_url', $urls[ $item->url ] );
				}
				if ( false !== strpos( $item->url, 'facebook.com' ) ) {
					$has_fb = true;
				}
				if ( 'Instagram' === $item->title ) {
					$insta = $item;
				}
			}
			if ( ! $has_fb ) {
				wp_update_nav_menu_item(
					$menu->term_id,
					0,
					array(
						'menu-item-title'    => 'Facebook',
						'menu-item-url'      => 'https://www.facebook.com/carevna.rs',
						'menu-item-type'     => 'custom',
						'menu-item-status'   => 'publish',
						'menu-item-position' => $insta ? (int) $insta->menu_order + 1 : 0,
					)
				);
			}
		}
		// Stavka "Nega srebra" u footeru prati novi naslov strane.
		$help = wp_get_nav_menu_object( 'footer-pomoc' );
		if ( $help ) {
			foreach ( (array) wp_get_nav_menu_items( $help->term_id ) as $item ) {
				if ( 'Nega srebra' === $item->title ) {
					wp_update_post( array( 'ID' => $item->ID, 'post_title' => 'Nega nakita' ) );
				}
			}
		}

		// Woo mejlovi: porudžbine stižu na kontakt@carevna.rs, a kupcima mejl ide od Carevne.
		$admin = (string) get_option( 'admin_email' );
		foreach ( array( 'woocommerce_new_order_settings', 'woocommerce_cancelled_order_settings', 'woocommerce_failed_order_settings' ) as $opt ) {
			$settings = (array) get_option( $opt, array() );
			if ( empty( $settings['recipient'] ) || $admin === $settings['recipient'] ) {
				$settings['recipient'] = 'kontakt@carevna.rs';
				update_option( $opt, $settings );
			}
		}
		$from = (string) get_option( 'woocommerce_email_from_address', '' );
		if ( '' === $from || $admin === $from ) {
			update_option( 'woocommerce_email_from_address', 'kontakt@carevna.rs' );
		}
		update_option( 'woocommerce_email_from_name', 'Carevna' );
	}
);

// Podaci firme koja vodi sajt (2M Web, sa CompanyWall-a): Kontakt, Uslovi kupovine, Privatnost.
add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_launch_v', 0 ) >= 2 || 'carevna' !== get_stylesheet() ) {
			return;
		}
		update_option( 'carevna_launch_v', 2 );
		$mods = array(
			'biz_name'    => 'Slobodan Gajić PR Računarsko programiranje 2M Web Sremska Mitrovica',
			'biz_address' => 'Branka Radičevića 19/15, 22000 Sremska Mitrovica',
			'biz_pib'     => '114980007',
			'biz_mb'      => '67999959',
		);
		foreach ( $mods as $key => $value ) {
			$current = trim( (string) get_theme_mod( 'carevna_' . $key, '' ) );
			if ( '' === $current || 0 === strpos( $current, '[' ) ) {
				set_theme_mod( 'carevna_' . $key, $value );
			}
		}
	}
);

// Podnaslov sajta (naslov početne u Google-u i na kartici): slogan umesto starog "Srebrni nakit".
add_action(
	'admin_init',
	static function () {
		$tagline = (string) get_option( 'blogdescription' );
		if ( false !== stripos( $tagline, 'srebrni nakit' ) ) {
			update_option( 'blogdescription', 'Osećaj se kao carevna' );
		}
	}
);
