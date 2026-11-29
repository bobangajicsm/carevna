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
				<p class="site-footer__script">s ljubavlju, Carevna</p>
				<p class="site-footer__text">Srebrni nakit za svaki dan. Šaljemo širom Srbije.</p>
				<a class="btn btn--outline-light" href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Piši nam na Viber</a>
			</div>
			<nav class="site-footer__nav" aria-label="Prodavnica">
				<p class="site-footer__heading">Prodavnica</p>
				<?php carevna_menu( 'footer_shop', 'site-footer__list' ); ?>
			</nav>
			<nav class="site-footer__nav" aria-label="Pomoć">
				<p class="site-footer__heading">Pomoć</p>
				<?php carevna_menu( 'footer_help', 'site-footer__list' ); ?>
			</nav>
			<nav class="site-footer__nav site-footer__nav--brand" aria-label="Carevna">
				<p class="site-footer__heading">Carevna</p>
				<?php carevna_menu( 'footer_brand', 'site-footer__list' ); ?>
			</nav>
		</div>
		<div class="site-footer__bottom">
			<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Carevna · <?php echo esc_html( carevna_opt( 'biz_name' ) ); ?> · PIB <?php echo esc_html( carevna_opt( 'biz_pib' ) ); ?> · MB <?php echo esc_html( carevna_opt( 'biz_mb' ) ); ?> · <?php echo esc_html( carevna_opt( 'biz_address' ) ); ?></span>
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
