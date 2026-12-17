<?php
/**
 * Landing strana. part=hero (gore): hero i srodne strane, odmah posle njih idu svi proizvodi.
 * part=extras (posle liste proizvoda): (pokloni: budžet), najprodavanije, izbor po nameni.
 * Glavni proizvodi su gore, a dodatne opcije ispod (dec 2026).
 *
 * @package carevna
 *
 * @var array $args ['term' => WP_Term, 'config' => array, 'products' => array, 'title' => string, 'intro' => string, 'total' => int, 'part' => 'hero'|'extras']
 */

defined( 'ABSPATH' ) || exit;

$carevna_term     = $args['term'];
$carevna_config   = $args['config'];
$carevna_products = $args['products'];
$carevna_is_gift  = 'gift' === ( $carevna_config['type'] ?? 'shop' );
$carevna_url      = get_term_link( $carevna_term );
$carevna_total    = (int) $args['total'];
$carevna_part     = $args['part'] ?? 'hero';

if ( 'hero' === $carevna_part ) :

// Hero slika: slika kategorije iz podešavanja, ili kolaž od tri najprodavanija.
$carevna_hero_img = 0;
if ( ! empty( $carevna_config['image'] ) ) {
	$carevna_img_term = get_term_by( 'slug', $carevna_config['image'], 'product_cat' );
	$carevna_hero_img = $carevna_img_term ? (int) get_term_meta( $carevna_img_term->term_id, 'thumbnail_id', true ) : 0;
}
$carevna_collage = array();
if ( ! $carevna_hero_img ) {
	foreach ( array_slice( $carevna_products['hero'] ?: ( $carevna_products['best'] ?? array() ), 0, 3 ) as $carevna_id ) {
		$carevna_p = wc_get_product( $carevna_id );
		if ( $carevna_p && $carevna_p->get_image_id() ) {
			$carevna_collage[] = $carevna_p;
		}
	}
}
?>
<section class="lp-hero">
	<div class="container lp-hero__inner">
		<h1 class="lp-hero__title"><?php echo esc_html( $args['title'] ); ?></h1>
		<div class="lp-hero__media<?php echo $carevna_collage ? ' lp-hero__media--collage lp-hero__media--n' . count( $carevna_collage ) : ''; ?>">
			<?php
			if ( $carevna_hero_img ) {
				echo wp_get_attachment_image( $carevna_hero_img, 'large', false, array( 'alt' => $args['title'], 'fetchpriority' => 'high', 'loading' => 'eager' ) );
			} else {
				// Računar: kolaž (jedna velika i dve male). Telefon: jedna velika slika, prevlači se na sledeću.
				echo '<div class="lp-hero__track js-hero-track">';
				foreach ( $carevna_collage as $carevna_i => $carevna_p ) {
					printf(
						'<a class="lp-hero__tile" href="%s">%s</a>',
						esc_url( $carevna_p->get_permalink() ),
						wp_get_attachment_image( $carevna_p->get_image_id(), 'woocommerce_single', false, array( 'alt' => $carevna_p->get_name(), 'loading' => 0 === $carevna_i ? 'eager' : 'lazy' ) ) // phpcs:ignore WordPress.Security.EscapeOutput
					);
				}
				echo '</div>';
				if ( count( $carevna_collage ) > 1 ) {
					echo '<div class="lp-hero__dots" aria-hidden="true">' . str_repeat( '<span></span>', count( $carevna_collage ) ) . '</div>';
				}
			}
			?>
		</div>
		<?php $carevna_lead = $carevna_config['lead'] ?? wp_strip_all_tags( (string) $args['intro'] ); ?>
		<?php if ( $carevna_lead ) : ?>
			<p class="lp-hero__lead"><?php echo esc_html( $carevna_lead ); ?></p>
		<?php endif; ?>
		<div class="lp-hero__actions">
			<a class="btn btn--dark" href="#proizvodi"><?php echo esc_html( $carevna_is_gift ? 'Pogledaj sve poklone' : 'Pogledaj sve modele' ); ?> <span class="lp-hero__count">(<?php echo esc_html( number_format( $carevna_total, 0, ',', '.' ) ); ?>)</span></a>
			<?php if ( $carevna_is_gift ) : ?>
				<a class="text-link" href="#budzet">Izaberi po budžetu</a>
			<?php elseif ( ! empty( $carevna_config['picks'] ) ) : ?>
				<a class="text-link" href="#izbor">Pomozi mi da izaberem</a>
			<?php endif; ?>
		</div>
	</div>
