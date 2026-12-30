<?php
/**
 * PHPUnit bootstrap for Swapna Art Hub plugin tests.
 *
 * Usage:
 *   docker compose run --rm wpcli eval 'echo WP_CONTENT_DIR;'  # verify path
 *   docker compose exec wordpress sh -c "cd /var/www/html && vendor/bin/phpunit"
 *
 * First-time setup (inside container):
 *   wp scaffold plugin-tests swapnaarthub-core --allow-root
 *   cd /tmp && svn co https://develop.svn.wordpress.org/tags/6.7/tests/phpunit/includes/
 */

$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $_tests_dir ) {
    $_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( "{$_tests_dir}/includes/functions.php" ) ) {
    echo "Could not find {$_tests_dir}/includes/functions.php.\n";
    echo "Run bin/install-wp-tests.sh to set up the test environment.\n";
    exit( 1 );
}

// Give access to tests_add_filter() function.
require_once "{$_tests_dir}/includes/functions.php";

/**
 * Manually load the plugin being tested.
 */
function _manually_load_plugin(): void {
    $plugin_dir = dirname( __DIR__ ) . '/plugins/swapnaarthub-core';
    require_once $plugin_dir . '/swapnaarthub-core.php';
}
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Start up the WP testing environment.
require_once "{$_tests_dir}/includes/bootstrap.php";
