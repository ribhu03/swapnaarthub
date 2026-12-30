<?php
/**
 * Template: Single artwork card for use in gallery grids.
 *
 * Expected variables passed via extract():
 *   @var WC_Product $product     WooCommerce product object.
 *   @var bool       $is_sold     Whether the artwork is sold.
 *   @var bool       $show_price  Whether to display the price.
 *   @var string     $link_target Anchor target attribute ('_self' or '_blank').
 *   @var string[]   $categories  Array of category slugs.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

// Ensure required variables exist.
if ( ! isset( $product ) || ! $product instanceof WC_Product ) {
	return;
}

$pid        = $product->get_id();
$is_sold    = $is_sold ?? false;
$show_price = $show_price ?? true;
$link_url   = get_permalink( $pid );
$title      = $product->get_name();
$image_id   = $product->get_image_id();
$categories = $categories ?? [];

// Build CSS classes.
$item_classes = [ 'sah-gallery__item' ];
if ( $is_sold ) {
	$item_classes[] = 'sah-gallery__item--sold';
}

$cat_string    = implode( ' ', array_map( 'sanitize_html_class', $categories ) );
$status_string = $is_sold ? 'sold' : 'available';
?>
<article
	class="<?php echo esc_attr( implode( ' ', $item_classes ) ); ?>"
	data-category="<?php echo esc_attr( $cat_string ); ?>"
	data-status="<?php echo esc_attr( $status_string ); ?>"
>
	<a
		href="<?php echo esc_url( $link_url ); ?>"
		class="sah-gallery__item-link"
		target="<?php echo esc_attr( $link_target ?? '_self' ); ?>"
		<?php if ( '_blank' === ( $link_target ?? '_self' ) ) : ?>
			rel="noopener noreferrer"
		<?php endif; ?>
	>
		<div class="sah-gallery__item-image">
			<?php if ( $image_id ) : ?>
				<?php
				echo wp_get_attachment_image(
					$image_id,
					'medium',
					false,
					[
						'alt'   => esc_attr( $title ),
						'class' => 'sah-gallery__item-img',
					]
				);
				?>
			<?php else : ?>
				<div class="sah-gallery__item-placeholder" aria-hidden="true"></div>
			<?php endif; ?>

			<?php if ( $is_sold ) : ?>
				<span class="sah-sold-badge" aria-label="<?php esc_attr_e( 'Sold', 'swapnaarthub' ); ?>">
					<?php esc_html_e( 'SOLD', 'swapnaarthub' ); ?>
				</span>
			<?php endif; ?>
		</div>

		<div class="sah-gallery__item-info">
			<h3 class="sah-gallery__item-title"><?php echo esc_html( $title ); ?></h3>

			<?php if ( $show_price ) : ?>
				<p class="sah-gallery__item-price">
					<?php if ( $is_sold ) : ?>
						<span class="sah-price-sold"><?php esc_html_e( 'SOLD', 'swapnaarthub' ); ?></span>
					<?php else : ?>
						<?php echo wp_kses_post( $product->get_price_html() ); ?>
					<?php endif; ?>
				</p>
			<?php endif; ?>

			<?php
			// Show medium / dimensions if available.
			$medium     = get_post_meta( $pid, '_sah_medium', true );
			$dimensions = get_post_meta( $pid, '_sah_dimensions', true );

			if ( $medium || $dimensions ) :
				?>
				<p class="sah-gallery__item-meta">
					<?php if ( $medium ) : ?>
						<span class="sah-meta-medium"><?php echo esc_html( $medium ); ?></span>
					<?php endif; ?>
					<?php if ( $medium && $dimensions ) : ?>
						<span class="sah-meta-sep"> · </span>
					<?php endif; ?>
					<?php if ( $dimensions ) : ?>
						<span class="sah-meta-dimensions"><?php echo esc_html( $dimensions ); ?></span>
					<?php endif; ?>
				</p>
			<?php endif; ?>
		</div>
	</a>
</article>
