<?php
/**
 * Koraci porudžbine: Korpa — Podaci i dostava — Potvrda.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$carevna_current = (int) ( $args['current'] ?? 2 );
$carevna_steps   = array(
	1 => array( 'Korpa', wc_get_cart_url() ),
	2 => array( 'Podaci i dostava', '' ),
	3 => array( 'Potvrda', '' ),
);
?>
<nav class="co-steps" aria-label="Koraci porudžbine">
	<ol>
		<?php foreach ( $carevna_steps as $carevna_n => $carevna_step ) : ?>
			<?php if ( $carevna_n > 1 ) : ?>
				<li class="co-steps__sep" aria-hidden="true">—</li>
			<?php endif; ?>
			<?php if ( $carevna_n === $carevna_current ) : ?>
				<li class="is-current" aria-current="step"><span class="hide-mobile"><?php echo (int) $carevna_n; ?>. </span><?php echo esc_html( $carevna_step[0] ); ?></li>
			<?php elseif ( $carevna_n < $carevna_current && $carevna_step[1] && $carevna_current < 3 ) : ?>
				<li><a href="<?php echo esc_url( $carevna_step[1] ); ?>"><span class="hide-mobile"><?php echo (int) $carevna_n; ?>. </span><?php echo esc_html( $carevna_step[0] ); ?></a></li>
			<?php else : ?>
				<li><span class="hide-mobile"><?php echo (int) $carevna_n; ?>. </span><?php echo esc_html( $carevna_step[0] ); ?></li>
			<?php endif; ?>
		<?php endforeach; ?>
	</ol>
</nav>
