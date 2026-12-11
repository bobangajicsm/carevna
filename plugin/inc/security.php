<?php
/**
 * Zaštita: ne odajemo korisnička imena, gasimo XML-RPC i šaljemo sigurnosna zaglavlja.
 *
 * - /wp-json/wp/v2/users i ?author=1 ne otkrivaju ime admin naloga onome ko nije prijavljen.
 * - XML-RPC (stari način prijave, najčešća meta za pogađanje lozinke) je isključen.
 * - Zaglavlja: HSTS, zabrana ugrađivanja u tuđi okvir, nosniff, referrer i dozvole.
 *
 * @package carevna-core
 */

defined( 'ABSPATH' ) || exit;

// REST: lista korisnika samo za prijavljene (Woo i admin rade kao i do sada).
add_filter(
	'rest_endpoints',
	static function ( $endpoints ) {
		if ( is_user_logged_in() ) {
			return $endpoints;
		}
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	}
);

// ?author=1 i /author/ime/ otkrivaju korisničko ime: za neprijavljene vode na blog.
add_action(
	'template_redirect',
	static function () {
		if ( is_user_logged_in() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( is_author() || isset( $_GET['author'] ) ) {
			$blog = (int) get_option( 'page_for_posts' );
			wp_safe_redirect( $blog ? get_permalink( $blog ) : home_url( '/' ), 301 );
			exit;
		}
	},
	1
);

// oEmbed ne pokazuje autora (ime naloga).
add_filter(
	'oembed_response_data',
	static function ( $data ) {
		unset( $data['author_name'], $data['author_url'] );
		return $data;
	}
);

// XML-RPC isključen: xmlrpc.php vraća 403, bez metoda, bez oznake u zaglavlju i <head>-u.
if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
	status_header( 403 );
	exit;
}
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter(
	'wp_headers',
	static function ( $headers ) {
		unset( $headers['X-Pingback'] );
		return $headers;
	}
);
remove_action( 'wp_head', 'rsd_link' );

/**
 * Sigurnosna zaglavlja (za sajt i admin).
 */
function carevna_security_headers() {
	if ( headers_sent() ) {
		return;
	}
	header( 'Strict-Transport-Security: max-age=31536000' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
}
add_action( 'send_headers', 'carevna_security_headers' );
add_action( 'admin_init', 'carevna_security_headers' );
add_action( 'login_init', 'carevna_security_headers' );
