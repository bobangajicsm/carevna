<?php
/**
 * Sinhronizacija sa dobavljačima, isto kao "Auto Mišel — sinhronizacija stanja i cena" na opremazaauto.rs:
 * jedan WP-Cron događaj dnevno (21h) povuče ceo katalog u jednom prolazu, upari proizvode, uskladi cenu,
 * akciju i stanje i napravi nove. Bez reda zadataka i bez crona na svakih par minuta.
 *
 * Fotke novih proizvoda idu posle kataloga, u istom prolazu, koliko stigne za 15 minuta; ostatak sutra
 * ili dok je u adminu otvorena strana Sinhronizacija (tada strana sama gura posao, korak po korak).
 *
 * Zaštite: promena cene veća od 50% se ne upisuje nego ide na listu za proveru; proizvodi koji nestanu
 * gase se samo ako je katalog povučen do kraja i nije mnogo manji nego prošli put.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_SYNC_GROUP = 'carevna-sync';

/**
 * Adapteri po dobavljaču: ključ => podešavanja.
 */
function carevna_sync_adapters(): array {
	return array(
		'linea' => array(
			'label'    => 'Linea',
			'meta_key' => '_carevna_linea_id',
			'fetch'    => 'carevna_linea_fetch_page',
			'upsert'   => 'carevna_linea_upsert',
		),
	);
}

/**
 * Stanje sinhronizacije u toku (ili prazan niz).
 *
 * @param string $key Adapter.
 */
function carevna_sync_state( string $key ): array {
	return (array) get_option( 'carevna_sync_state_' . $key, array() );
}

/**
 * Poslednja pokretanja (najnovije prvo), najviše 20.
 *
 * @param string $key Adapter.
 */
function carevna_sync_runs( string $key ): array {
	return (array) get_option( 'carevna_sync_runs_' . $key, array() );
}

/**
 * Pokreće sinhronizaciju (samo postavi stanje; posao rade koraci).
 *
 * @param string $key       Adapter.
 * @param int    $limit_new Najviše novih proizvoda (0 = bez ograničenja). Sa ograničenjem se ništa ne gasi.
 * @param string $trigger   Ko je pokrenuo (21h, ručno, probni uvoz).
 */
function carevna_sync_start( string $key, int $limit_new = 0, string $trigger = 'ručno' ): bool {
	if ( ! isset( carevna_sync_adapters()[ $key ] ) ) {
		return false;
	}
	$state = carevna_sync_state( $key );
	if ( ! empty( $state['running'] ) && ( time() - (int) $state['touched'] ) < HOUR_IN_SECONDS ) {
		return false; // Već radi.
	}
	update_option(
		'carevna_sync_state_' . $key,
		array(
			'running'   => true,
			'run'       => time(),
			'touched'   => time(),
			'trigger'   => $trigger,
			'limit_new' => max( 0, $limit_new ),
			'page'      => 1,
			'pages'     => 0,
			'seen'      => array(),
			'retries'   => 0,
			'stats'     => array_fill_keys( array( 'upareno', 'novo', 'cena', 'opis', 'ugaseno', 'vraceno', 'preskoceno', 'greske' ), 0 ),
			'review'    => array(),
		),
		false
	);
	return true;
}

/**
 * Jedan korak: jedna strana kataloga (povuci, upari), a posle poslednje kraj.
 *
 * @param string $key Adapter.
 * @return bool Da li ima još posla.
 */
