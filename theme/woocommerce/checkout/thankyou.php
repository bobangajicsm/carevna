<?php
/**
 * Hvala: porudžbina je primljena.
 *
 * @package carevna
 * @version 11.2.0
 *
 * @var WC_Order|false $order
 */

defined( 'ABSPATH' ) || exit;

$carevna_shop = wc_get_page_permalink( 'shop' );
?>
<div class="woocommerce-order thanks">
	<?php
	if ( $order ) :
		do_action( 'woocommerce_before_thankyou', $order->get_id() );

		if ( $order->has_status( 'failed' ) ) :
			?>
			<section class="container thanks__failed">
				<h1 class="thanks__title">Porudžbina nije prošla</h1>
				<p class="thanks__lead">Nešto je pošlo naopako pri potvrdi. Probaj ponovo ili nam piši na Viber, pa ćemo je završiti zajedno.</p>
				<div class="thanks__actions">
					<a class="btn btn--dark" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>">Probaj ponovo</a>
					<a class="btn btn--outline" href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Piši na Viber</a>
				</div>
			</section>
			<?php
		else :
			$carevna_is_cod  = 'cod' === $order->get_payment_method();
			$carevna_total   = carevna_format_price( (float) $order->get_total() );
			$carevna_gift    = function_exists( 'carevna_order_gift' ) ? carevna_order_gift( $order ) : array( 'gift' => false, 'message' => '' );
			$carevna_address = $order->get_formatted_shipping_address() ? $order->get_formatted_shipping_address() : $order->get_formatted_billing_address();
			$carevna_ship    = (float) $order->get_shipping_total();
			?>
			<section class="container thanks__layout">
				<div class="thanks__main">
					<?php get_template_part( 'template-parts/checkout/steps', null, array( 'current' => 3 ) ); ?>

					<div class="thanks__head">
						<p class="script-label">hvala ti</p>
						<h1 class="thanks__title">Porudžbina je primljena</h1>
						<p class="thanks__lead">Broj porudžbine: <strong>#<?php echo esc_html( $order->get_order_number() ); ?></strong>.<?php if ( $order->get_billing_email() ) : ?> Potvrdu smo poslali na <strong><?php echo esc_html( $order->get_billing_email() ); ?></strong>.<?php endif; ?></p>
					</div>

					<ol class="thanks-steps">
						<li>
							<span class="thanks-steps__n" aria-hidden="true">1</span>
							<div><p class="thanks-steps__title">Pakujemo</p><p>Proveravamo porudžbinu i pakujemo nakit u poklon kutijicu.</p></div>
						</li>
						<li>
							<span class="thanks-steps__n" aria-hidden="true">2</span>
							<div><p class="thanks-steps__title">Šaljemo</p><p>Paket stiže za <?php echo esc_html( carevna_opt( 'delivery_time' ) ); ?>.</p></div>
						</li>
						<li>
							<span class="thanks-steps__n" aria-hidden="true">3</span>
							<div>
								<p class="thanks-steps__title"><?php echo $carevna_is_cod ? 'Plaćaš kuriru' : 'Preuzimaš paket'; ?></p>
								<p>Kurir te zove pre dostave.<?php if ( $carevna_is_cod ) : ?> Plaćaš kad paket stigne: <strong><?php echo esc_html( $carevna_total ); ?></strong>.<?php endif; ?></p>
							</div>
						</li>
					</ol>

					<div class="thanks__address">
						<h2 class="thanks__h2">Adresa za dostavu</h2>
						<?php if ( $carevna_address ) : ?>
							<p><?php echo wp_kses( $carevna_address, array( 'br' => array() ) ); ?></p>
						<?php endif; ?>
						<?php if ( $order->get_billing_phone() ) : ?>
							<p><?php echo esc_html( $order->get_billing_phone() ); ?></p>
						<?php endif; ?>
						<?php if ( $order->get_customer_note() ) : ?>
							<p><span class="thanks__label">Napomena za kurira:</span> <?php echo esc_html( $order->get_customer_note() ); ?></p>
						<?php endif; ?>
						<?php if ( $carevna_gift['gift'] ) : ?>
							<p><span class="thanks__label">Poklon:</span> <?php echo '' !== $carevna_gift['message'] ? '„' . esc_html( $carevna_gift['message'] ) . '“' : 'da, bez poruke na kartici'; ?></p>
						<?php endif; ?>
						<p class="thanks__fix">Nešto nije tačno? <a href="<?php echo esc_url( carevna_viber_url() ); ?>">Javi nam na Viber</a> pre nego što paket krene.</p>
					</div>

					<div class="thanks__actions">
						<a class="btn btn--dark" href="<?php echo esc_url( $carevna_shop ); ?>">Nastavi kupovinu</a>
						<a class="btn btn--outline" href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Pitanja? Viber</a>
					</div>
				</div>

				<aside class="co-summary thanks__summary" aria-label="Tvoja porudžbina">
					<h2 class="co-summary__title">Tvoja porudžbina</h2>
					<div class="order-review">
						<ul class="order-review__items">
							<?php
							foreach ( $order->get_items() as $carevna_item ) :
								if ( ! $carevna_item instanceof WC_Order_Item_Product ) {
									continue;
								}
								$carevna_product = $carevna_item->get_product();
								$carevna_name    = $carevna_product ? carevna_parent_product( $carevna_product )->get_name() : $carevna_item->get_name();
								$carevna_variant = array();
								if ( $carevna_product && $carevna_product->is_type( 'variation' ) ) {
									$carevna_variant[] = wc_get_formatted_variation( $carevna_product, true, false );
								}
								foreach ( $carevna_item->get_formatted_meta_data() as $carevna_meta ) {
									$carevna_value = trim( wp_strip_all_tags( $carevna_meta->display_value ) );
									if ( ! in_array( $carevna_value, $carevna_variant, true ) ) {
										$carevna_variant[] = $carevna_value;
									}
								}
								$carevna_variant = array_filter( $carevna_variant );
								?>
								<li class="order-item">
									<span class="order-item__thumb">
										<?php echo $carevna_product ? $carevna_product->get_image( 'woocommerce_gallery_thumbnail' ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
										<span class="order-item__qty"><?php echo (int) $carevna_item->get_quantity(); ?></span>
									</span>
									<span class="order-item__text">
										<span class="order-item__name"><?php echo esc_html( $carevna_name ); ?></span>
										<span class="order-item__variant"><?php echo esc_html( $carevna_variant ? implode( ' · ', $carevna_variant ) : 'Jedna veličina' ); ?></span>
									</span>
									<span class="order-item__price"><?php echo esc_html( carevna_format_price( (float) $carevna_item->get_subtotal() + (float) $carevna_item->get_subtotal_tax() ) ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
						<div class="order-review__rows">
							<div class="sum-row"><span>Međuzbir</span><span><?php echo esc_html( carevna_format_price( (float) $order->get_subtotal() ) ); ?></span></div>
							<div class="sum-row"><span>Dostava</span><span><?php echo esc_html( $carevna_ship > 0 ? carevna_format_price( $carevna_ship ) : 'Gratis' ); ?></span></div>
							<?php foreach ( $order->get_fees() as $carevna_fee ) : ?>
								<div class="sum-row"><span><?php echo esc_html( $carevna_fee->get_name() ); ?></span><span><?php echo esc_html( carevna_format_price( (float) $carevna_fee->get_total() ) ); ?></span></div>
							<?php endforeach; ?>
							<div class="sum-row"><span>Poklon kutijica i kartica</span><span>Gratis</span></div>
						</div>
						<div class="sum-total">
							<span><?php echo $carevna_is_cod ? 'Plaćaš kuriru' : 'Ukupno'; ?></span>
							<span class="sum-total__value"><?php echo esc_html( $carevna_total ); ?></span>
						</div>
					</div>
				</aside>
			</section>
			<?php
		endif;

		do_action( 'woocommerce_thankyou', $order->get_id() );
	else :
		?>
		<section class="container thanks__failed">
			<p class="script-label">hvala ti</p>
			<h1 class="thanks__title">Porudžbina je primljena</h1>
			<p class="thanks__lead">Kurir te zove pre dostave. Ako imaš pitanje, piši nam na Viber.</p>
			<div class="thanks__actions">
				<a class="btn btn--dark" href="<?php echo esc_url( $carevna_shop ); ?>">Nastavi kupovinu</a>
			</div>
		</section>
	<?php endif; ?>
</div>
