<?php
/**
 * Sold status – badges, shop exclusion, and purchase prevention.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SAH_Sold_Status
 *
 * Controls sold badge display, shop query filtering, and purchasability.
 */
class SAH_Sold_Status {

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
		// Sold badge on shop loop.
		add_action( 'woocommerce_before_shop_loop_item_title', [ $this, 'inject_sold_badge_loop' ], 10 );

		// Sold badge on single product page.
		add_action( 'woocommerce_single_product_summary', [ $this, 'inject_sold_badge_single' ], 1 );

		// Prevent purchase of sold-offline artworks.
		add_filter( 'woocommerce_is_purchasable', [ $this, 'prevent_purchase_if_sold' ], 10, 2 );

		// Exclude sold-offline products from the WooCommerce shop archive.
		add_action( 'woocommerce_product_query', [ $this, 'exclude_sold_from_shop' ] );

		// Sold items are never on sale.
		add_filter( 'woocommerce_product_is_on_sale', [ $this, 'sold_items_not_on_sale' ], 10, 2 );

		// Append " – SOLD" to <title> for sold artworks in the page title tag.
		add_filter( 'the_title', [ $this, 'maybe_append_sold_to_title' ], 10, 2 );
	}

	// -------------------------------------------------------------------------
	// Sold badge
	// -------------------------------------------------------------------------

	/**
	 * Inject sold badge in the shop loop (before item title).
	 */
	public function inject_sold_badge_loop(): void {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		if ( $this->artwork_manager->is_sold( $product->get_id() ) ) {
			$this->render_sold_badge();
		}
	}

	/**
	 * Inject sold badge on single product summary (priority 1 = very top).
	 */
	public function inject_sold_badge_single(): void {
		global $product;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		if ( $this->artwork_manager->is_sold( $product->get_id() ) ) {
			$this->render_sold_badge();
		}
	}

	/**
	 * Echo the sold badge HTML.
	 */
	private function render_sold_badge(): void {
		echo '<span class="sah-sold-badge" aria-label="' . esc_attr__( 'Sold', 'swapnaarthub' ) . '">'
			. esc_html__( 'SOLD', 'swapnaarthub' )
			. '</span>';
	}

	// -------------------------------------------------------------------------
	// Purchasability
	// -------------------------------------------------------------------------

	/**
	 * Return false (not purchasable) if the artwork is marked sold offline.
	 *
	 * @param bool       $purchasable Current purchasable status.
	 * @param WC_Product $product     Product instance.
	 * @return bool
	 */
	public function prevent_purchase_if_sold( bool $purchasable, WC_Product $product ): bool {
		if ( '1' === get_post_meta( $product->get_id(), '_sah_is_sold_offline', true ) ) {
			return false;
		}
		return $purchasable;
	}

	// -------------------------------------------------------------------------
	// Shop query exclusion
	// -------------------------------------------------------------------------

	/**
	 * Exclude sold-offline artworks from WooCommerce shop/archive queries.
	 * Gallery shortcode intentionally bypasses this.
	 *
	 * @param WP_Query $query The WC product query.
	 */
	public function exclude_sold_from_shop( WP_Query $query ): void {
		// Only filter the main shop/archive queries, not admin.
		if ( is_admin() ) {
			return;
		}

		// Do not filter REST API requests.
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return;
		}

		// Only filter the main WP_Query (shop archive).
		// Shortcode queries via wc_get_products() / WC_Product_Query
		// fire this hook too but are NOT the main query — skip them so
		// the [sah_gallery] shortcode can show all artwork including sold.
		if ( ! $query->is_main_query() ) {
			return;
		}

		$meta_query = (array) $query->get( 'meta_query' );

		$meta_query[] = [
			'relation' => 'OR',
			[
				'key'     => '_sah_is_sold_offline',
				'compare' => 'NOT EXISTS',
			],
			[
				'key'     => '_sah_is_sold_offline',
				'value'   => '1',
				'compare' => '!=',
			],
		];

		$query->set( 'meta_query', $meta_query );
	}

	// -------------------------------------------------------------------------
	// Sale status
	// -------------------------------------------------------------------------

	/**
	 * Sold artworks are never on sale.
	 *
	 * @param bool       $is_on_sale Current on-sale status.
	 * @param WC_Product $product    Product instance.
	 * @return bool
	 */
	public function sold_items_not_on_sale( bool $is_on_sale, WC_Product $product ): bool {
		if ( $this->artwork_manager->is_sold( $product->get_id() ) ) {
			return false;
		}
		return $is_on_sale;
	}

	// -------------------------------------------------------------------------
	// Title modification
	// -------------------------------------------------------------------------

	/**
	 * Append " – SOLD" to the title when outputting <title> tags for sold artworks.
	 *
	 * @param string $title   Post title.
	 * @param int    $post_id Post ID.
	 * @return string
	 */
	public function maybe_append_sold_to_title( string $title, int $post_id ): string {
		// Only affect title when inside <head> (wp_title / SEO plugin context).
		if ( ! in_the_loop() && is_singular( 'product' ) && get_queried_object_id() === $post_id ) {
			if ( $this->artwork_manager->is_sold( $post_id ) ) {
				// translators: appended to artwork title in <title> tag.
				$title .= ' ' . __( '– SOLD', 'swapnaarthub' );
			}
		}
		return $title;
	}
}
