<?php
/**
 * Theme setup.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Sets up theme defaults and registers support for various WordPress features.
 */
function sah_setup() {
	// Make theme available for translation.
	load_theme_textdomain( 'swapnaarthub', SAH_DIR . '/languages' );

	// Let WordPress manage the document title.
	add_theme_support( 'title-tag' );

	// Enable support for Post Thumbnails on posts and pages.
	add_theme_support( 'post-thumbnails' );

	// Switch default core markup for search form, comment form, and comments
	// to output valid HTML5.
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	// Add support for custom logo.
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 100,
			'width'       => 300,
			'flex-height' => true,
			'flex-width'  => true,
			'header-text' => array( 'site-title', 'site-description' ),
		)
	);

	// WooCommerce support.
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	// Editor color palette.
	add_theme_support(
		'editor-color-palette',
		array(
			array(
				'name'  => __( 'Background', 'swapnaarthub' ),
				'slug'  => 'background',
				'color' => '#FAFAF8',
			),
			array(
				'name'  => __( 'Background Alt', 'swapnaarthub' ),
				'slug'  => 'background-alt',
				'color' => '#F4F1EC',
			),
			array(
				'name'  => __( 'Dark', 'swapnaarthub' ),
				'slug'  => 'dark',
				'color' => '#1A1A1A',
			),
			array(
				'name'  => __( 'Accent', 'swapnaarthub' ),
				'slug'  => 'accent',
				'color' => '#C8A26A',
			),
			array(
				'name'  => __( 'Accent Dark', 'swapnaarthub' ),
				'slug'  => 'accent-dark',
				'color' => '#9E7A45',
			),
		)
	);

	// Editor font sizes.
	add_theme_support(
		'editor-font-sizes',
		array(
			array(
				'name' => __( 'Small', 'swapnaarthub' ),
				'slug' => 'small',
				'size' => 14,
			),
			array(
				'name' => __( 'Normal', 'swapnaarthub' ),
				'slug' => 'normal',
				'size' => 16,
			),
			array(
				'name' => __( 'Large', 'swapnaarthub' ),
				'slug' => 'large',
				'size' => 24,
			),
			array(
				'name' => __( 'Huge', 'swapnaarthub' ),
				'slug' => 'huge',
				'size' => 36,
			),
		)
	);

	// Wide alignment support.
	add_theme_support( 'align-wide' );

	// Responsive embeds.
	add_theme_support( 'responsive-embeds' );

	// Custom background.
	add_theme_support(
		'custom-background',
		array(
			'default-color' => 'FAFAF8',
		)
	);

	// Register navigation menus.
	register_nav_menus(
		array(
			'primary'      => __( 'Primary Navigation', 'swapnaarthub' ),
			'footer-links' => __( 'Footer Links', 'swapnaarthub' ),
			'footer-legal' => __( 'Footer Legal Links', 'swapnaarthub' ),
		)
	);

	// Register image sizes.
	add_image_size( 'artwork-thumbnail', 600, 600, true );
	add_image_size( 'artwork-medium', 900, 900, false );
	add_image_size( 'artwork-large', 1400, 1400, false );
	add_image_size( 'artwork-hero', 1920, 800, true );

	// Set default post thumbnail size.
	set_post_thumbnail_size( 600, 600, true );
}
add_action( 'after_setup_theme', 'sah_setup' );

/**
 * Add custom image sizes to media library.
 *
 * @param array $sizes Existing image sizes.
 * @return array
 */
function sah_custom_image_sizes( $sizes ) {
	return array_merge(
		$sizes,
		array(
			'artwork-thumbnail' => __( 'Artwork Thumbnail (600x600)', 'swapnaarthub' ),
			'artwork-medium'    => __( 'Artwork Medium (900x900)', 'swapnaarthub' ),
			'artwork-large'     => __( 'Artwork Large (1400x1400)', 'swapnaarthub' ),
			'artwork-hero'      => __( 'Artwork Hero (1920x800)', 'swapnaarthub' ),
		)
	);
}
add_filter( 'image_size_names_choose', 'sah_custom_image_sizes' );

/**
 * Set the content width in pixels, based on the theme's design and stylesheet.
 */
function sah_content_width() {
	$GLOBALS['content_width'] = apply_filters( 'sah_content_width', 1280 );
}
add_action( 'after_setup_theme', 'sah_content_width', 0 );
