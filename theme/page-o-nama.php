<?php
/**
 * O nama: priča (tekst iz editora), zašto kod nas, kako radimo.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="site-main about">
		<?php carevna_breadcrumb(); ?>

		<section class="container about__hero">
			<div class="about__media">
				<?php
				if ( has_post_thumbnail() ) {
					the_post_thumbnail( 'large', array( 'sizes' => '(max-width: 959px) 100vw, 50vw' ) );
				} else {
					echo carevna_home_image( 'brand', 'large', array( 'alt' => '', 'sizes' => '(max-width: 959px) 100vw, 50vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput
				}
				?>
			</div>
			<div class="about__body">
				<p class="script-label">s ljubavlju, Carevna</p>
				<h1 class="about__title"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?>
					<p class="about__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
				<?php endif; ?>
				<div class="entry about__story"><?php the_content(); ?></div>
				<div class="about__actions">
					<a class="btn btn--dark" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>">Pogledaj nakit</a>
					<a class="btn btn--outline" href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Piši na Viber</a>
				</div>
			</div>
		</section>

		<?php carevna_trust_strip(); ?>

		<section class="container about__steps" aria-labelledby="about-steps-title">
			<div class="section-intro">
				<p class="script-label">od nas do tebe</p>
				<h2 class="section-intro__title" id="about-steps-title">Kako radimo</h2>
			</div>
			<ol class="about-steps">
				<li class="about-step">
					<span class="about-step__icon"><?php echo carevna_icon( 'medal', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<h3 class="about-step__title">Biramo</h3>
					<p>Nežne komade od hirurškog čelika, srebra i zlata, koje nosiš svaki dan, a ne čuvaš za posebne prilike.</p>
				</li>
				<li class="about-step">
					<span class="about-step__icon"><?php echo carevna_icon( 'gift', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<h3 class="about-step__title">Pakujemo</h3>
					<p>Svaki komad stiže u poklon kutijici. Ako je poklon, napišemo i poruku na kartici.</p>
				</li>
				<li class="about-step">
					<span class="about-step__icon"><?php echo carevna_icon( 'truck', 26 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<h3 class="about-step__title">Šaljemo</h3>
					<p>Paket stiže za <?php echo esc_html( carevna_opt( 'delivery_time' ) ); ?>, a plaćaš kuriru kad stigne. Imaš 14 dana za povrat.</p>
				</li>
			</ol>
		</section>

		<?php get_template_part( 'template-parts/newsletter' ); ?>
	</main>
	<?php
endwhile;

get_footer();
