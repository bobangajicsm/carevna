<?php
/**
 * Spisak objava: početna bloga i teme (kategorije).
 *
 * @package carevna
 */

defined( 'ABSPATH' ) || exit;

$carevna_is_home  = is_home();
$carevna_paged    = max( 1, (int) get_query_var( 'paged' ) );
$carevna_current  = is_category() ? get_queried_object() : null;
$carevna_featured = $carevna_is_home && 1 === $carevna_paged ? carevna_blog_featured_id() : 0;

if ( $carevna_current instanceof WP_Term ) {
	$carevna_script = 'tema';
	$carevna_title  = $carevna_current->name;
	$carevna_lead   = $carevna_current->description ? $carevna_current->description : 'Kratko i jasno, za svaki dan.';
} elseif ( is_tag() ) {
	$carevna_script = 'oznaka';
	$carevna_title  = single_tag_title( '', false );
	$carevna_lead   = '';
} else {
	$carevna_script = 'saveti, pokloni, nega';
	$carevna_title  = 'Blog o srebrnom nakitu';
	$carevna_lead   = 'Kako da čuvaš srebro, koju dužinu da izabereš i šta da pokloniš.';
}
$carevna_topics = carevna_blog_topics_list();
?>
<main id="main" class="site-main blog">
	<?php carevna_breadcrumb(); ?>

	<header class="container blog__head">
		<p class="script-label"><?php echo esc_html( $carevna_script ); ?></p>
		<h1 class="blog__title"><?php echo esc_html( $carevna_title ); ?></h1>
		<?php if ( $carevna_lead ) : ?>
			<p class="blog__lead"><?php echo esc_html( $carevna_lead ); ?><?php echo $carevna_is_home ? '<span class="hide-mobile"> Kratko i jasno.</span>' : ''; ?></p>
		<?php endif; ?>
	</header>

	<?php if ( count( $carevna_topics ) > 1 ) : ?>
		<nav class="blog__topics" aria-label="Teme">
			<div class="chips blog__chips">
				<a class="chip <?php echo $carevna_is_home ? 'is-active' : ''; ?>" href="<?php echo esc_url( carevna_blog_url() ); ?>" <?php echo $carevna_is_home ? 'aria-current="page"' : ''; ?>>Sve teme</a>
				<?php foreach ( $carevna_topics as $carevna_topic ) : ?>
					<?php $carevna_on = $carevna_current instanceof WP_Term && $carevna_current->term_id === $carevna_topic->term_id; ?>
					<a class="chip <?php echo $carevna_on ? 'is-active' : ''; ?>" href="<?php echo esc_url( get_term_link( $carevna_topic ) ); ?>" <?php echo $carevna_on ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $carevna_topic->name ); ?></a>
				<?php endforeach; ?>
			</div>
		</nav>
	<?php endif; ?>

	<?php
	if ( $carevna_featured ) :
		$carevna_ftopic = carevna_post_topic( $carevna_featured );
		?>
		<div class="container blog__featured-wrap">
			<a class="blog-featured" href="<?php echo esc_url( get_permalink( $carevna_featured ) ); ?>">
				<span class="blog-featured__media">
					<?php echo get_the_post_thumbnail( $carevna_featured, 'large', array( 'sizes' => '(max-width: 959px) 100vw, 50vw' ) ); ?>
				</span>
				<span class="blog-featured__body">
					<span class="blog-featured__topic"><?php echo esc_html( ( $carevna_ftopic ? $carevna_ftopic->name . ' · ' : '' ) . 'Istaknuto' ); ?></span>
					<span class="blog-featured__title"><?php echo esc_html( get_the_title( $carevna_featured ) ); ?></span>
					<span class="blog-featured__excerpt"><?php echo esc_html( get_the_excerpt( $carevna_featured ) ); ?></span>
					<span class="blog-featured__more">Pročitaj</span>
				</span>
			</a>
		</div>
	<?php endif; ?>

	<div class="container blog__list">
		<?php if ( have_posts() ) : ?>
			<div class="post-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/blog/card', null, array( 'id' => get_the_ID() ) );
				endwhile;
				?>
			</div>
		<?php elseif ( ! $carevna_featured ) : ?>
			<p class="blog__empty">Ovde još nema objava. Uskoro stižu saveti o nezi srebra i idejama za poklone.</p>
		<?php endif; ?>

		<?php
		$carevna_older = get_next_posts_page_link();
		$carevna_has_older = (int) $GLOBALS['wp_query']->max_num_pages > $carevna_paged;
		if ( $carevna_has_older || $carevna_paged > 1 ) :
			?>
			<div class="blog__pager">
				<?php if ( $carevna_paged > 1 ) : ?>
					<a class="btn btn--outline" href="<?php echo esc_url( get_previous_posts_page_link() ); ?>">Novije objave</a>
				<?php endif; ?>
				<?php if ( $carevna_has_older ) : ?>
					<a class="btn btn--outline" href="<?php echo esc_url( $carevna_older ); ?>">Starije objave</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php get_template_part( 'template-parts/newsletter' ); ?>
</main>
