<?php
/**
 * Strana sa tekstom: pomoć (dostava, povrat, nega, veličine), pravne strane i ostale.
 * Strane pomoći imaju meni sa strane i kutiju "Imaš pitanje?".
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

// Korpa, naplata i nalog imaju svoj raspored (index.php).
if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
	require get_template_directory() . '/index.php';
	return;
}

get_header();

$carevna_help  = carevna_help_pages();
$carevna_slug  = (string) get_post_field( 'post_name', get_queried_object_id() );
$carevna_is_hp = isset( $carevna_help[ $carevna_slug ] );
$carevna_legal = in_array( $carevna_slug, array( 'uslovi-kupovine', 'politika-privatnosti' ), true );

while ( have_posts() ) :
	the_post();
	?>
	<main id="main" class="site-main info">
		<?php carevna_breadcrumb(); ?>

		<header class="container info__head<?php echo $carevna_is_hp ? ' has-nav' : ''; ?>">
			<?php if ( $carevna_is_hp ) : ?>
				<p class="script-label"><?php echo esc_html( $carevna_help[ $carevna_slug ] ); ?></p>
			<?php endif; ?>
			<h1 class="info__title"><?php the_title(); ?></h1>
			<?php if ( has_excerpt() ) : ?>
				<p class="info__lead"><?php echo esc_html( get_the_excerpt() ); ?></p>
			<?php endif; ?>
		</header>

		<div class="container info__layout<?php echo $carevna_is_hp ? ' has-nav' : ''; ?>">
			<div class="info__main">
				<div class="entry">
					<?php the_content(); ?>
				</div>
				<?php if ( $carevna_legal ) : ?>
					<p class="info__updated">Poslednja izmena: <?php echo esc_html( get_the_modified_date( 'j. F Y.' ) ); ?></p>
				<?php endif; ?>
				<?php if ( $carevna_is_hp ) : ?>
					<div class="post-help info__help">
						<div class="post-help__text">
							<p class="script-label">imaš pitanje?</p>
							<p class="post-help__title">Piši nam, odgovaramo brzo i bez komplikovanja.</p>
						</div>
						<a class="btn btn--dark" href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Piši na Viber</a>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( $carevna_is_hp ) : ?>
				<nav class="info-nav" aria-label="Pomoć">
					<p class="info-nav__title">Pomoć</p>
					<ul>
						<?php foreach ( array_keys( $carevna_help ) as $carevna_key ) : ?>
							<?php $carevna_page = get_page_by_path( $carevna_key ); ?>
							<?php if ( $carevna_page ) : ?>
								<li<?php echo $carevna_key === $carevna_slug ? ' class="is-current"' : ''; ?>>
									<a href="<?php echo esc_url( get_permalink( $carevna_page ) ); ?>" <?php echo $carevna_key === $carevna_slug ? 'aria-current="page"' : ''; ?>><?php echo esc_html( get_the_title( $carevna_page ) ); ?><?php echo carevna_icon( 'right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
								</li>
							<?php endif; ?>
						<?php endforeach; ?>
						<li><a href="<?php echo esc_url( carevna_page_url( 'kontakt' ) ); ?>">Kontakt<?php echo carevna_icon( 'right', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></li>
					</ul>
				</nav>
			<?php endif; ?>
		</div>
	</main>
	<?php
endwhile;

get_footer();
