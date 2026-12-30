<?php
/**
 * Single post template.
 *
 * @package SwapnaArtHub
 */

get_header();
?>

<main id="main-content" class="site-main">
	<div class="sah-container sah-section">

		<?php while ( have_posts() ) : the_post(); ?>

			<article id="post-<?php the_ID(); ?>" <?php post_class( 'sah-single-post' ); ?>>

				<header class="sah-single-post__header">
					<?php sah_breadcrumb(); ?>

					<div class="sah-single-post__meta">
						<time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>" class="sah-single-post__date">
							<?php echo esc_html( get_the_date() ); ?>
						</time>
						<?php
						$categories = get_the_category();
						if ( $categories ) :
						?>
							<span class="sah-single-post__sep" aria-hidden="true">&middot;</span>
							<div class="sah-single-post__cats">
								<?php foreach ( $categories as $cat ) : ?>
									<a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>" class="sah-single-post__cat">
										<?php echo esc_html( $cat->name ); ?>
									</a>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>

					<h1 class="sah-single-post__title"><?php the_title(); ?></h1>

					<?php if ( has_post_thumbnail() ) : ?>
						<div class="sah-single-post__featured-image">
							<?php the_post_thumbnail( 'artwork-large', array( 'alt' => get_the_title() ) ); ?>
						</div>
					<?php endif; ?>
				</header>

				<div class="sah-single-post__content entry-content">
					<?php the_content(); ?>
					<?php
					wp_link_pages(
						array(
							'before' => '<div class="sah-page-links">',
							'after'  => '</div>',
						)
					);
					?>
				</div>

				<footer class="sah-single-post__footer">
					<?php
					$tags = get_the_tags();
					if ( $tags ) :
					?>
						<div class="sah-single-post__tags">
							<span class="sah-single-post__tags-label"><?php esc_html_e( 'Tags:', 'swapnaarthub' ); ?></span>
							<?php foreach ( $tags as $tag ) : ?>
								<a href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>" class="sah-tag">
									<?php echo esc_html( $tag->name ); ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<nav class="sah-post-navigation" aria-label="<?php esc_attr_e( 'Post navigation', 'swapnaarthub' ); ?>">
						<?php
						the_post_navigation(
							array(
								'prev_text' => '<span class="sah-post-navigation__label">' . esc_html__( 'Previous', 'swapnaarthub' ) . '</span><span class="sah-post-navigation__title">%title</span>',
								'next_text' => '<span class="sah-post-navigation__label">' . esc_html__( 'Next', 'swapnaarthub' ) . '</span><span class="sah-post-navigation__title">%title</span>',
							)
						);
						?>
					</nav>
				</footer>

			</article>

		<?php endwhile; ?>

	</div>
</main>

<?php get_footer(); ?>
