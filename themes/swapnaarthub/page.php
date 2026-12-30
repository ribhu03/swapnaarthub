<?php
/**
 * Generic page template.
 *
 * @package SwapnaArtHub
 */

get_header();
?>

<main id="main-content" class="site-main">

	<?php while ( have_posts() ) : the_post(); ?>

		<article id="page-<?php the_ID(); ?>" <?php post_class( 'sah-page' ); ?>>

			<!-- Page header -->
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="sah-page-hero">
					<div class="sah-page-hero__image-wrap">
						<?php the_post_thumbnail( 'artwork-hero', array( 'class' => 'sah-page-hero__image', 'alt' => get_the_title() ) ); ?>
					</div>
					<div class="sah-page-hero__overlay" aria-hidden="true"></div>
					<div class="sah-container sah-page-hero__content">
						<h1 class="sah-page-hero__title"><?php the_title(); ?></h1>
					</div>
				</div>
			<?php else : ?>
				<div class="sah-page-header">
					<div class="sah-container">
						<?php sah_breadcrumb(); ?>
						<h1 class="sah-page-header__title"><?php the_title(); ?></h1>
					</div>
				</div>
			<?php endif; ?>

			<!-- Page content -->
			<div class="sah-container sah-section">
				<?php if ( has_post_thumbnail() ) : ?>
					<?php sah_breadcrumb(); ?>
				<?php endif; ?>

				<div class="sah-page__content entry-content">
					<?php the_content(); ?>
				</div>

				<?php
				wp_link_pages(
					array(
						'before'      => '<nav class="sah-page-links" aria-label="' . esc_attr__( 'Page navigation', 'swapnaarthub' ) . '">',
						'after'       => '</nav>',
						'link_before' => '<span>',
						'link_after'  => '</span>',
					)
				);
				?>
			</div>
		</article>

	<?php endwhile; ?>

</main>

<?php get_footer(); ?>