function carevna_sync_step( string $key ): bool {
	global $wpdb;
	$adapters = carevna_sync_adapters();
	$state    = carevna_sync_state( $key );
	if ( empty( $state['running'] ) || ! isset( $adapters[ $key ] ) ) {
		return false;
	}
	$adapter = $adapters[ $key ];
	$page    = (int) $state['page'];
	$result  = call_user_func( $adapter['fetch'], $page );

	if ( is_wp_error( $result ) ) {
		$state['retries'] = (int) $state['retries'] + 1;
		$state['touched'] = time();
		if ( $state['retries'] <= 3 ) {
			update_option( 'carevna_sync_state_' . $key, $state, false );
			sleep( 5 );
			return true;
		}
		$state['error'] = 'Katalog nije dostupan (strana ' . $page . '): ' . $result->get_error_message();
		update_option( 'carevna_sync_state_' . $key, $state, false );
		carevna_sync_finish( $key, 'greška' );
		return false;
	}

	$state['retries'] = 0;
	$state['pages']   = (int) $result['pages'];
	$items            = (array) $result['items'];

	// Postojeći proizvodi za ove stavke, jednim upitom.
	$existing = array();
	$ids      = array_map( 'intval', wp_list_pluck( $items, 'id' ) );
	if ( $ids ) {
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$rows         = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value IN ($placeholders)", array_merge( array( $adapter['meta_key'] ), $ids ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $rows as $row ) {
			if ( 'trash' !== get_post_status( (int) $row->post_id ) ) {
				$existing[ (int) $row->meta_value ] = (int) $row->post_id;
			}
		}
	}

	foreach ( $items as $item ) {
		try {
			$outcome = call_user_func( $adapter['upsert'], $item, $existing[ (int) $item['id'] ] ?? 0, $state );
		} catch ( Throwable $e ) {
			$outcome = array( 'status' => 'greske', 'note' => $e->getMessage() );
		}
		if ( 'preskoceno' !== $outcome['status'] ) {
			$state['seen'][] = (int) $item['id'];
		}
		foreach ( (array) ( $outcome['stats'] ?? array( $outcome['status'] ) ) as $stat ) {
			$state['stats'][ $stat ] = (int) ( $state['stats'][ $stat ] ?? 0 ) + 1;
		}
		if ( ! empty( $outcome['note'] ) && count( $state['review'] ) < 200 ) {
			$state['review'][] = array(
				'id'   => (int) ( $outcome['product_id'] ?? 0 ),
				'name' => (string) ( $item['name'] ?? '' ),
				'note' => (string) $outcome['note'],
			);
		}
	}

	$state['touched'] = time();
	$state['page']    = $page + 1;
	update_option( 'carevna_sync_state_' . $key, $state, false );

	if ( $page < (int) $result['pages'] && $items ) {
		return true;
	}
	carevna_sync_finish( $key, 'gotovo' );
	return false;
}

/**
 * Ceo prolaz u jednom zahtevu (noćno pokretanje), kao na opremazaauto: katalog, pa fotke koliko stigne.
 *
 * @param string $key       Adapter.
 * @param string $trigger   Ko je pokrenuo.
 */
function carevna_sync_run_all( string $key, string $trigger = '21h' ) {
	if ( function_exists( 'set_time_limit' ) ) {
		set_time_limit( 0 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions
	}
	ignore_user_abort( true );
	wp_raise_memory_limit( 'admin' );
	if ( ! carevna_sync_start( $key, 0, $trigger ) ) {
		return;
	}
	$guard = 0;
	$lock  = carevna_sync_try_lock( 'carevna_sync_lock_' . $key, 900 );
	while ( $lock && carevna_sync_step( $key ) && $guard++ < 500 ) {
		// Strana po strana do kraja kataloga.
	}
	if ( $lock ) {
		carevna_sync_unlock( 'carevna_sync_lock_' . $key );
	}
	carevna_sync_images_step( 15 * MINUTE_IN_SECONDS );
}

/**
 * Kraj: ugasi proizvode kojih više nema kod dobavljača i upiši pokretanje u istoriju.
 *
 * @param string $key    Adapter.
 * @param string $status gotovo | greška | prekinuto.
 */
function carevna_sync_finish( string $key, string $status ) {
	global $wpdb;
	if ( 'gotovo' === $status && ! wp_next_scheduled( 'carevna_refresh_popularity' ) ) {
		wp_schedule_single_event( time() + 60, 'carevna_refresh_popularity' ); // Mesta po prodaji kod Linee.
	}
	$adapter = carevna_sync_adapters()[ $key ];
	$state   = carevna_sync_state( $key );
	$runs    = carevna_sync_runs( $key );
	$seen    = array_flip( array_map( 'intval', (array) ( $state['seen'] ?? array() ) ) );

	$last_count = 0;
	foreach ( $runs as $run ) {
		if ( 'gotovo' === $run['status'] && empty( $run['limit_new'] ) ) {
			$last_count = (int) $run['seen'];
			break;
		}
	}

	if ( 'gotovo' === $status && empty( $state['limit_new'] ) ) {
		if ( $last_count && count( $seen ) < 0.7 * $last_count ) {
			$state['error'] = sprintf( 'Katalog ima %d proizvoda, a prošli put %d. Ništa nije ugašeno, proveri ručno.', count( $seen ), $last_count );
			$status         = 'upozorenje';
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", $adapter['meta_key'] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			foreach ( $rows as $row ) {
				if ( isset( $seen[ (int) $row->meta_value ] ) ) {
					continue;
				}
				$product = wc_get_product( (int) $row->post_id );
				if ( $product && 'instock' === $product->get_stock_status() ) {
					$product->set_stock_status( 'outofstock' );
					$product->save();
					$state['stats']['ugaseno'] = (int) ( $state['stats']['ugaseno'] ?? 0 ) + 1;
				}
			}
		}
	}

	array_unshift(
		$runs,
		array(
			'start'     => (int) ( $state['run'] ?? time() ),
			'end'       => time(),
			'trigger'   => (string) ( $state['trigger'] ?? '' ),
			'status'    => $status,
			'limit_new' => (int) ( $state['limit_new'] ?? 0 ),
			'seen'      => count( $seen ),
			'stats'     => (array) ( $state['stats'] ?? array() ),
			'review'    => (array) ( $state['review'] ?? array() ),
			'error'     => (string) ( $state['error'] ?? '' ),
		)
	);
	update_option( 'carevna_sync_runs_' . $key, array_slice( $runs, 0, 20 ), false );
	delete_option( 'carevna_sync_state_' . $key );
}

