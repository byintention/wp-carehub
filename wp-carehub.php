<?php
/*
Plugin Name: WP CareHub
Plugin URI: https://byintention.co/wp-carehub
Description: Your site management dashboard summarising updates, backups, and security information.
Version: 0.1.6
Author: Nick Hayward
Author URI: https://byintention.co
Text Domain: wp-carehub
License: GPL v2 or later
*/

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Define plugin constants
define( 'WP_CAREHUB_VERSION', '0.1.5' );
define( 'WP_CAREHUB_PLUGIN_FILE', __FILE__ );
define( 'WP_CAREHUB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_CAREHUB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Create required directories if they don't exist
$directories = array(
	WP_CAREHUB_PLUGIN_DIR . 'includes',
	WP_CAREHUB_PLUGIN_DIR . 'assets/css',
	WP_CAREHUB_PLUGIN_DIR . 'assets/js',
	WP_CAREHUB_PLUGIN_DIR . 'templates',
);

foreach ( $directories as $dir ) {
	if ( ! file_exists( $dir ) ) {
		wp_mkdir_p( $dir );
	}
}

// Include required files
require_once WP_CAREHUB_PLUGIN_DIR . 'includes/class-wp-carehub.php';
require_once WP_CAREHUB_PLUGIN_DIR . 'includes/class-wp-carehub-admin.php';
require_once WP_CAREHUB_PLUGIN_DIR . 'includes/class-wp-carehub-dashboard.php';

// Initialize the plugin
function wp_carehub_init() {
	$plugin = new WP_CareHub();
	$plugin->run();
}
add_action( 'plugins_loaded', 'wp_carehub_init' );
