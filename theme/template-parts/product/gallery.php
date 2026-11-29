<?php
/**
 * Galerija: 2 kolone na desktopu, slajder na telefonu. Poslednja pločica: poklon kutijica.
 * Natpis na slici (npr. "Na modelu · 45 cm") je "Legenda" fotke u medijima.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
$ids     = array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) );
$total   = count( $ids ) + 1;
?>
<div class="pdp-gallery">
	<div class="pdp-gallery__track js-gallery" aria-label="Fotografije proizvoda" tabindex="0">
		<?php
		foreach ( array_values( $ids ) as $i => $id ) :
			$caption = wp_get_attachment_caption( $id );
			$full    = wp_get_attachment_image_url( $id, 'full' );
			?>
			<figure class="pdp-gallery__item">
				<a href="<?php echo esc_url( $full ); ?>" class="pdp-gallery__link" target="_blank" rel="noopener">
					<?php
					echo wp_get_attachment_image(
						$id,
						'woocommerce_single',
						false,
						array(
							'loading'       => 0 === $i ? 'eager' : 'lazy',
							'fetchpriority' => 0 === $i ? 'high' : 'auto',
							'sizes'         => '(max-width: 959px) 100vw, 33vw',
						)
					);
					?>
				</a>
				<?php if ( $caption ) : ?>
					<figcaption class="pdp-gallery__label"><?php echo esc_html( $caption ); ?></figcaption>
				<?php endif; ?>
			</figure>
		<?php endforeach; ?>
		<?php if ( ! $ids ) : ?>
			<figure class="pdp-gallery__item"><?php echo wc_placeholder_img( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figure>
		<?php endif; ?>
		<div class="pdp-gallery__item pdp-gift">
			<svg width="84" height="70" viewBox="0 0 120 100" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="30" y="44" width="60" height="44" rx="2"/><path d="M26 44h68M60 44v44"/><path d="M60 44c-6-12-20-14-20-6 0 6 20 6 20 6zM60 44c6-12 20-14 20-6 0 6-20 6-20 6z"/></svg>
			<p class="pdp-gift__title">Stiže u poklon kutijici</p>
			<p class="pdp-gift__text">Kutijica, mašnica i kartica sa tvojom porukom. Bez doplate.</p>
		</div>
	</div>
	<span class="pdp-gallery__count show-mobile" aria-hidden="true"><span class="js-gallery-index">1</span> / <?php echo (int) $total; ?></span>
	<div class="pdp-gallery__dots show-mobile" aria-hidden="true">
		<?php for ( $i = 0; $i < $total; $i++ ) : ?>
			<span class="<?php echo 0 === $i ? 'is-active' : ''; ?>"></span>
		<?php endfor; ?>
	</div>
</div>
