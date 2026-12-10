<?php
/**
 * Landing strana, posle svih proizvoda: "uz šta ide" (vrsta nakita) ili pakovanje i koraci (pokloni).
 *
 * @package carevna
 *
 * @var array $args ['term' => WP_Term, 'config' => array, 'products' => array]
 */

defined( 'ABSPATH' ) || exit;

$carevna_config   = $args['config'];
$carevna_products = $args['products'];
$carevna_with     = $carevna_config['with'] ?? array();
$carevna_with_t   = ! empty( $carevna_with['cat'] ) ? get_term_by( 'slug', $carevna_with['cat'], 'product_cat' ) : null;
?>
<?php if ( $carevna_with_t && count( $carevna_products['with'] ?? array() ) >= 2 ) : ?>
	<section class="lp-section lp-with">
		<div class="container">
			<div class="lp-section__head lp-section__head--row">
				<div>
					<h2 class="lp-section__title"><?php echo esc_html( $carevna_with['title'] ); ?></h2>
					<p class="lp-section__text"><?php echo esc_html( $carevna_with['text'] ); ?></p>
				</div>
				<a class="btn btn--outline hide-mobile" href="<?php echo esc_url( get_term_link( $carevna_with_t ) ); ?>"><?php echo esc_html( $carevna_with['link'] ); ?></a>
			</div>
			<?php carevna_landing_row( $carevna_products['with'] ); ?>
			<a class="btn btn--outline btn--block show-mobile lp-with__more" href="<?php echo esc_url( get_term_link( $carevna_with_t ) ); ?>"><?php echo esc_html( $carevna_with['link'] ); ?></a>
		</div>
	</section>
<?php endif; ?>

<?php if ( 'gift' === ( $carevna_config['type'] ?? '' ) ) : ?>
	<section class="lp-section lp-steps">
		<div class="container lp-steps__inner">
			<div class="lp-steps__wrap">
				<svg width="64" height="54" viewBox="0 0 120 100" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="30" y="44" width="60" height="44" rx="2"/><path d="M26 44h68M60 44v44"/><path d="M60 44c-6-12-20-14-20-6 0 6 20 6 20 6zM60 44c6-12 20-14 20-6 0 6-20 6-20 6z"/></svg>
				<h2 class="lp-steps__title">Stiže spakovano kao poklon</h2>
				<p>Kutijica, mašnica i kartica sa tvojom porukom. Bez doplate, uz svaku porudžbinu.</p>
			</div>
			<ol class="lp-steps__list">
				<li><strong>Izaberi nakit</strong><span>Ako ne znaš njen stil, uzmi ogrlicu sa malim priveskom ili male alke.</span></li>
				<li><strong>Napiši poruku</strong><span>U porudžbini upiši šta želiš da joj poručiš, a mi poruku stavimo na karticu u kutijici.</span></li>
				<li><strong>Plati kad stigne</strong><span>Paket stiže za <?php echo esc_html( function_exists( 'carevna_opt' ) && carevna_opt( 'delivery_time' ) ? carevna_opt( 'delivery_time' ) : '2–3 radna dana' ); ?>, plaćaš kuriru. Ako joj se ne svidi, ima 14 dana za povrat.</span></li>
			</ol>
		</div>
	</section>
<?php endif; ?>
