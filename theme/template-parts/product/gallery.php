<?php
/**
 * Galerija kao na canvasu (Ana Luisa): na desktopu sličice levo i velika fotka, na telefonu slajder
 * (prevlačenje) i sličice ispod. Bez strelica i brojača preko fotke. Video (polje "Video (mp4)") ide prvi.
 * Natpis na slici (npr. "Na modelu") je "Legenda" fotke u medijima.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
$name    = $product->get_name();
$video   = function_exists( 'carevna_card_video_url' ) ? carevna_card_video_url( $product ) : '';
// Naslovna slika (Lineina, bez pozadine) je cover na karticama. Kad proizvod ima video, na stranici proizvoda ide posle naših fotki.
$ids     = $video
	? array_values( array_unique( array_filter( array_merge( $product->get_gallery_image_ids(), array( $product->get_image_id() ) ) ) ) )
	: array_values( array_unique( array_filter( array_merge( array( $product->get_image_id() ), $product->get_gallery_image_ids() ) ) ) );
// Naslovna slika videa: JPG sa istim imenom kao video (npr. ime-videa.jpg u Medijima). Ako je nema, uzima se poslednja fotka.
// Plugin Carevna WebP može da pretvori JPG naslovnu sliku videa u WebP, pa tražimo oba imena.
$poster_id = 0;
if ( $video ) {
	foreach ( array( '.jpg', '.webp' ) as $carevna_ext ) {
		$poster_id = (int) attachment_url_to_postid( preg_replace( '/\.(mp4|webm|mov)$/i', $carevna_ext, $video ) );
		if ( $poster_id ) {
			break;
		}
	}
}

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
	array_unshift( $slides, array( 'type' => 'video', 'id' => 0, 'label' => '' ) ); // bez natpisa "Video" na slici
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
						$poster = $poster_id ? wp_get_attachment_image_url( $poster_id, 'woocommerce_single' ) : ( $ids ? wp_get_attachment_image_url( end( $ids ), 'woocommerce_single' ) : '' );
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
	</div>

	<?php if ( $total > 1 ) : ?>
		<div class="pdp-gallery__thumbs" role="tablist" aria-label="Izaberi fotografiju">
			<?php foreach ( $slides as $i => $slide ) : ?>
				<?php
				$thumb_id = 'image' === $slide['type'] ? $slide['id'] : (int) ( $poster_id ? $poster_id : ( $ids ? end( $ids ) : 0 ) );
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
