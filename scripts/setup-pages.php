<?php
/**
 * Swapna Art Hub – Page Setup Script
 *
 * Run via WP-CLI:
 *   wp eval-file /scripts/setup-pages.php --allow-root
 *
 * Creates all required site pages (skips if already existing),
 * configures WooCommerce page IDs, sets the front page, and
 * assigns pages to navigation menus.
 */

if ( ! defined( 'ABSPATH' ) ) {
    die( 'This script must be run via WP-CLI (wp eval-file).' . PHP_EOL );
}

// ============================================================
// Helper: create a page if it does not already exist
// ============================================================

/**
 * @param array{
 *   title:    string,
 *   slug:     string,
 *   template: string,
 *   content:  string,
 *   status:   string,
 * } $args
 * @return int  Post ID of the existing or newly created page
 */
function sah_ensure_page( array $args ): int {
    $existing = get_page_by_path( $args['slug'], OBJECT, 'page' );

    if ( $existing ) {
        WP_CLI::log( sprintf( '  SKIP  %s (already exists, ID %d)', $args['title'], $existing->ID ) );
        return (int) $existing->ID;
    }

    $page_id = wp_insert_post( [
        'post_title'   => $args['title'],
        'post_name'    => $args['slug'],
        'post_content' => $args['content'] ?? '',
        'post_status'  => $args['status']  ?? 'publish',
        'post_type'    => 'page',
        'post_author'  => 1,
    ], true );

    if ( is_wp_error( $page_id ) ) {
        WP_CLI::warning( sprintf( 'Failed to create page "%s": %s', $args['title'], $page_id->get_error_message() ) );
        return 0;
    }

    // Set page template
    if ( ! empty( $args['template'] ) ) {
        update_post_meta( $page_id, '_wp_page_template', $args['template'] );
    }

    WP_CLI::log( sprintf( ' CREATE  %s (ID %d, template: %s)', $args['title'], $page_id, $args['template'] ?? 'default' ) );
    return (int) $page_id;
}

// ============================================================
// 1. Define pages
// ============================================================

WP_CLI::log( '' );
WP_CLI::log( '=== Creating site pages ===' );
WP_CLI::log( '' );

$pages = [];

// --- Standard site pages ---

$pages['home'] = sah_ensure_page( [
    'title'    => 'Home',
    'slug'     => 'home',
    'template' => 'front-page.php',
    'content'  => '',
] );

$pages['gallery'] = sah_ensure_page( [
    'title'    => 'Gallery',
    'slug'     => 'gallery',
    'template' => 'template-gallery.php',
    'content'  => '[sah_gallery]',
] );

$pages['about'] = sah_ensure_page( [
    'title'    => 'About',
    'slug'     => 'about',
    'template' => 'template-about.php',
    'content'  => '',
] );

$pages['contact'] = sah_ensure_page( [
    'title'    => 'Contact',
    'slug'     => 'contact',
    'template' => 'template-contact.php',
    'content'  => '',
] );

$pages['shipping'] = sah_ensure_page( [
    'title'    => 'Shipping & Returns',
    'slug'     => 'shipping-returns',
    'template' => 'template-shipping.php',
    'content'  => '',
] );

$pages['privacy'] = sah_ensure_page( [
    'title'    => 'Privacy Policy',
    'slug'     => 'privacy-policy',
    'template' => 'template-privacy.php',
    'content'  => '',
] );

$pages['terms'] = sah_ensure_page( [
    'title'    => 'Terms & Conditions',
    'slug'     => 'terms-conditions',
    'template' => 'template-terms.php',
    'content'  => '',
] );

// --- WooCommerce pages ---
// WooCommerce can create these itself, but we ensure they exist here
// so we can reference their IDs for the woocommerce_* options.

$pages['shop'] = sah_ensure_page( [
    'title'    => 'Shop',
    'slug'     => 'shop',
    'template' => '',
    'content'  => '',
] );

$pages['cart'] = sah_ensure_page( [
    'title'    => 'Cart',
    'slug'     => 'cart',
    'template' => '',
    'content'  => '[woocommerce_cart]',
] );

$pages['checkout'] = sah_ensure_page( [
    'title'    => 'Checkout',
    'slug'     => 'checkout',
    'template' => '',
    'content'  => '[woocommerce_checkout]',
] );

$pages['my-account'] = sah_ensure_page( [
    'title'    => 'My Account',
    'slug'     => 'my-account',
    'template' => '',
    'content'  => '[woocommerce_my_account]',
] );

// ============================================================
// 2. Reading settings – set static front page
// ============================================================

WP_CLI::log( '' );
WP_CLI::log( '=== Configuring reading settings ===' );

