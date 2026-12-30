<?php
/**
 * Swapna Art Hub - Theme Functions
 *
 * @package SwapnaArtHub
 * @version 1.0.0
 */

defined( 'ABSPATH' ) || exit;

// Theme version constants (use SAH_THEME_VERSION to avoid clash with the SAH plugin's SAH_VERSION)
define( 'SAH_THEME_VERSION', '1.0.0' );
// SAH_VERSION may already be defined by swapnaarthub-core plugin; fall back gracefully.
if ( ! defined( 'SAH_VERSION' ) ) {
	define( 'SAH_VERSION', '1.0.0' );
}
define( 'SAH_DIR', get_template_directory() );
define( 'SAH_URI', get_template_directory_uri() );

// =============================================================================
// INCLUDE FILES
// =============================================================================

$sah_includes = array(
	'/inc/setup.php',
	'/inc/enqueue.php',
	'/inc/woocommerce.php',
	'/inc/template-functions.php',
	'/inc/customizer.php',
);

foreach ( $sah_includes as $file ) {
	$path = SAH_DIR . $file;
	if ( file_exists( $path ) ) {
		require_once $path;
	}
}

// =============================================================================
// PERFORMANCE TWEAKS
// =============================================================================

/**
 * Remove WordPress emoji scripts.
 */
function sah_disable_emojis() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
	add_filter( 'tiny_mce_plugins', 'sah_disable_emojis_tinymce' );
	add_filter( 'wp_resource_hints', 'sah_disable_emojis_remove_dns_prefetch', 10, 2 );
}
add_action( 'init', 'sah_disable_emojis' );

/**
 * Remove emoji from TinyMCE.
 *
 * @param array $plugins TinyMCE plugins list.
 * @return array
 */
function sah_disable_emojis_tinymce( $plugins ) {
	if ( is_array( $plugins ) ) {
		return array_diff( $plugins, array( 'wpemoji' ) );
	}
	return array();
}

/**
 * Remove DNS prefetch for emojis.
 *
 * @param array  $urls          URLs to prefetch.
 * @param string $relation_type Relation type.
 * @return array
 */
function sah_disable_emojis_remove_dns_prefetch( $urls, $relation_type ) {
	if ( 'dns-prefetch' === $relation_type ) {
		$emoji_svg_url = apply_filters( 'emoji_svg_url', 'https://s.w.org/images/core/emoji/2/svg/' );
		$urls          = array_diff( $urls, array( $emoji_svg_url ) );
	}
	return $urls;
}

/**
 * Add defer attribute to scripts that support it.
 *
 * @param string $tag    Script tag HTML.
 * @param string $handle Script handle.
 * @param string $src    Script source URL.
 * @return string
 */
function sah_add_defer_to_scripts( $tag, $handle, $src ) {
	$defer_scripts = array( 'swapnaarthub-main', 'swapnaarthub-gallery' );

	if ( in_array( $handle, $defer_scripts, true ) ) {
		return str_replace( ' src', ' defer src', $tag );
	}

	return $tag;
}
add_filter( 'script_loader_tag', 'sah_add_defer_to_scripts', 10, 3 );

// =============================================================================
// WooCommerce BODY CLASS
// =============================================================================

/**
 * Add WooCommerce body class.
 *
 * @param array $classes Body classes.
 * @return array
 */
function sah_woocommerce_body_class( $classes ) {
	if ( function_exists( 'is_woocommerce' ) ) {
		if ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) {
			$classes[] = 'sah-woocommerce';
		}
	}
	return $classes;
}
add_filter( 'body_class', 'sah_woocommerce_body_class' );

// =============================================================================
// BREADCRUMB HELPER
// =============================================================================

/**
 * Output breadcrumb navigation.
 */
function sah_breadcrumb() {
	if ( is_front_page() ) {
		return;
	}

	$separator    = '<span class="sah-breadcrumb__separator" aria-hidden="true">/</span>';
	$breadcrumbs  = array();
	$breadcrumbs[] = '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'swapnaarthub' ) . '</a>';

	if ( is_woocommerce() && function_exists( 'is_woocommerce' ) ) {
		$shop_page_id = wc_get_page_id( 'shop' );
		if ( $shop_page_id ) {
			$breadcrumbs[] = '<a href="' . esc_url( get_permalink( $shop_page_id ) ) . '">' . esc_html__( 'Shop', 'swapnaarthub' ) . '</a>';
		}

		if ( is_product_category() ) {
			$term          = get_queried_object();
			$breadcrumbs[] = esc_html( $term->name );
		} elseif ( is_product() ) {
			$terms = get_the_terms( get_the_ID(), 'product_cat' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$term          = reset( $terms );
				$breadcrumbs[] = '<a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
			}
			$breadcrumbs[] = esc_html( get_the_title() );
		} elseif ( is_shop() ) {
			// Already added shop above.
		}
	} elseif ( is_singular() ) {
		$post_type = get_post_type();

		if ( 'post' === $post_type ) {
			$cats = get_the_category();
			if ( $cats ) {
				$cat           = reset( $cats );
				$breadcrumbs[] = '<a href="' . esc_url( get_category_link( $cat->term_id ) ) . '">' . esc_html( $cat->name ) . '</a>';
			}
		}

		$breadcrumbs[] = esc_html( get_the_title() );
	} elseif ( is_category() ) {
		$breadcrumbs[] = esc_html( single_cat_title( '', false ) );
	} elseif ( is_tag() ) {
		$breadcrumbs[] = esc_html__( 'Tag: ', 'swapnaarthub' ) . esc_html( single_tag_title( '', false ) );
	} elseif ( is_author() ) {
		$breadcrumbs[] = esc_html__( 'Author: ', 'swapnaarthub' ) . esc_html( get_the_author() );
	} elseif ( is_search() ) {
		$breadcrumbs[] = esc_html__( 'Search Results', 'swapnaarthub' );
	} elseif ( is_404() ) {
		$breadcrumbs[] = esc_html__( 'Page Not Found', 'swapnaarthub' );
	} elseif ( is_archive() ) {
		$breadcrumbs[] = esc_html( get_the_archive_title() );
	} elseif ( is_page() ) {
		$post   = get_post();
		$parent = $post->post_parent;

		if ( $parent ) {
			$breadcrumbs[] = '<a href="' . esc_url( get_permalink( $parent ) ) . '">' . esc_html( get_the_title( $parent ) ) . '</a>';
		}

		$breadcrumbs[] = esc_html( get_the_title() );
	}

	echo '<nav class="sah-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb navigation', 'swapnaarthub' ) . '">';
	echo '<ol class="sah-breadcrumb__list">';

	$total = count( $breadcrumbs );
	foreach ( $breadcrumbs as $index => $crumb ) {
		$is_last = ( $index === $total - 1 );
		echo '<li class="sah-breadcrumb__item' . ( $is_last ? ' sah-breadcrumb__item--current' : '' ) . '"' . ( $is_last ? ' aria-current="page"' : '' ) . '>';
		echo wp_kses_post( $crumb );
		if ( ! $is_last ) {
			echo wp_kses_post( $separator );
		}
		echo '</li>';
	}

	echo '</ol>';
	echo '</nav>';
}
