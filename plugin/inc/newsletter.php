<?php
/**
 * Prijava na newsletter. Dok ne izaberemo servis za mejlove (Brevo, MailerLite...),
 * adrese se čuvaju ovde i mogu da se izvezu iz Alati → Carevna.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

const CAREVNA_NEWSLETTER_OPTION = 'carevna_newsletter_subscribers';

/**
 * Obrada forme.
 */
function carevna_newsletter_handle() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	$back = remove_query_arg( 'prijava', $back );

	// Zamka za botove: polje koje čovek ne vidi.
	if ( ! empty( $_POST['website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		wp_safe_redirect( add_query_arg( 'prijava', 'ok', $back ) . '#newsletter' );
		exit;
	}
	if ( ! isset( $_POST['_carevna_nl'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_carevna_nl'] ) ), 'carevna_newsletter' ) ) {
		wp_safe_redirect( add_query_arg( 'prijava', 'greska', $back ) . '#newsletter' );
		exit;
	}
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	if ( ! is_email( $email ) ) {
		wp_safe_redirect( add_query_arg( 'prijava', 'email', $back ) . '#newsletter' );
		exit;
	}
	$list = get_option( CAREVNA_NEWSLETTER_OPTION, array() );
	if ( ! isset( $list[ $email ] ) ) {
		$list[ $email ] = gmdate( 'Y-m-d H:i' );
		update_option( CAREVNA_NEWSLETTER_OPTION, $list, false );
	}
	wp_safe_redirect( add_query_arg( 'prijava', 'ok', $back ) . '#newsletter' );
	exit;
}
add_action( 'admin_post_nopriv_carevna_newsletter', 'carevna_newsletter_handle' );
add_action( 'admin_post_carevna_newsletter', 'carevna_newsletter_handle' );

/**
 * Poruka posle prijave (za šablon).
 */
function carevna_newsletter_message(): string {
	// phpcs:ignore WordPress.Security.NonceVerification
	$state = isset( $_GET['prijava'] ) ? sanitize_key( wp_unslash( $_GET['prijava'] ) ) : '';
	$messages = array(
		'ok'     => 'Hvala! Prijavljena si. Javljamo se samo kad imamo nešto lepo.',
		'email'  => 'Proveri email adresu, nešto nije u redu.',
		'greska' => 'Nije uspelo. Osveži stranu i probaj ponovo.',
	);
	return $messages[ $state ] ?? '';
}

// Lista u Alati → Carevna.
add_action(
	'carevna_tools_after',
	static function () {
		$list = get_option( CAREVNA_NEWSLETTER_OPTION, array() );
		echo '<h2>Newsletter</h2><p>Prijavljenih: <strong>' . count( $list ) . '</strong></p>';
		if ( $list ) {
			echo '<textarea readonly rows="8" cols="60">' . esc_textarea( implode( "\n", array_keys( $list ) ) ) . '</textarea>';
		}
	}
);