if ( $pages['home'] > 0 ) {
    update_option( 'show_on_front', 'page' );
    update_option( 'page_on_front', $pages['home'] );
    WP_CLI::log( sprintf( '  SET   show_on_front = page, page_on_front = %d (Home)', $pages['home'] ) );
} else {
    WP_CLI::warning( 'Home page ID is 0 – could not set static front page' );
}

// ============================================================
// 3. WooCommerce page IDs
// ============================================================

WP_CLI::log( '' );
WP_CLI::log( '=== Setting WooCommerce page IDs ===' );

$wc_page_map = [
    'woocommerce_shop_page_id'       => $pages['shop'],
    'woocommerce_cart_page_id'       => $pages['cart'],
    'woocommerce_checkout_page_id'   => $pages['checkout'],
    'woocommerce_myaccount_page_id'  => $pages['my-account'],
];

foreach ( $wc_page_map as $option => $page_id ) {
    if ( $page_id > 0 ) {
        update_option( $option, $page_id );
        WP_CLI::log( sprintf( '  SET   %s = %d', $option, $page_id ) );
    } else {
        WP_CLI::warning( sprintf( 'Skipping %s – page ID is 0', $option ) );
    }
}

// ============================================================
// 4. Navigation menus
// ============================================================

WP_CLI::log( '' );
WP_CLI::log( '=== Setting up navigation menus ===' );

// Primary (Header) menu
$primary_menu_name = 'Primary Menu';
$primary_menu_id   = wp_create_nav_menu( $primary_menu_name );

if ( is_wp_error( $primary_menu_id ) ) {
    // Menu already exists
    $existing_menu   = wp_get_nav_menu_object( $primary_menu_name );
    $primary_menu_id = $existing_menu ? $existing_menu->term_id : 0;
    WP_CLI::log( sprintf( '  SKIP  Primary Menu already exists (ID %d)', $primary_menu_id ) );
} else {
    WP_CLI::log( sprintf( ' CREATE  Primary Menu (ID %d)', $primary_menu_id ) );
}

if ( $primary_menu_id > 0 ) {
    $primary_pages = [ 'home' => 'Home', 'gallery' => 'Gallery', 'shop' => 'Shop', 'about' => 'About', 'contact' => 'Contact' ];
    foreach ( $primary_pages as $key => $label ) {
        if ( isset( $pages[ $key ] ) && $pages[ $key ] > 0 ) {
            wp_update_nav_menu_item( $primary_menu_id, 0, [
                'menu-item-title'     => $label,
                'menu-item-object-id' => $pages[ $key ],
                'menu-item-object'    => 'page',
                'menu-item-type'      => 'post_type',
                'menu-item-status'    => 'publish',
            ] );
        }
    }
    WP_CLI::log( '  SET   Primary Menu items: ' . implode( ', ', array_values( $primary_pages ) ) );
}

// Footer menu
$footer_menu_name = 'Footer Menu';
$footer_menu_id   = wp_create_nav_menu( $footer_menu_name );

if ( is_wp_error( $footer_menu_id ) ) {
    $existing_menu  = wp_get_nav_menu_object( $footer_menu_name );
    $footer_menu_id = $existing_menu ? $existing_menu->term_id : 0;
    WP_CLI::log( sprintf( '  SKIP  Footer Menu already exists (ID %d)', $footer_menu_id ) );
} else {
    WP_CLI::log( sprintf( ' CREATE  Footer Menu (ID %d)', $footer_menu_id ) );
}

if ( $footer_menu_id > 0 ) {
    $footer_pages = [
        'shipping'  => 'Shipping & Returns',
        'privacy'   => 'Privacy Policy',
        'terms'     => 'Terms & Conditions',
        'contact'   => 'Contact',
        'my-account' => 'My Account',
    ];
    foreach ( $footer_pages as $key => $label ) {
        if ( isset( $pages[ $key ] ) && $pages[ $key ] > 0 ) {
            wp_update_nav_menu_item( $footer_menu_id, 0, [
                'menu-item-title'     => $label,
                'menu-item-object-id' => $pages[ $key ],
                'menu-item-object'    => 'page',
                'menu-item-type'      => 'post_type',
                'menu-item-status'    => 'publish',
            ] );
        }
    }
    WP_CLI::log( '  SET   Footer Menu items: ' . implode( ', ', array_values( $footer_pages ) ) );
}

// Assign menus to theme locations
$locations = get_theme_mod( 'nav_menu_locations', [] );
$locations['primary'] = $primary_menu_id;
$locations['footer']  = $footer_menu_id;
set_theme_mod( 'nav_menu_locations', $locations );
WP_CLI::log( '  SET   Nav menus assigned to theme locations (primary, footer)' );

// ============================================================
// Done
// ============================================================

WP_CLI::log( '' );
WP_CLI::success( 'Page setup complete.' );
WP_CLI::log( '' );
