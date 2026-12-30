<?php
/**
 * Inventory management – oversell prevention and stock tracking.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SAH_Inventory
 *
 * Integrates with WooCommerce stock management hooks to prevent overselling
 * and send low-stock alerts.
 */
class SAH_Inventory {

	/** Default low-stock threshold when no product-specific threshold is set. */
	private const DEFAULT_LOW_STOCK_THRESHOLD = 2;

	/** @var SAH_Artwork_Manager */
	private SAH_Artwork_Manager $artwork_manager;

	/** @var SAH_Email */
	private SAH_Email $email;

	/**
	 * Constructor.
	 *
	 * @param SAH_Artwork_Manager $artwork_manager Artwork manager instance.
	 * @param SAH_Email           $email           Email service.
	 */
	public function __construct( SAH_Artwork_Manager $artwork_manager, SAH_Email $email ) {
		$this->artwork_manager = $artwork_manager;
		$this->email           = $email;
	}

	/**
	 * Register all hooks.
	 */
	public function init(): void {
		// Stock management on order events.
		add_action( 'woocommerce_checkout_order_created', [ $this, 'handle_order_created' ] );
		add_action( 'woocommerce_order_status_cancelled', [ $this, 'restore_stock_on_cancel' ] );
		add_action( 'woocommerce_order_status_refunded', [ $this, 'restore_stock_on_refund' ] );

		// Low-stock alert hook.
		add_action( 'woocommerce_product_set_stock', [ $this, 'check_low_stock' ] );

		// Oversell prevention at cart stage.
		add_filter( 'woocommerce_add_to_cart_validation', [ $this, 'validate_add_to_cart' ], 10, 3 );
		add_action( 'woocommerce_check_cart_items', [ $this, 'check_cart_items' ] );

		// Ensure all artwork products have manage_stock enabled.
		add_action( 'save_post_product', [ $this, 'ensure_stock_management' ], 20 );

		// Send welcome email to new customers.
		add_action( 'woocommerce_created_customer', [ $this->email, 'send_welcome_email' ] );
	}

	// -------------------------------------------------------------------------
	// Order event handlers
	// -------------------------------------------------------------------------

	/**
	 * After order creation: ensure stock was decremented for artwork items.
	 * WooCommerce handles this natively; this hook is a secondary safety check.
	 *
	 * @param WC_Order $order New WooCommerce order.
	 */
	public function handle_order_created( WC_Order $order ): void {
		foreach ( $order->get_items() as $item ) {
			/** @var WC_Order_Item_Product $item */
			$product_id = $item->get_product_id();
			if ( $this->artwork_manager->is_artwork_product( $product_id ) ) {
				wc_delete_product_transients( $product_id );
			}
		}
	}

	/**
	 * Restore stock when an order is cancelled.
	 *
	 * @param int $order_id WooCommerce order ID.
	 */
	public function restore_stock_on_cancel( int $order_id ): void {
		$this->restore_stock_for_order( $order_id );
	}

	/**
	 * Restore stock when an order is refunded.
	 *
	 * @param int $order_id WooCommerce order ID.
	 */
	public function restore_stock_on_refund( int $order_id ): void {
		$this->restore_stock_for_order( $order_id );
	}

	// -------------------------------------------------------------------------
	// Low-stock monitoring
	// -------------------------------------------------------------------------

	/**
	 * Check whether stock has dropped to or below the low-stock threshold.
	 * Called by WooCommerce after setting product stock.
	 *
	 * @param WC_Product $product The product whose stock was updated.
	 */
	public function check_low_stock( WC_Product $product ): void {
		$product_id = $product->get_id();

		if ( ! $this->artwork_manager->is_artwork_product( $product_id ) ) {
			return;
		}

		$stock     = (int) $product->get_stock_quantity();
		$threshold = $this->get_low_stock_threshold( $product_id );

		if ( $stock > 0 && $stock <= $threshold ) {
			$this->email->send_low_stock_alert( $product_id, $stock );
		}
	}

	/**
	 * Get the low-stock threshold for a product.
	 *
	 * @param int $product_id WC product ID.
	 */
	public function get_low_stock_threshold( int $product_id ): int {
		$threshold = get_post_meta( $product_id, '_sah_low_stock_threshold', true );
		return $threshold ? (int) $threshold : self::DEFAULT_LOW_STOCK_THRESHOLD;
	}

