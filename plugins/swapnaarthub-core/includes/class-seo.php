<?php
/**
 * SEO – structured data, OG tags, canonical URLs, and alt text.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SAH_SEO
 *
 * Adds JSON-LD Product schema, Open Graph / Twitter meta tags, canonical URLs,
 * and auto-fills image alt text for artwork products.
 */
class SAH_SEO {

	/** @var SAH_Artwork_Manager */
	private SAH_Artwork_Manager $artwork_manager;

	/**
	 * Constructor.
	 *
	 * @param SAH_Artwork_Manager $artwork_manager Artwork manager instance.
	 */
	public function __construct( SAH_Artwork_Manager $artwork_manager ) {
		$this->artwork_manager = $artwork_manager;
	}

	/**
	 * Register all hooks.
	 */
	public function init(): void {
		// Output structured data + OG tags in <head>.
		add_action( 'wp_head', [ $this, 'output_head_meta' ], 1 );

		// Canonical URL.
		add_action( 'wp_head', [ $this, 'output_canonical' ], 1 );

		// Auto-fill image alt text.
		add_filter( 'wp_get_attachment_image_attributes', [ $this, 'ensure_image_alt' ], 10, 3 );

		// Rank Math title filter.
		add_filter( 'rank_math/title', [ $this, 'customize_title_for_sold' ] );

		// Yoast SEO title filter.
		add_filter( 'wpseo_title', [ $this, 'customize_title_for_sold' ] );
	}

	// -------------------------------------------------------------------------
	// Head meta
	// -------------------------------------------------------------------------

	/**
	 * Output OG/Twitter meta tags and JSON-LD on artwork product pages.
	 */
	public function output_head_meta(): void {
		if ( ! is_singular( 'product' ) ) {
			return;
		}

		$product_id = get_the_ID();
		if ( ! $product_id || ! $this->artwork_manager->is_artwork_product( $product_id ) ) {
			return;
		}

		$product     = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}

		$title       = $product->get_name();
		$description = wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() );
		$permalink   = get_permalink( $product_id );
		$is_sold     = $this->artwork_manager->is_sold( $product_id );
		$price       = $product->get_price();
		$image_url   = '';
		$images      = [];

		if ( $product->get_image_id() ) {
			$image_url = (string) wp_get_attachment_image_url( $product->get_image_id(), 'large' );
			$images[]  = $image_url;
		}

		foreach ( $product->get_gallery_image_ids() as $gid ) {
			$img_url = wp_get_attachment_image_url( $gid, 'large' );
			if ( $img_url ) {
				$images[] = $img_url;
			}
		}

		$availability = $is_sold
			? 'https://schema.org/OutOfStock'
			: 'https://schema.org/InStock';

		// Open Graph tags.
		echo '<meta property="og:type" content="product" />' . "\n";
		echo '<meta property="og:title" content="' . esc_attr( $title ) . '" />' . "\n";
		echo '<meta property="og:description" content="' . esc_attr( $description ) . '" />' . "\n";
		echo '<meta property="og:url" content="' . esc_url( $permalink ) . '" />' . "\n";
		echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '" />' . "\n";

		if ( $image_url ) {
			echo '<meta property="og:image" content="' . esc_url( $image_url ) . '" />' . "\n";
		}

		if ( $price ) {
			echo '<meta property="product:price:amount" content="' . esc_attr( $price ) . '" />' . "\n";
			echo '<meta property="product:price:currency" content="EUR" />' . "\n";
		}

		// Twitter Card tags.
		echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
		echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '" />' . "\n";
		echo '<meta name="twitter:description" content="' . esc_attr( $description ) . '" />' . "\n";
		if ( $image_url ) {
			echo '<meta name="twitter:image" content="' . esc_url( $image_url ) . '" />' . "\n";
		}

		// JSON-LD Product schema.
		$meta      = $this->artwork_manager->get_artwork_meta( $product_id );
		$schema    = [
			'@context'    => 'https://schema.org',
			'@type'       => 'Product',
			'name'        => $title,
			'description' => $description,
			'url'         => $permalink,
			'sku'         => $product->get_sku(),
			'offers'      => [
				'@type'         => 'Offer',
				'price'         => $price ?: '0',
				'priceCurrency' => 'EUR',
				'availability'  => $availability,
				'url'           => $permalink,
			],
		];

		if ( ! empty( $images ) ) {
			$schema['image'] = count( $images ) === 1 ? $images[0] : $images;
		}

		if ( ! empty( $meta['medium'] ) ) {
			$schema['material'] = $meta['medium'];
		}

		if ( ! empty( $meta['year'] ) ) {
			$schema['productionDate'] = $meta['year'];
		}

		echo '<script type="application/ld+json">'
			. wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE )
			. '</script>' . "\n";
	}

	/**
	 * Output canonical URL for single product pages.
	 */
	public function output_canonical(): void {
		if ( ! is_singular( 'product' ) ) {
			return;
		}

		$product_id = get_the_ID();
		if ( ! $product_id ) {
			return;
		}

		echo '<link rel="canonical" href="' . esc_url( get_permalink( $product_id ) ) . '" />' . "\n";
	}

	// -------------------------------------------------------------------------
	// Image alt text
	// -------------------------------------------------------------------------

	/**
	 * Auto-fill blank image alt attributes with the product title.
	 *
	 * @param array<string,string> $attributes Image attributes array.
	 * @param WP_Post              $attachment  Attachment post object.
	 * @param string|int[]         $size        Image size.
	 * @return array<string,string>
	 */
	public function ensure_image_alt( array $attributes, WP_Post $attachment, string|array $size ): array {
		if ( ! empty( $attributes['alt'] ) ) {
			return $attributes;
		}

		// Try to find the parent product.
		$post = get_post( $attachment->post_parent );
		if ( $post && 'product' === $post->post_type ) {
			$attributes['alt'] = $post->post_title;
		} elseif ( is_singular( 'product' ) ) {
			$attributes['alt'] = get_the_title();
		}

		return $attributes;
	}

	// -------------------------------------------------------------------------
	// Title customization for SEO plugins
	// -------------------------------------------------------------------------

	/**
	 * Append " – SOLD" to the SEO page title for sold artworks.
	 *
	 * @param string $title Current SEO title.
	 * @return string
	 */
	public function customize_title_for_sold( string $title ): string {
		if ( ! is_singular( 'product' ) ) {
			return $title;
		}

		$product_id = get_the_ID();
		if ( $product_id && $this->artwork_manager->is_sold( $product_id ) ) {
			$title .= ' ' . __( '– SOLD', 'swapnaarthub' );
		}

		return $title;
	}
}
