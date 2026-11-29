<?php
/**
 * Jedan način plaćanja kao kartica.
 *
 * @package carevna
 * @version 3.5.0
 *
 * @var WC_Payment_Gateway $gateway
 */

defined( 'ABSPATH' ) || exit;
?>
<li class="wc_payment_method payment_method_<?php echo esc_attr( $gateway->id ); ?>">
	<label class="choice-card" for="payment_method_<?php echo esc_attr( $gateway->id ); ?>">
		<input id="payment_method_<?php echo esc_attr( $gateway->id ); ?>" type="radio" class="input-radio" name="payment_method" value="<?php echo esc_attr( $gateway->id ); ?>" <?php checked( $gateway->chosen, true ); ?> data-order_button_text="<?php echo esc_attr( $gateway->order_button_text ); ?>">
		<span class="choice-card__text">
			<span class="choice-card__title"><?php echo wp_kses_post( $gateway->get_title() ); ?></span>
			<?php if ( $gateway->get_description() ) : ?>
				<span class="choice-card__sub"><?php echo wp_kses_post( $gateway->get_description() ); ?></span>
			<?php endif; ?>
		</span>
		<?php
		if ( 'cod' === $gateway->id ) {
			echo carevna_icon( 'cash', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput
		}
		?>
	</label>
	<?php if ( $gateway->has_fields() ) : ?>
		<div class="payment_box payment_method_<?php echo esc_attr( $gateway->id ); ?>" <?php echo ! $gateway->chosen ? 'style="display:none;"' : ''; ?>>
			<?php $gateway->payment_fields(); ?>
		</div>
	<?php endif; ?>
</li>