/* ---------- Fotke: lista proizvoda koji čekaju fotke ---------- */

/**
 * Proizvod čeka fotke (adrese su u meta _carevna_izvor_slike).
 *
 * @param int $product_id Proizvod.
 */
function carevna_sync_queue_images( int $product_id ) {
	$queue   = (array) get_option( 'carevna_sync_images_queue', array() );
	$queue[] = $product_id;
	update_option( 'carevna_sync_images_queue', array_values( array_unique( array_map( 'intval', $queue ) ) ), false );
}

/**
 * Brava bez trke: INSERT IGNORE uspe samo jednom procesu (add_option bi prepisao postojeću).
 *
 * @param string $name  Ime brave (opcija).
 * @param int    $stale Posle koliko sekundi se brava smatra zaostalom.
 */
function carevna_sync_try_lock( string $name, int $stale = 300 ): bool {
	global $wpdb;
	$sql = "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'off')";
	if ( (int) $wpdb->query( $wpdb->prepare( $sql, $name, (string) time() ) ) > 0 ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
		return true;
	}
	$since = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $since && $since < time() - $stale ) { // Zaostala brava (prekinut zahtev).
		$wpdb->delete( $wpdb->options, array( 'option_name' => $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->query( $wpdb->prepare( $sql, $name, (string) time() ) ) > 0; // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared
	}
	return false;
}

/**
 * Otpusti bravu.
 *
 * @param string $name Ime brave.
 */
function carevna_sync_unlock( string $name ): void {
	global $wpdb;
	$wpdb->delete( $wpdb->options, array( 'option_name' => $name ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
}

/**
 * Uvozi fotke za proizvode iz liste, dok ne istekne vreme.
 *
 * @param int $budget Sekundi.
 * @return int Koliko proizvoda još čeka.
 */
function carevna_sync_images_step( int $budget ): int {
	$until = time() + $budget;
	$queue = (array) get_option( 'carevna_sync_images_queue', array() );
	while ( $queue && time() < $until ) {
		$product_id = (int) array_shift( $queue );
		update_option( 'carevna_sync_images_queue', $queue, false ); // Prvo skini sa liste, da jedna loša fotka ne zaglavi sve.
		// Brava po proizvodu (jedinstveno ime opcije u bazi), pa dve otvorene strane ne uvoze iste fotke.
		if ( carevna_sync_try_lock( 'carevna_img_lock_' . $product_id, 600 ) ) {
			carevna_sync_import_images( $product_id );
			carevna_sync_unlock( 'carevna_img_lock_' . $product_id );
		}
		$queue = (array) get_option( 'carevna_sync_images_queue', array() );
	}
	return count( $queue );
}

/**
 * Fotke jednog proizvoda: preuzmi, smanji na 1200 px, prva je glavna, ostale galerija.
 *
 * @param int $product_id Proizvod.
 */
function carevna_sync_import_images( int $product_id ) {
	$product = wc_get_product( $product_id );
	$urls    = $product ? (array) $product->get_meta( '_carevna_izvor_slike' ) : array();
	if ( ! $product || ! $urls || $product->get_meta( '_carevna_slike_uvezene' ) ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_raise_memory_limit( 'image' );
	// Samo veličine koje tema koristi: brži uvoz i manje fajlova na hostingu.
	$sizes = static fn( $list ) => array_intersect_key( $list, array_flip( array( 'thumbnail', 'medium', 'medium_large', 'woocommerce_thumbnail', 'woocommerce_single' ) ) );
	add_filter( 'intermediate_image_sizes_advanced', $sizes );

	$ids = array();
	foreach ( $urls as $i => $url ) {
		$tmp = download_url( $url, 60 );
		if ( is_wp_error( $tmp ) ) {
			continue;
		}
		$ext = pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION );
		$ext = $ext ? strtolower( $ext ) : 'jpg';
		// Najviše 1200 px: fotke dobavljača su i do 4000 px, a hosting ima 10 GB.
		$editor = wp_get_image_editor( $tmp );
		if ( ! is_wp_error( $editor ) ) {
			$size = $editor->get_size();
			if ( $size['width'] > 1200 || $size['height'] > 1200 ) {
				$editor->resize( 1200, 1200, false );
			}
			$editor->set_quality( 82 );
			$saved = $editor->save( $tmp . '-carevna.jpg', 'image/jpeg' );
			if ( ! is_wp_error( $saved ) ) {
				wp_delete_file( $tmp );
				$tmp = $saved['path'];
				$ext = 'jpg';
			}
		}
		$file = array(
			'name'     => sanitize_file_name( 'carevna-' . sanitize_title( $product->get_name() ) . '-' . ( $i + 1 ) . '.' . $ext ),
			'tmp_name' => $tmp,
		);
		$id = media_handle_sideload( $file, $product->get_id(), $product->get_name() );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tmp );
			continue;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $product->get_name() );
		$ids[] = (int) $id;
	}
	remove_filter( 'intermediate_image_sizes_advanced', $sizes );
	if ( ! $ids ) {
		// Nijedna fotka nije stigla: probaj još jednom, sledeći put.
		if ( ! $product->get_meta( '_carevna_slike_pokusaj' ) ) {
			$product->update_meta_data( '_carevna_slike_pokusaj', 1 );
			$product->save();
			carevna_sync_queue_images( $product->get_id() );
		}
		return;
	}
	$product->set_image_id( array_shift( $ids ) );
	$product->set_gallery_image_ids( $ids );
	$product->update_meta_data( '_carevna_slike_uvezene', time() );
	if ( 'hidden' === $product->get_catalog_visibility() && $product->get_meta( '_carevna_linea_id' ) ) {
		$product->set_catalog_visibility( 'visible' ); // Sa fotkom može u katalog.
	}
	$product->save();
}

/* ---------- Svako veče u 21h: jedan WP-Cron događaj ---------- */

/**
 * Uključi ili isključi noćnu sinhronizaciju.
 *
 * @param bool $on Uključeno.
 */
function carevna_sync_schedule( bool $on ) {
	wp_clear_scheduled_hook( 'carevna_sync_nightly' );
	if ( $on ) {
		$next = new DateTime( 'today 21:00', wp_timezone() );
		if ( $next->getTimestamp() <= time() ) {
			$next->modify( '+1 day' );
		}
		wp_schedule_event( $next->getTimestamp(), 'daily', 'carevna_sync_nightly' );
	}
}

add_action(
	'carevna_sync_nightly',
	static function () {
		foreach ( array_keys( carevna_sync_adapters() ) as $key ) {
			if ( 'yes' === get_option( 'carevna_sync_auto_' . $key ) ) {
				carevna_sync_run_all( $key, '21h' );
			}
		}
	}
);

/*
 * Prelaz sa reda zadataka (Action Scheduler) na jedan prolaz: obriši stare zadatke,
 * a proizvode koji su čekali fotke stavi na listu.
 */
add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_sync_v' ) >= 2 || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		if ( class_exists( 'ActionScheduler_QueueCleaner' ) ) {
			// Oslobodi zaglavljen zadatak iz probnog uvoza, da ne koči ni WooCommerce-ove zadatke.
			$cleaner = new ActionScheduler_QueueCleaner( ActionScheduler::store() );
			$cleaner->mark_failures( 5 * MINUTE_IN_SECONDS );
			$cleaner->reset_timeouts( 5 * MINUTE_IN_SECONDS );
		}
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( 'carevna_sync_page', array(), CAREVNA_SYNC_GROUP );
			as_unschedule_all_actions( 'carevna_sync_images', array(), CAREVNA_SYNC_GROUP );
			as_unschedule_all_actions( '', array(), CAREVNA_SYNC_GROUP );
		}
		global $wpdb;
		$waiting = $wpdb->get_col( "SELECT p.post_id FROM {$wpdb->postmeta} p LEFT JOIN {$wpdb->postmeta} d ON d.post_id = p.post_id AND d.meta_key = '_carevna_slike_uvezene' WHERE p.meta_key = '_carevna_izvor_slike' AND d.meta_id IS NULL" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		foreach ( $waiting as $product_id ) {
			carevna_sync_queue_images( (int) $product_id );
		}
		update_option( 'carevna_sync_v', 2 );
	}
);

