<?php
/**
 * Scripts and styles enqueueing.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns a file version hash for cache busting.
 *
 * @param string $file_path Absolute path to the file.
 * @return string Version string (md5 of filemtime, or theme version as fallback).
 */
function sah_asset_version( $file_path ) {
	if ( file_exists( $file_path ) ) {
		return substr( md5( (string) filemtime( $file_path ) ), 0, 8 );
	}
	return SAH_VERSION;
}

/**
 * Enqueue Google Fonts.
 */
function sah_enqueue_fonts() {
	$fonts_url = add_query_arg(
		array(
			'family'  => rawurlencode( 'Cormorant+Garant:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,600&family=Inter:wght@300;400;500;600' ),
			'display' => 'swap',
		),
		'https://fonts.googleapis.com/css2'
	);

	wp_enqueue_style(
		'swapnaarthub-fonts',
		$fonts_url,
		array(),
		null
	);
}
add_action( 'wp_enqueue_scripts', 'sah_enqueue_fonts' );

/**
 * Enqueue theme scripts and styles.
 */
function sah_enqueue_assets() {
	$css_path = SAH_DIR . '/assets/css/main.css';
	$js_path  = SAH_DIR . '/assets/js/main.js';

	// Main stylesheet.
	wp_enqueue_style(
		'swapnaarthub-style',
		get_stylesheet_uri(),
		array(),
		SAH_VERSION
	);

	// Main CSS.
	wp_enqueue_style(
		'swapnaarthub-main',
		SAH_URI . '/assets/css/main.css',
		array( 'swapnaarthub-style' ),
		sah_asset_version( $css_path )
	);

	// Main JS.
	wp_enqueue_script(
		'swapnaarthub-main',
		SAH_URI . '/assets/js/main.js',
		array(),
		sah_asset_version( $js_path ),
		true
	);

	// Localize script data.
	wp_localize_script(
		'swapnaarthub-main',
		'sahData',
		array(
			'ajaxUrl'    => esc_url( admin_url( 'admin-ajax.php' ) ),
			'nonce'      => wp_create_nonce( 'sah_nonce' ),
			'homeUrl'    => esc_url( home_url( '/' ) ),
			'isHomePage' => is_front_page() ? 'true' : 'false',
			'strings'    => array(
				'backToTop'  => __( 'Back to top', 'swapnaarthub' ),
				'menuOpen'   => __( 'Open menu', 'swapnaarthub' ),
				'menuClose'  => __( 'Close menu', 'swapnaarthub' ),
			),
		)
	);

	// WooCommerce styles – only on WC pages.
	if ( function_exists( 'is_woocommerce' ) ) {
		if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			$wc_css_path = SAH_DIR . '/assets/css/woocommerce.css';
			wp_enqueue_style(
				'swapnaarthub-woocommerce',
				SAH_URI . '/assets/css/woocommerce.css',
				array( 'swapnaarthub-main' ),
				sah_asset_version( $wc_css_path )
			);
		}
	}

	// Gallery JS – only on gallery/shop/product pages.
	$gallery_js_path = SAH_DIR . '/assets/js/gallery.js';
	$load_gallery    = false;

	if ( function_exists( 'is_woocommerce' ) && ( is_shop() || is_product_archive() || is_product_category() ) ) {
		$load_gallery = true;
	}

	// Also load on pages using the Artwork Gallery template.
	if ( is_page_template( 'templates/template-gallery.php' ) ) {
		$load_gallery = true;
	}

	if ( $load_gallery ) {
		wp_enqueue_script(
			'swapnaarthub-gallery',
			SAH_URI . '/assets/js/gallery.js',
			array( 'swapnaarthub-main' ),
			sah_asset_version( $gallery_js_path ),
			true
		);

		wp_localize_script(
			'swapnaarthub-gallery',
			'sahGallery',
			array(
				'ajaxUrl' => esc_url( admin_url( 'admin-ajax.php' ) ),
				'nonce'   => wp_create_nonce( 'sah_gallery_nonce' ),
				'strings' => array(
					'loading'  => __( 'Loading artworks...', 'swapnaarthub' ),
					'noResult' => __( 'No artworks found.', 'swapnaarthub' ),
					'loadMore' => __( 'Load More', 'swapnaarthub' ),
				),
			)
		);
	}

	// Inline critical CSS.
	$critical_css = sah_get_critical_css();
	if ( $critical_css ) {
		wp_add_inline_style( 'swapnaarthub-style', $critical_css );
	}
}
add_action( 'wp_enqueue_scripts', 'sah_enqueue_assets' );

/**
 * Remove default WooCommerce styles.
 */
function sah_remove_woocommerce_styles() {
	add_filter( 'woocommerce_enqueue_styles', '__return_empty_array' );
}
add_action( 'wp_enqueue_scripts', 'sah_remove_woocommerce_styles', 5 );

/**
 * Returns inline critical CSS for above-the-fold rendering.
 *
 * @return string
 */
function sah_get_critical_css() {
	return '
		body{margin:0;font-family:\'Inter\',-apple-system,BlinkMacSystemFont,sans-serif;background:#FAFAF8;color:#1A1A1A;}
		.site-header{position:fixed;top:0;left:0;right:0;z-index:1000;padding:1rem clamp(1rem,5vw,2.5rem);background:transparent;transition:0.3s cubic-bezier(0.4,0,0.2,1);}
		.site-header.scrolled{background:#fff;box-shadow:0 4px 16px rgba(0,0,0,0.08);}
		.sah-hero{min-height:100vh;display:flex;align-items:center;justify-content:center;background:#1A1A1A;}
		.skip-link{position:absolute;left:-9999px;top:1rem;z-index:999999;background:#C8A26A;color:#fff;padding:0.75rem 1.5rem;}
		.skip-link:focus{left:1rem;}
	';
}

/**
 * Enqueue editor styles.
 */
function sah_editor_styles() {
	add_editor_style( 'assets/css/editor.css' );
}
add_action( 'after_setup_theme', 'sah_editor_styles' );

/**
 * Add preconnect for Google Fonts performance.
 */
function sah_preconnect_google_fonts() {
	echo '<link rel="preconnect" href="https://fonts.googleapis.com">' . "\n";
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n";
}
add_action( 'wp_head', 'sah_preconnect_google_fonts', 1 );
