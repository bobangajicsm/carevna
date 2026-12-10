<?php
/**
 * Početna: hero, trust, kategorije, najomiljenije, poruka brenda, pokloni po budžetu,
 * recenzije, "nosi se ovako", newsletter.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

get_header();

$carevna_shop  = function_exists( 'wc_get_page_id' ) ? get_permalink( wc_get_page_id( 'shop' ) ) : home_url( '/' );
$carevna_gifts = get_term_by( 'slug', 'pokloni', 'product_cat' );
$carevna_gift_url = $carevna_gifts ? get_term_link( $carevna_gifts ) : $carevna_shop;
?>
<main id="main" class="site-main home">

	<!-- Hero (Kendra Scott): predmet na materijalu preko celog ekrana, nakit desno, tekst levo -->
	<section class="hero2" aria-label="Naslovna">
		<picture class="hero2__media">
			<source media="(max-width: 959px)" srcset="<?php echo esc_url( carevna_home_src( 'hero_mobile', 'hero-mobile.jpg' ) ); ?>">
			<img src="<?php echo esc_url( carevna_home_src( 'hero', 'hero-desktop.jpg' ) ); ?>" alt="Zlatni prsten sa rozim kamenovima na lanenoj tkanini" width="2400" height="1200" fetchpriority="high" loading="eager">
		</picture>
		<div class="hero2__veil" aria-hidden="true"></div>
		<div class="container hero2__inner">
			<div class="hero2__text">
				<h1 class="hero2__title">Osećaj se kao <em>carevna.</em></h1>
				<p class="hero2__lead"><span class="hide-mobile">Nakit koji sija svaki dan: ogrlice, minđuše, narukvice i prstenje. </span>Stiže u poklon kutijici, bez doplate.</p>
				<div class="hero2__actions">
					<a class="btn btn--dark hero2__cta" href="<?php echo esc_url( $carevna_shop ); ?>">Pogledaj nakit</a>
					<a class="text-link" href="<?php echo esc_url( add_query_arg( 'max_price', 2000, $carevna_gift_url ) ); ?>">Pokloni do 2.000 din</a>
				</div>
			</div>
		</div>
	</section>

	<?php carevna_trust_strip(); ?>

	<!-- Kategorije (Monica Vinader): slika, naziv ispod, dugme ispod reda; na hover nakit na modelu -->
	<?php $carevna_tiles = carevna_home_category_tiles(); ?>
	<?php if ( $carevna_tiles ) : ?>
		<section class="cats2" aria-label="Kategorije">
			<div class="container">
				<div class="cats2__head">
					<h2 class="cats2__title">Kupuj po kategoriji</h2>
					<div class="cats2__arrows hide-mobile">
						<button type="button" class="js-row-prev" aria-label="Prethodne kategorije"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg></button>
						<button type="button" class="js-row-next" aria-label="Sledeće kategorije"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
					</div>
				</div>
				<div class="cats2__row js-row">
					<?php foreach ( $carevna_tiles as $carevna_tile ) : ?>
						<a class="cat2" href="<?php echo esc_url( $carevna_tile[1] ); ?>">
							<span class="cat2__media">
								<?php echo wp_get_attachment_image( $carevna_tile[2], 'woocommerce_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
								<?php
								if ( $carevna_tile[3] ) {
									echo wp_get_attachment_image( $carevna_tile[3], 'woocommerce_thumbnail', false, array( 'alt' => '', 'loading' => 'lazy', 'class' => 'cat2__hover' ) );
								}
								?>
							</span>
							<span class="cat2__label"><?php echo esc_html( $carevna_tile[0] ); ?></span>
						</a>
					<?php endforeach; ?>
				</div>
				<a class="btn btn--outline cats2__all" href="<?php echo esc_url( $carevna_shop ); ?>">Pogledaj sav nakit <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
			</div>
		</section>
	<?php endif; ?>

	<!-- Po materijalu: cela pločica je fotka, samo naslov -->
	<section class="mats2" aria-label="Po materijalu">
		<div class="container mats2__inner">
			<div class="mats2__intro">
				<p class="script-label">izaberi po materijalu</p>
				<h2 class="mats2__title">Čelik, srebro ili zlato?</h2>
			</div>
			<?php foreach ( carevna_home_material_tiles() as $carevna_mat ) : ?>
				<a class="mat2" href="<?php echo esc_url( $carevna_mat[1] ); ?>">
					<img src="<?php echo esc_url( $carevna_mat[2] ); ?>" alt="" loading="lazy" width="800" height="800">
					<span class="mat2__label"><?php echo esc_html( $carevna_mat[0] ); ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- Najomiljenije -->
	<?php $carevna_featured = carevna_home_featured(); ?>
	<?php if ( $carevna_featured ) : ?>
		<section class="home-best">
			<div class="container">
				<div class="section-intro">
					<p class="script-label">ovo se nosi</p>
					<h2 class="section-intro__title">Najomiljenije</h2>
					<p class="section-intro__text">Komadi koje nosiš svaki dan i koje najčešće poklanjamo.</p>
				</div>
				<?php
				wc_set_loop_prop( 'carevna_heading', 'h3' );
				woocommerce_product_loop_start();
				foreach ( $carevna_featured as $carevna_product ) {
					$GLOBALS['product'] = $carevna_product; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
					wc_get_template_part( 'content', 'product' );
				}
				woocommerce_product_loop_end();
				wc_set_loop_prop( 'carevna_heading', 'h2' );
				?>
				<p class="home-best__hint show-mobile">Prevuci fotku da vidiš drugu fotku ili video.</p>
				<div class="home-best__more">
					<a class="btn btn--outline" href="<?php echo esc_url( $carevna_shop ); ?>">Pogledaj<span class="hide-mobile"> sav nakit</span><span class="show-mobile"> sve</span></a>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<!-- Poruka brenda -->
	<section class="brand-msg">
		<?php echo carevna_home_image( 'brand', 'full', array( 'class' => 'brand-msg__img', 'alt' => '', 'sizes' => '100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
		<div class="brand-msg__shade" aria-hidden="true"></div>
		<div class="container brand-msg__inner">
			<div class="brand-msg__text">
				<p class="brand-msg__l1">nakit koji se</p>
				<p class="brand-msg__l2">ne čuva</p>
				<p class="brand-msg__l3">za posebne prilike</p>
				<p class="brand-msg__lead"><span class="hide-mobile">Biramo komade koje nosiš svaki dan: na posao, na kafu, na slavu. I na posebne prilike, naravno.</span><span class="show-mobile">Na posao, na kafu, na slavu. I na posebne prilike, naravno.</span></p>
				<a class="btn btn--light" href="<?php echo esc_url( $carevna_shop ); ?>">Pogledaj nakit</a>
			</div>
		</div>
	</section>

	<!-- Pokloni po budžetu -->
	<section class="gifts">
		<div class="container">
			<div class="section-intro">
				<p class="script-label">ne znaš šta da joj kupiš?</p>
				<h2 class="section-intro__title">Poklon za svaki budžet</h2>
				<p class="section-intro__text"><span class="hide-mobile">Kreni od budžeta. </span>Svaki poklon stiže spakovan, sa porukom koju ti napišeš.</p>
			</div>
			<div class="gifts__grid">
				<?php foreach ( array( 2000, 4000, 6000 ) as $carevna_budget ) : ?>
					<a class="gift-card" href="<?php echo esc_url( add_query_arg( 'max_price', $carevna_budget, $carevna_gift_url ) ); ?>">
						<span class="gift-card__top">
							<span class="gift-card__eyebrow"><span class="hide-mobile">Pokloni </span>do</span>
							<span class="gift-card__amount"><?php echo esc_html( number_format( $carevna_budget, 0, ',', '.' ) ); ?></span>
							<span class="gift-card__unit"><span class="hide-mobile">dinara</span><span class="show-mobile">din</span></span>
						</span>
						<span class="gift-card__btn hide-mobile">Pogledaj</span>
					</a>
				<?php endforeach; ?>
				<div class="gift-wrap">
					<svg width="64" height="54" viewBox="0 0 120 100" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="30" y="44" width="60" height="44" rx="2"/><path d="M26 44h68M60 44v44"/><path d="M60 44c-6-12-20-14-20-6 0 6 20 6 20 6zM60 44c6-12 20-14 20-6 0 6-20 6-20 6z"/></svg>
					<span class="gift-wrap__text">
						<span class="gift-wrap__title">Spakovano kao poklon</span>
						<span class="gift-wrap__lead">Kutijica, mašnica i kartica sa tvojom porukom. Bez doplate<span class="hide-mobile">, uz svaku porudžbinu</span>.</span>
					</span>
				</div>
			</div>
			<?php $carevna_gift_pages = function_exists( 'carevna_nav_children' ) ? carevna_nav_children( 'pokloni' ) : array(); ?>
			<?php if ( $carevna_gift_pages ) : ?>
				<p class="gifts__more">Ideje za poklon:
					<?php foreach ( $carevna_gift_pages as $carevna_gift_page ) : ?>
						<a href="<?php echo esc_url( get_term_link( $carevna_gift_page ) ); ?>"><?php echo esc_html( $carevna_gift_page->name ); ?></a><span aria-hidden="true"> · </span>
					<?php endforeach; ?>
					<a href="<?php echo esc_url( $carevna_gift_url ); ?>">Svi pokloni</a>
				</p>
			<?php endif; ?>
		</div>
	</section>

	<!-- Recenzije -->
	<?php get_template_part( 'template-parts/home/reviews' ); ?>

	<!-- Nosi se ovako -->
	<?php
	$carevna_insta = carevna_opt( 'instagram' ) ? carevna_opt( 'instagram' ) : 'https://www.instagram.com/';
	$carevna_tiktok = carevna_opt( 'tiktok' ) ? carevna_opt( 'tiktok' ) : 'https://www.tiktok.com/';
	$carevna_posts = array(
		array( 'insta_1', $carevna_insta, '', 'Objava na Instagramu' ),
		array( 'insta_2', $carevna_insta, 'Reel', 'Reel na Instagramu' ),
		array( 'insta_3', $carevna_insta, '', 'Objava na Instagramu' ),
		array( 'insta_4', $carevna_tiktok, 'TikTok', 'Video na TikToku' ),
	);
	?>
	<section class="social">
		<div class="container">
			<div class="section-intro">
				<p class="script-label">taguj nas, rado delimo</p>
				<h2 class="section-intro__title">Nosi se ovako</h2>
				<a class="text-link hide-mobile" href="<?php echo esc_url( $carevna_insta ); ?>" target="_blank" rel="noopener">@carevna.rs na Instagramu i TikToku</a>
			</div>
			<div class="social__grid">
				<?php foreach ( $carevna_posts as $carevna_post ) : ?>
					<a class="social__item" href="<?php echo esc_url( $carevna_post[1] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( $carevna_post[3] ); ?>">
						<?php echo carevna_home_image( $carevna_post[0], 'medium_large', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 959px) 50vw, 25vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<?php if ( $carevna_post[2] ) : ?>
							<span class="social__play" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
							<span class="social__tag"><?php echo esc_html( $carevna_post[2] ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>
			<a class="text-link social__mobile-link show-mobile" href="<?php echo esc_url( $carevna_insta ); ?>" target="_blank" rel="noopener">@carevna.rs</a>
		</div>
	</section>

	<!-- Newsletter -->
	<?php get_template_part( 'template-parts/newsletter' ); ?>
</main>
<?php
get_footer();
