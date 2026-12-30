<?php
/**
 * Main index template – fallback for all content types.
 *
 * @package SwapnaArtHub
 */

get_header();
?>

<main id="main-content" class="site-main">
	<div class="sah-container sah-section">

		<?php if ( is_home() && ! is_front_page() ) : ?>
			<header class="page-header sah-page-header">
				<h1 class="page-title"><?php single_post_title(); ?></h1>
			</header>
		<?php endif; ?>

		<?php if ( have_posts() ) : ?>
			<div class="sah-posts-grid">
				<?php while ( have_posts() ) : the_post(); ?>
					<article id="post-<?php the_ID(); ?>" <?php post_class( 'sah-post-card' ); ?>>

						<?php if ( has_post_thumbnail() ) : ?>
							<a href="<?php the_permalink(); ?>" class="sah-post-card__image-link" tabindex="-1" aria-hidden="true">
								<div class="sah-post-card__image-wrap">
									<?php the_post_thumbnail( 'artwork-thumbnail', array( 'class' => 'sah-post-card__image' ) ); ?>
								</div>
							</a>
						<?php endif; ?>

						<div class="sah-post-card__body">
							<div class="sah-post-card__meta">
								<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>" class="sah-post-card__date">
									<?php echo esc_html( get_the_date() ); ?>
								</time>
							</div>

							<h2 class="sah-post-card__title">
								<a href="<?php the_permalink(); ?>" rel="bookmark"><?php the_title(); ?></a>
							</h2>

							<div class="sah-post-card__excerpt">
								<?php the_excerpt(); ?>
							</div>

							<a href="<?php the_permalink(); ?>" class="sah-btn sah-btn--secondary sah-btn--sm">
								<?php esc_html_e( 'Read More', 'swapnaarthub' ); ?>
							</a>
						</div>
					</article>
				<?php endwhile; ?>
			</div>

			<?php sah_pagination(); ?>

		<?php else : ?>
			<div class="sah-no-results">
				<p><?php esc_html_e( 'No posts found.', 'swapnaarthub' ); ?></p>
			</div>
		<?php endif; ?>

	</div>
</main>

<?php get_footer(); ?>
