<?php
/**
 * Blog: istaknuta objava, teme, vreme čitanja, upit za spisak objava.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

/**
 * Istaknuta objava (zakačena "Istakni na vrhu"), a ako je nema, najnovija.
 */
function carevna_blog_featured_id(): int {
	static $id = null;
	if ( null !== $id ) {
		return $id;
	}
	$sticky = array_map( 'intval', (array) get_option( 'sticky_posts', array() ) );
	$args   = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => 1,
		'ignore_sticky_posts' => true,
		'fields'              => 'ids',
		'no_found_rows'       => true,
	);
	if ( $sticky ) {
		$args['post__in'] = $sticky;
	}
	$found = get_posts( $args );
	if ( ! $found && $sticky ) {
		unset( $args['post__in'] );
		$found = get_posts( $args );
	}
	$id = $found ? (int) $found[0] : 0;
	return $id;
}

// Spisak: 6 objava po strani, istaknuta se ne ponavlja ispod.
add_action(
	'pre_get_posts',
	static function ( WP_Query $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( $query->is_home() || $query->is_category() || $query->is_tag() ) {
			$query->set( 'posts_per_page', 6 );
			$query->set( 'ignore_sticky_posts', true );
		}
		if ( $query->is_home() ) {
			$featured = carevna_blog_featured_id();
			if ( $featured ) {
				$query->set( 'post__not_in', array( $featured ) );
			}
		}
	}
);

/**
 * Glavna tema objave (bez podrazumevane "Ostalo").
 *
 * @param int $post_id Objava.
 */
function carevna_post_topic( int $post_id ): ?WP_Term {
	$default = (int) get_option( 'default_category' );
	foreach ( get_the_category( $post_id ) as $term ) {
		if ( (int) $term->term_id !== $default ) {
			return $term;
		}
	}
	return null;
}

/**
 * Vreme čitanja u minutima (oko 200 reči u minuti).
 *
 * @param int $post_id Objava.
 */
function carevna_reading_time( int $post_id ): int {
	$text  = trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );
	$words = '' === $text ? 0 : count( (array) preg_split( '/\s+/u', $text ) );
	return max( 1, (int) ceil( $words / 200 ) );
}

/**
 * Teme za čipove iznad objava (samo one koje imaju objave).
 *
 * @return WP_Term[]
 */
function carevna_blog_topics_list(): array {
	$terms = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => true,
			'exclude'    => array( (int) get_option( 'default_category' ) ),
			'meta_key'   => 'order', // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'    => 'meta_value_num',
			'order'      => 'ASC',
		)
	);
	if ( is_wp_error( $terms ) || ! $terms ) {
		// Teme bez rednog broja (dodate ručno).
		$terms = get_terms(
			array(
				'taxonomy'   => 'category',
				'hide_empty' => true,
				'exclude'    => array( (int) get_option( 'default_category' ) ),
			)
		);
	}
	return is_wp_error( $terms ) ? array() : $terms;
}

/**
 * URL stranice bloga.
 */
function carevna_blog_url(): string {
	$page = (int) get_option( 'page_for_posts' );
	return $page ? (string) get_permalink( $page ) : home_url( '/' );
}

/**
 * Datum objave: "29. novembar 2026."
 *
 * @param int $post_id Objava.
 */
function carevna_post_date( int $post_id ): string {
	return (string) get_the_date( 'j. F Y.', $post_id );
}

/**
 * Objave za "Još sa bloga": ista tema, pa najnovije.
 *
 * @param int $post_id Trenutna objava.
 * @param int $limit   Broj.
 * @return int[]
 */
function carevna_related_posts( int $post_id, int $limit = 3 ): array {
	$topic = carevna_post_topic( $post_id );
	$ids   = array();
	if ( $topic ) {
		$ids = get_posts(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => $limit,
				'post__not_in'        => array( $post_id ),
				'category__in'        => array( $topic->term_id ),
				'ignore_sticky_posts' => true,
				'fields'              => 'ids',
				'no_found_rows'       => true,
			)
		);
	}
	if ( count( $ids ) < $limit ) {
		$more = get_posts(
			array(
				'post_type'           => 'post',
				'posts_per_page'      => $limit - count( $ids ),
				'post__not_in'        => array_merge( array( $post_id ), $ids ),
				'ignore_sticky_posts' => true,
				'fields'              => 'ids',
				'no_found_rows'       => true,
			)
		);
		$ids = array_merge( $ids, $more );
	}
	return array_map( 'intval', $ids );
}
