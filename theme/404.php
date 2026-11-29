<?php
/**
 * Stranica ne postoji.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

get_header();

$carevna_cats = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		'meta_key'   => 'order', // phpcs:ignore WordPress.DB.SlowDBQuery
		'orderby'    => 'meta_value_num',
	)
);
?>
<main id="main" class="site-main not-found">
	<section class="container not-found__head">
		<p class="script-label">ups</p>
		<h1 class="not-found__title">Ova stranica ne postoji</h1>
		<p class="not-found__text">Možda je link star ili je komad rasprodat. Probaj pretragu ili kreni od kategorija.</p>
		<form class="search-again" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="search-404">Pretraga</label>
			<?php echo carevna_icon( 'search', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<input id="search-404" type="search" name="s" placeholder="Šta tražiš? npr. ogrlica srce">
			<input type="hidden" name="post_type" value="product">
			<button type="submit" class="btn btn--dark btn--sm">Traži</button>
		</form>
		<?php if ( ! is_wp_error( $carevna_cats ) && $carevna_cats ) : ?>
			<div class="chips not-found__chips">
				<?php foreach ( $carevna_cats as $carevna_cat ) : ?>
					<a class="chip" href="<?php echo esc_url( get_term_link( $carevna_cat ) ); ?>"><?php echo esc_html( $carevna_cat->name ); ?></a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
		<a class="link-caps not-found__home" href="<?php echo esc_url( home_url( '/' ) ); ?>">Na početnu</a>
	</section>

	<?php
	$carevna_featured = function_exists( 'carevna_home_featured' ) ? carevna_home_featured() : array();
	if ( $carevna_featured ) :
		?>
		<section class="not-found__more">
			<div class="container">
				<div class="section-head">
					<div>
						<p class="script-label">ovo se nosi</p>
						<h2 class="section-head__title">Najomiljenije</h2>
					</div>
					<a class="section-head__link" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Sav nakit</a>
				</div>
				<?php
				wc_set_loop_prop( 'carevna_heading', 'h3' );
				woocommerce_product_loop_start();
				foreach ( array_slice( $carevna_featured, 0, 4 ) as $carevna_product ) {
					$GLOBALS['product'] = $carevna_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
					wc_get_template_part( 'content', 'product' );
				}
				woocommerce_product_loop_end();
				wc_set_loop_prop( 'carevna_heading', 'h2' );
				?>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
