<?php
/**
 * Panel sa filterima: desno na desktopu, odozdo na telefonu.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification -- javni GET filteri.
$carevna_groups  = carevna_filter_groups();
$carevna_min     = isset( $_GET['min_price'] ) ? (string) wp_unslash( $_GET['min_price'] ) : '';
$carevna_max     = isset( $_GET['max_price'] ) ? (string) wp_unslash( $_GET['max_price'] ) : '';
$carevna_range   = $carevna_min . '-' . $carevna_max;
$carevna_orderby = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : apply_filters( 'woocommerce_default_catalog_orderby', 'popularity' );
// phpcs:enable
$carevna_options = apply_filters( 'woocommerce_catalog_orderby', array() );
?>
<div id="filter-panel" class="drawer" hidden>
	<button type="button" class="drawer__backdrop js-filter-close" aria-label="Zatvori filtere" tabindex="-1"></button>
	<form class="drawer__panel" role="dialog" aria-modal="true" aria-labelledby="filter-title" method="get" action="<?php echo esc_url( carevna_listing_base_url() ); ?>">
		<span class="drawer__grip" aria-hidden="true"></span>
		<div class="drawer__head">
			<p id="filter-title" class="drawer__title">Filteri</p>
			<button type="button" class="hdr-icon js-filter-close" aria-label="Zatvori filtere"><?php echo carevna_icon( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>

		<div class="drawer__body">
			<?php foreach ( $carevna_groups as $carevna_attr => $carevna_group ) : ?>
				<fieldset class="filter-group">
					<legend class="filter-group__title"><?php echo esc_html( $carevna_group['label'] ); ?></legend>
					<div class="filter-group__options">
						<?php foreach ( $carevna_group['terms'] as $carevna_term ) : ?>
							<?php $carevna_id = 'f-' . $carevna_attr . '-' . $carevna_term->slug; ?>
							<label class="check" for="<?php echo esc_attr( $carevna_id ); ?>">
								<input id="<?php echo esc_attr( $carevna_id ); ?>" type="checkbox" name="filter_<?php echo esc_attr( $carevna_attr ); ?>[]" value="<?php echo esc_attr( $carevna_term->slug ); ?>" <?php checked( in_array( $carevna_term->slug, $carevna_group['selected'], true ) ); ?>>
								<span><?php echo esc_html( mb_strtoupper( mb_substr( $carevna_term->name, 0, 1 ) ) . mb_substr( $carevna_term->name, 1 ) ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endforeach; ?>

			<?php $carevna_types = function_exists( 'carevna_listing_types' ) ? carevna_listing_types() : array(); ?>
			<?php if ( $carevna_types ) : ?>
				<fieldset class="filter-group">
					<legend class="filter-group__title">Vrsta nakita</legend>
					<div class="filter-group__options filter-group__options--chips-only">
						<?php foreach ( array( '' => 'Sve' ) + $carevna_types as $carevna_value => $carevna_label ) : ?>
							<label class="check check--radio" for="tip-<?php echo esc_attr( $carevna_value ? $carevna_value : 'sve' ); ?>">
								<input id="tip-<?php echo esc_attr( $carevna_value ? $carevna_value : 'sve' ); ?>" type="radio" name="tip" value="<?php echo esc_attr( $carevna_value ); ?>" <?php checked( carevna_filter_tip(), $carevna_value ); ?>>
								<span><?php echo esc_html( $carevna_label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>

			<?php if ( carevna_context_has_men() ) : ?>
				<fieldset class="filter-group">
					<legend class="filter-group__title">Za koga</legend>
					<div class="filter-group__options filter-group__options--chips-only">
						<?php foreach ( array( '' => 'Sve', 'nju' => 'Za nju', 'njega' => 'Za njega' ) as $carevna_value => $carevna_label ) : ?>
							<label class="check check--radio" for="za-<?php echo esc_attr( $carevna_value ? $carevna_value : 'sve' ); ?>">
								<input id="za-<?php echo esc_attr( $carevna_value ? $carevna_value : 'sve' ); ?>" type="radio" name="za" value="<?php echo esc_attr( $carevna_value ); ?>" <?php checked( carevna_filter_za(), $carevna_value ); ?>>
								<span><?php echo esc_html( $carevna_label ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				</fieldset>
			<?php endif; ?>

			<fieldset class="filter-group">
				<legend class="filter-group__title">Cena</legend>
				<div class="filter-group__options filter-group__options--chips-only">
					<?php foreach ( carevna_price_ranges() as $carevna_value => $carevna_label ) : ?>
						<label class="check check--radio" for="pr-<?php echo esc_attr( $carevna_value ); ?>">
							<input id="pr-<?php echo esc_attr( $carevna_value ); ?>" type="radio" name="price_range" value="<?php echo esc_attr( $carevna_value ); ?>" class="js-price-range" <?php checked( $carevna_range, $carevna_value ); ?>>
							<span><?php echo esc_html( $carevna_label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<div class="price-inputs">
					<label for="f-min">Od (din)<input id="f-min" class="input js-price-input" type="text" inputmode="numeric" name="min_price" placeholder="3.000" value="<?php echo esc_attr( $carevna_min ); ?>"></label>
					<span aria-hidden="true">–</span>
					<label for="f-max">Do (din)<input id="f-max" class="input js-price-input" type="text" inputmode="numeric" name="max_price" placeholder="8.000" value="<?php echo esc_attr( $carevna_max ); ?>"></label>
				</div>
			</fieldset>

			<fieldset class="filter-group">
				<legend class="filter-group__title">Sortiraj</legend>
				<div class="filter-group__options filter-group__options--list">
					<?php foreach ( $carevna_options as $carevna_key => $carevna_label ) : ?>
						<label class="radio" for="s-<?php echo esc_attr( $carevna_key ); ?>">
							<input id="s-<?php echo esc_attr( $carevna_key ); ?>" type="radio" name="orderby" value="<?php echo esc_attr( $carevna_key ); ?>" <?php checked( $carevna_orderby, $carevna_key ); ?>>
							<span><?php echo esc_html( $carevna_label ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
			</fieldset>
		</div>

		<div class="drawer__foot">
			<a class="btn btn--outline" href="<?php echo esc_url( carevna_listing_base_url() ); ?>">Poništi<span class="hide-mobile"> sve</span></a>
			<button type="submit" class="btn btn--dark">Prikaži proizvode</button>
		</div>
	</form>
</div>
