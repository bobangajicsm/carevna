<?php
/**
 * Lepljiva traka za korpu na telefonu (pojavljuje se kad glavno dugme ode van ekrana).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
if ( ! $product->is_in_stock() ) {
	return;
}
$variation = carevna_variation_attribute( $product );
$label     = '';
if ( $variation ) {
	foreach ( $variation['terms'] as $term ) {
		if ( $term->slug === $variation['default'] ) {
			$label = $term->name;
		}
	}
}
$map   = $variation ? carevna_variation_map( $product, $variation['taxonomy'] ) : array();
$price = $variation && isset( $map[ $variation['default'] ] ) ? $map[ $variation['default'] ]['price'] : wp_strip_all_tags( carevna_card_price( $product ) );
?>
<div class="sticky-cart js-sticky-cart" aria-hidden="true">
	<span class="sticky-cart__img"><?php echo $product->get_image( 'thumbnail', array( 'alt' => '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
	<span class="sticky-cart__text">
		<span class="sticky-cart__name"><?php echo esc_html( $product->get_name() ); ?><?php echo $label ? ' · <span class="js-variant-label">' . esc_html( $label ) . '</span>' : ''; ?></span>
		<span class="sticky-cart__price js-price"><?php echo esc_html( $price ); ?></span>
	</span>
	<button type="button" class="btn btn--dark sticky-cart__btn js-sticky-add" tabindex="-1">U korpu</button>
	<a class="btn btn--outline sticky-cart__btn js-added" href="<?php echo esc_url( wc_get_cart_url() ); ?>" tabindex="-1" hidden>Korpa</a>
</div>
