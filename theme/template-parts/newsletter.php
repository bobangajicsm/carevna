<?php
/**
 * Newsletter blok (početna i blog).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$carevna_msg = function_exists( 'carevna_newsletter_message' ) ? carevna_newsletter_message() : '';
?>
<section id="newsletter" class="newsletter">
	<div class="container">
		<div class="newsletter__box">
			<div class="newsletter__media">
				<?php echo carevna_home_image( 'newsletter', 'medium_large', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 959px) 100vw, 50vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</div>
			<div class="newsletter__body">
				<h2 class="newsletter__title">Budi prva koja zna</h2>
				<p class="newsletter__text">Novi komadi, rasprodaje i popust na prvu porudžbinu. Bez spama, obećavamo.</p>
				<?php if ( $carevna_msg ) : ?>
					<p class="newsletter__msg" role="status"><?php echo esc_html( $carevna_msg ); ?></p>
				<?php endif; ?>
				<form class="newsletter__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<label class="newsletter__label" for="nl-email">Email adresa</label>
					<div class="newsletter__row">
						<input id="nl-email" class="input newsletter__input" type="email" name="email" placeholder="ime@primer.rs" autocomplete="email" required>
						<button type="submit" class="btn btn--dark">Prijavi me</button>
					</div>
					<input type="hidden" name="action" value="carevna_newsletter">
					<?php wp_nonce_field( 'carevna_newsletter', '_carevna_nl' ); ?>
					<label class="screen-reader-text" for="nl-website">Ostavi prazno</label>
					<input id="nl-website" class="hp-field" type="text" name="website" tabindex="-1" autocomplete="off">
				</form>
				<p class="newsletter__fine">Odjava jednim klikom, kad god poželiš.</p>
			</div>
		</div>
	</div>
</section>
