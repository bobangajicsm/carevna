<?php
/**
 * Pojednostavljen header na naplati: nazad u korpu, logo, Viber.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;
?>
<header class="co-header">
	<div class="container co-header__bar">
		<a class="co-header__back" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
			<?php echo carevna_icon( 'left', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="hide-mobile">Nazad u korpu</span><span class="show-mobile">Korpa</span>
		</a>
		<?php carevna_logo( 'header' ); ?>
		<a class="co-header__help" href="<?php echo esc_url( carevna_viber_url() ); ?>" aria-label="Pitanja? Piši nam na Viber">
			<?php echo carevna_icon( 'chat', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<span class="hide-mobile">Pitanja? Viber</span>
		</a>
	</div>
</header>
