<?php
/**
 * "Šta kažu carevne": poslednje prave recenzije. Dok ih nema, a sajt je u režimu "Uskoro",
 * prikazuju se kartice-placeholderi iz dizajna (da se vidi raspored). Posle lansiranja bez recenzija sekcija se ne prikazuje.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

// Prvo ocene Carevne (iz mejla posle isporuke), pa recenzije proizvoda.
$carevna_shop    = function_exists( 'carevna_shop_reviews' ) ? array_values( array_filter( carevna_shop_reviews( 12 ), static fn( $r ) => '' !== trim( $r->comment_content ) ) ) : array();
$carevna_reviews = array_slice( $carevna_shop, 0, 3 );
if ( count( $carevna_reviews ) < 3 ) {
	$carevna_reviews = array_merge(
		$carevna_reviews,
		get_comments(
			array(
				'status'    => 'approve',
				'type'      => 'review',
				'post_type' => 'product',
				'number'    => 3 - count( $carevna_reviews ),
			)
		)
	);
}
$carevna_summary = function_exists( 'carevna_shop_rating' ) ? carevna_shop_rating() : array( 0, 0 );
$carevna_utisci  = get_page_by_path( 'utisci-kupaca' );
$carevna_preview = ! $carevna_reviews && 'yes' === get_option( 'woocommerce_coming_soon' );
if ( ! $carevna_reviews && ! $carevna_preview ) {
	return;
}
?>
<section class="home-reviews">
	<div class="container">
		<div class="section-intro section-intro--left-mobile">
			<h2 class="section-intro__title">Šta kažu carevne</h2>
			<?php if ( $carevna_preview ) : ?>
				<p class="section-intro__note">[Posle prvih porudžbina ovde idu prave recenzije kupaca i prosečna ocena]</p>
			<?php elseif ( $carevna_summary[1] ) : ?>
				<p class="home-reviews__avg"><span aria-hidden="true">★</span> <?php echo esc_html( number_format( (float) $carevna_summary[0], 1, ',', '' ) ); ?> od 5 · <?php echo esc_html( carevna_ocene_label( (int) $carevna_summary[1] ) ); ?><?php if ( $carevna_utisci ) : ?> · <a href="<?php echo esc_url( get_permalink( $carevna_utisci ) ); ?>">Svi utisci</a><?php endif; ?></p>
			<?php endif; ?>
		</div>
		<div class="home-reviews__track">
			<?php if ( $carevna_reviews ) : ?>
				<?php foreach ( $carevna_reviews as $carevna_review ) : ?>
					<?php $carevna_rating = (int) get_comment_meta( $carevna_review->comment_ID, 'rating', true ); ?>
					<figure class="home-review">
						<?php if ( $carevna_rating ) : ?>
							<p class="home-review__stars" aria-label="Ocena <?php echo (int) $carevna_rating; ?> od 5"><?php echo esc_html( str_repeat( '★', $carevna_rating ) ); ?></p>
						<?php endif; ?>
						<blockquote class="home-review__text"><?php echo esc_html( wp_trim_words( $carevna_review->comment_content, 40 ) ); ?></blockquote>
						<?php $carevna_city = (string) get_comment_meta( $carevna_review->comment_ID, 'grad', true ); ?>
						<figcaption class="home-review__author">
							<span class="home-review__name"><?php echo esc_html( $carevna_review->comment_author . ( '' !== $carevna_city ? ', ' . $carevna_city : '' ) ); ?></span>
							<?php if ( 'review' === $carevna_review->comment_type ) : ?>
								<span class="home-review__bought">Kupila: <?php echo esc_html( get_the_title( $carevna_review->comment_post_ID ) ); ?></span>
							<?php else : ?>
								<span class="home-review__bought">Verifikovana kupovina</span>
							<?php endif; ?>
						</figcaption>
					</figure>
				<?php endforeach; ?>
			<?php else : ?>
				<?php foreach ( array( 'Ogrlica sa cirkonima', 'Minđuše Karike', 'Narukvica Lanac, poklon' ) as $carevna_item ) : ?>
					<figure class="home-review">
						<p class="home-review__title">[Naslov recenzije]</p>
						<blockquote class="home-review__text">[Prava recenzija kupca: jedna ili dve rečenice o nakitu, pakovanju ili dostavi.]</blockquote>
						<figcaption class="home-review__author">
							<span class="home-review__name">[Ime], [grad]</span>
							<span class="home-review__bought">Kupila: <?php echo esc_html( $carevna_item ); ?></span>
						</figcaption>
					</figure>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>
</section>
