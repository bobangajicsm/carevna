<?php
/**
 * Naplata: kontakt, adresa, dostava i plaćanje, poklon, potvrda. Desno pregled porudžbine.
 *
 * @package carevna
 * @version 9.4.0
 *
 * @var WC_Checkout $checkout
 */

defined( 'ABSPATH' ) || exit;

if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo '<div class="container co-notice">';
	do_action( 'woocommerce_before_checkout_form', $checkout );
	echo '<p>Za porudžbinu je potrebna prijava.</p></div>';
	return;
}

$carevna_fields = $checkout->get_checkout_fields();
$carevna_used   = array();

/**
 * Jedno polje iz Woo niza (ako postoji).
 */
$carevna_field = static function ( string $key ) use ( $carevna_fields, $checkout, &$carevna_used ): void {
	foreach ( array( 'billing', 'order' ) as $group ) {
		if ( isset( $carevna_fields[ $group ][ $key ] ) ) {
			woocommerce_form_field( $key, $carevna_fields[ $group ][ $key ], $checkout->get_value( $key ) );
			$carevna_used[] = $key;
			return;
		}
	}
};

$carevna_terms   = wc_terms_and_conditions_page_id();
$carevna_privacy = (int) get_option( 'wp_page_for_privacy_policy' );
?>
<div class="container co-notices">
	<?php do_action( 'woocommerce_before_checkout_form', $checkout ); ?>
</div>

<form name="checkout" method="post" class="checkout woocommerce-checkout container co-form" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data" aria-label="Naplata">
	<div class="co-layout">
		<div class="co-main woocommerce-billing-fields">
			<?php get_template_part( 'template-parts/checkout/steps', null, array( 'current' => 2 ) ); ?>

			<div class="co-head">
				<h1 class="co-head__title">Još samo ovo i stiže</h1>
				<p class="co-head__text">Bez registracije. Plaćaš tek kad paket stigne.</p>
			</div>

			<?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

			<fieldset class="co-set">
				<legend class="co-set__legend">1. Kontakt</legend>
				<div class="co-grid co-grid--2">
					<?php
					$carevna_field( 'billing_phone' );
					$carevna_field( 'billing_email' );
					?>
				</div>
			</fieldset>

			<fieldset class="co-set">
				<legend class="co-set__legend">2. Adresa za dostavu</legend>
				<?php
				$carevna_field( 'billing_first_name' );
				$carevna_field( 'billing_address_1' );
				?>
				<div class="co-grid co-grid--city">
					<?php
					$carevna_field( 'billing_city' );
					$carevna_field( 'billing_postcode' );
					?>
				</div>
				<?php
				$carevna_field( 'billing_country' );
				$carevna_field( 'order_comments' );

				// Polja koja doda neki dodatak.
				foreach ( $carevna_fields['billing'] ?? array() as $carevna_key => $carevna_args ) {
					if ( ! in_array( $carevna_key, $carevna_used, true ) ) {
						woocommerce_form_field( $carevna_key, $carevna_args, $checkout->get_value( $carevna_key ) );
					}
				}
				?>
			</fieldset>

			<?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

			<fieldset class="co-set">
				<legend class="co-set__legend">3. Dostava i plaćanje</legend>
				<div class="choice-group">
					<?php
					carevna_checkout_shipping_options();
					woocommerce_checkout_payment();
					?>
				</div>
			</fieldset>

			<fieldset class="co-set co-gift">
				<legend class="co-set__legend">4. Poklon</legend>
				<div class="co-gift__card">
					<label class="co-gift__head" for="carevna_gift">
						<input type="checkbox" id="carevna_gift" name="carevna_gift" value="1" class="js-gift-toggle" aria-controls="co-gift-body" aria-expanded="false">
						<span class="co-gift__text">
							<strong>Šaljem kao poklon</strong>
							<span>Kutijica i čestitka sa tvojom porukom, gratis</span>
						</span>
						<?php
						$carevna_cards = function_exists( 'carevna_cards_image_id' ) ? carevna_cards_image_id() : 0;
						if ( $carevna_cards ) {
							echo wp_get_attachment_image( $carevna_cards, 'thumbnail', false, array( 'class' => 'co-gift__img', 'alt' => 'Carevna čestitke uz poklon', 'loading' => 'lazy' ) );
						} else {
							echo '<span class="co-gift__icon">' . carevna_icon( 'gift', 24, array( 'stroke' => 'var(--c-accent)' ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
						}
						?>
					</label>
					<div class="co-gift__body" id="co-gift-body" hidden>
						<p class="form-row">
							<label for="carevna_gift_message">Poruka na čestitki <span class="label-hint">(do 200 karaktera)</span></label>
							<textarea class="input-text" id="carevna_gift_message" name="carevna_gift_message" rows="3" maxlength="200" placeholder="Srećan rođendan, nosi je svaki dan!"></textarea>
						</p>
						<p class="co-note">Ako šalješ direktno njoj, upiši njenu adresu iznad.</p>
					</div>
				</div>
			</fieldset>

			<div class="co-submit">
				<?php if ( wc_terms_and_conditions_checkbox_enabled() ) : ?>
					<p class="form-row validate-required co-terms">
						<label class="co-check" for="terms">
							<input type="checkbox" class="woocommerce-form__input woocommerce-form__input-checkbox input-checkbox" name="terms" id="terms" <?php checked( ! empty( $_POST['terms'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>>
							<span>Slažem se sa <a href="<?php echo esc_url( get_permalink( $carevna_terms ) ); ?>" target="_blank" rel="noopener">uslovima kupovine</a><?php if ( $carevna_privacy ) : ?> i <a href="<?php echo esc_url( get_permalink( $carevna_privacy ) ); ?>" target="_blank" rel="noopener">politikom privatnosti</a><?php endif; ?>.</span>
						</label>
						<input type="hidden" name="terms-field" value="1">
					</p>
				<?php endif; ?>

				<?php do_action( 'woocommerce_review_order_before_submit' ); ?>
				<?php $carevna_button = apply_filters( 'woocommerce_order_button_text', 'Potvrdi porudžbinu' ); ?>
				<button type="submit" class="btn btn--dark btn--block co-submit__btn" name="woocommerce_checkout_place_order" id="place_order" value="<?php echo esc_attr( $carevna_button ); ?>" data-value="<?php echo esc_attr( $carevna_button ); ?>"><?php echo esc_html( $carevna_button ); ?></button>
				<?php do_action( 'woocommerce_review_order_after_submit' ); ?>
				<p class="co-submit__note">Posle potvrde dobijaš email sa brojem porudžbine, a kurir te zove pre dostave.</p>
			</div>
		</div>

		<aside class="co-summary js-co-summary" aria-label="Tvoja porudžbina">
			<button type="button" class="co-summary__toggle js-summary-toggle" aria-expanded="false" aria-controls="order_review">
				<span class="co-summary__toggle-label">
					<?php echo carevna_icon( 'bag', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<span class="js-summary-label">Prikaži porudžbinu</span>
					<?php echo carevna_icon( 'down', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</span>
				<span class="co-summary__toggle-total"><span class="js-checkout-total"><?php echo esc_html( carevna_checkout_total() ); ?></span></span>
			</button>
			<h2 class="co-summary__title">Tvoja porudžbina</h2>
			<?php do_action( 'woocommerce_checkout_before_order_review' ); ?>
			<div id="order_review" class="woocommerce-checkout-review-order co-summary__body">
				<?php do_action( 'woocommerce_checkout_order_review' ); ?>
			</div>
			<?php do_action( 'woocommerce_checkout_after_order_review' ); ?>
		</aside>
	</div>
</form>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>
