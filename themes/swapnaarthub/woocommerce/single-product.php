<?php
/**
 * WooCommerce template override.
 * @see https://docs.woocommerce.com/document/template-structure/
 * @version 1.6.4
 *
 * Custom single product page.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );
?>

<main id="main-content" class="site-main sah-single-product-page">
	<div class="sah-container sah-section--sm">

		<?php
		/**
		 * Hook: woocommerce_before_main_content.
		 * Removes woocommerce_output_content_wrapper (removed in inc/woocommerce.php).
		 */
		do_action( 'woocommerce_before_main_content' );

		while ( have_posts() ) :
			the_post();

			/**
			 * Hook: woocommerce_before_single_product.
			 * Outputs breadcrumb (added in inc/woocommerce.php).
			 */
			do_action( 'woocommerce_before_single_product' );

			if ( post_password_required() ) {
				echo get_the_password_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				return;
			}
			?>

			<article id="product-<?php the_ID(); ?>" <?php wc_product_class( 'sah-single-product', wc_get_product() ); ?>>

				<div class="sah-single-product__layout">

					<!-- Product Gallery -->
					<div class="sah-single-product__gallery">
						<?php
						/**
						 * Hook: woocommerce_before_single_product_summary.
						 * Outputs: product image gallery.
						 */
						do_action( 'woocommerce_before_single_product_summary' );
						?>
					</div>

					<!-- Product Summary -->
					<div class="sah-single-product__summary">
						<?php
						/**
						 * Hook: woocommerce_single_product_summary.
						 * Outputs: title, price, excerpt, sold message, artwork meta, add to cart, meta.
						 */
						do_action( 'woocommerce_single_product_summary' );
						?>
					</div>

				</div><!-- .sah-single-product__layout -->

				<!-- Product Tabs (description, additional info, reviews) -->
				<div class="sah-single-product__tabs">
					<?php
					/**
					 * Hook: woocommerce_after_single_product_summary.
					 * Outputs: tabs, upsells, related products.
					 */
					do_action( 'woocommerce_after_single_product_summary' );
					?>
				</div>

			</article><!-- #product-<?php the_ID(); ?> -->

		<?php endwhile; ?>

		<?php
		/**
		 * Hook: woocommerce_after_main_content.
		 */
		do_action( 'woocommerce_after_main_content' );
		?>

	</div><!-- .sah-container -->
</main>

<?php
get_footer( 'shop' );
