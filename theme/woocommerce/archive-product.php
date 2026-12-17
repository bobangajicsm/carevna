<?php
/**
 * Kategorija i prodavnica: putanja, naslov + sortiranje + filteri, uvod i brzi filteri,
 * grid sa promo pločicom, paginacija, mali vodič i trust traka.
 *
 * @package carevna
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header();

$carevna_term   = is_product_category() ? get_queried_object() : null;
$carevna_search = is_search() ? carevna_search_term() : '';
$carevna_title  = $carevna_term ? ( get_term_meta( $carevna_term->term_id, 'carevna_h1', true ) ?: $carevna_term->name ) : carevna_shop_title();
$carevna_intro  = $carevna_term ? term_description( $carevna_term ) : carevna_shop_intro();
if ( is_search() ) {
	$carevna_title = '' !== $carevna_search ? 'Pretraga: „' . $carevna_search . '“' : 'Pretraga';
	$carevna_intro = '';
}
$carevna_guide = $carevna_term ? (string) get_term_meta( $carevna_term->term_id, 'carevna_guide', true ) : '';
$carevna_guide = ( $carevna_guide && function_exists( 'carevna_seo_fill' ) ) ? carevna_seo_fill( $carevna_guide ) : $carevna_guide;
$carevna_faq   = ( $carevna_term && ! is_paged() && function_exists( 'carevna_category_faq' ) ) ? carevna_category_faq( $carevna_term ) : array();
if ( is_paged() ) {
	$carevna_guide = '';
}
wc_set_loop_prop( 'carevna_heading', 'h3' );
$carevna_total = (int) wc_get_loop_prop( 'total' );
$carevna_sort  = wc_get_loop_prop( 'is_search' ) ? 'relevance' : apply_filters( 'woocommerce_default_catalog_orderby', 'popularity' );
// phpcs:ignore WordPress.Security.NonceVerification
$carevna_orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : $carevna_sort;
$carevna_options = apply_filters( 'woocommerce_catalog_orderby', array() );
if ( is_search() ) {
	$carevna_options = array( 'relevance' => 'Najbliže traženom' ) + $carevna_options;
}
$carevna_active  = carevna_active_filter_count();

// Landing strana (glavne ključne reči): hero gore (H1), odmah svi proizvodi sa svojim h2, pa najprodavanije i izbor po prilici ispod.
$carevna_landing = $carevna_term && function_exists( 'carevna_is_landing' ) && carevna_is_landing();
$carevna_lp_cfg  = $carevna_landing ? carevna_landing_config( $carevna_term ) : array();
$carevna_lp      = $carevna_landing ? carevna_landing_products( $carevna_term ) : array();
$carevna_lp_args = array(
	'term'     => $carevna_term,
	'config'   => $carevna_lp_cfg,
	'products' => $carevna_lp,
	'title'    => $carevna_title,
	'intro'    => $carevna_intro,
	'total'    => $carevna_total,
);
?>
<main id="main" class="site-main shop<?php echo $carevna_landing ? ' shop--landing' : ''; ?>">
	<?php carevna_breadcrumb(); ?>

	<?php
	if ( $carevna_landing ) {
		get_template_part( 'template-parts/landing-top', null, array( 'part' => 'hero' ) + $carevna_lp_args );
	}
	?>

	<?php if ( $carevna_landing ) : ?>
		<span id="proizvodi" class="lp-anchor"></span>
	<?php endif; ?>
	<div class="shop-bar">
		<div class="container shop-bar__inner">
			<div class="shop-bar__title">
				<?php if ( $carevna_landing ) : ?>
					<h2 class="shop-bar__h1"><?php echo esc_html( $carevna_lp_cfg['all'] ?? 'Sve ' . mb_strtolower( $carevna_title ) ); ?></h2>
				<?php else : ?>
					<h1 class="shop-bar__h1"><?php echo esc_html( $carevna_title ); ?></h1>
				<?php endif; ?>
				<span class="shop-bar__count"><?php echo esc_html( carevna_count_products( $carevna_total ) ); ?></span>
			</div>
			<div class="shop-bar__actions">
				<?php if ( ! is_search() ) : ?>
				<button type="button" class="shop-bar__btn shop-bar__btn--filter js-filter-open" aria-controls="filter-panel" aria-expanded="false">
					<?php echo carevna_icon( 'filter' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Filteri
					<?php if ( $carevna_active ) : ?>
						<span class="shop-bar__badge"><?php echo (int) $carevna_active; ?></span>
					<?php endif; ?>
				</button>
				<?php endif; ?>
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

	<?php if ( is_search() ) : ?>
	<div class="container shop-intro shop-intro--search">
		<form class="search-again" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="search-again">Pretraga</label>
			<?php echo carevna_icon( 'search', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<input id="search-again" type="search" name="s" value="<?php echo esc_attr( $carevna_search ); ?>" placeholder="Šta tražiš? npr. ogrlica srce">
			<input type="hidden" name="post_type" value="product">
			<button type="submit" class="btn btn--dark btn--sm">Traži</button>
		</form>
	</div>
	<?php elseif ( ! $carevna_landing ) : ?>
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
	<?php endif; ?>

	<div class="container shop-results">
		<?php woocommerce_output_all_notices(); ?>
		<?php if ( woocommerce_product_loop() ) : ?>
			<?php
			woocommerce_product_loop_start();
			$carevna_i     = 0;
			$carevna_promo = carevna_show_promo_tile();
			while ( have_posts() ) {
				the_post();
				wc_get_template_part( 'content', 'product' );
				if ( $carevna_promo && 2 === ++$carevna_i ) {
					get_template_part( 'template-parts/promo-tile' );
				}
			}
			woocommerce_product_loop_end();
			get_template_part( 'template-parts/shop-pagination' );
			?>
		<?php elseif ( is_search() ) : ?>
			<div class="shop-empty">
				<p class="shop-empty__title">Nismo našli ništa za „<?php echo esc_html( $carevna_search ); ?>“.</p>
				<p class="shop-empty__text">Probaj kraću reč, na primer „ogrlica“ ili „srce“, ili izaberi kategoriju.</p>
				<div class="chips shop-empty__chips">
					<?php foreach ( get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'parent' => 0, 'exclude' => array( (int) get_option( 'default_product_cat' ) ) ) ) as $carevna_cat ) : ?>
						<a class="chip" href="<?php echo esc_url( get_term_link( $carevna_cat ) ); ?>"><?php echo esc_html( $carevna_cat->name ); ?></a>
					<?php endforeach; ?>
				</div>
			</div>
		<?php else : ?>
			<div class="shop-empty">
				<p class="shop-empty__title">Nema proizvoda za izabrane filtere.</p>
				<a class="btn btn--outline" href="<?php echo esc_url( carevna_listing_base_url() ); ?>">Poništi filtere</a>
			</div>
		<?php endif; ?>
	</div>

	<?php
	if ( $carevna_landing ) {
		get_template_part( 'template-parts/landing-top', null, array( 'part' => 'extras' ) + $carevna_lp_args );
		get_template_part( 'template-parts/landing-bottom', null, $carevna_lp_args );
	}
	?>

	<?php
	if ( $carevna_term && ! is_paged() && function_exists( 'carevna_unboxing' ) ) {
		carevna_unboxing();
	}
	?>

	<?php if ( $carevna_guide ) : ?>
		<section class="guide">
			<div class="guide__inner">
				<p class="script-label">mali vodič</p>
				<?php echo wp_kses_post( $carevna_guide ); ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $carevna_faq ) : ?>
		<section class="guide guide--faq">
			<div class="guide__inner">
				<h2>Česta pitanja</h2>
				<div class="faq-list">
					<?php foreach ( $carevna_faq as $carevna_row ) : ?>
						<details class="faq-item">
							<summary><?php echo esc_html( $carevna_row[0] ); ?></summary>
							<div class="faq-item__a"><p><?php echo wp_kses_post( $carevna_row[1] ); ?></p></div>
						</details>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<?php carevna_trust_strip(); ?>
</main>

<?php
get_template_part( 'template-parts/filter-panel' );
get_footer();