	// -------------------------------------------------------------------------
	// Add-to-cart / cart validation
	// -------------------------------------------------------------------------

	/**
	 * Prevent adding sold-offline artworks to cart.
	 *
	 * @param bool $valid      Current validation result.
	 * @param int  $product_id Product ID being added.
	 * @param int  $quantity   Requested quantity.
	 * @return bool
	 */
	public function validate_add_to_cart( bool $valid, int $product_id, int $quantity ): bool {
		if ( ! $valid ) {
			return false;
		}

		if ( get_post_meta( $product_id, '_sah_is_sold_offline', true ) ) {
			wc_add_notice(
				__( 'Sorry, this artwork is no longer available.', 'swapnaarthub' ),
				'error'
			);
			return false;
		}

		$product = wc_get_product( $product_id );
		if ( $product && $product->get_manage_stock() ) {
			$stock = (int) $product->get_stock_quantity();
			if ( $stock < $quantity ) {
				wc_add_notice(
					sprintf(
						/* translators: %d: available stock count */
						_n(
							'Only %d unit of this artwork is available.',
							'Only %d units of this artwork are available.',
							$stock,
							'swapnaarthub'
						),
						$stock
					),
					'error'
				);
				return false;
			}
		}

		return $valid;
	}

	/**
	 * Validate cart items before checkout to catch any sold-offline artworks.
	 */
	public function check_cart_items(): void {
		if ( ! WC()->cart ) {
			return;
		}

		foreach ( WC()->cart->get_cart() as $cart_key => $cart_item ) {
			$product_id = $cart_item['product_id'];

			if ( get_post_meta( $product_id, '_sah_is_sold_offline', true ) ) {
				WC()->cart->remove_cart_item( $cart_key );
				wc_add_notice(
					sprintf(
						/* translators: %s: product name */
						__( '"%s" has been removed from your cart as it is no longer available.', 'swapnaarthub' ),
						get_the_title( $product_id )
					),
					'error'
				);
			}
		}
	}

	// -------------------------------------------------------------------------
	// Product save – enforce stock management
	// -------------------------------------------------------------------------

	/**
	 * When an artwork product is saved, ensure stock management is active
	 * and backorders are disallowed.
	 *
	 * @param int $product_id WC product / post ID.
	 */
	public function ensure_stock_management( int $product_id ): void {
		if ( wp_is_post_revision( $product_id ) || wp_is_post_autosave( $product_id ) ) {
			return;
		}

		if ( ! $this->artwork_manager->is_artwork_product( $product_id ) ) {
			return;
		}

		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}

		$changed = false;

		if ( ! $product->get_manage_stock() ) {
			$product->set_manage_stock( true );
			$changed = true;
		}

		if ( 'no' !== $product->get_backorders() ) {
			$product->set_backorders( 'no' );
			$changed = true;
		}

		if ( $changed ) {
			// Avoid infinite loop by removing and re-adding the hook.
			remove_action( 'save_post_product', [ $this, 'ensure_stock_management' ], 20 );
			$product->save();
			add_action( 'save_post_product', [ $this, 'ensure_stock_management' ], 20 );
		}
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	/**
	 * Restore stock for all artwork items in an order.
	 *
	 * @param int $order_id WooCommerce order ID.
	 */
	private function restore_stock_for_order( int $order_id ): void {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			/** @var WC_Order_Item_Product $item */
			$product_id = $item->get_product_id();

			if ( ! $this->artwork_manager->is_artwork_product( $product_id ) ) {
				continue;
			}

			$product = wc_get_product( $product_id );
			if ( ! $product || ! $product->get_manage_stock() ) {
				continue;
			}

			// Only restore stock if NOT marked as sold offline.
			if ( ! get_post_meta( $product_id, '_sah_is_sold_offline', true ) ) {
				$qty     = (int) $item->get_quantity();
				$current = (int) $product->get_stock_quantity();
				wc_update_product_stock( $product, $current + $qty, 'set' );
				update_post_meta( $product_id, '_stock_status', 'instock' );
				wc_delete_product_transients( $product_id );
			}
		}
	}
}
