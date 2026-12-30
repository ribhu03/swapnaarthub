<?php
/**
 * WooCommerce integration.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

// Only proceed if WooCommerce is active.
if ( ! class_exists( 'WooCommerce' ) ) {
	return;
}

// =============================================================================
// LAYOUT / STRUCTURE
// =============================================================================

/**
 * Remove WooCommerce default breadcrumb (we use our own).
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

/**
 * Remove WooCommerce sidebar.
 */
remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

/**
 * Remove default WooCommerce wrappers.
 */
remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );

/**
 * Add custom content wrappers.
 */
function sah_woocommerce_before_main_content() {
	echo '<main id="main-content" class="sah-wc-main">';
	echo '<div class="sah-container">';
}
add_action( 'woocommerce_before_main_content', 'sah_woocommerce_before_main_content', 10 );

function sah_woocommerce_after_main_content() {
	echo '</div>';
	echo '</main>';
}
add_action( 'woocommerce_after_main_content', 'sah_woocommerce_after_main_content', 10 );

// =============================================================================
// PRODUCT COLUMNS & COUNT
// =============================================================================

/**
 * Product columns per row.
 *
 * @return int
 */
function sah_product_columns() {
	return 3;
}
add_filter( 'loop_shop_columns', 'sah_product_columns' );

/**
 * Products per page.
 *
 * @return int
 */
function sah_products_per_page() {
	return 12;
}
add_filter( 'loop_shop_per_page', 'sah_products_per_page' );

// =============================================================================
// PRODUCT CARDS
// =============================================================================

/**
 * Add sold badge to product thumbnails.
 */
function sah_add_sold_badge() {
	global $product;

	if ( ! $product ) {
		return;
	}

	$post_id  = $product->get_id();
	$is_sold  = sah_is_sold( $post_id );

	if ( $is_sold ) {
		echo '<span class="sah-sold-badge" aria-label="' . esc_attr__( 'Sold', 'swapnaarthub' ) . '">' . esc_html__( 'SOLD', 'swapnaarthub' ) . '</span>';
	}
}
add_action( 'woocommerce_before_shop_loop_item_title', 'sah_add_sold_badge', 5 );

/**
 * Remove default WC sale flash (we handle it ourselves).
 */
