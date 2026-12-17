<?php
/**
 * Omiljeno: komadi sačuvani krunicom (čuvaju se u pregledaču, bez naloga).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="main" class="site-main wish-page js-wish-page" data-endpoint="<?php echo esc_url( rest_url( 'carevna/v1/omiljeno' ) ); ?>">
	<?php carevna_breadcrumb(); ?>

	<div class="page-bar">
		<div class="container page-bar__inner">
			<h1 class="page-bar__h1"><?php the_title(); ?></h1>
			<span class="page-bar__count js-wish-count" hidden></span>
		</div>
	</div>

	<section class="container wish-page__body">
		<p class="wish-page__note">Sačuvano na ovom uređaju. Klikni krunicu na komadu da ga skloniš sa liste.</p>
		<ul class="product-grid products js-wish-grid" aria-live="polite"></ul>

		<div class="wish-empty js-wish-empty" hidden>
			<?php echo carevna_icon( 'crown', 32 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<p class="wish-empty__title">Još nemaš omiljene komade</p>
			<p class="wish-empty__text">Klikni krunicu na proizvodu i sačuvaćemo ga ovde, da ga lako nađeš kad odlučiš.</p>
			<a class="btn btn--dark" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Pogledaj nakit</a>
		</div>
	</section>

	<?php
	$carevna_featured = function_exists( 'carevna_home_featured' ) ? carevna_home_featured() : array();
	if ( $carevna_featured ) :
		?>
		<section class="wish-page__more js-wish-more" hidden>
			<div class="container">
				<div class="section-head">
					<div>
						<p class="script-label">za početak</p>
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
