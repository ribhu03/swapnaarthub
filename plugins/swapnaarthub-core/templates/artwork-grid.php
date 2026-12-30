<?php
/**
 * Template: Artwork grid wrapper for [sah_gallery] shortcode.
 *
 * Expected variables:
 *   @var WC_Product[] $products  Array of WooCommerce product objects.
 *   @var array        $atts      Shortcode attributes (columns, show_price, show_filter, etc.)
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

if ( ! isset( $products ) || ! isset( $atts ) ) {
	return;
}

$columns     = max( 1, min( 4, (int) ( $atts['columns'] ?? 3 ) ) );
$show_price  = ( 'yes' === ( $atts['show_price'] ?? 'yes' ) );
$show_filter = ( 'yes' === ( $atts['show_filter'] ?? 'yes' ) );
$status_attr = sanitize_key( $atts['status'] ?? 'all' );

// Gather all unique category slugs from displayed products.
$all_categories = [];
foreach ( $products as $product ) {
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		foreach ( $terms as $term ) {
			if ( 'artwork' !== $term->slug && ! isset( $all_categories[ $term->slug ] ) ) {
				$all_categories[ $term->slug ] = $term->name;
			}
		}
	}
}
?>
<div
	class="sah-gallery"
	data-columns="<?php echo esc_attr( $columns ); ?>"
	data-status="<?php echo esc_attr( $status_attr ); ?>"
>

	<?php if ( $show_filter && ( count( $all_categories ) > 0 ) ) : ?>
		<div class="sah-gallery__filters" role="navigation" aria-label="<?php esc_attr_e( 'Filter artworks', 'swapnaarthub' ); ?>">
			<button
				type="button"
				class="sah-filter-btn sah-filter-btn--active"
				data-filter="all"
				aria-pressed="true"
			>
				<?php esc_html_e( 'All', 'swapnaarthub' ); ?>
			</button>

			<?php foreach ( $all_categories as $slug => $name ) : ?>
				<button
					type="button"
					class="sah-filter-btn"
					data-filter="<?php echo esc_attr( $slug ); ?>"
					aria-pressed="false"
				>
					<?php echo esc_html( $name ); ?>
				</button>
			<?php endforeach; ?>

			<?php if ( 'all' === $status_attr ) : ?>
				<span class="sah-filter-sep" aria-hidden="true">|</span>
				<button
					type="button"
					class="sah-filter-btn sah-filter-status-btn"
					data-status-filter="available"
					aria-pressed="false"
				>
					<?php esc_html_e( 'Available', 'swapnaarthub' ); ?>
				</button>
				<button
					type="button"
					class="sah-filter-btn sah-filter-status-btn"
					data-status-filter="sold"
					aria-pressed="false"
				>
					<?php esc_html_e( 'Sold', 'swapnaarthub' ); ?>
				</button>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php if ( empty( $products ) ) : ?>
		<p class="sah-gallery__empty"><?php esc_html_e( 'No artworks found.', 'swapnaarthub' ); ?></p>
	<?php else : ?>

		<div
			class="sah-gallery__grid sah-gallery__grid--cols-<?php echo esc_attr( $columns ); ?>"
			id="sah-gallery-grid"
		>
			<?php
			foreach ( $products as $product ) {
				$pid        = $product->get_id();
				$is_sold    = SAH_Plugin::instance()->artwork_manager->is_sold( $pid );
				$terms      = get_the_terms( $pid, 'product_cat' );
				$categories = [];
				if ( $terms && ! is_wp_error( $terms ) ) {
					$categories = wp_list_pluck( $terms, 'slug' );
				}

				// Variables expected by artwork-card.php template.
				$link_target = '_self';

				include SAH_PLUGIN_DIR . 'templates/artwork-card.php';
			}
			?>
		</div>

		<?php if ( count( $products ) >= (int) ( $atts['limit'] ?? 24 ) ) : ?>
			<div class="sah-gallery__pagination">
				<button
					type="button"
					class="sah-load-more button"
					data-page="2"
					data-category="<?php echo esc_attr( $atts['category'] ?? '' ); ?>"
					data-status="<?php echo esc_attr( $status_attr ); ?>"
					data-limit="<?php echo esc_attr( $atts['limit'] ?? 24 ); ?>"
					data-orderby="<?php echo esc_attr( $atts['orderby'] ?? 'date' ); ?>"
					data-show-price="<?php echo esc_attr( $atts['show_price'] ?? 'yes' ); ?>"
				>
					<?php esc_html_e( 'Load More', 'swapnaarthub' ); ?>
				</button>
			</div>
		<?php endif; ?>

	<?php endif; ?>

</div><!-- /.sah-gallery -->
