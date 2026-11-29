<?php
/**
 * Mini footer na naplati.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$carevna_terms   = wc_terms_and_conditions_page_id();
$carevna_privacy = (int) get_option( 'wp_page_for_privacy_policy' );
?>
<footer class="co-footer">
	<div class="container co-footer__inner">
		<span>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Carevna · <?php echo esc_html( carevna_opt( 'biz_name' ) ); ?> · PIB <?php echo esc_html( carevna_opt( 'biz_pib' ) ); ?></span>
		<span class="co-footer__links">
			<?php if ( $carevna_terms ) : ?>
				<a href="<?php echo esc_url( get_permalink( $carevna_terms ) ); ?>">Uslovi kupovine</a>
			<?php endif; ?>
			<?php if ( $carevna_privacy ) : ?>
				<a href="<?php echo esc_url( get_permalink( $carevna_privacy ) ); ?>"><span class="hide-mobile">Politika privatnosti</span><span class="show-mobile">Privatnost</span></a>
			<?php endif; ?>
			<a href="<?php echo esc_url( carevna_page_url( 'povrat-i-zamena' ) ); ?>">Povrat i zamena</a>
		</span>
	</div>
</footer>
