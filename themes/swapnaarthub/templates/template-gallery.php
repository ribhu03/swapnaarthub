<?php
/**
 * Template Name: Artwork Gallery
 *
 * Full-width gallery template with filtering, lightbox, and AJAX load more.
 *
 * @package SwapnaArtHub
 */

get_header();

// Get all product categories for filter dropdown.
$product_cats = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'orderby'    => 'name',
		'order'      => 'ASC',
	)
);

// Enqueue Fancybox from CDN.
wp_enqueue_style( 'fancybox', 'https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css', array(), '5.0' );
wp_enqueue_script( 'fancybox', 'https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js', array(), '5.0', true );

// Initial WC query.
$paged    = max( 1, get_query_var( 'paged' ) );
$per_page = 12;

$gallery_args = array(
	'post_type'      => 'product',
	'posts_per_page' => $per_page,
	'paged'          => $paged,
	'orderby'        => 'date',
	'order'          => 'DESC',
);

$gallery_query = new WP_Query( $gallery_args );
?>

<!-- Fancybox init inline -->
<script>
document.addEventListener('DOMContentLoaded', function() {
	if (typeof Fancybox !== 'undefined') {
		Fancybox.bind('[data-fancybox="gallery"]', {
			Toolbar: { display: { left: ['infobar'], middle: [], right: ['close'] } },
			Images: { zoom: true },
			on: { ready: function(fancybox) { fancybox.getSlide().el.classList.add('sah-lightbox-slide'); } }
		});
	}
});
</script>

