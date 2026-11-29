<?php
/**
 * Recenzije. Bez izmišljenih recenzija: dok nema pravih, pored teksta stoji forma za prvu.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$product = $args['product'];
if ( ! $product->get_reviews_allowed() ) {
	return;
}
$reviews = get_comments(
	array(
		'post_id' => $product->get_id(),
		'status'  => 'approve',
		'type'    => 'review',
		'number'  => 6,
	)
);
$count   = $product->get_review_count();
$type    = mb_strtolower( carevna_primary_category( $product ) ? carevna_primary_category( $product )->name : 'nakit' );

/**
 * Zvezdice.
 */
$stars = static function ( float $rating ): string {
	$full = (int) round( $rating );
	return '<span class="stars" aria-label="Ocena ' . esc_attr( $full ) . ' od 5">' . str_repeat( '★', $full ) . '<span class="stars__off">' . str_repeat( '★', 5 - $full ) . '</span></span>';
};
?>
<section id="recenzije" class="reviews">
	<div class="container reviews__inner">
		<div class="reviews__intro">
			<h2 class="reviews__title">Recenzije</h2>
			<?php if ( $count ) : ?>
				<p class="reviews__avg"><?php echo $stars( (float) $product->get_average_rating() ); // phpcs:ignore WordPress.Security.EscapeOutput ?> <?php echo esc_html( carevna_review_summary( $product ) ); ?></p>
				<p class="reviews__text">Šta kažu kupci koji su ga već nosili.</p>
			<?php else : ?>
				<p class="reviews__text">Još nema recenzija za ovaj komad. Kupila si ga? Reci drugima kako stoji.</p>
			<?php endif; ?>
			<?php if ( $count ) : ?>
				<button type="button" class="btn btn--outline reviews__toggle js-review-toggle" aria-controls="review-form" aria-expanded="false">Napiši recenziju</button>
			<?php endif; ?>
		</div>

		<div class="reviews__list">
			<?php foreach ( $reviews as $review ) : ?>
				<?php $rating = (int) get_comment_meta( $review->comment_ID, 'rating', true ); ?>
				<figure class="review-card">
					<?php if ( $rating ) : ?>
						<p class="review-card__stars"><?php echo $stars( (float) $rating ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<?php endif; ?>
					<blockquote class="review-card__text"><?php echo wp_kses_post( wpautop( $review->comment_content ) ); ?></blockquote>
					<figcaption class="review-card__author"><span><?php echo esc_html( $review->comment_author ); ?></span> · <span class="review-card__date"><?php echo esc_html( get_comment_date( 'j. n. Y.', $review ) ); ?></span></figcaption>
				</figure>
			<?php endforeach; ?>

			<div id="review-form" class="review-card review-form" <?php echo $count ? 'hidden' : ''; ?>>
				<p class="review-form__title"><?php echo $count ? 'Tvoja recenzija' : 'Napiši prvu recenziju'; ?></p>
				<?php
				$rating_field  = '<fieldset class="review-form__rating"><legend>Ocena</legend><div class="rating-input">';
				for ( $i = 5; $i >= 1; $i-- ) {
					$rating_field .= sprintf( '<input type="radio" id="rating-%1$d" name="rating" value="%1$d" required><label for="rating-%1$d" aria-label="%1$d od 5">★</label>', $i );
				}
				$rating_field .= '</div></fieldset>';

				comment_form(
					array(
						'title_reply'          => '',
						'title_reply_before'   => '',
						'title_reply_after'    => '',
						'comment_notes_before' => '',
						'comment_notes_after'  => '',
						'logged_in_as'         => '',
						'label_submit'         => 'Pošalji recenziju',
						'class_submit'         => 'btn btn--dark',
						'submit_button'        => '<button name="%1$s" type="submit" id="%2$s" class="%3$s">%4$s</button>',
						'fields'               => array(
							'author' => '<p class="field"><label for="author">Ime</label><input id="author" class="input" name="author" type="text" autocomplete="given-name" required></p>',
							'email'  => '<p class="field"><label for="email">Email (ne prikazuje se)</label><input id="email" class="input" name="email" type="email" autocomplete="email" required></p>',
						),
						'comment_field'        => $rating_field . '<p class="field"><label for="comment">Kako stoji, kakvo je pakovanje, koliko je trajala dostava?</label><textarea id="comment" class="input input--area" name="comment" rows="4" required></textarea></p>',
					),
					$product->get_id()
				);
				?>
			</div>
		</div>
	</div>
</section>
