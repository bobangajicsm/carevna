<?php
/**
 * Kategorija i prodavnica: putanja, naslov + sortiranje + filteri, uvod i brzi filteri,
 * grid, paginacija, trust traka i mali vodič.
 *
 * @package carevna
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header();

$carevna_term  = is_product_category() ? get_queried_object() : null;
$carevna_title = $carevna_term ? ( get_term_meta( $carevna_term->term_id, 'carevna_h1', true ) ?: $carevna_term->name ) : carevna_shop_title();
$carevna_intro = $carevna_term ? term_description( $carevna_term ) : '<p>Srebrni nakit za svaki dan i za poklon. Sve stiže u kutijici, a plaćaš kuriru kad paket stigne.</p>';
$carevna_guide = $carevna_term ? get_term_meta( $carevna_term->term_id, 'carevna_guide', true ) : '';
$carevna_total = (int) wc_get_loop_prop( 'total' );
$carevna_sort  = wc_get_loop_prop( 'is_search' ) ? 'relevance' : apply_filters( 'woocommerce_default_catalog_orderby', 'popularity' );
// phpcs:ignore WordPress.Security.NonceVerification
$carevna_orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : $carevna_sort;
$carevna_options = apply_filters( 'woocommerce_catalog_orderby', array() );
$carevna_active  = carevna_active_filter_count();
?>
<main id="main" class="site-main shop">
	<?php carevna_breadcrumb(); ?>

	<div class="shop-bar">
		<div class="container shop-bar__inner">
			<div class="shop-bar__title">
				<h1 class="shop-bar__h1"><?php echo esc_html( $carevna_title ); ?></h1>
				<span class="shop-bar__count"><?php echo esc_html( carevna_count_products( $carevna_total ) ); ?></span>
			</div>
			<div class="shop-bar__actions">
				<button type="button" class="shop-bar__btn shop-bar__btn--filter js-filter-open" aria-controls="filter-panel" aria-expanded="false">
					<?php echo carevna_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Filteri
					<?php if ( $carevna_active ) : ?>
						<span class="shop-bar__badge"><?php echo (int) $carevna_active; ?></span>
					<?php endif; ?>
				</button>
				<form class="shop-bar__btn shop-bar__sort" method="get">
					<span class="shop-bar__sort-label"><span class="hide-mobile">Sortiraj: </span><strong><?php echo esc_html( $carevna_options[ $carevna_orderby ] ?? reset( $carevna_options ) ); ?></strong></span>
					<?php echo carevna_icon( 'down', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
					<label class="screen-reader-text" for="orderby">Sortiraj</label>
					<select id="orderby" name="orderby" class="shop-bar__select js-sort">
						<?php foreach ( $carevna_options as $carevna_key => $carevna_label ) : ?>
							<option value="<?php echo esc_attr( $carevna_key ); ?>" <?php selected( $carevna_orderby, $carevna_key ); ?>><?php echo esc_html( $carevna_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php wc_query_string_form_fields( null, array( 'orderby', 'submit', 'paged', 'product-page' ) ); ?>
					<noscript><button type="submit">Primeni</button></noscript>
				</form>
			</div>
		</div>
	</div>

	<div class="container shop-intro">
		<?php if ( $carevna_intro ) : ?>
			<div class="shop-intro__text"><?php echo wp_kses_post( $carevna_intro ); ?></div>
		<?php endif; ?>
		<div class="chips chips--scroll" role="group" aria-label="Brzi filteri">
			<?php foreach ( carevna_quick_chips() as $carevna_chip ) : ?>
				<a class="chip<?php echo $carevna_chip['active'] ? ' is-active' : ''; ?>" href="<?php echo esc_url( $carevna_chip['url'] ); ?>" <?php echo $carevna_chip['active'] ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $carevna_chip['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>

	<div class="container shop-results">
		<?php woocommerce_output_all_notices(); ?>
		<?php if ( woocommerce_product_loop() ) : ?>
			<?php
			woocommerce_product_loop_start();
			while ( have_posts() ) {
				the_post();
				wc_get_template_part( 'content', 'product' );
			}
			woocommerce_product_loop_end();
			get_template_part( 'template-parts/shop-pagination' );
			?>
		<?php else : ?>
			<div class="shop-empty">
				<p class="shop-empty__title">Nema proizvoda za izabrane filtere.</p>
				<a class="btn btn--outline" href="<?php echo esc_url( carevna_listing_base_url() ); ?>">Poništi filtere</a>
			</div>
		<?php endif; ?>
	</div>

	<?php carevna_trust_strip(); ?>

	<?php if ( $carevna_guide ) : ?>
		<section class="guide">
			<div class="guide__inner">
				<p class="script-label">mali vodič</p>
				<?php echo wp_kses_post( $carevna_guide ); ?>
			</div>
		</section>
	<?php endif; ?>
</main>

<?php
get_template_part( 'template-parts/filter-panel' );
get_footer();