/* ---------- Admin: WooCommerce → Sinhronizacija ---------- */

add_action(
	'admin_menu',
	static function () {
		add_submenu_page( 'woocommerce', 'Sinhronizacija sa dobavljačima', 'Sinhronizacija', 'manage_woocommerce', 'carevna-sync', 'carevna_sync_admin_page' );
	},
	60
);

// Korak preko browsera: dok je strana otvorena, gura posao po ~20 sekundi.
add_action(
	'wp_ajax_carevna_sync_step',
	static function () {
		check_ajax_referer( 'carevna_sync_step' );
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error();
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 120 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions
		}
		$key   = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : 'linea';
		$until = time() + 20;
		// Samo jedna otvorena strana radi katalog; ostale u međuvremenu uvoze fotke.
		if ( carevna_sync_try_lock( 'carevna_sync_lock_' . $key, 180 ) ) {
			while ( time() < $until && carevna_sync_step( $key ) ) {
				// Strana po strana.
			}
			carevna_sync_unlock( 'carevna_sync_lock_' . $key );
		}
		$images = carevna_sync_images_step( max( 0, $until - time() ) );
		$state  = carevna_sync_state( $key );
		wp_send_json_success(
			array(
				'running' => ! empty( $state['running'] ),
				'page'    => (int) ( $state['page'] ?? 0 ),
				'pages'   => (int) ( $state['pages'] ?? 0 ),
				'novo'    => (int) ( $state['stats']['novo'] ?? 0 ),
				'images'  => $images,
			)
		);
	}
);

