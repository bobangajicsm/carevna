<?php
/**
 * Footer.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

if ( function_exists( 'carevna_is_checkout_flow' ) && carevna_is_checkout_flow() ) :
	get_template_part( 'template-parts/checkout/footer' );
else :
	?>
<footer class="site-footer">
	<div class="container">
		<div class="site-footer__grid">
			<div class="site-footer__brand">
				<?php carevna_logo( 'footer' ); ?>
				<p class="site-footer__script">Osećaj se kao carevna.</p>
				<p class="site-footer__text">Nakit od srebra, zlata i hirurškog čelika. Svaki komad stiže u poklon kutijici, a imaš 14 dana da se predomisliš.</p>
				<a class="btn btn--outline-light" href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Piši nam na Viber</a>
			</div>
			<nav class="site-footer__nav" aria-label="Prodavnica">
				<p class="site-footer__heading">Prodavnica</p>
				<?php carevna_menu( 'footer_shop', 'site-footer__list' ); ?>
			</nav>
			<?php $carevna_popular = function_exists( 'carevna_popular_links' ) ? carevna_popular_links() : array(); ?>
			<?php if ( $carevna_popular ) : ?>
				<nav class="site-footer__nav" aria-label="Popularno">
					<p class="site-footer__heading">Popularno</p>
					<ul class="site-footer__list">
						<?php foreach ( $carevna_popular as $carevna_link ) : ?>
							<li><a href="<?php echo esc_url( $carevna_link[1] ); ?>"><?php echo esc_html( $carevna_link[0] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>
			<nav class="site-footer__nav" aria-label="Pomoć">
				<p class="site-footer__heading">Pomoć</p>
				<?php carevna_menu( 'footer_help', 'site-footer__list' ); ?>
			</nav>
			<nav class="site-footer__nav site-footer__nav--brand" aria-label="Upoznaj nas">
				<p class="site-footer__heading">Upoznaj nas</p>
				<?php carevna_menu( 'footer_brand', 'site-footer__list' ); ?>
			</nav>
		</div>
		<div class="site-footer__bottom">
			<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Carevna</span>
			<span class="site-footer__legal">
				<a href="<?php echo esc_url( carevna_page_url( 'uslovi-kupovine' ) ); ?>">Uslovi kupovine</a>
				<a href="<?php echo esc_url( carevna_page_url( 'politika-privatnosti' ) ); ?>">Politika privatnosti</a>
				<a href="#" class="js-consent-open" hidden>Podešavanja kolačića</a>
				<span>Plaćanje pouzećem</span>
			</span>
		</div>
	</div>
</footer>
	<?php
endif;
wp_footer();
?>
</body>
</html>
