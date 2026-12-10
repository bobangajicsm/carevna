<?php
/**
 * Promo pločica u gridu (treće mesto na prvoj strani), kao na canvasu.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$carevna_gift = get_term_by( 'slug', 'pokloni', 'product_cat' );
$carevna_url  = $carevna_gift ? get_term_link( $carevna_gift ) : get_permalink( wc_get_page_id( 'shop' ) );
$carevna_url  = add_query_arg( 'max_price', 2000, is_wp_error( $carevna_url ) ? home_url( '/' ) : $carevna_url );
?>
<li class="promo-tile">
	<span class="promo-tile__eyebrow">Carevna</span>
	<span class="promo-tile__body">
		<span class="promo-tile__title">Besplatna dostava od 4.000 din</span>
		<span class="promo-tile__text">I poklon kutijica uz svaki komad, bez doplate.</span>
	</span>
	<a class="promo-tile__link" href="<?php echo esc_url( $carevna_url ); ?>">Pokloni do 2.000 din</a>
</li>