add_action(
	'admin_post_carevna_sync',
	static function () {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'Nemaš dozvolu.' );
		}
		check_admin_referer( 'carevna_sync' );
		$key = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : 'linea';
		$do  = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$msg = '';
		switch ( $do ) {
			case 'probni':
				$msg = carevna_sync_start( $key, 20, 'probni uvoz' ) ? 'Probni uvoz je krenuo (do 20 novih proizvoda). Ostavi stranu otvorenu dok ne završi.' : 'Sinhronizacija već radi.';
				break;
			case 'pokreni':
				$msg = carevna_sync_start( $key, 0, 'ručno' ) ? 'Sinhronizacija je krenula. Ostavi stranu otvorenu dok ne završi.' : 'Sinhronizacija već radi.';
				break;
			case 'prekini':
				$state = carevna_sync_state( $key );
				if ( $state ) {
					$state['error'] = 'Prekinuto ručno.';
					update_option( 'carevna_sync_state_' . $key, $state, false );
					carevna_sync_finish( $key, 'prekinuto' );
				}
				$msg = 'Sinhronizacija je prekinuta.';
				break;
			case 'auto':
				$on = ! empty( $_POST['auto'] );
				update_option( 'carevna_sync_auto_' . $key, $on ? 'yes' : 'no' );
				$any = false;
				foreach ( array_keys( carevna_sync_adapters() ) as $adapter ) {
					$any = $any || 'yes' === get_option( 'carevna_sync_auto_' . $adapter );
				}
				carevna_sync_schedule( $any );
				$msg = $on ? 'Sinhronizacija svako veče u 21h je uključena.' : 'Noćna sinhronizacija je isključena.';
				break;
		}
		set_transient( 'carevna_sync_msg', $msg, 60 );
		wp_safe_redirect( admin_url( 'admin.php?page=carevna-sync' ) );
		exit;
	}
);

