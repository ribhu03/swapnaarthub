<?php
/**
 * Artwork Manager – core data layer wrapping WooCommerce products.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SAH_Artwork_Manager
 *
 * All artwork CRUD operations and meta management.
 */
class SAH_Artwork_Manager {

	/** Cache group for artwork queries. */
	private const CACHE_GROUP = 'sah_artworks';

	/** @var SAH_Email */
	private SAH_Email $email;

	/**
	 * Constructor.
	 *
	 * @param SAH_Email $email Email service.
	 */
	public function __construct( SAH_Email $email ) {
		$this->email = $email;
	}

	// -------------------------------------------------------------------------
	// Public API
	// -------------------------------------------------------------------------

	/**
	 * Get artwork products (defaults to all published artworks including sold).
	 *
	 * @param array<string,mixed> $args Query args; merged with defaults.
	 * @return WC_Product[]
	 */
	public function get_artworks( array $args = [] ): array {
		$defaults = [
			'status'   => 'publish',
			'limit'    => 24,
			'orderby'  => 'date',
			'order'    => 'DESC',
			'category' => [ 'artwork' ],
			'return'   => 'objects',
		];

		$query_args = wp_parse_args( $args, $defaults );

		// Ensure we always filter to artwork category.
		if ( empty( $query_args['category'] ) ) {
			$query_args['category'] = [ 'artwork' ];
		}

		$cache_key = 'artworks_' . md5( serialize( $query_args ) );
		$cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );

		if ( false !== $cached ) {
			return $cached;
		}

		$products = wc_get_products( $query_args );

		if ( ! is_array( $products ) ) {
			$products = [];
		}

		wp_cache_set( $cache_key, $products, self::CACHE_GROUP, 300 );

