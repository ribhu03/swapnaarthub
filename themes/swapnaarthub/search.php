<?php
/**
 * Search results template.
 *
 * @package SwapnaArtHub
 */

get_header();

$search_query = get_search_query();
?>

<main id="main-content" class="site-main">
	<div class="sah-container sah-section">

		<header class="sah-search-header">
			<?php sah_breadcrumb(); ?>
			<h1 class="sah-search-header__title">
				<?php if ( $search_query ) : ?>
					<?php
					printf(
						/* translators: %s: search query */
						esc_html__( 'Search results for: %s', 'swapnaarthub' ),
						'<span class="sah-search-header__query">' . esc_html( $search_query ) . '</span>'
					);
					?>
				<?php else : ?>
					<?php esc_html_e( 'Search', 'swapnaarthub' ); ?>
				<?php endif; ?>
			</h1>

			<?php if ( have_posts() ) : ?>
				<p class="sah-search-header__count">
					<?php
					printf(
						/* translators: %d: number of results */
						esc_html( _n( '%d result found', '%d results found', (int) $wp_query->found_posts, 'swapnaarthub' ) ),
						(int) $wp_query->found_posts
					);
					?>
				</p>
			<?php endif; ?>
		</header>

		<!-- Search form -->
		<div class="sah-search-form-wrap">
			<form role="search" method="get" class="sah-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<label for="search-input" class="screen-reader-text"><?php esc_html_e( 'Search for:', 'swapnaarthub' ); ?></label>
				<input
					type="search"
					id="search-input"
					class="sah-search-form__input"
					placeholder="<?php esc_attr_e( 'Search artwork, blog posts...', 'swapnaarthub' ); ?>"
					value="<?php echo esc_attr( $search_query ); ?>"
					name="s"
					autocomplete="off"
				>
				<button type="submit" class="sah-search-form__submit">
					<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
					</svg>
					<span class="screen-reader-text"><?php esc_html_e( 'Search', 'swapnaarthub' ); ?></span>
				</button>
			</form>
		</div>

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
								<span class="sah-post-card__type"><?php echo esc_html( get_post_type_object( get_post_type() )->labels->singular_name ); ?></span>
							</div>
							<h2 class="sah-post-card__title">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h2>
							<div class="sah-post-card__excerpt">
								<?php the_excerpt(); ?>
							</div>
							<a href="<?php the_permalink(); ?>" class="sah-btn sah-btn--secondary sah-btn--sm">
								<?php esc_html_e( 'View', 'swapnaarthub' ); ?>
							</a>
						</div>
					</article>
				<?php endwhile; ?>
			</div>

			<?php sah_pagination(); ?>

		<?php else : ?>
			<div class="sah-no-results">
				<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
				</svg>
				<h2><?php esc_html_e( 'No results found', 'swapnaarthub' ); ?></h2>
				<p>
					<?php esc_html_e( 'Try different search terms, or browse our collection directly.', 'swapnaarthub' ); ?>
				</p>
				<div class="sah-no-results__actions">
					<?php if ( function_exists( 'wc_get_page_permalink' ) ) : ?>
						<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="sah-btn sah-btn--primary">
							<?php esc_html_e( 'Browse Collection', 'swapnaarthub' ); ?>
						</a>
					<?php endif; ?>
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="sah-btn sah-btn--secondary">
						<?php esc_html_e( 'Return Home', 'swapnaarthub' ); ?>
					</a>
				</div>
			</div>
		<?php endif; ?>

	</div>
</main>

<?php get_footer(); ?>