remove_action( 'woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10 );
remove_action( 'woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10 );

/**
 * Custom "Add to cart" button text.
 *
 * @param string     $text    Original text.
 * @param WC_Product $product Product object.
 * @return string
 */
function sah_add_to_cart_text( $text, $product ) {
	if ( 'simple' === $product->get_type() && $product->is_purchasable() && $product->is_in_stock() ) {
		return __( 'Purchase Artwork', 'swapnaarthub' );
	}
	return $text;
}
add_filter( 'woocommerce_product_add_to_cart_text', 'sah_add_to_cart_text', 10, 2 );
add_filter( 'woocommerce_product_single_add_to_cart_text', 'sah_add_to_cart_text', 10, 2 );

// =============================================================================
// EMPTY CART
// =============================================================================

/**
 * Custom empty cart message.
 *
 * @return string
 */
function sah_empty_cart_message() {
	return wp_kses_post(
		sprintf(
			/* translators: %s: shop URL */
			__( 'Your cart is empty. <a href="%s">Browse our collection</a> to find the perfect piece for your space.', 'swapnaarthub' ),
			esc_url( wc_get_page_permalink( 'shop' ) )
		)
	);
}
add_filter( 'wc_empty_cart_message', 'sah_empty_cart_message' );

// =============================================================================
// CHECKOUT FIELDS
// =============================================================================

/**
 * Modify checkout fields.
 *
 * @param array $fields Checkout fields.
 * @return array
 */
function sah_modify_checkout_fields( $fields ) {
	// Remove company field.
	if ( isset( $fields['billing']['billing_company'] ) ) {
		unset( $fields['billing']['billing_company'] );
	}

	if ( isset( $fields['shipping']['shipping_company'] ) ) {
		unset( $fields['shipping']['shipping_company'] );
	}

	// Keep order notes but rename label.
	if ( isset( $fields['order']['order_comments'] ) ) {
		$fields['order']['order_comments']['placeholder'] = __( 'Any special requests or framing preferences for your artwork?', 'swapnaarthub' );
		$fields['order']['order_comments']['label']       = __( 'Notes for the Artist', 'swapnaarthub' );
	}

	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'sah_modify_checkout_fields' );

// =============================================================================
// CART FRAGMENT
// =============================================================================

/**
 * Custom cart fragment for AJAX cart count updates.
 *
 * @param array $fragments Cart fragments.
 * @return array
 */
function sah_cart_fragment( $fragments ) {
	$cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;

	ob_start();
	echo '<span class="sah-cart-count" data-count="' . esc_attr( $cart_count ) . '"' . ( $cart_count > 0 ? '' : ' hidden' ) . '>' . esc_html( $cart_count ) . '</span>';
	$fragments['.sah-cart-count'] = ob_get_clean();

	return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'sah_cart_fragment' );

// =============================================================================
// NOTICES
// =============================================================================

/**
 * Add wrapper classes to WC notices for custom styling.
 */
function sah_wc_notice_wrapper( $message, $notice_type ) {
	$class = 'sah-notice sah-notice--' . esc_attr( $notice_type );
	return '<div class="' . $class . '">' . wp_kses_post( $message ) . '</div>';
}

// =============================================================================
// SINGLE PRODUCT
// =============================================================================

/**
 * Add breadcrumb before single product.
 */
function sah_single_product_breadcrumb() {
	if ( function_exists( 'sah_breadcrumb' ) ) {
		sah_breadcrumb();
	}
}
add_action( 'woocommerce_before_single_product', 'sah_single_product_breadcrumb', 5 );

/**
 * Remove product meta from single product summary (we place it elsewhere).
 */
remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );

/**
 * Add custom artwork meta section.
 */
function sah_single_product_artwork_meta() {
	global $product;

	if ( ! $product ) {
		return;
	}

	$meta = sah_get_artwork_meta( $product->get_id() );

	if ( empty( array_filter( $meta ) ) ) {
		return;
	}

	$fields = array(
		'medium'     => __( 'Medium', 'swapnaarthub' ),
		'dimensions' => __( 'Dimensions', 'swapnaarthub' ),
		'year'       => __( 'Year', 'swapnaarthub' ),
		'series'     => __( 'Series', 'swapnaarthub' ),
	);

	echo '<div class="sah-artwork-meta">';
	echo '<h4 class="sah-artwork-meta__title">' . esc_html__( 'Artwork Details', 'swapnaarthub' ) . '</h4>';
	echo '<dl class="sah-artwork-meta__list">';

	foreach ( $fields as $key => $label ) {
		if ( ! empty( $meta[ $key ] ) ) {
			echo '<div class="sah-artwork-meta__item">';
			echo '<dt>' . esc_html( $label ) . '</dt>';
			echo '<dd>' . esc_html( $meta[ $key ] ) . '</dd>';
			echo '</div>';
		}
	}

	echo '</dl>';
	echo '</div>';
}
add_action( 'woocommerce_single_product_summary', 'sah_single_product_artwork_meta', 25 );

/**
 * Display sold message on single product if sold.
 */
function sah_single_product_sold_message() {
	global $product;

	if ( ! $product ) {
		return;
	}

	if ( sah_is_sold( $product->get_id() ) ) {
		echo '<div class="sah-sold-message">';
		echo '<span class="sah-sold-badge sah-sold-badge--large">' . esc_html__( 'SOLD', 'swapnaarthub' ) . '</span>';
		echo '<p class="sah-sold-message__text">' . esc_html__( 'This artwork has found its home. Browse our available collection or commission a bespoke piece.', 'swapnaarthub' ) . '</p>';
		echo '<a href="' . esc_url( wc_get_page_permalink( 'shop' ) ) . '" class="sah-btn sah-btn--secondary">' . esc_html__( 'Browse Available Artwork', 'swapnaarthub' ) . '</a>';
		echo '</div>';
	}
}
add_action( 'woocommerce_single_product_summary', 'sah_single_product_sold_message', 28 );

// =============================================================================
// SHOP ARCHIVE
// =============================================================================

/**
 * Add breadcrumb before shop archive.
 */
function sah_shop_breadcrumb() {
	if ( ! is_shop() && ! is_product_category() && ! is_product_tag() ) {
		return;
	}
	if ( function_exists( 'sah_breadcrumb' ) ) {
		sah_breadcrumb();
	}
}
add_action( 'woocommerce_before_main_content', 'sah_shop_breadcrumb', 20 );

/**
 * Remove default WC result count and ordering (we place them in a custom bar).
 */
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_result_count', 20 );
remove_action( 'woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30 );

/**
 * Add custom shop toolbar.
 */
function sah_shop_toolbar() {
	if ( ! is_shop() && ! is_product_archive() ) {
		return;
	}
	echo '<div class="sah-shop-toolbar">';
	echo '<div class="sah-shop-toolbar__results">';
	woocommerce_result_count();
	echo '</div>';
	echo '<div class="sah-shop-toolbar__sort">';
	woocommerce_catalog_ordering();
	echo '</div>';
	echo '</div>';
}
add_action( 'woocommerce_before_shop_loop', 'sah_shop_toolbar', 25 );
