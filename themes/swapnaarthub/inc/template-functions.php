<?php
/**
 * Template helper functions.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns an array of artwork custom fields / meta.
 *
 * @param int $post_id Post ID.
 * @return array
 */
function sah_get_artwork_meta( $post_id ) {
	$post_id = absint( $post_id );

	return array(
		'medium'     => get_post_meta( $post_id, '_sah_medium', true ),
		'dimensions' => get_post_meta( $post_id, '_sah_dimensions', true ),
		'year'       => get_post_meta( $post_id, '_sah_year', true ),
		'series'     => get_post_meta( $post_id, '_sah_series', true ),
		'featured'   => get_post_meta( $post_id, '_sah_featured', true ),
		'framed'     => get_post_meta( $post_id, '_sah_framed', true ),
	);
}

/**
 * Check if an artwork is sold.
 * Checks both plugin meta flag and WooCommerce stock status.
 *
 * @param int $post_id Post ID.
 * @return bool
 */
function sah_is_sold( $post_id ) {
	$post_id = absint( $post_id );

	// Check plugin meta first.
	$sold_meta = get_post_meta( $post_id, '_sah_is_sold_offline', true );
	if ( 'yes' === $sold_meta || '1' === $sold_meta || true === $sold_meta ) {
		return true;
	}

	// Check WooCommerce stock status.
	if ( function_exists( 'wc_get_product' ) ) {
		$product = wc_get_product( $post_id );
		if ( $product instanceof WC_Product ) {
			if ( 'outofstock' === $product->get_stock_status() ) {
				return true;
			}
		}
	}

	return false;
}

/**
 * Returns a formatted price in the shop currency.
 *
 * @param float $amount Amount to format.
 * @return string
 */
function sah_format_price( $amount ) {
	if ( function_exists( 'wc_price' ) ) {
		return wc_price( $amount );
	}

	return '&#8364;' . number_format( (float) $amount, 2 );
}

/**
 * Returns an array of social links from the customizer.
 *
 * @return array
 */
function sah_get_social_links() {
	$social = array(
		'instagram' => array(
			'url'   => get_theme_mod( 'sah_instagram_url', '' ),
			'label' => __( 'Instagram', 'swapnaarthub' ),
			'icon'  => 'instagram',
		),
		'facebook'  => array(
			'url'   => get_theme_mod( 'sah_facebook_url', '' ),
			'label' => __( 'Facebook', 'swapnaarthub' ),
			'icon'  => 'facebook',
		),
		'pinterest' => array(
			'url'   => get_theme_mod( 'sah_pinterest_url', '' ),
			'label' => __( 'Pinterest', 'swapnaarthub' ),
			'icon'  => 'pinterest',
		),
	);

	// Filter out empty URLs.
	return array_filter(
		$social,
		function( $item ) {
			return ! empty( $item['url'] );
		}
	);
}

/**
 * Returns the HTML for a sold badge.
 *
 * @param string $size Badge size: 'default' or 'large'.
 * @return string
 */
function sah_artwork_sold_badge( $size = 'default' ) {
	$class = 'sah-sold-badge';
	if ( 'large' === $size ) {
		$class .= ' sah-sold-badge--large';
	}

	return '<span class="' . esc_attr( $class ) . '" aria-label="' . esc_attr__( 'Sold', 'swapnaarthub' ) . '">' . esc_html__( 'SOLD', 'swapnaarthub' ) . '</span>';
}

/**
 * Returns related artwork products.
 *
 * @param int $post_id Post ID.
 * @param int $limit   Number of products to return.
 * @return WP_Query
 */
function sah_get_related_artwork( $post_id, $limit = 4 ) {
	$post_id = absint( $post_id );

	// Get product categories.
	$terms = get_the_terms( $post_id, 'product_cat' );
	$term_ids = array();
	if ( $terms && ! is_wp_error( $terms ) ) {
		$term_ids = wp_list_pluck( $terms, 'term_id' );
	}

	$args = array(
		'post_type'           => 'product',
		'posts_per_page'      => $limit,
		'post__not_in'        => array( $post_id ),
		'orderby'             => 'rand',
		'no_found_rows'       => true,
		'ignore_sticky_posts' => true,
	);

	if ( ! empty( $term_ids ) ) {
		$args['tax_query'] = array(
			array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $term_ids,
			),
		);
	}

	return new WP_Query( $args );
}

