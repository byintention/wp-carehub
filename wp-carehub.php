<?php
/*
Plugin Name: WP CareHub
Plugin URI: https://byintention.co/wp-carehub
Description: Your site management dashboard summarising updates, backups, and security information.
Version: 0.1.8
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
define( 'WP_CAREHUB_VERSION', '0.1.8' );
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

// Add Gitea update checker
add_filter('site_transient_update_plugins', 'wp_carehub_check_for_updates');
function wp_carehub_check_for_updates($transient) {
    if (empty($transient->checked)) {
        return $transient;
    }
    
    $plugin_slug = plugin_basename(__FILE__);
    $plugin_current_version = $transient->checked[$plugin_slug];
    
    // Get the latest release from Gitea API
    $response = wp_remote_get('https://gitea.com/api/v1/repos/byintention/wp-carehub/releases/latest', array(
        'headers' => array('Accept' => 'application/json')
    ));
    
    if (!is_wp_error($response) && $response['response']['code'] === 200) {
        $release = json_decode($response['body']);
        
        // Normalize versions for comparison
        $remote_version = ltrim($release->tag_name, 'v');
        $current_version = ltrim($plugin_current_version, 'v');
        
        if (version_compare($current_version, $remote_version, '<')) {
            $plugin_data = get_plugin_data(WP_CAREHUB_PLUGIN_FILE);
            
            // Find the zip asset
            $download_url = '';
            foreach ($release->assets as $asset) {
                if (strpos($asset->name, '.zip') !== false) {
                    $download_url = $asset->browser_download_url;
                    break;
                }
            }
            
            if (!empty($download_url)) {
                $transient->response[$plugin_slug] = (object) array(
                    'id' => $plugin_slug,
                    'slug' => dirname($plugin_slug),
                    'plugin' => $plugin_slug,
                    'new_version' => $remote_version,
                    'url' => $plugin_data['PluginURI'],
                    'package' => $download_url,
                    'tested' => get_bloginfo('version'),
                    'compatibility' => array()
                );
            }
        }
    }
    
    return $transient;
}

// Add plugin information to the details popup
add_filter('plugins_api', 'wp_carehub_plugin_info', 20, 3);
function wp_carehub_plugin_info($res, $action, $args) {
    if ('plugin_information' !== $action) {
        return false;
    }
    
    $plugin_slug = plugin_basename(__FILE__);
    
    if ($args->slug === dirname($plugin_slug)) {
        $plugin_data = get_plugin_data(WP_CAREHUB_PLUGIN_FILE);
        
        $res = (object) array(
            'name' => $plugin_data['Name'],
            'slug' => $args->slug,
            'version' => $plugin_data['Version'],
            'author' => $plugin_data['Author'],
            'author_profile' => $plugin_data['AuthorURI'],
            'last_updated' => date('Y-m-d H:i:s', filemtime(WP_CAREHUB_PLUGIN_FILE)),
            'sections' => array(
                'description' => $plugin_data['Description'],
                'changelog' => '<h4>0.1.6</h4><p>Added Gitea-based update system</p>'
            ),
            'download_link' => 'https://gitea.com/byintention/wp-carehub/releases/latest',
            'requires' => '5.6',
            'requires_php' => '7.4',
            'tested' => get_bloginfo('version')
        );
    }
    
    return $res;
}
