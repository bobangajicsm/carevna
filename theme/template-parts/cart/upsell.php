<?php
/**
 * "Dodaj uz porudžbinu" ispod korpe. Prosti proizvodi se dodaju jednim klikom,
 * a za one sa veličinom/dužinom "+" vodi na proizvod.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$carevna_products = $args['products'] ?? array();
if ( ! $carevna_products ) {
	return;
}
?>
<section class="cart-upsell" aria-labelledby="cart-upsell-title">
	<div class="container">
		<div class="cart-upsell__head">
			<p class="script-label"><?php echo esc_html( $args['script'] ?? '' ); ?></p>
			<h2 class="cart-upsell__title" id="cart-upsell-title"><?php echo esc_html( $args['title'] ?? '' ); ?></h2>
		</div>
		<ul class="upsell-grid">
			<?php
			foreach ( $carevna_products as $carevna_product ) :
				$carevna_name     = $carevna_product->get_name();
				$carevna_link     = $carevna_product->get_permalink();
				$carevna_one_tap  = $carevna_product->is_type( 'simple' ) && $carevna_product->is_purchasable() && $carevna_product->is_in_stock();
				$carevna_material = carevna_product_material( $carevna_product );
				?>
				<li class="upsell-card">
					<a class="upsell-card__media" href="<?php echo esc_url( $carevna_link ); ?>" tabindex="-1" aria-hidden="true">
						<?php echo $carevna_product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					</a>
					<div class="upsell-card__row">
						<div class="upsell-card__body">
							<h3 class="upsell-card__title"><a href="<?php echo esc_url( $carevna_link ); ?>"><?php echo esc_html( $carevna_name ); ?></a></h3>
							<?php if ( $carevna_material ) : ?>
								<p class="upsell-card__material"><?php echo esc_html( $carevna_material ); ?></p>
							<?php endif; ?>
							<p class="upsell-card__price"><?php echo wp_kses_post( carevna_card_price( $carevna_product ) ); ?></p>
						</div>
						<?php if ( $carevna_one_tap ) : ?>
							<form class="upsell-card__form" method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
								<input type="hidden" name="carevna_from_cart" value="1">
								<button type="submit" class="round-btn" name="add-to-cart" value="<?php echo (int) $carevna_product->get_id(); ?>" aria-label="<?php echo esc_attr( 'Dodaj u korpu: ' . $carevna_name ); ?>">+</button>
							</form>
						<?php else : ?>
							<a class="round-btn" href="<?php echo esc_url( $carevna_link ); ?>" aria-label="<?php echo esc_attr( 'Izaberi veličinu: ' . $carevna_name ); ?>">+</a>
						<?php endif; ?>
					</div>
				</li>
			<?php endforeach; ?>
		</ul>
	</div>
</section>