</section>

<div class="container shop-intro lp-chips">
	<div class="chips chips--scroll" role="group" aria-label="Srodne strane">
		<?php foreach ( carevna_quick_chips() as $carevna_chip ) : ?>
			<a class="chip<?php echo $carevna_chip['active'] ? ' is-active' : ''; ?>" href="<?php echo esc_url( $carevna_chip['url'] ); ?>" <?php echo $carevna_chip['active'] ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $carevna_chip['label'] ); ?></a>
		<?php endforeach; ?>
	</div>
</div>

<?php
endif; // hero

if ( 'extras' !== $carevna_part ) {
	return;
}
?>

<?php if ( $carevna_is_gift && ! empty( $carevna_config['budgets'] ) && ! is_wp_error( $carevna_url ) ) : ?>
	<section class="lp-section lp-budget" id="budzet">
		<div class="container">
			<div class="lp-section__head">
				<h2 class="lp-section__title">Kreni od budžeta</h2>
				<p class="lp-section__text">Svaki poklon stiže spakovan, sa karticom i porukom koju ti napišeš.</p>
			</div>
			<div class="gifts__grid lp-budget__grid">
				<?php foreach ( $carevna_config['budgets'] as $carevna_budget ) : ?>
					<a class="gift-card" href="<?php echo esc_url( add_query_arg( 'max_price', (int) $carevna_budget, $carevna_url ) ); ?>">
						<span class="gift-card__top">
							<span class="gift-card__eyebrow">do</span>
							<span class="gift-card__amount"><?php echo esc_html( number_format( (int) $carevna_budget, 0, ',', '.' ) ); ?></span>
							<span class="gift-card__unit">din</span>
						</span>
						<span class="gift-card__btn hide-mobile">Pogledaj</span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $carevna_products['best'] ) ) : ?>
	<section class="lp-section">
		<div class="container">
			<div class="lp-section__head lp-section__head--row">
				<h2 class="lp-section__title"><?php echo esc_html( $carevna_config['best'] ?? 'Najprodavanije' ); ?></h2>
				<a class="text-link hide-mobile" href="#proizvodi">Pogledaj sve</a>
			</div>
			<?php carevna_landing_row( $carevna_products['best'] ); ?>
		</div>
	</section>
<?php endif; ?>

<?php
$carevna_picks = array();
foreach ( (array) ( $carevna_config['picks'] ?? array() ) as $carevna_i => $carevna_pick ) {
	if ( count( $carevna_products['picks'][ $carevna_i ] ?? array() ) >= 2 ) {
		$carevna_picks[] = array( $carevna_pick, $carevna_products['picks'][ $carevna_i ] );
	}
}
?>
<?php if ( $carevna_picks ) : ?>
	<section class="lp-section lp-picks" id="izbor">
		<div class="container">
			<div class="lp-section__head">
				<p class="script-label"><?php echo esc_html( $carevna_is_gift ? 'ne znaš šta da joj kupiš?' : 'pomoć pri izboru' ); ?></p>
				<h2 class="lp-section__title"><?php echo esc_html( $carevna_is_gift ? 'Ideje za poklon' : 'Izaberi po prilici' ); ?></h2>
			</div>
			<?php foreach ( $carevna_picks as $carevna_row ) : ?>
				<div class="lp-pick">
					<div class="lp-pick__head">
						<h3 class="lp-pick__title"><?php echo esc_html( $carevna_row[0]['title'] ); ?></h3>
						<p class="lp-pick__text"><?php echo esc_html( $carevna_row[0]['text'] ); ?></p>
					</div>
					<?php carevna_landing_row( $carevna_row[1], 'h4' ); ?>
				</div>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>
