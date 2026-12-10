<?php
/**
 * Pregled porudžbine na naplati (osvežava se preko Woo AJAX-a).
 *
 * @package carevna
 * @version 11.2.2
 */

defined( 'ABSPATH' ) || exit;

$carevna_cart = WC()->cart;
$carevna_cod  = in_array( (string) WC()->session->get( 'chosen_payment_method' ), array( '', 'cod' ), true );
?>
<div class="woocommerce-checkout-review-order-table order-review">
	<?php do_action( 'woocommerce_review_order_before_cart_contents' ); ?>
	<ul class="order-review__items">
		<?php
		foreach ( $carevna_cart->get_cart() as $cart_item_key => $cart_item ) :
			$_product = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
			if ( ! $_product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_checkout_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
				continue;
			}
			?>
			<li class="order-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
				<span class="order-item__thumb">
					<?php echo $_product->get_image( 'woocommerce_gallery_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="order-item__qty" aria-label="<?php echo esc_attr( 'Količina: ' . $cart_item['quantity'] ); ?>"><?php echo (int) $cart_item['quantity']; ?></span>
				</span>
				<span class="order-item__text">
					<span class="order-item__name"><?php echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', carevna_parent_product( $_product )->get_name(), $cart_item, $cart_item_key ) ); ?></span>
					<span class="order-item__variant"><?php echo esc_html( carevna_cart_item_variant( $cart_item, false ) ); ?></span>
				</span>
				<span class="order-item__price"><?php echo esc_html( carevna_format_price( (float) $cart_item['line_subtotal'] + (float) $cart_item['line_subtotal_tax'] ) ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php do_action( 'woocommerce_review_order_after_cart_contents' ); ?>

	<div class="order-review__rows">
		<div class="sum-row"><span>Međuzbir</span><span><?php echo esc_html( carevna_format_price( (float) $carevna_cart->get_displayed_subtotal() ) ); ?></span></div>
		<?php if ( $carevna_cart->needs_shipping() ) : ?>
			<div class="sum-row"><span>Dostava</span><span><?php echo esc_html( carevna_checkout_shipping_label() ); ?></span></div>
		<?php endif; ?>
		<?php foreach ( $carevna_cart->get_fees() as $carevna_fee ) : ?>
			<div class="sum-row"><span><?php echo esc_html( $carevna_fee->name ); ?></span><span><?php echo esc_html( carevna_format_price( (float) $carevna_fee->total ) ); ?></span></div>
		<?php endforeach; ?>
		<div class="sum-row"><span>Poklon kutijica i kartica</span><span>Gratis</span></div>
	</div>

	<?php do_action( 'woocommerce_review_order_before_order_total' ); ?>
	<div class="sum-total">
		<span><?php echo $carevna_cod ? 'Plaćaš kuriru' : 'Ukupno'; ?></span>
		<span class="sum-total__value"><?php echo esc_html( carevna_checkout_total() ); ?></span>
	</div>
	<?php do_action( 'woocommerce_review_order_after_order_total' ); ?>

	<ul class="sum-trust">
		<li><?php echo carevna_icon( 'return', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Povrat 14 dana</li>
		<li><?php echo carevna_icon( 'gift', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Poklon kutijica gratis</li>
	</ul>
</div>
