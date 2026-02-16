<?php
/*
Plugin Name: WP CareHub
Plugin URI: https://byintention.co/wp-carehub
Description: Your site management dashboard summarising updates, backups, and security information.
Version: 0.2.3
Author: Nick Hayward
Author URI: https://byintention.co
Text Domain: wp-carehub
License: GPL v2 or later
*/

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Define plugin constants.
define( 'WP_CAREHUB_VERSION', '0.2.3' );
define( 'WP_CAREHUB_PLUGIN_FILE', __FILE__ );
define( 'WP_CAREHUB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WP_CAREHUB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Create required directories if they don't exist.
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

// Include required files.
require_once WP_CAREHUB_PLUGIN_DIR . 'includes/class-wp-carehub.php';
require_once WP_CAREHUB_PLUGIN_DIR . 'includes/class-wp-carehub-admin.php';
require_once WP_CAREHUB_PLUGIN_DIR . 'includes/class-wp-carehub-dashboard.php';
require_once WP_CAREHUB_PLUGIN_DIR . 'includes/class-wp-carehub-email.php';

// Initialize the plugin.
function wp_carehub_init() {
	global $wp_carehub_instance;

	if ( ! isset( $wp_carehub_instance ) ) {
		$wp_carehub_instance = new WP_CareHub();
		$wp_carehub_instance->run();
	}
}
add_action( 'plugins_loaded', 'wp_carehub_init' );

// Initialize the email cron hook.
WP_CareHub_Email::init();

// Schedule / unschedule the monthly email on activation / deactivation.
register_activation_hook( __FILE__, array( 'WP_CareHub_Email', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WP_CareHub_Email', 'deactivate' ) );

/**
 * Helper to fetch the main plugin instance.
 *
 * @return WP_CareHub|null
 */
function wp_carehub() {
	global $wp_carehub_instance;

	if ( ! isset( $wp_carehub_instance ) ) {
		return null;
	}

	return $wp_carehub_instance;
}

// Add Gitea update checker.
add_filter( 'site_transient_update_plugins', 'wp_carehub_check_for_updates' );
function wp_carehub_check_for_updates( $transient ) {
	// Debug log.
	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
		error_log( '=== WP CareHub Update Check ===' );
		error_log( 'Current version: ' . WP_CAREHUB_VERSION );
	}

	if ( empty( $transient->checked ) ) {
		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
			error_log( 'No checked plugins in transient' );
		}
		return $transient;
	}

	$plugin_slug = plugin_basename( __FILE__ );
	if ( ! isset( $transient->checked[ $plugin_slug ] ) ) {
		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
			error_log( 'Plugin not in checked list: ' . $plugin_slug );
		}
		return $transient;
	}

	$plugin_current_version = $transient->checked[ $plugin_slug ];

	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
		error_log( 'Checking for updates. Current version: ' . $plugin_current_version );
	}

	// Get the latest release from Gitea API.
	$api_url  = 'https://gitea.com/api/v1/repos/byintention/wp-carehub/releases/latest';
	$response = wp_remote_get(
		$api_url,
		array(
			'headers' => array( 'Accept' => 'application/json' ),
			'timeout' => 10,
		)
	);

	if ( is_wp_error( $response ) ) {
		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
			error_log( 'Error fetching update info: ' . $response->get_error_message() );
		}
		return $transient;
	}

	$response_code = wp_remote_retrieve_response_code( $response );
	$response_body = wp_remote_retrieve_body( $response );

	if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
		error_log( 'API Response Code: ' . $response_code );
		error_log( 'API Response: ' . $response_body );
	}

	if ( $response_code === 200 ) {
		$release = json_decode( $response_body );

		if ( ! empty( $release->tag_name ) ) {
			// Normalize versions for comparison.
			$remote_version  = ltrim( $release->tag_name, 'v' );
			$current_version = ltrim( $plugin_current_version, 'v' );

			if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
				error_log( 'Remote version: ' . $remote_version );
				error_log( 'Current version: ' . $current_version );
				error_log( 'Version comparison: ' . version_compare( $current_version, $remote_version, '<' ) ? 'Update available' : 'No update needed' );
			}

			$icons = array(
				'1x'      => WP_CAREHUB_PLUGIN_URL . 'assets/images/icon-128x128.png',
				'2x'      => WP_CAREHUB_PLUGIN_URL . 'assets/images/icon-256x256.png',
				'default' => WP_CAREHUB_PLUGIN_URL . 'assets/images/icon-256x256.png',
			);

			if ( version_compare( $current_version, $remote_version, '<' ) ) {
				$plugin_data = get_plugin_data( WP_CAREHUB_PLUGIN_FILE );

				// Use the zipball_url from Gitea API.
				$download_url = $release->zipball_url;

				if ( ! empty( $download_url ) ) {
					$update_data = (object) array(
						'id'            => $plugin_slug,
						'slug'          => dirname( $plugin_slug ),
						'plugin'        => $plugin_slug,
						'new_version'   => $remote_version,
						'url'           => $plugin_data['PluginURI'],
						'package'       => $download_url,
						'tested'        => get_bloginfo( 'version' ),
						'compatibility' => array(),
						'icons'         => $icons,
					);

					if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
						error_log( 'Update available: ' . print_r( $update_data, true ) );
					}

					$transient->response[ $plugin_slug ] = $update_data;
				} elseif ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
						error_log( 'No download URL found in release' );
				}
			} else {
				// No update available — still register icons so they show on the plugins list.
				$transient->no_update[ $plugin_slug ] = (object) array(
					'id'            => $plugin_slug,
					'slug'          => dirname( $plugin_slug ),
					'plugin'        => $plugin_slug,
					'new_version'   => $current_version,
					'url'           => '',
					'package'       => '',
					'icons'         => $icons,
				);
			}
		} elseif ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
				error_log( 'No tag_name in release data' );
		}
	} elseif ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG ) {
			error_log( 'Failed to get release info. Status code: ' . $response_code );
	}

	return $transient;
}

// Add plugin information to the details popup.
add_filter( 'plugins_api', 'wp_carehub_plugin_info', 20, 3 );
function wp_carehub_plugin_info( $res, $action, $args ) {
	if ( 'plugin_information' !== $action ) {
		return false;
	}

	$plugin_slug = plugin_basename( __FILE__ );

	if ( $args->slug === dirname( $plugin_slug ) ) {
		$plugin_data = get_plugin_data( WP_CAREHUB_PLUGIN_FILE );

		$res = (object) array(
			'name'           => $plugin_data['Name'],
			'slug'           => $args->slug,
			'version'        => $plugin_data['Version'],
			'author'         => $plugin_data['Author'],
			'author_profile' => $plugin_data['AuthorURI'],
			'last_updated'   => date( 'Y-m-d H:i:s', filemtime( WP_CAREHUB_PLUGIN_FILE ) ),
			'sections'       => array(
				'description' => $plugin_data['Description'],
				'changelog'   => '<h4>0.1.6</h4><p>Added Gitea-based update system</p>',
			),
			'download_link'  => 'https://gitea.com/byintention/wp-carehub/releases/latest',
			'requires'       => '5.6',
			'requires_php'   => '7.4',
			'tested'         => get_bloginfo( 'version' ),
			'icons'          => array(
				'1x'      => WP_CAREHUB_PLUGIN_URL . 'assets/images/icon-128x128.png',
				'2x'      => WP_CAREHUB_PLUGIN_URL . 'assets/images/icon-256x256.png',
				'default' => WP_CAREHUB_PLUGIN_URL . 'assets/images/icon-256x256.png',
			),
		);
	}

	return $res;
}
