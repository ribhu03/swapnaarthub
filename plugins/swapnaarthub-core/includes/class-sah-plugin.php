<?php
/**
 * Main plugin orchestrator class.
 *
 * @package SwapnaArtHub
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class SAH_Plugin
 *
 * Singleton orchestrator – instantiates and wires up all subsystems.
 */
final class SAH_Plugin {

	/** @var SAH_Plugin|null Singleton instance. */
	private static ?SAH_Plugin $instance = null;

	/** @var SAH_Artwork_Manager */
	public SAH_Artwork_Manager $artwork_manager;

	/** @var SAH_Inventory */
	public SAH_Inventory $inventory;

	/** @var SAH_Sold_Status */
	public SAH_Sold_Status $sold_status;

	/** @var SAH_Gallery */
	public SAH_Gallery $gallery;

	/** @var SAH_SEO */
	public SAH_SEO $seo;

	/** @var SAH_Redirects */
	public SAH_Redirects $redirects;

	/** @var SAH_Shortcodes */
	public SAH_Shortcodes $shortcodes;

	/** @var SAH_Artwork_Admin */
	public SAH_Artwork_Admin $artwork_admin;

	/** @var SAH_Email */
	public SAH_Email $email;

	/**
	 * Private constructor — use instance().
	 */
	private function __construct() {}

	/**
	 * Return (or create) the singleton instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Bootstrap all subsystems.
	 */
	public function init(): void {
		if ( ! $this->is_woocommerce_active() ) {
			return;
		}

		// Instantiate subsystems in dependency order.
		$this->email          = new SAH_Email();
		$this->artwork_manager = new SAH_Artwork_Manager( $this->email );
		$this->inventory      = new SAH_Inventory( $this->artwork_manager, $this->email );
		$this->sold_status    = new SAH_Sold_Status( $this->artwork_manager );
		$this->gallery        = new SAH_Gallery( $this->artwork_manager );
		$this->seo            = new SAH_SEO( $this->artwork_manager );
		$this->redirects      = new SAH_Redirects();
		$this->shortcodes     = new SAH_Shortcodes( $this->artwork_manager, $this->gallery );
		$this->artwork_admin  = new SAH_Artwork_Admin( $this->artwork_manager );

		// Init all subsystems.
		$this->inventory->init();
		$this->sold_status->init();
		$this->gallery->init();
		$this->seo->init();
		$this->redirects->init();
		$this->shortcodes->init();

		if ( is_admin() ) {
			$this->artwork_admin->init();
		}

		// Cross-subsystem hooks.
		add_action( 'sah_artwork_marked_sold', [ $this->email, 'send_sold_notification' ] );
	}

	/**
	 * Check whether WooCommerce is active.
	 */
	public function is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce' );
	}
}
