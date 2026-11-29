<?php
/**
 * "Šta kažu carevne": poslednje prave recenzije. Dok ih nema, a sajt je u režimu "Uskoro",
 * prikazuju se kartice-placeholderi iz dizajna (da se vidi raspored). Posle lansiranja bez recenzija sekcija se ne prikazuje.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$carevna_reviews = get_comments(
	array(
		'status'    => 'approve',
		'type'      => 'review',
		'post_type' => 'product',
		'number'    => 3,
	)
);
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
						<figcaption class="home-review__author">
							<span class="home-review__name"><?php echo esc_html( $carevna_review->comment_author ); ?></span>
							<span class="home-review__bought">Kupila: <?php echo esc_html( get_the_title( $carevna_review->comment_post_ID ) ); ?></span>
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
