<?php
/**
 * "Možda ti se dopadne": slični proizvodi iz iste kategorije, ista kartica kao svuda.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
$cat     = carevna_primary_category( $product );
if ( ! $cat ) {
	return;
}
// Iz iste (glavne) kategorije, najprodavaniji prvo.
$ids = wc_get_products(
	array(
		'category' => array( $cat->slug ),
		'exclude'  => array( $product->get_id() ),
		'limit'    => 4,
		'orderby'  => 'meta_value_num',
		'meta_key' => 'total_sales', // phpcs:ignore WordPress.DB.SlowDBQuery
		'order'    => 'DESC',
		'status'   => 'publish',
		'return'   => 'ids',
	)
);
if ( ! $ids ) {
	return;
}

$query = new WP_Query(
	array(
		'post_type'      => 'product',
		'post__in'       => $ids,
		'orderby'        => 'post__in',
		'posts_per_page' => 4,
		'no_found_rows'  => true,
	)
);
wc_set_loop_prop( 'carevna_heading', 'h3' );
?>
<section class="related">
	<div class="container">
		<div class="section-head">
			<h2 class="section-head__title">Možda ti se dopadne</h2>
			<?php if ( $cat ) : ?>
				<a class="section-head__link" href="<?php echo esc_url( get_term_link( $cat ) ); ?>">Sve <?php echo esc_html( mb_strtolower( $cat->name ) ); ?></a>
			<?php endif; ?>
		</div>
		<?php
		woocommerce_product_loop_start();
		while ( $query->have_posts() ) {
			$query->the_post();
			wc_get_template_part( 'content', 'product' );
		}
		woocommerce_product_loop_end();
		wp_reset_postdata();
		wc_set_loop_prop( 'carevna_heading', 'h2' );
		?>
	</div>
</section>
