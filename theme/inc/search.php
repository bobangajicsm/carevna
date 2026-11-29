<?php
/**
 * Pretraga: uvek po proizvodima i sa "dj" = "đ" (ljudi kucaju "mindjuse").
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

// Pretraga bez tipa (npr. /?s=prsten) ide na pretragu proizvoda.
add_action(
	'template_redirect',
	static function () {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( is_search() && ! is_admin() && empty( $_GET['post_type'] ) ) {
			wp_safe_redirect( add_query_arg( array( 's' => rawurlencode( get_search_query( false ) ), 'post_type' => 'product' ), home_url( '/' ) ), 302 );
			exit;
		}
	}
);

/*
 * Svaka reč mora da se nađe u naslovu, kratkom ili dugom opisu proizvoda,
 * a reč sa "dj" se traži i kao "đ" (i obrnuto).
 */
add_filter(
	'posts_search',
	static function ( $search, WP_Query $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_search() || 'product' !== $query->get( 'post_type' ) ) {
			return $search;
		}
		$terms = (array) $query->get( 'search_terms' );
		if ( ! $terms ) {
			return $search;
		}
		global $wpdb;
		$and = array();
		foreach ( $terms as $term ) {
			$variants = array_unique(
				array(
					$term,
					str_ireplace( 'dj', 'đ', $term ),
					str_replace( array( 'đ', 'Đ' ), 'dj', $term ),
				)
			);
			$or = array();
			foreach ( $variants as $variant ) {
				$like = '%' . $wpdb->esc_like( $variant ) . '%';
				$or[] = $wpdb->prepare( "({$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s OR {$wpdb->posts}.post_content LIKE %s)", $like, $like, $like );
			}
			$and[] = '(' . implode( ' OR ', $or ) . ')';
		}
		$sql = ' AND (' . implode( ' AND ', $and ) . ')';
		if ( ! is_user_logged_in() ) {
			$sql .= " AND ({$wpdb->posts}.post_password = '')";
		}
		return $sql;
	},
	10,
	2
);

/**
 * Upit pretrage (za naslove).
 */
function carevna_search_term(): string {
	return trim( get_search_query( false ) );
}
