<?php
/**
 * PHPUnit bootstrap file for WP CareHub
 */

// Check if we're running in a testing environment
if (!defined('WP_TESTS_DIR')) {
    // Try to find WordPress tests directory
    $possible_paths = [
        '/tmp/wordpress-tests-lib',
        dirname(dirname(dirname(__DIR__))) . '/wordpress-tests-lib',
        getenv('WP_TESTS_DIR') ?: '',
    ];
    
    foreach ($possible_paths as $path) {
        if (is_dir($path)) {
            define('WP_TESTS_DIR', $path);
            break;
        }
    }
}

// If still not found, provide helpful error
if (!defined('WP_TESTS_DIR') || !is_dir(WP_TESTS_DIR)) {
    echo "WordPress test library not found. Please run: bash bin/install-wp-tests.sh test_db root localhost\n";
    exit(1);
}

// Load WordPress test environment
require_once WP_TESTS_DIR . '/includes/functions.php';

// Manually load the plugin
function _manually_load_plugin() {
    require dirname(dirname(__FILE__)) . '/wp-carehub.php';
}
tests_add_filter('muplugins_loaded', '_manually_load_plugin');

// Start the WordPress test environment
require WP_TESTS_DIR . '/includes/bootstrap.php';