/**
 * Returns the hero image URL from the customizer.
 *
 * @return string
 */
function sah_hero_image_url() {
	$attachment_id = get_theme_mod( 'sah_hero_image', '' );

	if ( $attachment_id ) {
		$image = wp_get_attachment_image_src( $attachment_id, 'artwork-hero' );
		if ( $image ) {
			return esc_url( $image[0] );
		}
	}

	// Fallback to custom URL if set.
	$url = get_theme_mod( 'sah_hero_image_url', '' );
	if ( $url ) {
		return esc_url( $url );
	}

	return '';
}

/**
 * Output SVG social icon.
 *
 * @param string $icon  Icon name.
 * @param string $class Optional extra CSS class.
 */
function sah_social_icon( $icon, $class = '' ) {
	$icons = array(
		'instagram' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>',
		'facebook'  => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg>',
		'pinterest' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 0C5.373 0 0 5.373 0 12c0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.937 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738a.36.36 0 0 1 .083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.632-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146C9.57 23.812 10.763 24 12 24c6.627 0 12-5.373 12-12S18.627 0 12 0z"/></svg>',
	);

	$svg_class = 'sah-social-icon' . ( $class ? ' ' . $class : '' );

	if ( isset( $icons[ $icon ] ) ) {
		echo '<span class="' . esc_attr( $svg_class ) . '">' . $icons[ $icon ] . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/**
 * Returns featured products from WooCommerce (meta _sah_featured = yes).
 *
 * @param int $count Number of products.
 * @return WP_Query
 */
function sah_get_featured_products( $count = 3 ) {
	return new WP_Query(
		array(
			'post_type'           => 'product',
			'posts_per_page'      => $count,
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
			'meta_query'          => array(
				array(
					'key'   => '_sah_featured',
					'value' => 'yes',
				),
			),
		)
	);
}

/**
 * Output pagination links with accessible markup.
 */
function sah_pagination() {
	global $wp_query;

	if ( $wp_query->max_num_pages <= 1 ) {
		return;
	}

	$big = 999999999;

	$links = paginate_links(
		array(
			'base'    => str_replace( $big, '%#%', esc_url( get_pagenum_link( $big ) ) ),
			'format'  => '?paged=%#%',
			'current' => max( 1, get_query_var( 'paged' ) ),
			'total'   => $wp_query->max_num_pages,
			'type'    => 'array',
			'prev_text' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg><span class="screen-reader-text">' . esc_html__( 'Previous', 'swapnaarthub' ) . '</span>',
			'next_text' => '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg><span class="screen-reader-text">' . esc_html__( 'Next', 'swapnaarthub' ) . '</span>',
		)
	);

	if ( ! $links ) {
		return;
	}

	echo '<nav class="sah-pagination" aria-label="' . esc_attr__( 'Page navigation', 'swapnaarthub' ) . '">';
	echo '<ul class="sah-pagination__list">';
	foreach ( $links as $link ) {
		echo '<li class="sah-pagination__item">' . wp_kses_post( $link ) . '</li>';
	}
	echo '</ul>';
	echo '</nav>';
}

/**
 * Returns the artist's short bio from customizer.
 *
 * @param int $words Word limit.
 * @return string
 */
function sah_get_artist_bio( $words = 50 ) {
	$bio = get_theme_mod(
		'sah_about_bio',
		__( 'Swapna is a passionate mandala artist whose intricate geometric patterns blend traditional symbolism with contemporary aesthetics. Each piece is handcrafted with love, patience, and an unwavering attention to detail.', 'swapnaarthub' )
	);

	if ( $words ) {
		$bio = wp_trim_words( $bio, $words, '...' );
	}

	return wp_kses_post( $bio );
}
