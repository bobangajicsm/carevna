<?php
/**
 * Sinhronizacija sa dobavljačima, po uzoru na "Auto Mišel — sinhronizacija stanja i cena" (opremazaauto.rs):
 * svako veče u 21h povuče katalog dobavljača, upari proizvode, uskladi cenu, akciju i stanje i napravi nove.
 * Posao ide u delovima kroz Action Scheduler (stranica po stranica), da ne pukne na deljenom hostingu.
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
 * Pokreće sinhronizaciju.
 *
 * @param string $key       Adapter.
 * @param int    $limit_new Najviše novih proizvoda (0 = bez ograničenja). Sa ograničenjem se ništa ne gasi.
 * @param string $trigger   Ko je pokrenuo (21h, ručno, probni uvoz).
 */
function carevna_sync_start( string $key, int $limit_new = 0, string $trigger = 'ručno' ): bool {
	$adapters = carevna_sync_adapters();
	if ( ! isset( $adapters[ $key ] ) || ! function_exists( 'as_enqueue_async_action' ) ) {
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
			'stats'     => array_fill_keys( array( 'upareno', 'novo', 'cena', 'ugaseno', 'vraceno', 'preskoceno', 'greske' ), 0 ),
			'review'    => array(),
		),
		false
	);
	as_enqueue_async_action( 'carevna_sync_page', array( $key, 1 ), CAREVNA_SYNC_GROUP );
	return true;
}

/*
 * Jedna stranica kataloga: povuci, upari, pa zakaži sledeću ili kraj.
 */
add_action(
	'carevna_sync_page',
	static function ( $key, $page ) {
		$adapters = carevna_sync_adapters();
		$state    = carevna_sync_state( $key );
		if ( empty( $state['running'] ) || ! isset( $adapters[ $key ] ) || (int) $state['page'] !== (int) $page ) {
			return;
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions
		}
		$adapter = $adapters[ $key ];
		$result  = call_user_func( $adapter['fetch'], (int) $page );

		if ( is_wp_error( $result ) ) {
			// Server nije stigao do kataloga: pokušaj ponovo za 10 minuta, najviše 3 puta.
			$state['retries'] = (int) $state['retries'] + 1;
			$state['touched'] = time();
			if ( $state['retries'] <= 3 ) {
				update_option( 'carevna_sync_state_' . $key, $state, false );
				as_schedule_single_action( time() + 10 * MINUTE_IN_SECONDS, 'carevna_sync_page', array( $key, (int) $page ), CAREVNA_SYNC_GROUP );
				return;
			}
			$state['error'] = 'Katalog nije dostupan (strana ' . (int) $page . '): ' . $result->get_error_message();
			update_option( 'carevna_sync_state_' . $key, $state, false );
			carevna_sync_finish( $key, 'greška' );
			return;
		}

		$state['retries'] = 0;
		$state['pages']   = (int) $result['pages'];
		$items            = (array) $result['items'];

		// Postojeći proizvodi za ove stavke, jednim upitom.
		global $wpdb;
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
		$state['page']    = (int) $page + 1;
		update_option( 'carevna_sync_state_' . $key, $state, false );

		if ( (int) $page < (int) $result['pages'] && $items ) {
			as_enqueue_async_action( 'carevna_sync_page', array( $key, (int) $page + 1 ), CAREVNA_SYNC_GROUP );
		} else {
			carevna_sync_finish( $key, 'gotovo' );
		}
	},
	10,
	2
);

/**
 * Kraj: ugasi proizvode kojih više nema kod dobavljača i upiši pokretanje u istoriju.
 *
 * @param string $key    Adapter.
 * @param string $status gotovo | greška.
 */
function carevna_sync_finish( string $key, string $status ) {
	global $wpdb;
	$adapter = carevna_sync_adapters()[ $key ];
	$state   = carevna_sync_state( $key );
	$runs    = carevna_sync_runs( $key );
	$seen    = array_flip( array_map( 'intval', (array) $state['seen'] ) );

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
					$state['stats']['ugaseno'] = (int) $state['stats']['ugaseno'] + 1;
				}
			}
		}
	}

	array_unshift(
		$runs,
		array(
			'start'     => (int) $state['run'],
			'end'       => time(),
			'trigger'   => (string) $state['trigger'],
			'status'    => $status,
			'limit_new' => (int) $state['limit_new'],
			'seen'      => count( $seen ),
			'stats'     => (array) $state['stats'],
			'review'    => (array) $state['review'],
			'error'     => (string) ( $state['error'] ?? '' ),
		)
	);
	update_option( 'carevna_sync_runs_' . $key, array_slice( $runs, 0, 20 ), false );
	delete_option( 'carevna_sync_state_' . $key );
}

/* ---------- Fotke: posebno, proizvod po proizvod ---------- */

/**
 * Zakaži uvoz fotki za proizvod (adresa slika je u meta _carevna_izvor_slike).
 *
 * @param int $product_id Proizvod.
 */
function carevna_sync_queue_images( int $product_id ) {
	if ( function_exists( 'as_enqueue_async_action' ) ) {
		as_enqueue_async_action( 'carevna_sync_images', array( $product_id ), CAREVNA_SYNC_GROUP );
	}
}

