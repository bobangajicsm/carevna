<?php
/**
 * Rezervni šablon (strane i objave dok nemaju svoj šablon).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Korpa i naplata: ceo izgled je u Woo šablonima teme (woocommerce/cart, woocommerce/checkout).
if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() ) ) :
	?>
	<main id="main" class="site-main site-main--woo">
		<?php
		while ( have_posts() ) :
			the_post();
			the_content();
		endwhile;
		?>
	</main>
	<?php
	get_footer();
	return;
endif;
?>
<main id="main" class="site-main">
	<?php carevna_breadcrumb(); ?>
	<div class="page-content">
		<?php
		if ( have_posts() ) :
			while ( have_posts() ) :
				the_post();
				?>
				<article <?php post_class(); ?>>
					<h1><?php the_title(); ?></h1>
					<div class="entry"><?php the_content(); ?></div>
				</article>
				<?php
			endwhile;
		else :
			?>
			<h1>Stranica nije pronađena</h1>
			<p>Probaj pretragu ili se vrati na <a href="<?php echo esc_url( home_url( '/' ) ); ?>">početnu</a>.</p>
		<?php endif; ?>
	</div>
</main>
<?php
get_footer();