<main id="main-content" class="site-main sah-gallery-page">

	<!-- Page Header -->
	<div class="sah-page-header sah-page-header--gallery">
		<div class="sah-container">
			<?php sah_breadcrumb(); ?>
			<h1 class="sah-page-header__title"><?php the_title(); ?></h1>
			<p class="sah-page-header__desc">
				<?php esc_html_e( 'An evolving collection of original mandala artworks – available and sold. Each piece handcrafted in ink on archival paper.', 'swapnaarthub' ); ?>
			</p>
		</div>
	</div>

	<div class="sah-container sah-section--sm">

		<!-- Filter Bar -->
		<div class="sah-gallery-filter" id="gallery-filter" role="search" aria-label="<?php esc_attr_e( 'Filter artworks', 'swapnaarthub' ); ?>">

			<!-- Availability Tabs -->
			<div class="sah-gallery-filter__availability" role="group" aria-label="<?php esc_attr_e( 'Filter by availability', 'swapnaarthub' ); ?>">
				<button class="sah-filter-tab active" data-filter="all" aria-pressed="true">
					<?php esc_html_e( 'All', 'swapnaarthub' ); ?>
				</button>
				<button class="sah-filter-tab" data-filter="available" aria-pressed="false">
					<?php esc_html_e( 'Available', 'swapnaarthub' ); ?>
				</button>
				<button class="sah-filter-tab" data-filter="sold" aria-pressed="false">
					<?php esc_html_e( 'Sold', 'swapnaarthub' ); ?>
				</button>
			</div>

			<!-- Category Dropdown -->
			<?php if ( $product_cats && ! is_wp_error( $product_cats ) ) : ?>
				<div class="sah-gallery-filter__category">
					<label for="gallery-cat-filter" class="screen-reader-text">
						<?php esc_html_e( 'Filter by category', 'swapnaarthub' ); ?>
					</label>
					<select id="gallery-cat-filter" class="sah-select" name="category">
						<option value=""><?php esc_html_e( 'All Categories', 'swapnaarthub' ); ?></option>
						<?php foreach ( $product_cats as $cat ) : ?>
							<option value="<?php echo esc_attr( $cat->slug ); ?>">
								<?php echo esc_html( $cat->name ); ?>
								<span>(<?php echo esc_html( $cat->count ); ?>)</span>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>

			<!-- Search Input -->
			<div class="sah-gallery-filter__search">
				<label for="gallery-search" class="screen-reader-text">
					<?php esc_html_e( 'Search artworks', 'swapnaarthub' ); ?>
				</label>
				<input
					type="search"
					id="gallery-search"
					class="sah-input"
					placeholder="<?php esc_attr_e( 'Search artworks...', 'swapnaarthub' ); ?>"
					autocomplete="off"
				>
				<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="sah-gallery-filter__search-icon" aria-hidden="true">
					<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
				</svg>
			</div>

		</div><!-- .sah-gallery-filter -->

		<!-- Results count -->
		<div class="sah-gallery-results-count" id="gallery-count" aria-live="polite">
			<?php
			printf(
				/* translators: %d: number of artworks */
				esc_html( _n( '%d artwork', '%d artworks', (int) $gallery_query->found_posts, 'swapnaarthub' ) ),
				(int) $gallery_query->found_posts
			);
			?>
		</div>

		<!-- Gallery Grid -->
		<div class="sah-gallery-grid sah-gallery-grid--masonry" id="gallery-grid">

			<?php if ( $gallery_query->have_posts() ) :
				while ( $gallery_query->have_posts() ) : $gallery_query->the_post();
					$prod_id   = get_the_ID();
					$product   = function_exists( 'wc_get_product' ) ? wc_get_product( $prod_id ) : null;
					$is_sold   = sah_is_sold( $prod_id );
					$thumb_id  = get_post_thumbnail_id( $prod_id );
					$full_url  = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'artwork-large' ) : '';
					$thumb_url = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'artwork-thumbnail' ) : '';
					$thumb_alt = $thumb_id ? get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) : get_the_title();
					$cats      = get_the_terms( $prod_id, 'product_cat' );
					$cat_names = $cats && ! is_wp_error( $cats ) ? wp_list_pluck( $cats, 'slug' ) : array();
					?>
					<div class="sah-gallery-item sah-gallery-card<?php echo $is_sold ? ' sah-gallery-card--sold' : ''; ?>"
						 data-availability="<?php echo $is_sold ? 'sold' : 'available'; ?>"
						 data-categories="<?php echo esc_attr( implode( ' ', $cat_names ) ); ?>"
						 data-title="<?php echo esc_attr( strtolower( get_the_title() ) ); ?>">
						<a href="<?php echo esc_url( $full_url ?: get_permalink() ); ?>"
						   data-fancybox="gallery"
						   data-caption="<?php echo esc_attr( get_the_title() ); ?>"
						   class="sah-gallery-card__lightbox"
						   aria-label="<?php echo esc_attr( sprintf( __( 'View %s in lightbox', 'swapnaarthub' ), get_the_title() ) ); ?>">
							<div class="sah-gallery-card__image-wrap">
								<?php if ( $thumb_url ) : ?>
									<img
										src="<?php echo esc_url( $thumb_url ); ?>"
										alt="<?php echo esc_attr( $thumb_alt ?: get_the_title() ); ?>"
										loading="lazy"
										width="600"
										height="600"
										class="sah-gallery-card__image"
									>
								<?php else : ?>
									<div class="sah-gallery-card__placeholder" aria-hidden="true"></div>
								<?php endif; ?>

								<?php if ( $is_sold ) : ?>
									<?php echo wp_kses_post( sah_artwork_sold_badge() ); ?>
								<?php endif; ?>

								<div class="sah-gallery-card__overlay" aria-hidden="true">
									<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
										<path d="M15 3h6v6M14 10l6.1-6.1M9 21H3v-6M10 14l-6.1 6.1"/>
									</svg>
								</div>
							</div>
						</a>
						<div class="sah-gallery-card__body">
							<h3 class="sah-gallery-card__title">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h3>
							<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
								<span class="sah-gallery-card__cat"><?php echo esc_html( reset( $cats )->name ); ?></span>
							<?php endif; ?>
							<?php if ( $product && ! $is_sold ) : ?>
								<span class="sah-gallery-card__price"><?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<?php elseif ( $is_sold ) : ?>
								<span class="sah-gallery-card__sold-text"><?php esc_html_e( 'Sold', 'swapnaarthub' ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				<?php endwhile; wp_reset_postdata(); ?>
			<?php else : ?>
				<div class="sah-no-results" id="gallery-no-results">
					<p><?php esc_html_e( 'No artworks found.', 'swapnaarthub' ); ?></p>
				</div>
			<?php endif; ?>

		</div><!-- #gallery-grid -->

		<!-- No results message (shown by JS when filters yield zero) -->
		<div class="sah-gallery-empty" id="gallery-empty" hidden aria-live="polite">
			<p><?php esc_html_e( 'No artworks match your filters. Try adjusting your selection.', 'swapnaarthub' ); ?></p>
			<button class="sah-btn sah-btn--secondary" id="gallery-clear-filters">
				<?php esc_html_e( 'Clear Filters', 'swapnaarthub' ); ?>
			</button>
		</div>

		<!-- Pagination -->
		<?php if ( $gallery_query->max_num_pages > 1 ) : ?>
			<div class="sah-gallery-load-more" id="gallery-load-more">
				<button class="sah-btn sah-btn--secondary" id="load-more-btn" data-page="1" data-max="<?php echo esc_attr( $gallery_query->max_num_pages ); ?>">
					<?php esc_html_e( 'Load More Artworks', 'swapnaarthub' ); ?>
				</button>
			</div>
			<?php sah_pagination(); ?>
		<?php endif; ?>

	</div><!-- .sah-container -->
</main>

<?php get_footer(); ?>
