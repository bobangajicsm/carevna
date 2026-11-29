<?php
/**
 * Omiljeno: lista se čuva u pregledaču (localStorage), a kartice proizvoda
 * stižu sa servera, da izgledaju isto kao u prodavnici.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'rest_api_init',
	static function () {
		register_rest_route(
			'carevna/v1',
			'/omiljeno',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
				'callback'            => 'carevna_wishlist_rest',
			)
		);
	}
);

/**
 * HTML kartica za tražene proizvode (samo objavljeni i vidljivi).
 *
 * @param WP_REST_Request $request Zahtev.
 */
function carevna_wishlist_rest( WP_REST_Request $request ): WP_REST_Response {
	$ids = array_slice( array_filter( array_map( 'absint', explode( ',', (string) $request->get_param( 'ids' ) ) ) ), 0, 60 );
	if ( ! $ids ) {
		return new WP_REST_Response( array( 'html' => '', 'ids' => array() ) );
	}
	$products = wc_get_products(
		array(
			'include'    => $ids,
			'status'     => 'publish',
			'visibility' => 'catalog',
			'limit'      => count( $ids ),
			'orderby'    => 'post__in',
		)
	);

	ob_start();
	wc_set_loop_prop( 'carevna_heading', 'h2' );
	foreach ( $products as $product ) {
		$GLOBALS['product'] = $product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		wc_get_template_part( 'content', 'product' );
	}
	$html = (string) ob_get_clean();

	return new WP_REST_Response(
		array(
			'html' => $html,
			'ids'  => array_map( static fn( $p ) => (string) $p->get_id(), $products ),
		)
	);
}
