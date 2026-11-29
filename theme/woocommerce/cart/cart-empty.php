<?php
/**
 * Prazna korpa.
 *
 * @package carevna
 * @version 7.0.1
 */

defined( 'ABSPATH' ) || exit;

carevna_breadcrumb();
?>
<div class="page-bar">
	<div class="container page-bar__inner">
		<h1 class="page-bar__h1">Korpa</h1>
		<span class="page-bar__count"><?php echo esc_html( carevna_count_products( 0 ) ); ?></span>
	</div>
</div>

<section class="container cart-empty">
	<?php do_action( 'woocommerce_cart_is_empty' ); ?>
	<div class="cart-empty__box">
		<p class="cart-empty__title">Korpa je prazna</p>
		<p class="cart-empty__text">Pogledaj najomiljenije komade ili poklone po budžetu.</p>
		<?php if ( wc_get_page_id( 'shop' ) > 0 ) : ?>
			<a class="btn btn--dark" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>">Pogledaj nakit</a>
		<?php endif; ?>
	</div>
</section>

<?php
get_template_part(
	'template-parts/cart/upsell',
	null,
	array(
		'products' => carevna_cart_empty_products(),
		'script'   => 'za početak',
		'title'    => 'Najomiljenije',
	)
);
