<?php
/**
 * WooCommerce template override.
 * @see https://docs.woocommerce.com/document/template-structure/
 * @version 3.3.0
 *
 * Custom product archive / shop page.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' );
?>

<main id="main-content" class="site-main sah-wc-main sah-shop-page">

	<div class="sah-page-header sah-page-header--shop">
		<div class="sah-container">
			<?php
			if ( function_exists( 'sah_breadcrumb' ) ) {
				sah_breadcrumb();
			}
			?>

			<?php if ( apply_filters( 'woocommerce_show_page_title', true ) ) : ?>
				<h1 class="sah-page-header__title">
					<?php woocommerce_page_title(); ?>
				</h1>
			<?php endif; ?>

			<?php
			/**
			 * Hook: woocommerce_archive_description.
			 */
			do_action( 'woocommerce_archive_description' );
			?>
		</div>
	</div>

	<div class="sah-container sah-section--sm">

		<?php if ( woocommerce_product_loop() ) : ?>

			<?php
			/**
			 * Hook: woocommerce_before_shop_loop.
			 * Outputs: result count + ordering dropdown via our sah_shop_toolbar().
			 */
			do_action( 'woocommerce_before_shop_loop' );
			?>

			<?php woocommerce_product_loop_start(); ?>

				<?php if ( wc_get_loop_prop( 'total' ) ) : ?>
					<?php while ( have_posts() ) : ?>
						<?php the_post(); ?>
						<?php
						/**
						 * Hook: woocommerce_shop_loop.
						 */
						do_action( 'woocommerce_shop_loop' );
						wc_get_template_part( 'content', 'product' );
						?>
					<?php endwhile; ?>
				<?php endif; ?>

			<?php woocommerce_product_loop_end(); ?>

			<?php
			/**
			 * Hook: woocommerce_after_shop_loop.
			 * Outputs: pagination.
			 */
			do_action( 'woocommerce_after_shop_loop' );
			?>

		<?php else : ?>
			<?php
			/**
			 * Hook: woocommerce_no_products_found.
			 * Default hooked: wc_no_products_found.
			 */
			do_action( 'woocommerce_no_products_found' );
			?>
		<?php endif; ?>

	</div><!-- .sah-container -->
</main>

<?php
get_footer( 'shop' );
