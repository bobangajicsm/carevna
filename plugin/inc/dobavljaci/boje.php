<?php
/**
 * Boje proizvoda proverene na fotografijama (dec 2026), gde Linea tekst ne govori boju ili je pogrešan:
 * napomena „Isti model u gold/silver boji“ je o drugoj varijanti, Speranza mesing je srebrne boje,
 * a nekoliko čeličnih komada kod Linee ima „Pozlata 18kt“ iako su na slici srebrni.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

/**
 * Linea ID => boja (zlatna, srebrna, rose).
 */
function carevna_linea_boje(): array {
	return array(
		2300 => 'srebrna',
		2363 => 'srebrna',
		2365 => 'srebrna',
		2411 => 'srebrna',
		5537 => 'srebrna',
		5632 => 'srebrna',
		9303 => 'srebrna',
		9330 => 'srebrna',
		9331 => 'srebrna',
		9332 => 'zlatna',
		10190 => 'srebrna',
		10200 => 'srebrna',
		10402 => 'srebrna',
		10419 => 'srebrna',
		10915 => 'srebrna',
		11029 => 'srebrna',
		11412 => 'rose',
		12102 => 'srebrna',
		12115 => 'srebrna',
		12125 => 'srebrna',
		12128 => 'srebrna',
		12133 => 'srebrna',
		12135 => 'srebrna',
		12145 => 'srebrna',
		12150 => 'srebrna',
		12152 => 'srebrna',
		12156 => 'srebrna',
		12162 => 'srebrna',
		12164 => 'srebrna',
		12171 => 'srebrna',
		12173 => 'srebrna',
		12179 => 'srebrna',
		12182 => 'srebrna',
		12185 => 'srebrna',
		12189 => 'rose',
		12192 => 'srebrna',
		12195 => 'srebrna',
		12198 => 'srebrna',
		12201 => 'srebrna',
		12204 => 'srebrna',
		12207 => 'srebrna',
		12214 => 'srebrna',
		12216 => 'srebrna',
		12219 => 'srebrna',
		12268 => 'srebrna',
		12275 => 'srebrna',
		12305 => 'zlatna',
		12332 => 'zlatna',
		12334 => 'zlatna',
		12338 => 'zlatna',
		12341 => 'zlatna',
		12784 => 'zlatna',
	);
}

/**
 * Linea ID-jevi proizvoda od mesinga srebrne boje koji su dobili naziv „... sa pozlatom“ (sad „... od mesinga“).
 */
function carevna_linea_mesing_srebrni(): array {
	return array(
		12102, 12115, 12125, 12128, 12133, 12135, 12145, 12150, 12152, 12156,
		12162, 12164, 12171, 12173, 12179, 12182, 12185, 12192, 12195, 12198,
		12201, 12204, 12207, 12214, 12216, 12219, 12268, 12275, 12658, 12659,
		12660, 12681, 12745, 12746, 12748, 12749, 12750, 12751, 12752, 12753,
		12754, 12755, 12756, 12757, 12758, 12759, 12760, 12761, 12762, 12763,
		12764, 12765, 12785, 12786, 12826, 12827, 12829, 12869, 12870, 12896,
		12897, 12900, 12901, 12935,
	);
}

/*
 * Jednom: nazivi „... sa pozlatom“ za srebrni mesing postaju „... od mesinga“ (po 30 na jedno otvaranje admina).
 */
add_action(
	'admin_init',
	static function () {
		if ( (int) get_option( 'carevna_boje_v' ) >= 1 || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( function_exists( 'carevna_sync_try_lock' ) && ! carevna_sync_try_lock( 'carevna_boje_lock', 300 ) ) {
			return;
		}
		global $wpdb;
		$ids  = array_map( 'intval', carevna_linea_mesing_srebrni() );
		$in   = implode( ',', $ids );
		$rows = $wpdb->get_results( "SELECT p.ID, p.post_title FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_carevna_linea_id' WHERE p.post_type = 'product' AND p.post_status <> 'trash' AND m.meta_value IN ({$in}) AND p.post_title LIKE '% sa pozlatom%' LIMIT 30" ); // phpcs:ignore WordPress.DB
		foreach ( $rows as $row ) {
			$new = str_replace( ' sa pozlatom', ' od mesinga', $row->post_title );
			if ( function_exists( 'carevna_linea_name_taken' ) && carevna_linea_name_taken( $new, (int) $row->ID ) ) {
				continue;
			}
			wp_update_post( array( 'ID' => (int) $row->ID, 'post_title' => $new ) );
		}
		if ( count( $rows ) < 30 ) {
			update_option( 'carevna_boje_v', 1 );
		}
		if ( function_exists( 'carevna_sync_unlock' ) ) {
			carevna_sync_unlock( 'carevna_boje_lock' );
		}
	},
	25
);
