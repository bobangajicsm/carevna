<?php
/**
 * Korpa.
 *
 * Količina se menja dugmićima − / + i šalje formu odmah (bez Woo AJAX skripte).
 *
 * @package carevna
 * @version 11.3.0
 */

defined( 'ABSPATH' ) || exit;

$carevna_cart      = WC()->cart;
$carevna_count     = $carevna_cart->get_cart_contents_count();
$carevna_subtotal  = (float) $carevna_cart->get_displayed_subtotal();
$carevna_free_min  = function_exists( 'carevna_free_shipping_min' ) ? carevna_free_shipping_min() : 0.0;
$carevna_remaining = max( 0.0, $carevna_free_min - $carevna_subtotal );
$carevna_shop_url  = wc_get_page_permalink( 'shop' );

carevna_breadcrumb();
?>
<div class="page-bar">
	<div class="container page-bar__inner">
		<h1 class="page-bar__h1">Korpa</h1>
		<span class="page-bar__count"><?php echo esc_html( carevna_count_products( $carevna_count ) ); ?></span>
	</div>
</div>

<div class="container cart-notices">
	<?php do_action( 'woocommerce_before_cart' ); ?>
</div>

<section class="container cart-layout">
	<form class="woocommerce-cart-form cart-main js-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">

		<?php if ( $carevna_free_min > 0 ) : ?>
			<div class="free-ship">
				<?php if ( $carevna_remaining > 0 ) : ?>
					<p>Do besplatne dostave fali ti još <strong><?php echo esc_html( carevna_format_price( $carevna_remaining ) ); ?></strong>.<span class="hide-mobile"> Dodaj još nešto sitno.</span></p>
				<?php else : ?>
					<p><strong>Dostava je besplatna.</strong> Poklon kutijica takođe.</p>
				<?php endif; ?>
				<div class="free-ship__bar" role="progressbar" aria-label="Do besplatne dostave" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo (int) min( 100, round( $carevna_subtotal / $carevna_free_min * 100 ) ); ?>">
					<span style="width: <?php echo (int) min( 100, round( $carevna_subtotal / $carevna_free_min * 100 ) ); ?>%"></span>
				</div>
			</div>
		<?php endif; ?>

		<?php do_action( 'woocommerce_before_cart_table' ); ?>

		<div class="cart-items woocommerce-cart-form__contents">
			<?php do_action( 'woocommerce_before_cart_contents' ); ?>
			<?php
			foreach ( $carevna_cart->get_cart() as $cart_item_key => $cart_item ) :
				$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
				$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );

				if ( ! $_product instanceof WC_Product || ! $_product->exists() || $cart_item['quantity'] <= 0 || ! apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) {
					continue;
				}

				$parent       = carevna_parent_product( $_product );
				$product_name = apply_filters( 'woocommerce_cart_item_name', $parent->get_name(), $cart_item, $cart_item_key );
				$permalink    = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
				$material     = carevna_product_material( $parent );
				$max_qty      = $_product->is_sold_individually() ? 1 : $_product->get_max_purchase_quantity();
				$thumbnail    = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail' ), $cart_item, $cart_item_key );
				?>
				<article class="cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">
					<?php if ( $permalink ) : ?>
						<a class="cart-item__media" href="<?php echo esc_url( $permalink ); ?>" tabindex="-1" aria-hidden="true"><?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
					<?php else : ?>
						<span class="cart-item__media"><?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>

					<div class="cart-item__body">
						<div class="cart-item__top">
							<h2 class="cart-item__name">
								<?php if ( $permalink ) : ?>
									<a href="<?php echo esc_url( $permalink ); ?>"><?php echo wp_kses_post( $product_name ); ?></a>
								<?php else : ?>
									<?php echo wp_kses_post( $product_name ); ?>
								<?php endif; ?>
							</h2>
							<p class="cart-item__total"><?php echo esc_html( carevna_format_price( (float) $cart_item['line_subtotal'] + (float) $cart_item['line_subtotal_tax'] ) ); ?></p>
						</div>
						<p class="cart-item__meta">
							<?php if ( $material ) : ?>
								<span class="cart-item__material"><?php echo esc_html( $material ); ?></span>
							<?php endif; ?>
							<span class="cart-item__variant"><?php echo esc_html( carevna_cart_item_variant( $cart_item ) ); ?></span>
						</p>
						<?php do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key ); ?>
						<?php if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $cart_item['quantity'] ) ) : ?>
							<p class="cart-item__note">Stiže naknadno, javićemo ti rok.</p>
						<?php endif; ?>

						<div class="cart-item__actions">
							<div class="qty-stepper" role="group" aria-label="<?php echo esc_attr( 'Količina: ' . wp_strip_all_tags( $product_name ) ); ?>">
								<button type="button" class="qty-stepper__btn js-qty" data-step="-1" aria-label="Smanji količinu">−</button>
								<input class="qty-stepper__input js-qty-input" type="number" inputmode="numeric" name="cart[<?php echo esc_attr( $cart_item_key ); ?>][qty]" value="<?php echo (int) $cart_item['quantity']; ?>" min="0" <?php echo $max_qty > 0 ? 'max="' . (int) $max_qty . '"' : ''; ?> step="1" aria-label="Količina">
								<button type="button" class="qty-stepper__btn js-qty" data-step="1" aria-label="Povećaj količinu" <?php disabled( $max_qty > 0 && $cart_item['quantity'] >= $max_qty ); ?>>+</button>
							</div>
							<a class="cart-item__remove" href="<?php echo esc_url( wc_get_cart_remove_url( $cart_item_key ) ); ?>" aria-label="<?php echo esc_attr( 'Ukloni iz korpe: ' . wp_strip_all_tags( $product_name ) ); ?>">Ukloni</a>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
			<?php do_action( 'woocommerce_cart_contents' ); ?>
		</div>

		<input type="hidden" name="update_cart" value="1">
		<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
		<noscript><button type="submit" class="btn btn--outline btn--sm">Osveži korpu</button></noscript>
		<?php do_action( 'woocommerce_after_cart_contents' ); ?>
		<?php do_action( 'woocommerce_after_cart_table' ); ?>

		<div class="gift-line">
			<?php echo carevna_icon( 'gift', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p>Svaki komad stiže u poklon kutijici. Poruku za karticu upisuješ na sledećem koraku.</p>
		</div>
	</form>

	<?php do_action( 'woocommerce_before_cart_collaterals' ); ?>

	<aside class="cart-summary" aria-label="Pregled porudžbine">
		<h2 class="cart-summary__title hide-mobile">Pregled porudžbine</h2>
		<div class="sum-row"><span>Međuzbir</span><span><?php echo esc_html( carevna_format_price( $carevna_subtotal ) ); ?></span></div>
		<div class="sum-row">
			<span>Dostava</span>
			<?php if ( $carevna_free_min > 0 && $carevna_remaining <= 0 ) : ?>
				<span>Gratis</span>
			<?php else : ?>
				<span class="sum-row__muted"><span class="hide-mobile">Računa se na sledećem koraku</span><span class="show-mobile">Na sledećem koraku</span></span>
			<?php endif; ?>
		</div>
		<div class="sum-total"><span>Ukupno</span><span class="sum-total__value"><?php echo esc_html( carevna_format_price( $carevna_subtotal ) ); ?></span></div>
		<?php if ( function_exists( 'carevna_cart_is_mixed' ) && carevna_cart_is_mixed() ) : ?>
			<p class="sum-split"><?php echo carevna_icon( 'truck', 18, array( 'stroke' => 'var(--c-accent)' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span>Porudžbina stiže u <strong>2 paketa</strong>, jer su komadi iz dva magacina. Dostavu plaćaš jednom, drugu plaćamo mi. Plaćanje je samo pouzećem.</span></p>
		<?php else : ?>
			<p class="sum-note">Plaćaš pouzećem, kad paket stigne.</p>
		<?php endif; ?>
		<a class="btn btn--dark btn--block cart-summary__cta hide-mobile checkout-button" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">Nastavi na naplatu</a>
		<a class="link-caps cart-summary__continue hide-mobile" href="<?php echo esc_url( $carevna_shop_url ); ?>">Nastavi kupovinu</a>
		<ul class="sum-trust hide-mobile">
			<li><?php echo carevna_icon( 'cash', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Plaćanje pouzećem</li>
			<li><?php echo carevna_icon( 'return', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Povrat 14 dana</li>
			<li><a href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Pitanja? Viber</a></li>
		</ul>
	</aside>
	<a class="link-caps cart-continue-mobile show-mobile" href="<?php echo esc_url( $carevna_shop_url ); ?>">Nastavi kupovinu</a>
</section>

<?php
get_template_part(
	'template-parts/cart/upsell',
	null,
	array(
		'products' => carevna_cart_upsell_products(),
		'script'   => 'za komplet',
		'title'    => 'Dodaj uz porudžbinu',
	)
);
?>

<div class="cart-sticky show-mobile">
	<span class="cart-sticky__sum"><span class="cart-sticky__label">Ukupno</span><span class="cart-sticky__value"><?php echo esc_html( carevna_format_price( $carevna_subtotal ) ); ?></span></span>
	<a class="btn btn--dark cart-sticky__btn" href="<?php echo esc_url( wc_get_checkout_url() ); ?>">Nastavi na naplatu</a>
</div>

<?php do_action( 'woocommerce_after_cart' ); ?>