/**
 * Strana WooCommerce → Sinhronizacija.
 */
function carevna_sync_admin_page() {
	$labels = array(
		'upareno'    => 'Upareno',
		'novo'       => 'Novo',
		'cena'       => 'Promenjena cena',
		'opis'       => 'Novi opis',
		'ugaseno'    => 'Ugašeno',
		'vraceno'    => 'Vraćeno',
		'preskoceno' => 'Preskočeno',
		'greske'     => 'Greške',
	);
	$button = static function ( string $key, string $do, string $label, string $class = 'button', string $extra = '' ) {
		printf(
			'<form method="post" action="%s" style="display:inline-block;margin:0 8px 8px 0">%s<input type="hidden" name="action" value="carevna_sync"><input type="hidden" name="key" value="%s"><input type="hidden" name="do" value="%s">%s<button class="%s">%s</button></form>',
			esc_url( admin_url( 'admin-post.php' ) ),
			wp_nonce_field( 'carevna_sync', '_wpnonce', true, false ),
			esc_attr( $key ),
			esc_attr( $do ),
			$extra, // phpcs:ignore WordPress.Security.EscapeOutput -- statični HTML.
			esc_attr( $class ),
			esc_html( $label )
		);
	};

	echo '<div class="wrap"><h1>Sinhronizacija sa dobavljačima</h1>';
	$msg = get_transient( 'carevna_sync_msg' );
	if ( $msg ) {
		delete_transient( 'carevna_sync_msg' );
		echo '<div class="notice notice-success"><p>' . esc_html( $msg ) . '</p></div>';
	}
	echo '<p>Jednom dnevno, u 21h, povuče katalog dobavljača u jednom prolazu: upari proizvode, uskladi cenu, akciju i stanje i napravi nove sa svim fotkama, isto kao na opremazaauto. Naziv i opis se posle prvog uvoza ne menjaju ako ih Tijana prepravi. Proizvod koji nestane kod dobavljača prelazi u "nema na stanju", ne briše se.</p>';

	$images = count( (array) get_option( 'carevna_sync_images_queue', array() ) );
	$busy   = false;

	foreach ( carevna_sync_adapters() as $key => $adapter ) {
		$state = carevna_sync_state( $key );
		$runs  = carevna_sync_runs( $key );
		$auto  = 'yes' === get_option( 'carevna_sync_auto_' . $key );
		$next  = wp_next_scheduled( 'carevna_sync_nightly' );

		echo '<h2>' . esc_html( $adapter['label'] ) . '</h2>';
		if ( ! empty( $state['running'] ) ) {
			$busy = true;
			echo '<div class="notice notice-info inline"><p id="carevna-sync-progress"><strong>Radi:</strong> strana ' . (int) $state['page'] . ( $state['pages'] ? ' od ' . (int) $state['pages'] : '' ) . ' · novo ' . (int) $state['stats']['novo'] . ' · upareno ' . (int) $state['stats']['upareno'] . '. Ostavi stranu otvorenu dok ne završi.</p></div>';
			$button( $key, 'prekini', 'Prekini' );
		} else {
			$button( $key, 'probni', 'Probni uvoz (20 novih)', 'button button-primary' );
			$button( $key, 'pokreni', 'Pokreni celu sinhronizaciju' );
		}
		$button(
			$key,
			'auto',
			'Sačuvaj',
			'button',
			'<label style="margin-right:8px"><input type="checkbox" name="auto" value="1"' . checked( $auto, true, false ) . '> Svako veče u 21h</label>'
		);
		if ( $auto && $next ) {
			echo '<p class="description">Sledeće pokretanje: ' . esc_html( wp_date( 'j.n.Y. H:i', $next ) ) . '</p>';
		}

		if ( $runs ) {
			echo '<table class="widefat striped" style="max-width:1100px;margin-top:12px"><thead><tr><th>Početak</th><th>Trajanje</th><th>Ko</th><th>Status</th><th>U katalogu</th>';
			foreach ( $labels as $label ) {
				echo '<th>' . esc_html( $label ) . '</th>';
			}
			echo '</tr></thead><tbody>';
			foreach ( $runs as $run ) {
				echo '<tr><td>' . esc_html( wp_date( 'j.n. H:i', (int) $run['start'] ) ) . '</td><td>' . esc_html( human_time_diff( (int) $run['start'], (int) $run['end'] ) ) . '</td><td>' . esc_html( $run['trigger'] ) . '</td><td>' . esc_html( $run['status'] ) . ( $run['error'] ? '<br><small>' . esc_html( $run['error'] ) . '</small>' : '' ) . '</td><td>' . (int) $run['seen'] . '</td>';
				foreach ( array_keys( $labels ) as $stat ) {
					echo '<td>' . (int) ( $run['stats'][ $stat ] ?? 0 ) . '</td>';
				}
				echo '</tr>';
			}
			echo '</tbody></table>';

			$review = (array) ( $runs[0]['review'] ?? array() );
			if ( $review ) {
				echo '<h3>Za proveru (poslednje pokretanje)</h3><ul style="list-style:disc;padding-left:20px">';
				foreach ( array_slice( $review, 0, 50 ) as $row ) {
					$link = $row['id'] ? get_edit_post_link( $row['id'] ) : '';
					echo '<li>' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $row['name'] ) . '</a>' : esc_html( $row['name'] ) ) . ': ' . esc_html( $row['note'] ) . '</li>';
				}
				echo '</ul>';
			}
		} else {
			echo '<p>Još nije pokretana.</p>';
		}
	}

	if ( $images ) {
		$busy = true;
		echo '<p id="carevna-sync-images"><strong>Fotke čeka još ' . (int) $images . ' ' . esc_html( carevna_plural( $images, 'proizvod', 'proizvoda', 'proizvoda' ) ) . '.</strong> Uvoze se dok je ova strana otvorena, a ostatak u sledećoj noćnoj sinhronizaciji.</p>';
	}

	if ( $busy ) {
		// Dok je strana otvorena, posao ide korak po korak (kao "povuci preko browsera" na opremazaauto).
		$nonce = wp_create_nonce( 'carevna_sync_step' );
		?>
		<script>
		( function () {
			var stop = false;
			function step() {
				if ( stop ) { return; }
				var body = new FormData();
				body.append( 'action', 'carevna_sync_step' );
				body.append( '_ajax_nonce', <?php echo wp_json_encode( $nonce ); ?> );
				body.append( 'key', 'linea' );
				fetch( ajaxurl, { method: 'POST', credentials: 'same-origin', body: body } )
					.then( function ( r ) { return r.json(); } )
					.then( function ( res ) {
						if ( ! res || ! res.success ) { setTimeout( step, 10000 ); return; }
						var d = res.data, p = document.getElementById( 'carevna-sync-progress' ), im = document.getElementById( 'carevna-sync-images' );
						if ( p && d.running ) { p.innerHTML = '<strong>Radi:</strong> strana ' + d.page + ( d.pages ? ' od ' + d.pages : '' ) + ' · novo ' + d.novo + '. Ostavi stranu otvorenu dok ne završi.'; }
						if ( im ) { im.innerHTML = '<strong>Fotke čeka još ' + d.images + '.</strong> Uvoze se dok je ova strana otvorena.'; }
						if ( d.running || d.images > 0 ) { setTimeout( step, 500 ); } else { location.reload(); }
					} )
					.catch( function () { setTimeout( step, 10000 ); } );
			}
			window.addEventListener( 'beforeunload', function () { stop = true; } );
			step();
		} )();
		</script>
		<?php
	}
	echo '</div>';
}
