<?php
/**
 * Zaglavlje: traka, header (desktop + mobilni), meni.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;
$carevna_count = carevna_cart_count();
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#FFFCF9">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Preskoči na sadržaj</a>
<?php
if ( function_exists( 'carevna_is_checkout_flow' ) && carevna_is_checkout_flow() ) {
	get_template_part( 'template-parts/checkout/header' );
	return;
}
?>

<div class="announce">
	<div class="container announce__inner">
		<span>Plaćanje pouzećem</span>
		<span class="announce__sep" aria-hidden="true">|</span>
		<span class="announce__desktop">Besplatna dostava od <?php echo esc_html( carevna_free_shipping_label() ); ?> din</span>
		<span class="announce__sep announce__desktop" aria-hidden="true">|</span>
		<span>Poklon pakovanje gratis</span>
	</div>
</div>

<header class="site-header">
	<div class="container site-header__bar">
		<div class="site-header__side site-header__side--left">
			<button type="button" class="hdr-icon hdr-mobile js-menu-open" aria-controls="mobile-menu" aria-expanded="false" aria-label="Otvori meni"><?php echo carevna_icon( 'menu', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<button type="button" class="hdr-link hdr-desktop js-search-toggle" aria-controls="search-panel" aria-expanded="false"><?php echo carevna_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Pretraga</button>
			<a class="hdr-link hdr-desktop" href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Pitaj na Viberu</a>
		</div>

		<?php carevna_logo( 'header' ); ?>

		<div class="site-header__side site-header__side--right">
			<button type="button" class="hdr-icon hdr-mobile hdr-search js-search-toggle" aria-controls="search-panel" aria-expanded="false" aria-label="Pretraga"><?php echo carevna_icon( 'search', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
			<a class="hdr-link hdr-desktop" href="<?php echo esc_url( carevna_page_url( 'omiljeno' ) ); ?>"><?php echo carevna_icon( 'heart' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Omiljeno</a>
			<a class="hdr-link hdr-cart" href="<?php echo esc_url( carevna_cart_url() ); ?>" aria-label="Korpa, <?php echo esc_attr( carevna_count_products( $carevna_count ) ); ?>">
				<?php echo carevna_icon( 'bag', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				<span class="hdr-desktop">Korpa (<span class="js-cart-count"><?php echo (int) $carevna_count; ?></span>)</span>
				<span class="hdr-cart__badge hdr-mobile js-cart-count" <?php echo $carevna_count ? '' : 'hidden'; ?>><?php echo (int) $carevna_count; ?></span>
			</a>
		</div>
	</div>

	<nav class="main-nav container" aria-label="Glavni meni">
		<?php carevna_menu( 'primary', 'main-nav__list' ); ?>
	</nav>

	<div id="search-panel" class="search-panel" hidden>
		<form class="container search-panel__form" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<label class="screen-reader-text" for="search-q">Pretraga</label>
			<?php echo carevna_icon( 'search', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<input id="search-q" type="search" name="s" placeholder="Šta tražiš? npr. ogrlica srce" value="<?php echo esc_attr( get_search_query() ); ?>" autocomplete="off">
			<input type="hidden" name="post_type" value="product">
			<button type="submit" class="btn btn--dark btn--sm">Traži</button>
		</form>
	</div>
</header>

<div id="mobile-menu" class="mobile-menu" hidden>
	<div class="mobile-menu__top">
		<button type="button" class="hdr-icon js-menu-close" aria-label="Zatvori meni"><?php echo carevna_icon( 'close', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
		<?php carevna_logo( 'mobile' ); ?>
		<a class="hdr-icon" href="<?php echo esc_url( carevna_cart_url() ); ?>" aria-label="Korpa"><?php echo carevna_icon( 'bag', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
	</div>
	<div class="mobile-menu__body">
		<form class="mobile-menu__search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php echo carevna_icon( 'search', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			<label class="screen-reader-text" for="search-m">Pretraga</label>
			<input id="search-m" type="search" name="s" placeholder="Pretraga">
			<input type="hidden" name="post_type" value="product">
		</form>
		<nav aria-label="Glavni meni">
			<?php carevna_menu( 'primary', 'mobile-menu__list' ); ?>
		</nav>
		<?php
		$carevna_gifts = get_term_by( 'slug', 'pokloni', 'product_cat' );
		if ( $carevna_gifts ) :
			$carevna_gift_img = (int) get_term_meta( $carevna_gifts->term_id, 'thumbnail_id', true );
			if ( ! $carevna_gift_img ) {
				// Kategorija nema svoju sliku: fotka najprodavanijeg poklona do 4.000 din (inače bi ostao prazan box).
				$carevna_gift_ids = wc_get_products( array( 'category' => array( 'pokloni' ), 'status' => 'publish', 'stock_status' => 'instock', 'limit' => 1, 'orderby' => 'popularity', 'max_price' => 4000, 'return' => 'ids' ) );
				$carevna_gift_p   = $carevna_gift_ids ? wc_get_product( (int) $carevna_gift_ids[0] ) : null;
				$carevna_gift_img = $carevna_gift_p ? (int) $carevna_gift_p->get_image_id() : 0;
			}
			?>
			<a class="mobile-menu__gift" href="<?php echo esc_url( add_query_arg( 'max_price', 4000, get_term_link( $carevna_gifts ) ) ); ?>">
				<?php
				if ( $carevna_gift_img ) {
					echo wp_get_attachment_image( $carevna_gift_img, 'medium_large', false, array( 'alt' => '' ) );
				}
				?>
				<span class="mobile-menu__gift-text"><span class="eyebrow">Pokloni</span><span class="mobile-menu__gift-title">Do 4.000 dinara</span></span>
			</a>
		<?php endif; ?>
		<div class="mobile-menu__links">
			<a href="<?php echo esc_url( carevna_page_url( 'blog' ) ); ?>">Blog</a>
			<a href="<?php echo esc_url( carevna_page_url( 'kontakt' ) ); ?>">Kontakt</a>
			<a href="<?php echo esc_url( carevna_page_url( 'o-nama' ) ); ?>">O nama</a>
			<a href="<?php echo esc_url( carevna_page_url( 'omiljeno' ) ); ?>">Omiljeno</a>
		</div>
	</div>
	<div class="mobile-menu__foot">
		<a class="btn btn--dark btn--block" href="<?php echo esc_url( carevna_viber_url() ); ?>"><?php echo carevna_icon( 'chat' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>Pitaj nas na Viberu</a>
		<p class="mobile-menu__note">Plaćanje pouzećem · Povrat 14 dana</p>
	</div>
</div>
