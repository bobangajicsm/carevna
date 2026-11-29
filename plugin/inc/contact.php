<?php
/**
 * Kontakt forma: poruke se čuvaju u adminu (Poruke) i šalju mejlom prodavnici.
 * Čuvanje u bazi je tu da nijedna poruka ne propadne ako mejl ne stigne.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_MESSAGE_TYPE = 'carevna_poruka';

add_action(
	'init',
	static function () {
		register_post_type(
			CAREVNA_MESSAGE_TYPE,
			array(
				'labels'              => array(
					'name'               => 'Poruke',
					'singular_name'      => 'Poruka',
					'menu_name'          => 'Poruke',
					'all_items'          => 'Sve poruke',
					'edit_item'          => 'Poruka',
					'search_items'       => 'Pretraži poruke',
					'not_found'          => 'Još nema poruka.',
					'not_found_in_trash' => 'Nema poruka u otpadu.',
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_rest'        => false,
				'menu_position'       => 56,
				'menu_icon'           => 'dashicons-email-alt',
				'supports'            => array( 'title', 'editor' ),
				'capability_type'     => 'post',
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'        => true,
				'exclude_from_search' => true,
			)
		);
	}
);

/**
 * Adresa na koju idu poruke: email iz Prilagodi → Carevna, inače email administratora.
 */
function carevna_contact_recipient(): string {
	$email = sanitize_email( (string) get_theme_mod( 'carevna_email', '' ) );
	return is_email( $email ) ? $email : (string) get_option( 'admin_email' );
}

/**
 * Obrada forme (bez nonce-a: strana može biti keširana, a od botova štite skriveno polje i vreme).
 */
function carevna_contact_handle(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Missing
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/kontakt/' );
	$back = remove_query_arg( 'poslato', $back );
	$go   = static function ( string $state ) use ( $back ) {
		wp_safe_redirect( add_query_arg( 'poslato', $state, $back ) . '#kontakt-forma' );
		exit;
	};

	// Zamke za botove: polje koje čovek ne vidi i slanje brže od 3 sekunde.
	$started = isset( $_POST['t'] ) ? (int) $_POST['t'] : 0;
	if ( ! empty( $_POST['website'] ) || ( $started && time() - $started < 3 ) ) {
		$go( 'ok' );
	}

	$name    = isset( $_POST['ime'] ) ? sanitize_text_field( wp_unslash( $_POST['ime'] ) ) : '';
	$reach   = isset( $_POST['kontakt'] ) ? sanitize_text_field( wp_unslash( $_POST['kontakt'] ) ) : '';
	$order   = isset( $_POST['porudzbina'] ) ? sanitize_text_field( wp_unslash( $_POST['porudzbina'] ) ) : '';
	$message = isset( $_POST['poruka'] ) ? sanitize_textarea_field( wp_unslash( $_POST['poruka'] ) ) : '';
	// phpcs:enable

	if ( '' === $name || '' === $reach || '' === trim( $message ) ) {
		$go( 'prazno' );
	}
	$is_email = (bool) is_email( $reach );
	$is_phone = (bool) preg_match( '/^[\d\s\+\-\/\(\)\.]{6,}$/', $reach );
	if ( ! $is_email && ! $is_phone ) {
		$go( 'kontakt' );
	}

	// Ista osoba ne može da šalje češće od jednom u 30 sekundi.
	$key = 'carevna_msg_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( get_transient( $key ) ) {
		$go( 'brzo' );
	}
	set_transient( $key, 1, 30 );

	$name    = mb_substr( $name, 0, 80 );
	$message = mb_substr( $message, 0, 3000 );
	$post_id = wp_insert_post(
		array(
			'post_type'    => CAREVNA_MESSAGE_TYPE,
			'post_status'  => 'publish',
			'post_title'   => $name . ' · ' . $reach,
			'post_content' => $message,
			'meta_input'   => array(
				'_carevna_contact' => $reach,
				'_carevna_order'   => mb_substr( $order, 0, 40 ),
			),
		)
	);
	if ( ! $post_id || is_wp_error( $post_id ) ) {
		$go( 'greska' );
	}

	$body  = "Ime: {$name}\nKontakt: {$reach}\n";
	$body .= '' !== $order ? "Porudžbina: {$order}\n" : '';
	$body .= "\n{$message}\n\n— Poslato sa stranice Kontakt (carevna.rs). Sve poruke su i u adminu: Poruke.";
	$headers = $is_email ? array( 'Reply-To: ' . $name . ' <' . $reach . '>' ) : array();
	wp_mail( carevna_contact_recipient(), 'Nova poruka sa sajta: ' . $name, $body, $headers );

	$go( 'ok' );
}
add_action( 'admin_post_nopriv_carevna_contact', 'carevna_contact_handle' );
add_action( 'admin_post_carevna_contact', 'carevna_contact_handle' );

/**
 * Poruka posle slanja (za šablon): [tip, tekst] ili prazno.
 */
function carevna_contact_notice(): array {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$state    = isset( $_GET['poslato'] ) ? sanitize_key( wp_unslash( $_GET['poslato'] ) ) : '';
	$messages = array(
		'ok'      => array( 'ok', 'Hvala, poruka je stigla. Odgovaramo na email ili telefon koji si ostavila.' ),
		'prazno'  => array( 'error', 'Popuni ime, kontakt i poruku, pa pošalji ponovo.' ),
		'kontakt' => array( 'error', 'Upiši ispravan email ili broj telefona, da znamo gde da ti odgovorimo.' ),
		'brzo'    => array( 'error', 'Prethodna poruka je upravo stigla. Sačekaj pola minuta pa pošalji ponovo.' ),
		'greska'  => array( 'error', 'Poruka nije poslata. Probaj ponovo ili nam piši na Viber.' ),
	);
	return $messages[ $state ] ?? array();
}

/* ===================== Admin: lista poruka ===================== */

add_filter(
	'manage_' . CAREVNA_MESSAGE_TYPE . '_posts_columns',
	static function () {
		return array(
			'cb'               => '<input type="checkbox">',
			'title'            => 'Od',
			'carevna_message'  => 'Poruka',
			'carevna_order'    => 'Porudžbina',
			'date'             => 'Stiglo',
		);
	}
);

add_action(
	'manage_' . CAREVNA_MESSAGE_TYPE . '_posts_custom_column',
	static function ( $column, $post_id ) {
		if ( 'carevna_message' === $column ) {
			echo esc_html( wp_trim_words( (string) get_post_field( 'post_content', $post_id ), 24 ) );
		} elseif ( 'carevna_order' === $column ) {
			echo esc_html( (string) get_post_meta( $post_id, '_carevna_order', true ) );
		}
	},
	10,
	2
);

// Broj novih poruka (poslednjih 7 dana) pored stavke u meniju.
add_action(
	'admin_menu',
	static function () {
		global $menu;
		$recent = get_posts(
			array(
				'post_type'      => CAREVNA_MESSAGE_TYPE,
				'post_status'    => 'publish',
				'date_query'     => array( array( 'after' => '7 days ago' ) ),
				'fields'         => 'ids',
				'posts_per_page' => 50,
			)
		);
		if ( ! $recent ) {
			return;
		}
		foreach ( $menu as $i => $item ) {
			if ( 'edit.php?post_type=' . CAREVNA_MESSAGE_TYPE === ( $item[2] ?? '' ) ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod">' . count( $recent ) . '</span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	},
	99
);
