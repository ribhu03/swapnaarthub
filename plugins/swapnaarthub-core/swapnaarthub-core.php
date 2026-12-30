<?php
/**
 * Plugin Name: Swapna Art Hub Core
 * Plugin URI: https://www.swapnaarthub.com
 * Description: Core functionality for Swapna Art Hub artwork management, gallery, and shop.
 * Version: 1.0.0
 * Author: Swapna Art Hub
 * License: GPL-2.0-or-later
 * Text Domain: swapnaarthub
 * Domain Path: /languages
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * WC requires at least: 8.0
 * WC tested up to: 9.4
 */

defined( 'ABSPATH' ) || exit;

// Plugin constants.
define( 'SAH_VERSION', '1.0.0' );
define( 'SAH_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SAH_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declare WooCommerce HPOS (High-Performance Order Storage) compatibility.
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				__FILE__,
				true
			);
		}
	}
);

/**
 * Check if WooCommerce is active.
 */
function sah_is_woocommerce_active(): bool {
	return in_array(
		'woocommerce/woocommerce.php',
		apply_filters( 'active_plugins', get_option( 'active_plugins', [] ) ),
		true
	) || ( is_multisite() && array_key_exists(
		'woocommerce/woocommerce.php',
		get_site_option( 'active_sitewide_plugins', [] )
	) );
}

/**
 * Show admin notice when WooCommerce is not active.
 */
function sah_woocommerce_missing_notice(): void {
	?>
	<div class="notice notice-error">
		<p>
			<?php
			esc_html_e(
				'Swapna Art Hub Core requires WooCommerce to be installed and active.',
				'swapnaarthub'
			);
			?>
		</p>
	</div>
	<?php
}

/**
 * Load plugin files in the correct order.
 */
function sah_load_files(): void {
	require_once SAH_PLUGIN_DIR . 'includes/install.php';
	require_once SAH_PLUGIN_DIR . 'includes/class-sah-email.php';
	require_once SAH_PLUGIN_DIR . 'includes/class-artwork-manager.php';
	require_once SAH_PLUGIN_DIR . 'includes/class-inventory.php';
	require_once SAH_PLUGIN_DIR . 'includes/class-sold-status.php';
	require_once SAH_PLUGIN_DIR . 'includes/class-gallery.php';
	require_once SAH_PLUGIN_DIR . 'includes/class-seo.php';
	require_once SAH_PLUGIN_DIR . 'includes/class-redirects.php';
	require_once SAH_PLUGIN_DIR . 'includes/class-shortcodes.php';
	require_once SAH_PLUGIN_DIR . 'includes/class-artwork-admin.php';
	require_once SAH_PLUGIN_DIR . 'includes/class-sah-plugin.php';
}

/**
 * Initialise the plugin after all plugins are loaded.
 */
function sah_init(): void {
	if ( ! sah_is_woocommerce_active() ) {
		add_action( 'admin_notices', 'sah_woocommerce_missing_notice' );
		return;
	}

	sah_load_files();

	// Load text domain.
	load_plugin_textdomain( 'swapnaarthub', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );

	// Boot the main plugin orchestrator.
	SAH_Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'sah_init' );

/**
 * Activation hook.
 */
register_activation_hook(
	__FILE__,
	function () {
		if ( ! sah_is_woocommerce_active() ) {
			deactivate_plugins( plugin_basename( __FILE__ ) );
			wp_die(
				esc_html__(
					'Swapna Art Hub Core requires WooCommerce. Please install and activate WooCommerce first.',
					'swapnaarthub'
				)
			);
		}
		require_once SAH_PLUGIN_DIR . 'includes/install.php';
		sah_activate();
	}
);

/**
 * Deactivation hook.
 */
register_deactivation_hook(
	__FILE__,
	function () {
		flush_rewrite_rules();
	}
);

/**
 * Uninstall hook (static function reference).
 */
register_uninstall_hook( __FILE__, 'sah_uninstall' );

/**
 * Uninstall routine – remove options only, preserve product data.
 */
function sah_uninstall(): void {
	delete_option( 'sah_version' );
	delete_option( 'sah_redirect_rules' );
}
