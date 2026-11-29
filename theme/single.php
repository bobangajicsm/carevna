<?php
/**
 * Objava na blogu: naslov, fotka, tekst, pitanje na Viberu, proizvodi, još objava.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	$carevna_id    = get_the_ID();
	$carevna_topic = carevna_post_topic( $carevna_id );
	?>
	<main id="main" class="site-main">
		<?php carevna_breadcrumb(); ?>

		<article <?php post_class( 'post' ); ?>>
			<header class="container post__head">
				<?php if ( $carevna_topic ) : ?>
					<a class="post__topic" href="<?php echo esc_url( get_term_link( $carevna_topic ) ); ?>"><?php echo esc_html( $carevna_topic->name ); ?></a>
				<?php endif; ?>
				<h1 class="post__title"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="post__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<p class="post__meta">
					<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( carevna_post_date( $carevna_id ) ); ?></time>
					<span aria-hidden="true">·</span>
					<span><?php echo (int) carevna_reading_time( $carevna_id ); ?> min čitanja</span>
				</p>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="container post__hero">
					<?php the_post_thumbnail( 'full', array( 'sizes' => '(max-width: 1164px) 100vw, 1100px', 'fetchpriority' => 'high' ) ); ?>
				</figure>
			<?php endif; ?>

			<div class="container post__body entry">
				<?php the_content(); ?>
			</div>

			<aside class="container post__help" aria-label="Pitanje za nas">
				<div class="post-help">
					<div class="post-help__text">
						<p class="script-label">imaš pitanje?</p>
						<p class="post-help__title">Piši nam, pomažemo oko veličine, dužine i poklona.</p>
					</div>
					<a class="btn btn--dark" href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Piši na Viber</a>
				</div>
			</aside>
		</article>

		<?php
		$carevna_products = function_exists( 'carevna_home_featured' ) ? carevna_home_featured() : array();
		if ( $carevna_products ) :
			?>
			<section class="post-shop">
				<div class="container">
					<div class="section-head">
						<div>
							<p class="script-label">iz prodavnice</p>
							<h2 class="section-head__title">Najomiljenije</h2>
						</div>
						<a class="section-head__link" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Sav nakit</a>
					</div>
					<?php
					wc_set_loop_prop( 'carevna_heading', 'h3' );
					woocommerce_product_loop_start();
					foreach ( array_slice( $carevna_products, 0, 4 ) as $carevna_product ) {
						$GLOBALS['product'] = $carevna_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
						wc_get_template_part( 'content', 'product' );
					}
					woocommerce_product_loop_end();
					wc_set_loop_prop( 'carevna_heading', 'h2' );
					?>
				</div>
			</section>
		<?php endif; ?>

		<?php $carevna_related = carevna_related_posts( $carevna_id ); ?>
		<?php if ( $carevna_related ) : ?>
			<section class="post-more" aria-labelledby="post-more-title">
				<div class="container">
					<div class="section-head">
						<div>
							<p class="script-label">čitaj dalje</p>
							<h2 class="section-head__title" id="post-more-title">Još sa bloga</h2>
						</div>
						<a class="section-head__link" href="<?php echo esc_url( carevna_blog_url() ); ?>">Sve objave</a>
					</div>
					<div class="post-grid">
						<?php
						foreach ( $carevna_related as $carevna_rel ) {
							get_template_part( 'template-parts/blog/card', null, array( 'id' => $carevna_rel, 'heading' => 'h3' ) );
						}
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>

		<?php get_template_part( 'template-parts/newsletter' ); ?>
	</main>
	<?php
endwhile;

get_footer();
