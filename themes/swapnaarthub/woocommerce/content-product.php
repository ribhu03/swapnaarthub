<?php
/**
 * WooCommerce template override.
 * @see https://docs.woocommerce.com/document/template-structure/
 * @version 3.6.0
 *
 * Custom product card for the shop loop.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Ensure visibility.
if ( empty( $product ) || ! $product->is_visible() ) {
	return;
}

$post_id  = $product->get_id();
$is_sold  = sah_is_sold( $post_id );
$thumb_id = get_post_thumbnail_id( $post_id );
$thumb_url = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'artwork-thumbnail' ) : wc_placeholder_img_src( 'artwork-thumbnail' );
$thumb_alt = $thumb_id ? get_post_meta( $thumb_id, '_wp_attachment_image_alt', true ) : $product->get_name();
?>
<article <?php wc_product_class( 'sah-product-card' . ( $is_sold ? ' sah-product-card--sold' : '' ), $product ); ?>>

	<a href="<?php the_permalink(); ?>" class="sah-product-card__image-link" tabindex="-1" aria-hidden="true">
		<div class="sah-product-card__image-wrap">
			<img
				src="<?php echo esc_url( $thumb_url ); ?>"
				alt="<?php echo esc_attr( $thumb_alt ); ?>"
				class="sah-product-card__image"
				loading="lazy"
				width="600"
				height="600"
			>

			<?php if ( $is_sold ) : ?>
				<span class="sah-sold-badge" aria-label="<?php esc_attr_e( 'Sold', 'swapnaarthub' ); ?>"><?php esc_html_e( 'SOLD', 'swapnaarthub' ); ?></span>
			<?php endif; ?>

			<div class="sah-product-card__hover-overlay" aria-hidden="true">
				<span class="sah-product-card__view-label"><?php esc_html_e( 'View Artwork', 'swapnaarthub' ); ?></span>
			</div>
		</div>
	</a>

	<div class="sah-product-card__body">
		<?php
		// Product categories.
		$cats = get_the_terms( $post_id, 'product_cat' );
		if ( $cats && ! is_wp_error( $cats ) ) :
			$cat = reset( $cats );
		?>
			<a href="<?php echo esc_url( get_term_link( $cat ) ); ?>" class="sah-product-card__cat">
				<?php echo esc_html( $cat->name ); ?>
			</a>
		<?php endif; ?>

		<h2 class="sah-product-card__title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</h2>

		<?php if ( ! $is_sold ) : ?>
			<div class="sah-product-card__price">
				<?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
		<?php else : ?>
			<div class="sah-product-card__sold-label">
				<?php esc_html_e( 'No longer available', 'swapnaarthub' ); ?>
			</div>
		<?php endif; ?>

		<?php if ( ! $is_sold ) : ?>
			<div class="sah-product-card__actions">
				<?php
				/**
				 * Hook: woocommerce_after_shop_loop_item.
				 * Outputs add to cart button.
				 */
				do_action( 'woocommerce_after_shop_loop_item' );
				?>
			</div>
		<?php endif; ?>
	</div>

</article>
