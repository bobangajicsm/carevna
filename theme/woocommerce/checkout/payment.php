<?php
/**
 * Načini plaćanja (kartice). Saglasnost i dugme "Potvrdi porudžbinu" su u form-checkout.php.
 *
 * @package carevna
 * @version 10.9.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_before_payment' );
}
?>
<div id="payment" class="woocommerce-checkout-payment">
	<?php if ( WC()->cart && WC()->cart->needs_payment() ) : ?>
		<ul class="wc_payment_methods payment_methods methods choice-list" aria-label="Način plaćanja">
			<?php
			if ( ! empty( $available_gateways ) ) {
				foreach ( $available_gateways as $gateway ) {
					wc_get_template( 'checkout/payment-method.php', array( 'gateway' => $gateway ) );
				}
			} else {
				echo '<li class="choice-list__empty">Plaćanje trenutno nije dostupno. Piši nam na Viber i dogovorićemo se.</li>';
			}
			?>
		</ul>
		<?php if ( function_exists( 'carevna_cart_is_mixed' ) && carevna_cart_is_mixed() ) : ?>
			<p class="sum-split pay-split">Porudžbina stiže u <strong>2 paketa</strong> iz dva magacina, pa je plaćanje samo pouzećem. Svakom kuriru plaćaš samo njegove stvari, drugu dostavu plaćamo mi.</p>
		<?php endif; ?>
	<?php endif; ?>
	<?php wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce' ); ?>
</div>
<?php
if ( ! wp_doing_ajax() ) {
	do_action( 'woocommerce_review_order_after_payment' );
}
