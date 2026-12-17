<?php
/**
 * Info kolona: bedž, naslov, materijal, recenzije, cena, izbor varijante, dugme, poverenje, harmonika, "Stilizuj uz".
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$product   = $args['product'];
$badge     = function_exists( 'carevna_product_badge' ) ? carevna_product_badge( $product ) : '';
$material  = function_exists( 'carevna_product_material' ) ? carevna_product_material( $product ) : '';
$variation = carevna_variation_attribute( $product );
$map       = $variation ? carevna_variation_map( $product, $variation['taxonomy'] ) : array();
$hints     = carevna_variation_hints();
$selected  = $variation ? $variation['default'] : '';
$on_sale   = ! $variation && $product->is_on_sale() && $product->get_regular_price();
$price     = $variation && isset( $map[ $selected ] ) ? $map[ $selected ]['price'] : ( $on_sale ? carevna_format_price( (float) $product->get_price() ) : wp_strip_all_tags( carevna_card_price( $product ) ) );
$var_id    = $variation && isset( $map[ $selected ] ) ? $map[ $selected ]['id'] : 0;
$is_ring   = $variation && 'pa_velicina' === $variation['taxonomy'];
$in_stock  = $product->is_in_stock();
$delivery  = carevna_opt( 'delivery_time' );
$quality   = function_exists( 'carevna_quality_points' ) ? carevna_quality_points( $product ) : array();

$accordion = array(
	'opis'    => array( 'Opis', '' ),
	'spec'    => array( 'Specifikacije', '' ),
	'dostava' => array( 'Dostava i plaćanje', '' ),
	'povrat'  => array( 'Povrat i zamena', '' ),
	'nega'    => array( 'Nega nakita', '' ),
);
?>
<div class="pdp-info">
	<div class="pdp-info__head">
		<?php if ( $badge ) : ?>
			<span class="pdp-info__badge"><?php echo esc_html( $badge ); ?></span>
		<?php endif; ?>
		<h1 class="pdp-info__title"><?php the_title(); ?></h1>
		<?php if ( $material ) : ?>
			<p class="pdp-info__material"><?php echo esc_html( $material ); ?></p>
		<?php endif; ?>
		<?php if ( $quality ) : ?>
			<ul class="pdp-quality" aria-label="Kvalitet">
				<?php foreach ( $quality as $point ) : ?>
					<li><?php echo carevna_icon( $point[0], 15, array( 'stroke' => 'var(--c-accent)' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $point[1] ); ?></li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
		<a class="pdp-info__reviews" href="#recenzije"><?php echo esc_html( carevna_review_summary( $product ) ); ?></a>
		<div class="pdp-info__price-row">
			<?php if ( $on_sale ) : ?>
				<p class="pdp-info__price pdp-info__price--sale"><span class="js-price"><?php echo esc_html( $price ); ?></span><s><?php echo esc_html( carevna_format_price( (float) $product->get_regular_price() ) ); ?></s></p>
			<?php else : ?>
				<p class="pdp-info__price js-price"><?php echo esc_html( $price ); ?></p>
			<?php endif; ?>
			<p class="pdp-info__cod"><span class="hide-mobile">Plaćaš pouzećem, kad paket stigne.</span><span class="show-mobile">Plaćaš pouzećem</span></p>
			<p class="pdp-info__stock<?php echo $in_stock ? '' : ' is-out'; ?>"><span aria-hidden="true"></span><?php echo esc_html( $in_stock ? 'Na stanju · šaljemo za ' . $delivery : 'Trenutno nema na stanju' ); ?></p>
		</div>
	</div>

	<form class="pdp-form js-pdp-form" action="<?php echo esc_url( $product->get_permalink() ); ?>" method="post" enctype="multipart/form-data"
		data-name="<?php echo esc_attr( $product->get_name() ); ?>"
		data-variations="<?php echo esc_attr( wp_json_encode( $map ) ); ?>"
		data-hints="<?php echo esc_attr( wp_json_encode( $hints ) ); ?>">

		<?php if ( $variation ) : ?>
			<fieldset class="pdp-variant<?php echo $is_ring ? ' pdp-variant--ring' : ''; ?>">
				<div class="pdp-variant__head">
					<legend class="pdp-variant__title"><?php echo esc_html( $is_ring ? 'Veličina' : $variation['label'] ); ?></legend>
					<a class="pdp-variant__guide" href="<?php echo esc_attr( $is_ring ? '#vodic-velicina' : '#vodic-duzina' ); ?>">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 15l12-12 6 6-12 12z"/><path d="M7 11l2 2M10 8l2 2M13 5l2 2"/></svg>
						<span class="hide-mobile"><?php echo esc_html( $is_ring ? 'Koja veličina mi treba?' : 'Koja dužina mi treba?' ); ?></span>
						<span class="show-mobile">Koja mi treba?</span>
					</a>
				</div>
				<div class="pdp-variant__options">
					<?php foreach ( $variation['terms'] as $term ) : ?>
						<?php
						$available = isset( $map[ $term->slug ] ) && $map[ $term->slug ]['inStock'];
						$input_id  = 'v-' . $term->slug;
						?>
						<label class="size-chip<?php echo $available ? '' : ' is-disabled'; ?>" for="<?php echo esc_attr( $input_id ); ?>">
							<input id="<?php echo esc_attr( $input_id ); ?>" type="radio" name="attribute_<?php echo esc_attr( $variation['taxonomy'] ); ?>" value="<?php echo esc_attr( $term->slug ); ?>" class="js-variant" <?php checked( $selected, $term->slug ); ?> <?php disabled( ! $available ); ?> data-label="<?php echo esc_attr( $term->name ); ?>">
							<span><?php echo esc_html( $term->name ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<p class="pdp-variant__hint js-hint"><?php echo esc_html( $hints[ $selected ] ?? ( $is_ring ? 'Ako si između dve veličine, uzmi veću.' : '' ) ); ?></p>
			</fieldset>
			<input type="hidden" name="variation_id" class="js-variation-id" value="<?php echo (int) $var_id; ?>">
		<?php endif; ?>

		<input type="hidden" name="add-to-cart" value="<?php echo (int) $product->get_id(); ?>">
		<input type="hidden" name="product_id" value="<?php echo (int) $product->get_id(); ?>">
		<input type="hidden" name="quantity" value="1">

		<div class="pdp-actions">
			<?php if ( $in_stock ) : ?>
				<button type="submit" class="btn btn--dark pdp-actions__add js-add">Dodaj u korpu · <span class="js-price"><?php echo esc_html( $price ); ?></span></button>
			<?php else : ?>
				<button type="button" class="btn btn--dark pdp-actions__add" disabled>Trenutno nema na stanju</button>
			<?php endif; ?>
			<a class="btn btn--outline pdp-actions__added js-added" href="<?php echo esc_url( wc_get_cart_url() ); ?>" hidden>
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Dodato · Pogledaj korpu
			</a>
			<button type="button" class="pdp-actions__wish wish-btn js-wish hide-mobile" data-product="<?php echo esc_attr( $product->get_id() ); ?>" aria-pressed="false" aria-label="Dodaj u omiljeno"><?php echo carevna_icon( 'heart', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		</div>
		<p class="pdp-form__error js-add-error" role="alert" hidden></p>
	</form>

	<a class="pdp-info__viber" href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat', 18, array( 'stroke' => 'var(--c-accent)' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Imaš pitanje? Piši nam na Viberu</a>

	<ul class="pdp-trust">
		<li><?php echo carevna_icon( 'cash', 18, array( 'stroke' => 'var(--c-accent)' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Plaćanje pouzećem</li>
		<li><?php echo carevna_icon( 'clock', 18, array( 'stroke' => 'var(--c-accent)' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Šaljemo za <?php echo esc_html( $delivery ); ?></li>
		<li><?php echo carevna_icon( 'gift', 18, array( 'stroke' => 'var(--c-accent)' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Poklon kutijica gratis</li>
		<li><?php echo carevna_icon( 'return', 18, array( 'stroke' => 'var(--c-accent)' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Povrat 14 dana, bez objašnjavanja</li>
		<li><?php echo carevna_icon( 'truck', 18, array( 'stroke' => 'var(--c-accent)' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Besplatna dostava od <?php echo esc_html( carevna_free_shipping_label() ); ?> din</li>
	</ul>

	<div class="accordion">
		<details class="accordion__item" open>
			<summary class="accordion__head">Opis<?php echo carevna_icon( 'right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
			<div class="accordion__body">
				<?php
				// Opis je pun tekst; kratki opis samo ako opisa nema (kod Linea proizvoda je kratki = prva rečenica opisa).
				if ( '' !== trim( wp_strip_all_tags( $product->get_description() ) ) ) {
					the_content();
				} else {
					echo wp_kses_post( wpautop( $product->get_short_description() ) );
				}
				?>
			</div>
		</details>
		<details class="accordion__item">
			<summary class="accordion__head">Kvalitet i sertifikat<?php echo carevna_icon( 'right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
			<div class="accordion__body">
				<?php foreach ( $quality as $point ) : ?>
					<p><strong><?php echo esc_html( $point[1] ); ?>.</strong> <?php echo esc_html( $point[2] ); ?></p>
				<?php endforeach; ?>
				<p><strong>Sertifikat uz svaki komad.</strong> Nakit stiže u Carevna poklon kutijici, sa sertifikatom kvaliteta.</p>
			</div>
		</details>
		<details class="accordion__item">
			<summary class="accordion__head">Specifikacije<?php echo carevna_icon( 'right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
			<div class="accordion__body">
				<?php foreach ( carevna_spec_lines( $product ) as $line ) : ?>
					<p><?php echo esc_html( $line ); ?></p>
				<?php endforeach; ?>
			</div>
		</details>
		<details class="accordion__item">
			<summary class="accordion__head">Dostava i plaćanje<?php echo carevna_icon( 'right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
			<div class="accordion__body">
				<p>Plaćaš pouzećem, kuriru kad paket stigne.</p>
				<p>Šaljemo širom Srbije, paket stiže za <?php echo esc_html( $delivery ); ?>. Dostava je besplatna za porudžbine od <?php echo esc_html( carevna_free_shipping_label() ); ?> din.</p>
			</div>
		</details>
		<details class="accordion__item">
			<summary class="accordion__head">Povrat i zamena<?php echo carevna_icon( 'right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
			<div class="accordion__body">
				<p>Imaš 14 dana da vratiš ili zameniš nakit, bez objašnjavanja. Javi nam se na Viber ili email i šaljemo ti uputstvo.</p>
			</div>
		</details>
		<details class="accordion__item">
			<summary class="accordion__head">Nega nakita<?php echo carevna_icon( 'right', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
			<div class="accordion__body">
				<?php if ( in_array( 'voda', array_map( 'strval', (array) $product->get_meta( '_carevna_kvalitet' ) ), true ) ) : ?>
					<p>Hirurški čelik sme da se kvasi i ne tamni. Posle mora ili bazena samo ga isperi čistom vodom i obriši, a čuvaj ga u kutijici da se ne ogrebe.</p>
				<?php else : ?>
					<p>Skini nakit pre tuširanja, bazena i parfema i čuvaj ga u kutijici da se ne ogrebe. Srebro koje potamni prebriši mekom krpicom.</p>
				<?php endif; ?>
			</div>
		</details>
	</div>

	<?php $style_with = carevna_style_with( $product ); ?>
	<?php if ( $style_with ) : ?>
		<div class="style-with">
			<p class="style-with__title">Stilizuj uz</p>
			<div class="style-with__grid">
				<?php foreach ( $style_with as $item ) : ?>
					<a class="style-with__item" href="<?php echo esc_url( $item->get_permalink() ); ?>">
						<span class="style-with__img"><?php echo $item->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
						<span class="style-with__name"><?php echo esc_html( $item->get_name() ); ?></span>
						<span class="style-with__price"><?php echo wp_kses_post( carevna_card_price( $item ) ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</div>
