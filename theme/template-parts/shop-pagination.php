<?php
/**
 * Paginacija: "Prikazano 1–12 od 24", traka napretka, brojevi stranica.
 * Na telefonu dugme "Učitaj još" (JS dovlači sledeću stranu i dodaje kartice).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$carevna_total   = (int) wc_get_loop_prop( 'total' );
$carevna_current = max( 1, (int) wc_get_loop_prop( 'current_page' ) );
$carevna_pages   = (int) $GLOBALS['wp_query']->max_num_pages;

if ( $carevna_total <= 0 ) {
	return;
}

list( $carevna_from, $carevna_to, $carevna_per_page ) = carevna_page_range();
$carevna_ratio = min( 100, round( $carevna_to / $carevna_total * 100 ) );
$carevna_next  = $carevna_current < $carevna_pages ? get_pagenum_link( $carevna_current + 1 ) : '';
$carevna_left  = $carevna_total - $carevna_to;
?>
<nav class="pager" aria-label="Stranice" data-total="<?php echo (int) $carevna_total; ?>" data-shown="<?php echo (int) $carevna_to; ?>">
	<p class="pager__info">
		<span class="hide-mobile">Prikazano <?php echo (int) $carevna_from; ?>–<?php echo (int) $carevna_to; ?> od <?php echo esc_html( carevna_count_products( $carevna_total ) ); ?></span>
		<span class="show-mobile">Prikazano <span class="js-pager-shown"><?php echo (int) $carevna_to; ?></span> od <?php echo esc_html( carevna_count_products( $carevna_total ) ); ?></span>
	</p>
	<div class="pager__bar" aria-hidden="true"><span class="js-pager-bar" style="width: <?php echo (int) $carevna_ratio; ?>%"></span></div>

	<?php if ( $carevna_pages > 1 ) : ?>
		<div class="pager__pages hide-mobile">
			<?php if ( $carevna_current > 1 ) : ?>
				<a class="pager__step" href="<?php echo esc_url( get_pagenum_link( $carevna_current - 1 ) ); ?>"><?php echo carevna_icon( 'left', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Prethodna</a>
			<?php endif; ?>
			<?php
			// Prva, poslednja i dve oko trenutne; između njih "…" (sa 100 strana ne staje sve u red).
			$carevna_show = array_unique( array_filter( array( 1, 2, $carevna_current - 1, $carevna_current, $carevna_current + 1, $carevna_pages - 1, $carevna_pages ), static fn( $n ) => $n >= 1 && $n <= $carevna_pages ) );
			sort( $carevna_show );
			$carevna_prev = 0;
			foreach ( $carevna_show as $carevna_i ) :
				if ( $carevna_prev && $carevna_i > $carevna_prev + 1 ) :
					?>
					<span class="pager__gap" aria-hidden="true">…</span>
					<?php
				endif;
				$carevna_prev = $carevna_i;
				?>
				<?php if ( $carevna_i === $carevna_current ) : ?>
					<span class="pager__num is-current" aria-current="page"><?php echo (int) $carevna_i; ?></span>
				<?php else : ?>
					<a class="pager__num" href="<?php echo esc_url( get_pagenum_link( $carevna_i ) ); ?>"><?php echo (int) $carevna_i; ?></a>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php if ( $carevna_next ) : ?>
				<a class="pager__step" href="<?php echo esc_url( $carevna_next ); ?>" aria-label="Sledeća stranica">Sledeća<?php echo carevna_icon( 'right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( $carevna_next ) : ?>
		<a class="btn btn--outline btn--block show-mobile js-load-more" href="<?php echo esc_url( $carevna_next ); ?>">Učitaj još <?php echo (int) min( $carevna_per_page, $carevna_left ); ?></a>
	<?php endif; ?>
</nav>
