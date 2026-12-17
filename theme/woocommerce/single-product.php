<?php
/**
 * Strana proizvoda (po uzoru na Tisento): galerija + lepljiva info kolona,
 * vodič za dužinu, recenzije, slični proizvodi.
 *
 * @package carevna
 * @version 1.6.4
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	global $product;
	if ( ! is_a( $product, WC_Product::class ) ) {
		$product = wc_get_product( get_the_ID() );
	}
	$carevna_cat = carevna_primary_category( $product );
	?>
	<main id="main" class="site-main pdp">
		<div class="hide-mobile"><?php carevna_breadcrumb(); ?></div>
		<?php if ( $carevna_cat ) : ?>
			<a class="pdp-back show-mobile" href="<?php echo esc_url( get_term_link( $carevna_cat ) ); ?>"><?php echo carevna_icon( 'left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $carevna_cat->name ); ?></a>
		<?php endif; ?>

		<div class="container"><?php woocommerce_output_all_notices(); ?></div>

		<section id="product-<?php the_ID(); ?>" <?php wc_product_class( 'container pdp-main', $product ); ?>>
			<?php get_template_part( 'template-parts/product/gallery', null, array( 'product' => $product ) ); ?>
			<?php get_template_part( 'template-parts/product/info', null, array( 'product' => $product ) ); ?>
		</section>

		<?php get_template_part( 'template-parts/product/guide', null, array( 'product' => $product ) ); ?>
		<?php carevna_unboxing(); ?>
		<?php get_template_part( 'template-parts/product/reviews', null, array( 'product' => $product ) ); ?>
		<?php get_template_part( 'template-parts/product/related', null, array( 'product' => $product ) ); ?>

		<?php carevna_trust_strip(); ?>
	</main>
	<?php
	get_template_part( 'template-parts/product/sticky-bar', null, array( 'product' => $product ) );

	// Strukturirani podaci za Google (Woo ih inače dodaje kroz kuke koje ovde ne koristimo).
	if ( isset( WC()->structured_data ) ) {
		WC()->structured_data->generate_product_data( $product );
	}
endwhile;

get_footer();
