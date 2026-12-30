<?php
/**
 * Plugin activation / install routines.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Run on plugin activation.
 */
function sah_activate(): void {
	sah_create_artwork_category();
	sah_create_pages();
	sah_add_capabilities();
	update_option( 'sah_version', SAH_VERSION );
	flush_rewrite_rules();
}

/**
 * Create the "Artwork" product category if it does not already exist.
 */
function sah_create_artwork_category(): void {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}

	$term = get_term_by( 'slug', 'artwork', 'product_cat' );

	if ( false === $term ) {
		wp_insert_term(
			__( 'Artwork', 'swapnaarthub' ),
			'product_cat',
			[
				'slug'        => 'artwork',
				'description' => __( 'Original handmade mandala artworks by Swapna Art Hub.', 'swapnaarthub' ),
			]
		);
	}
}

/**
 * Create required site pages if they do not already exist.
 */
function sah_create_pages(): void {
	$pages = [
		[
			'title'   => __( 'Gallery', 'swapnaarthub' ),
			'slug'    => 'gallery',
			'content' => '[sah_gallery]',
			'option'  => 'sah_gallery_page_id',
		],
		[
			'title'   => __( 'About', 'swapnaarthub' ),
			'slug'    => 'about',
			'content' => '',
			'option'  => '',
		],
		[
			'title'   => __( 'Contact', 'swapnaarthub' ),
			'slug'    => 'contact',
			'content' => '[sah_contact_form]',
			'option'  => '',
		],
		[
			'title'   => __( 'Shipping & Returns', 'swapnaarthub' ),
			'slug'    => 'shipping-returns',
			'content' => '',
			'option'  => '',
		],
		[
			'title'   => __( 'Privacy Policy', 'swapnaarthub' ),
			'slug'    => 'privacy-policy',
			'content' => '',
			'option'  => '',
		],
		[
			'title'   => __( 'Terms & Conditions', 'swapnaarthub' ),
			'slug'    => 'terms-conditions',
			'content' => '',
			'option'  => '',
		],
	];

	foreach ( $pages as $page_data ) {
		$existing = get_page_by_path( $page_data['slug'] );
		if ( null !== $existing ) {
			if ( ! empty( $page_data['option'] ) ) {
				update_option( $page_data['option'], $existing->ID );
			}
			continue;
		}

		$page_id = wp_insert_post(
			[
				'post_title'   => $page_data['title'],
				'post_name'    => $page_data['slug'],
				'post_content' => $page_data['content'],
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_author'  => 1,
			]
		);

		if ( ! is_wp_error( $page_id ) && ! empty( $page_data['option'] ) ) {
			update_option( $page_data['option'], $page_id );
		}
	}

	// Set WooCommerce pages if not already configured.
	sah_configure_wc_pages();
}

/**
 * Wire up WooCommerce page options.
 */
function sah_configure_wc_pages(): void {
	$wc_pages = [
		'shop'      => 'Shop',
		'cart'      => 'Cart',
		'checkout'  => 'Checkout',
		'myaccount' => 'My account',
	];

	foreach ( $wc_pages as $key => $title ) {
		$option_name = 'woocommerce_' . $key . '_page_id';
		if ( get_option( $option_name ) ) {
			continue;
		}

		$existing = get_page_by_path( sanitize_title( $title ) );
		if ( $existing ) {
			update_option( $option_name, $existing->ID );
		}
	}
}

/**
 * Add custom capabilities to administrator and shop-manager roles.
 */
function sah_add_capabilities(): void {
	$roles = [ 'administrator', 'shop_manager' ];

	foreach ( $roles as $role_slug ) {
		$role = get_role( $role_slug );
		if ( $role instanceof WP_Role ) {
			$role->add_cap( 'manage_artwork' );
		}
	}
}