		return $products;
	}

	/**
	 * Get a single artwork's data as an associative array.
	 *
	 * @param int $product_id WC product ID.
	 * @return array<string,mixed>
	 */
	public function get_artwork( int $product_id ): array {
		$product = wc_get_product( $product_id );

		if ( ! $product || ! $this->is_artwork_product( $product_id ) ) {
			return [];
		}

		$meta = $this->get_artwork_meta( $product_id );

		return [
			'id'                => $product->get_id(),
			'title'             => $product->get_name(),
			'slug'              => $product->get_slug(),
			'description'       => $product->get_description(),
			'short_description' => $product->get_short_description(),
			'status'            => $product->get_status(),
			'price'             => $product->get_price(),
			'regular_price'     => $product->get_regular_price(),
			'sku'               => $product->get_sku(),
			'stock_quantity'    => $product->get_stock_quantity(),
			'stock_status'      => $product->get_stock_status(),
			'manage_stock'      => $product->get_manage_stock(),
			'image_id'          => $product->get_image_id(),
			'gallery_image_ids' => $product->get_gallery_image_ids(),
			'permalink'         => get_permalink( $product_id ),
			'is_sold'           => $this->is_sold( $product_id ),
			'categories'        => $this->get_product_category_slugs( $product_id ),
		] + $meta;
	}

	/**
	 * Create a new artwork (WooCommerce product).
	 *
	 * @param array<string,mixed> $data Artwork data.
	 * @return int|WP_Error New product ID or WP_Error.
	 */
	public function create_artwork( array $data ): int|WP_Error {
		$product = new WC_Product_Simple();

		$this->populate_product( $product, $data );

		// Ensure artwork category is assigned.
		$artwork_term = get_term_by( 'slug', 'artwork', 'product_cat' );
		if ( $artwork_term ) {
			$cat_ids = [ $artwork_term->term_id ];
			if ( ! empty( $data['extra_category_ids'] ) && is_array( $data['extra_category_ids'] ) ) {
				$cat_ids = array_merge( $cat_ids, array_map( 'absint', $data['extra_category_ids'] ) );
			}
			$product->set_category_ids( $cat_ids );
		}

		// Always manage stock and prevent overselling.
		$product->set_manage_stock( true );
		$product->set_backorders( 'no' );

		if ( empty( $data['stock_quantity'] ) ) {
			$product->set_stock_quantity( 1 );
		}

		$product_id = $product->save();

		if ( ! $product_id || is_wp_error( $product_id ) ) {
			return new WP_Error( 'sah_create_failed', __( 'Failed to create artwork product.', 'swapnaarthub' ) );
		}

		$this->save_artwork_meta( $product_id, $data );
		$this->bust_cache();

		return $product_id;
	}

	/**
	 * Update an existing artwork.
	 *
	 * @param int                 $product_id WC product ID.
	 * @param array<string,mixed> $data       Fields to update.
	 * @return bool|WP_Error
	 */
	public function update_artwork( int $product_id, array $data ): bool|WP_Error {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return new WP_Error( 'sah_not_found', __( 'Artwork not found.', 'swapnaarthub' ) );
		}

		$this->populate_product( $product, $data );
		$product->save();

		$this->save_artwork_meta( $product_id, $data );
		$this->bust_cache();

		return true;
	}

	/**
	 * Mark an artwork as sold offline.
	 *
	 * @param int $product_id WC product ID.
	 * @return bool|WP_Error
	 */
	public function mark_as_sold( int $product_id ): bool|WP_Error {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return new WP_Error( 'sah_not_found', __( 'Artwork not found.', 'swapnaarthub' ) );
		}

		// Preserve current stock before zeroing.
		$current_stock = $product->get_stock_quantity();
		if ( (int) $current_stock > 0 ) {
			update_post_meta( $product_id, '_sah_restore_stock', (int) $current_stock );
		}

		// Set offline sold meta.
		update_post_meta( $product_id, '_sah_is_sold_offline', '1' );
		update_post_meta( $product_id, '_sah_sold_date', current_time( 'Y-m-d' ) );

		// Update WC stock management.
		$product->set_manage_stock( true );
		$product->set_backorders( 'no' );
		$product->set_catalog_visibility( 'catalog' );
		$product->save();

		wc_update_product_stock( $product, 0, 'set' );
		update_post_meta( $product_id, '_stock_status', 'outofstock' );
		wc_delete_product_transients( $product_id );

		$this->bust_cache();

		do_action( 'sah_artwork_marked_sold', $product_id );

		return true;
	}

	/**
	 * Restore a sold artwork back to available.
	 *
	 * @param int $product_id WC product ID.
	 * @return bool|WP_Error
	 */
	public function restore_to_available( int $product_id ): bool|WP_Error {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return new WP_Error( 'sah_not_found', __( 'Artwork not found.', 'swapnaarthub' ) );
		}

		// Restore saved stock quantity, defaulting to 1.
		$restore_stock = (int) get_post_meta( $product_id, '_sah_restore_stock', true );
		$restore_stock = $restore_stock > 0 ? $restore_stock : 1;

		delete_post_meta( $product_id, '_sah_is_sold_offline' );
		delete_post_meta( $product_id, '_sah_sold_date' );
		delete_post_meta( $product_id, '_sah_restore_stock' );

		$product->set_manage_stock( true );
		$product->set_backorders( 'no' );
		$product->set_catalog_visibility( 'visible' );
		$product->save();

		wc_update_product_stock( $product, $restore_stock, 'set' );
		update_post_meta( $product_id, '_stock_status', 'instock' );
		wc_delete_product_transients( $product_id );

		$this->bust_cache();

		do_action( 'sah_artwork_restored', $product_id );

		return true;
	}

	/**
	 * Get all custom SAH meta fields for an artwork.
	 *
	 * @param int $product_id WC product ID.
	 * @return array<string,mixed>
	 */
	public function get_artwork_meta( int $product_id ): array {
		return [
			'is_sold_offline'  => get_post_meta( $product_id, '_sah_is_sold_offline', true ),
			'sold_date'        => get_post_meta( $product_id, '_sah_sold_date', true ),
			'medium'           => get_post_meta( $product_id, '_sah_medium', true ),
			'dimensions'       => get_post_meta( $product_id, '_sah_dimensions', true ),
			'year'             => get_post_meta( $product_id, '_sah_year', true ),
			'video_url'        => get_post_meta( $product_id, '_sah_video_url', true ),
			'featured'         => get_post_meta( $product_id, '_sah_featured', true ),
			'sku_ref'          => get_post_meta( $product_id, '_sah_sku_ref', true ),
			'instagram_url'    => get_post_meta( $product_id, '_sah_instagram_url', true ),
		];
	}

	/**
	 * Set or clear the featured flag on an artwork.
	 *
	 * @param int  $product_id WC product ID.
	 * @param bool $featured   True to feature, false to unfeature.
	 */
	public function set_featured( int $product_id, bool $featured ): void {
		update_post_meta( $product_id, '_sah_featured', $featured ? 'yes' : '' );
		$this->bust_cache();
	}

	/**
	 * Get available artwork categories (product_cat terms under artwork).
	 *
	 * @return WP_Term[]
	 */
	public function get_categories(): array {
		$terms = get_terms(
			[
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			]
		);

		return is_array( $terms ) ? $terms : [];
	}

	/**
	 * Check whether an artwork is sold (offline OR online via zero stock).
	 *
	 * @param int $product_id WC product ID.
	 */
	public function is_sold( int $product_id ): bool {
		// Check offline sold meta first.
		if ( '1' === get_post_meta( $product_id, '_sah_is_sold_offline', true ) ) {
			return true;
		}

		// Also treat zero-stock products as sold.
		$product = wc_get_product( $product_id );
		if ( $product && $product->get_manage_stock() ) {
			$stock = $product->get_stock_quantity();
			if ( null !== $stock && (int) $stock <= 0 ) {
				return true;
			}
		}

		return false;
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Apply standard product fields from data array to a WC_Product.
	 *
	 * @param WC_Product          $product Product object to mutate.
	 * @param array<string,mixed> $data    Data array.
	 */
	private function populate_product( WC_Product $product, array $data ): void {
		if ( isset( $data['title'] ) ) {
			$product->set_name( sanitize_text_field( $data['title'] ) );
		}
		if ( isset( $data['description'] ) ) {
			$product->set_description( wp_kses_post( $data['description'] ) );
		}
		if ( isset( $data['short_description'] ) ) {
			$product->set_short_description( wp_kses_post( $data['short_description'] ) );
		}
		if ( isset( $data['status'] ) ) {
			$product->set_status( in_array( $data['status'], [ 'publish', 'draft', 'pending' ], true ) ? $data['status'] : 'draft' );
		}
		if ( isset( $data['regular_price'] ) ) {
			$product->set_regular_price( wc_format_decimal( $data['regular_price'] ) );
		}
		if ( isset( $data['sku'] ) || isset( $data['sku_ref'] ) ) {
			$sku = sanitize_text_field( $data['sku'] ?? $data['sku_ref'] ?? '' );
			if ( $sku ) {
				$product->set_sku( $sku );
			}
		}
		if ( isset( $data['stock_quantity'] ) ) {
			$product->set_stock_quantity( absint( $data['stock_quantity'] ) );
			$product->set_manage_stock( true );
		}
		if ( isset( $data['image_id'] ) ) {
			$product->set_image_id( absint( $data['image_id'] ) );
		}
		if ( isset( $data['gallery_image_ids'] ) && is_array( $data['gallery_image_ids'] ) ) {
			$product->set_gallery_image_ids( array_map( 'absint', $data['gallery_image_ids'] ) );
		}
	}

	/**
	 * Persist SAH-specific meta fields from a data array.
	 *
	 * @param int                 $product_id WC product ID.
	 * @param array<string,mixed> $data       Data array.
	 */
	private function save_artwork_meta( int $product_id, array $data ): void {
		$meta_map = [
			'medium'        => '_sah_medium',
			'dimensions'    => '_sah_dimensions',
			'year'          => '_sah_year',
			'video_url'     => '_sah_video_url',
			'sku_ref'       => '_sah_sku_ref',
			'instagram_url' => '_sah_instagram_url',
		];

		foreach ( $meta_map as $key => $meta_key ) {
			if ( isset( $data[ $key ] ) ) {
				update_post_meta( $product_id, $meta_key, sanitize_text_field( $data[ $key ] ) );
			}
		}

		if ( isset( $data['featured'] ) ) {
			update_post_meta( $product_id, '_sah_featured', $data['featured'] ? 'yes' : '' );
		}
	}

	/**
	 * Check if a product is in the artwork category.
	 *
	 * @param int $product_id WC product ID.
	 */
	public function is_artwork_product( int $product_id ): bool {
		return has_term( 'artwork', 'product_cat', $product_id );
	}

	/**
	 * Get category slugs for a product.
	 *
	 * @param int $product_id WC product ID.
	 * @return string[]
	 */
	private function get_product_category_slugs( int $product_id ): array {
		$terms = get_the_terms( $product_id, 'product_cat' );
		if ( ! $terms || is_wp_error( $terms ) ) {
			return [];
		}
		return wp_list_pluck( $terms, 'slug' );
	}

	/**
	 * Invalidate all cached artwork queries.
	 */
	private function bust_cache(): void {
		wp_cache_flush_group( self::CACHE_GROUP );
	}
}
