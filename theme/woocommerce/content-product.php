<?php
/**
 * Kartica proizvoda (Ana Luisa): fotka 4:5, na hover video ako ga proizvod ima, inače druga fotka,
 * i traka "Dodaj u korpu". Na telefonu se prevlače prve dve fotke (pa video, ako postoji), sa trakicama
 * kao na jb-jewellery.rs, a + dodaje u korpu.
 * Proizvodi sa izborom (dužina, veličina) umesto dodavanja vode na stranu proizvoda.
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
$carevna_video    = carevna_card_video_url( $product );
$carevna_heading  = wc_get_loop_prop( 'carevna_heading', 'h2' );
$carevna_quick    = $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock();
$carevna_alt      = $carevna_video || $carevna_hover;
?>
<li <?php wc_product_class( 'product-card', $product ); ?>>
	<div class="product-card__media<?php echo $carevna_video ? ' has-video' : ''; ?>">
		<div class="product-card__slides">
			<a class="product-card__slide product-card__slide--main" href="<?php echo esc_url( $carevna_link ); ?>" tabindex="-1" aria-hidden="true">
				<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'product-card__main' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</a>
			<?php if ( $carevna_hover ) : ?>
				<a class="product-card__slide product-card__slide--alt<?php echo $carevna_video ? ' product-card__slide--img2' : ''; ?>" href="<?php echo esc_url( $carevna_link ); ?>" tabindex="-1" aria-hidden="true">
					<?php echo wp_get_attachment_image( $carevna_hover, 'woocommerce_thumbnail', false, array( 'class' => 'product-card__hover', 'alt' => '', 'loading' => 'lazy' ) ); ?>
				</a>
			<?php endif; ?>
			<?php if ( $carevna_video ) : ?>
				<a class="product-card__slide product-card__slide--alt product-card__slide--video" href="<?php echo esc_url( $carevna_link ); ?>" tabindex="-1" aria-hidden="true">
					<video class="product-card__video" src="<?php echo esc_url( $carevna_video ); ?>" muted loop playsinline preload="none"<?php echo $carevna_hover ? ' poster="' . esc_url( (string) wp_get_attachment_image_url( $carevna_hover, 'woocommerce_thumbnail' ) ) . '"' : ''; ?>></video>
				</a>
			<?php endif; ?>
		</div>
		<?php
		// Akcija: procenat popusta gore levo (kod varijanti najveći), pa bedž (Najprodavanije) ispod njega.
		$carevna_off = $product->is_on_sale() && function_exists( 'carevna_sale_percent' ) ? carevna_sale_percent( $product ) : 0;
		?>
		<?php if ( $carevna_off || $carevna_badge || $product->is_on_sale() ) : ?>
			<span class="product-card__badges">
				<?php if ( $product->is_on_sale() ) : ?>
					<span class="product-card__badge product-card__badge--sale"><?php echo esc_html( $carevna_off ? '−' . $carevna_off . '%' : 'Akcija' ); ?></span>
				<?php endif; ?>
				<?php if ( $carevna_badge ) : ?>
					<span class="product-card__badge"><?php echo esc_html( $carevna_badge ); ?></span>
				<?php endif; ?>
			</span>
		<?php endif; ?>
		<?php if ( $carevna_video ) : ?>
			<span class="product-card__tag" aria-hidden="true"><svg width="9" height="9" viewBox="0 0 24 24"><path d="M6 4l15 8-15 8z" fill="currentColor"/></svg>Video</span>
		<?php endif; ?>
		<?php if ( $carevna_alt ) : ?>
			<span class="product-card__dots" aria-hidden="true"><i class="is-on"></i><i></i><?php echo ( $carevna_video && $carevna_hover ) ? '<i></i>' : ''; ?></span>
		<?php endif; ?>
		<button type="button" class="wish-btn js-wish" data-product="<?php echo esc_attr( $product->get_id() ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr( 'Dodaj u omiljeno: ' . $carevna_name ); ?>">
			<?php echo carevna_icon( 'crown', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		</button>
		<?php if ( $carevna_quick ) : ?>
			<button type="button" class="product-card__add js-card-add" data-product="<?php echo esc_attr( $product->get_id() ); ?>" data-name="<?php echo esc_attr( $carevna_name ); ?>" data-price="<?php echo esc_attr( wc_get_price_to_display( $product ) ); ?>">Dodaj u korpu</button>
			<button type="button" class="product-card__plus js-card-add" data-product="<?php echo esc_attr( $product->get_id() ); ?>" data-name="<?php echo esc_attr( $carevna_name ); ?>" data-price="<?php echo esc_attr( wc_get_price_to_display( $product ) ); ?>" aria-label="<?php echo esc_attr( 'Dodaj u korpu: ' . $carevna_name ); ?>"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button>
		<?php elseif ( $product->is_in_stock() ) : ?>
			<a class="product-card__add" href="<?php echo esc_url( $carevna_link ); ?>" tabindex="-1">Izaberi</a>
		<?php endif; ?>
	</div>
	<div class="product-card__body">
		<<?php echo esc_html( $carevna_heading ); ?> class="product-card__title"><a href="<?php echo esc_url( $carevna_link ); ?>"><?php echo esc_html( $carevna_name ); ?></a></<?php echo esc_html( $carevna_heading ); ?>>
		<?php if ( $carevna_material ) : ?>
			<p class="product-card__material"><?php echo esc_html( $carevna_material ); ?></p>
		<?php endif; ?>
		<p class="product-card__price"><?php echo wp_kses_post( carevna_card_price( $product ) ); ?></p>
	</div>
</li>
