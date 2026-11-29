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

// Moj nalog: prijava, porudžbine, adrese.
if ( function_exists( 'is_account_page' ) && is_account_page() ) :
	$carevna_endpoint = WC()->query->get_current_endpoint();
	$carevna_sub      = $carevna_endpoint && is_user_logged_in() ? WC()->query->get_endpoint_title( $carevna_endpoint ) : '';
	?>
	<main id="main" class="site-main site-main--woo account">
		<?php carevna_breadcrumb(); ?>
		<div class="page-bar">
			<div class="container page-bar__inner">
				<h1 class="page-bar__h1"><?php echo is_user_logged_in() ? 'Moj nalog' : 'Prijava'; ?></h1>
				<?php if ( $carevna_sub ) : ?>
					<span class="page-bar__count"><?php echo esc_html( $carevna_sub ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<div class="container account__body">
			<?php
			while ( have_posts() ) :
				the_post();
				the_content();
			endwhile;
			?>
		</div>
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