add_action(
	'carevna_sync_images',
	static function ( $product_id ) {
		$product = wc_get_product( (int) $product_id );
		$urls    = $product ? (array) $product->get_meta( '_carevna_izvor_slike' ) : array();
		if ( ! $product || ! $urls || $product->get_meta( '_carevna_slike_uvezene' ) ) {
			return;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_raise_memory_limit( 'image' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions
		}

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
		if ( ! $ids ) {
			// Nijedna fotka nije stigla: probaj još jednom za sat vremena.
			if ( ! $product->get_meta( '_carevna_slike_pokusaj' ) ) {
				$product->update_meta_data( '_carevna_slike_pokusaj', 1 );
				$product->save();
				as_schedule_single_action( time() + HOUR_IN_SECONDS, 'carevna_sync_images', array( $product->get_id() ), CAREVNA_SYNC_GROUP );
			}
			return;
		}
		$product->set_image_id( array_shift( $ids ) );
		$product->set_gallery_image_ids( $ids );
		$product->update_meta_data( '_carevna_slike_uvezene', time() );
		$product->save();
	}
);

/**
 * Pogura red: zaglavljene akcije (starije od 5 minuta) označi kao neuspele i oslobodi,
 * pa odmah obradi koliko stigne. Za kad WP-Cron ne radi (sajt bez posetilaca).
 */
function carevna_sync_kick(): bool {
	if ( ! class_exists( 'ActionScheduler_QueueRunner' ) || ! class_exists( 'ActionScheduler_QueueCleaner' ) ) {
		return false;
	}
	$cleaner = new ActionScheduler_QueueCleaner( ActionScheduler::store() );
	$cleaner->mark_failures( 5 * MINUTE_IN_SECONDS );
	$cleaner->reset_timeouts( 5 * MINUTE_IN_SECONDS );
	$pending = as_get_scheduled_actions(
		array(
			'group'    => CAREVNA_SYNC_GROUP,
			'status'   => ActionScheduler_Store::STATUS_PENDING,
			'per_page' => 1,
		),
		'ids'
	);
	if ( ! $pending ) {
		return false;
	}
	ActionScheduler_QueueRunner::instance()->run( 'Carevna ručno' );
	return true;
}

/* ---------- Svako veče u 21h ---------- */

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
				carevna_sync_start( $key, 0, '21h' );
			}
		}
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
				$msg = carevna_sync_start( $key, 20, 'probni uvoz' ) ? 'Probni uvoz je krenuo (do 20 novih proizvoda).' : 'Sinhronizacija već radi.';
				break;
			case 'pokreni':
				$msg = carevna_sync_start( $key, 0, 'ručno' ) ? 'Sinhronizacija je krenula. Osveži stranu za par minuta.' : 'Sinhronizacija već radi.';
				break;
			case 'nastavi':
				$msg = carevna_sync_kick() ? 'Red je obrađen koliko je stiglo za pola minuta. Osveži stranu, a ako i dalje radi, klikni ponovo.' : 'Nema ničega u redu.';
				break;
			case 'prekini':
				if ( function_exists( 'as_unschedule_all_actions' ) ) {
					as_unschedule_all_actions( 'carevna_sync_page', null, CAREVNA_SYNC_GROUP );
				}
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
				carevna_sync_schedule( 'yes' === get_option( 'carevna_sync_auto_linea' ) );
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
		'ugaseno'    => 'Ugašeno',
		'vraceno'    => 'Vraćeno',
		'opis'       => 'Novi opis',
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
	echo '<p>Svako veče u 21h povuče katalog dobavljača: upari proizvode, uskladi cenu, akciju i stanje i napravi nove sa svim fotkama. Naziv i opis se posle prvog uvoza ne menjaju, pa Tijana može da ih prepravi. Proizvod koji nestane kod dobavljača prelazi u "nema na stanju", ne briše se.</p>';

	foreach ( carevna_sync_adapters() as $key => $adapter ) {
		$state = carevna_sync_state( $key );
		$runs  = carevna_sync_runs( $key );
		$auto  = 'yes' === get_option( 'carevna_sync_auto_' . $key );
		$next  = wp_next_scheduled( 'carevna_sync_nightly' );

		echo '<h2>' . esc_html( $adapter['label'] ) . '</h2>';
		if ( ! empty( $state['running'] ) ) {
			echo '<div class="notice notice-info inline"><p><strong>Radi:</strong> strana ' . (int) $state['page'] . ( $state['pages'] ? ' od ' . (int) $state['pages'] : '' ) . ' · novo ' . (int) $state['stats']['novo'] . ' · upareno ' . (int) $state['stats']['upareno'] . ' · poslednji korak ' . esc_html( human_time_diff( (int) $state['touched'] ) ) . ' ranije</p></div>';
			$button( $key, 'nastavi', 'Nastavi sada', 'button button-primary' );
			$button( $key, 'prekini', 'Prekini' );
		} else {
			$button( $key, 'probni', 'Probni uvoz (20 novih)', 'button button-primary' );
			$button( $key, 'pokreni', 'Pokreni celu sinhronizaciju' );
		}
		$button(
			$key,
			'auto',
			$auto ? 'Sačuvaj' : 'Sačuvaj',
			'button',
			'<label style="margin-right:8px"><input type="checkbox" name="auto" value="1"' . checked( $auto, true, false ) . '> Svako veče u 21h</label>'
		);
		if ( $auto && $next ) {
			echo '<p class="description">Sledeće pokretanje: ' . esc_html( wp_date( 'j.n.Y. H:i', $next ) ) . '</p>';
		}

		if ( ! $runs ) {
			echo '<p>Još nije pokretana.</p>';
			continue;
		}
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
	}
	echo '</div>';
}
