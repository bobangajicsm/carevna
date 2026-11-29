<?php
/**
 * Kartica objave: slika 4:3, tema, naslov, uvod, "Pročitaj".
 * Na telefonu: mala slika levo, tema i naslov desno.
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$carevna_id      = (int) ( $args['id'] ?? get_the_ID() );
$carevna_topic   = carevna_post_topic( $carevna_id );
$carevna_heading = $args['heading'] ?? 'h2';
?>
<article class="post-card">
	<a class="post-card__link" href="<?php echo esc_url( get_permalink( $carevna_id ) ); ?>">
		<span class="post-card__media">
			<?php
			if ( has_post_thumbnail( $carevna_id ) ) {
				echo get_the_post_thumbnail( $carevna_id, 'medium_large', array( 'loading' => 'lazy', 'sizes' => '(max-width: 959px) 104px, (max-width: 1100px) 50vw, 33vw' ) );
			}
			?>
		</span>
		<span class="post-card__body">
			<?php if ( $carevna_topic ) : ?>
				<span class="post-card__topic"><?php echo esc_html( $carevna_topic->name ); ?></span>
			<?php endif; ?>
			<<?php echo esc_html( $carevna_heading ); ?> class="post-card__title"><?php echo esc_html( get_the_title( $carevna_id ) ); ?></<?php echo esc_html( $carevna_heading ); ?>>
			<span class="post-card__excerpt"><?php echo esc_html( get_the_excerpt( $carevna_id ) ); ?></span>
			<span class="post-card__more">Pročitaj</span>
		</span>
	</a>
</article>
