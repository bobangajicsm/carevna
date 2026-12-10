<?php
/**
 * Galerija kao na canvasu (Ana Luisa): na desktopu sličice levo i velika fotka sa strelicama,
 * na telefonu slajder i sličice ispod. Video (polje "Video (mp4)") ide poslednji.
 * Natpis na slici (npr. "Na modelu") je "Legenda" fotke u medijima.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
$name    = $product->get_name();
$ids     = array_values( array_unique( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) ) );
$video   = function_exists( 'carevna_card_video_url' ) ? carevna_card_video_url( $product ) : '';

$slides = array();
foreach ( $ids as $id ) {
	$slides[] = array(
		'type'  => 'image',
		'id'    => (int) $id,
		'label' => (string) wp_get_attachment_caption( $id ),
	);
}
if ( ! $slides ) {
	$slides[] = array( 'type' => 'placeholder', 'id' => 0, 'label' => '' );
}
if ( $video ) {
	$slides[] = array( 'type' => 'video', 'id' => 0, 'label' => 'Video' );
}
$total = count( $slides );

$sale = '';
if ( $product->is_on_sale() && $product->is_type( 'simple' ) && (float) $product->get_regular_price() > 0 ) {
	$off  = (int) round( 100 - (float) $product->get_sale_price() / (float) $product->get_regular_price() * 100 );
	$sale = $off > 0 ? 'Akcija −' . $off . '%' : 'Akcija';
} elseif ( $product->is_on_sale() ) {
	$sale = 'Akcija';
}
?>
<div class="pdp-gallery js-pdp-gallery<?php echo $total > 1 ? '' : ' pdp-gallery--single'; ?>">
	<div class="pdp-gallery__stage">
		<div class="pdp-gallery__track js-pdp-track" aria-label="Fotografije proizvoda" tabindex="0">
			<?php foreach ( $slides as $i => $slide ) : ?>
				<figure class="pdp-gallery__item<?php echo 'video' === $slide['type'] ? ' pdp-gallery__item--video' : ''; ?>" id="slika-<?php echo (int) $i + 1; ?>">
					<?php
					if ( 'image' === $slide['type'] ) {
						echo wp_get_attachment_image(
							$slide['id'],
							'woocommerce_single',
							false,
							array(
								'loading'       => 0 === $i ? 'eager' : 'lazy',
								'fetchpriority' => 0 === $i ? 'high' : 'auto',
								'sizes'         => '(max-width: 959px) 100vw, 620px',
							)
						);
					} elseif ( 'video' === $slide['type'] ) {
						$poster = $ids ? wp_get_attachment_image_url( end( $ids ), 'woocommerce_single' ) : '';
						printf(
							'<video src="%s"%s muted loop playsinline preload="none" aria-label="%s"></video>',
							esc_url( $video ),
							$poster ? ' poster="' . esc_url( $poster ) . '"' : '',
							esc_attr( 'Video: ' . $name )
						);
					} else {
						echo wc_placeholder_img( 'woocommerce_single' ); // phpcs:ignore WordPress.Security.EscapeOutput
					}
					?>
					<?php if ( '' !== $slide['label'] ) : ?>
						<figcaption class="pdp-gallery__label"><?php echo esc_html( $slide['label'] ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>

		<?php if ( $sale ) : ?>
			<span class="pdp-gallery__sale"><?php echo esc_html( $sale ); ?></span>
		<?php endif; ?>
		<?php if ( $total > 1 ) : ?>
			<button type="button" class="pdp-gallery__arrow pdp-gallery__arrow--prev js-pdp-prev" aria-label="Prethodna fotografija" disabled><?php echo carevna_icon( 'left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<button type="button" class="pdp-gallery__arrow pdp-gallery__arrow--next js-pdp-next" aria-label="Sledeća fotografija"><?php echo carevna_icon( 'right', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<span class="pdp-gallery__count" aria-hidden="true"><span class="js-pdp-index">1</span> / <?php echo (int) $total; ?></span>
		<?php endif; ?>
	</div>

	<?php if ( $total > 1 ) : ?>
		<div class="pdp-gallery__thumbs" role="tablist" aria-label="Izaberi fotografiju">
			<?php foreach ( $slides as $i => $slide ) : ?>
				<?php
				$thumb_id = 'image' === $slide['type'] ? $slide['id'] : (int) ( $ids ? end( $ids ) : 0 );
				$label    = 'video' === $slide['type'] ? 'Video' : 'Fotografija ' . ( $i + 1 );
				?>
				<button type="button" class="pdp-gallery__thumb js-pdp-thumb<?php echo 0 === $i ? ' is-active' : ''; ?>" role="tab" aria-selected="<?php echo 0 === $i ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( $label ); ?>" data-i="<?php echo (int) $i; ?>">
					<?php echo $thumb_id ? wp_get_attachment_image( $thumb_id, 'woocommerce_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '96px' ) ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<?php if ( 'video' === $slide['type'] ) : ?>
						<span class="pdp-gallery__play" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg></span>
					<?php endif; ?>
				</button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
