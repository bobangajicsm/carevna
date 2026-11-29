<?php
/**
 * Kartica proizvoda: packshot, bedž, srce, naziv, materijal, cena. Na hover druga slika.
 * Bez dugmeta "U korpu" jer prstenje i ogrlice traže veličinu / dužinu.
 *
 * @package carevna
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}

$carevna_link     = $product->get_permalink();
$carevna_name     = $product->get_name();
$carevna_badge    = function_exists( 'carevna_product_badge' ) ? carevna_product_badge( $product ) : '';
$carevna_material = function_exists( 'carevna_product_material' ) ? carevna_product_material( $product ) : '';
$carevna_hover    = carevna_card_hover_image_id( $product );
$carevna_heading  = wc_get_loop_prop( 'carevna_heading', 'h2' );
?>
<li <?php wc_product_class( 'product-card', $product ); ?>>
	<div class="product-card__media">
		<a class="product-card__img" href="<?php echo esc_url( $carevna_link ); ?>" tabindex="-1" aria-hidden="true">
			<?php
			echo $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'product-card__main' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( $carevna_hover ) {
				echo wp_get_attachment_image( $carevna_hover, 'woocommerce_thumbnail', false, array( 'class' => 'product-card__hover', 'alt' => '', 'loading' => 'lazy' ) );
			}
			?>
		</a>
		<?php if ( $carevna_badge ) : ?>
			<span class="product-card__badge"><?php echo esc_html( $carevna_badge ); ?></span>
		<?php endif; ?>
		<button type="button" class="wish-btn js-wish" data-product="<?php echo esc_attr( $product->get_id() ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr( 'Dodaj u omiljeno: ' . $carevna_name ); ?>">
			<?php echo carevna_icon( 'heart', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</button>
	</div>
	<div class="product-card__body">
		<<?php echo esc_html( $carevna_heading ); ?> class="product-card__title"><a href="<?php echo esc_url( $carevna_link ); ?>"><?php echo esc_html( $carevna_name ); ?></a></<?php echo esc_html( $carevna_heading ); ?>>
		<?php if ( $carevna_material ) : ?>
			<p class="product-card__material"><?php echo esc_html( $carevna_material ); ?></p>
		<?php endif; ?>
		<p class="product-card__price"><?php echo wp_kses_post( carevna_card_price( $product ) ); ?></p>
	</div>
</li>
