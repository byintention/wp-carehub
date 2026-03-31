<?php
/**
 * PHPUnit bootstrap file for WP CareHub
 *
 * @package WP_CareHub
 */

// Plugin root directory.
define( 'TESTS_PLUGIN_DIR', dirname( __DIR__ ) );

// Load Composer autoloader (includes Yoast PHPUnit polyfills).
require_once TESTS_PLUGIN_DIR . '/vendor/autoload.php';

// Define WP_CORE_DIR if not already defined.
if ( ! defined( 'WP_CORE_DIR' ) ) {
	$_wp_core_dir = getenv( 'WP_CORE_DIR' );
	if ( ! $_wp_core_dir ) {
		$_wp_core_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress';
	}
	define( 'WP_CORE_DIR', $_wp_core_dir );
}

// Resolve WordPress test suite directory.
$_tests_dir = getenv( 'WP_TESTS_DIR' );

if ( ! $_tests_dir ) {
	$_tests_dir = rtrim( sys_get_temp_dir(), '/\\' ) . '/wordpress-tests-lib';
}

if ( ! file_exists( $_tests_dir . '/includes/functions.php' ) ) {
	echo "Could not find {$_tests_dir}/includes/functions.php, have you run bin/install-wp-tests.sh?" . PHP_EOL; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit( 1 );
}

// Yoast polyfills need this constant.
if ( ! defined( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH' ) ) {
	define( 'WP_TESTS_PHPUNIT_POLYFILLS_PATH', TESTS_PLUGIN_DIR . '/vendor/yoast/phpunit-polyfills' );
}

// Load WordPress test environment functions.
require_once $_tests_dir . '/includes/functions.php';

// Manually load the plugin.
function _manually_load_plugin() {
	require TESTS_PLUGIN_DIR . '/wp-carehub.php';
}
tests_add_filter( 'muplugins_loaded', '_manually_load_plugin' );

// Start the WordPress test environment.
require $_tests_dir . '/includes/bootstrap.php';
