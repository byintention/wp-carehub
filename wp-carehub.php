<?php
/*
Plugin Name: WP CareHub
Plugin URI: https://byintention.co/wp-carehub
Update URI: https://github.com/byintention/wp-carehub
Description: Your site management dashboard summarising updates, backups, and security information.
Version: 0.4.0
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
define( 'WP_CAREHUB_VERSION', '0.4.0' );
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

// GitHub update checker — cached to avoid blocking wp-admin when api.github.com is unreachable.
define( 'WP_CAREHUB_GITHUB_RELEASE_TRANSIENT', 'wp_carehub_github_release' );
define( 'WP_CAREHUB_GITHUB_RELEASE_CACHE_TTL', 12 * HOUR_IN_SECONDS );
define( 'WP_CAREHUB_GITHUB_RELEASE_FAIL_TTL', 30 * MINUTE_IN_SECONDS );
define( 'WP_CAREHUB_GITHUB_API_URL', 'https://api.github.com/repos/byintention/wp-carehub/releases/latest' );
define( 'WP_CAREHUB_GITHUB_ASSET_PREFIX', 'https://github.com/byintention/wp-carehub/releases/download/' );

add_filter( 'site_transient_update_plugins', 'wp_carehub_check_for_updates' );

/**
 * Plugin icons for the updates UI.
 *
 * @return array<string, string>
 */
function wp_carehub_update_icons() {
	return array(
		'1x'      => WP_CAREHUB_PLUGIN_URL . 'assets/images/icon-128x128.png',
		'2x'      => WP_CAREHUB_PLUGIN_URL . 'assets/images/icon-256x256.png',
		'default' => WP_CAREHUB_PLUGIN_URL . 'assets/images/icon-256x256.png',
	);
}

/**
 * Whether a live GitHub API request is allowed on this request.
 *
 * @return bool
 */
function wp_carehub_should_fetch_github_release() {
	if ( wp_doing_cron() ) {
		return true;
	}

	if ( ! is_admin() ) {
		return false;
	}

	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $screen && in_array( $screen->id, array( 'plugins', 'update-core', 'update' ), true ) ) {
		return true;
	}

	// Fallback when get_current_screen() is not available yet (e.g. early update checks).
	if ( ! empty( $GLOBALS['pagenow'] ) && in_array( $GLOBALS['pagenow'], array( 'plugins.php', 'update-core.php', 'update.php' ), true ) ) {
		return true;
	}

	return false;
}

/**
 * Download URL for the cleaned wp-carehub.zip asset, or an empty string.
 *
 * @param object $release GitHub release payload.
 * @return string
 */
function wp_carehub_github_package_url( $release ) {
	if ( empty( $release->assets ) || ! is_array( $release->assets ) ) {
		return '';
	}

	foreach ( $release->assets as $asset ) {
		if ( ! is_object( $asset ) ) {
			continue;
		}

		$name = isset( $asset->name ) ? $asset->name : '';
		$url  = isset( $asset->browser_download_url ) ? $asset->browser_download_url : '';
		if ( 'wp-carehub.zip' === $name && 0 === strpos( $url, WP_CAREHUB_GITHUB_ASSET_PREFIX ) ) {
			return $url;
		}
	}

	return '';
}

/**
 * Fetch latest GitHub release data, with transient caching and failure backoff.
 *
 * @return object|null Release with tag_name and package_url, or null if unavailable.
 */
function wp_carehub_get_github_release() {
	$cached = get_site_transient( WP_CAREHUB_GITHUB_RELEASE_TRANSIENT );
	if ( is_object( $cached ) ) {
		if ( ! empty( $cached->error ) ) {
			return null;
		}
		if ( ! empty( $cached->tag_name ) ) {
			return $cached;
		}
	}

	if ( ! wp_carehub_should_fetch_github_release() ) {
		return null;
	}

	$response = wp_remote_get(
		WP_CAREHUB_GITHUB_API_URL,
		array(
			'headers'     => array(
				'Accept'     => 'application/vnd.github+json',
				'User-Agent' => 'WP-CareHub/' . WP_CAREHUB_VERSION,
			),
			'timeout'     => 3,
			'redirection' => 2,
		)
	);

	if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
		set_site_transient(
			WP_CAREHUB_GITHUB_RELEASE_TRANSIENT,
			(object) array( 'error' => true ),
			WP_CAREHUB_GITHUB_RELEASE_FAIL_TTL
		);
		return null;
	}

	$release = json_decode( wp_remote_retrieve_body( $response ) );
	$package = is_object( $release ) ? wp_carehub_github_package_url( $release ) : '';
	if ( ! is_object( $release ) || empty( $release->tag_name ) || '' === $package ) {
		set_site_transient(
			WP_CAREHUB_GITHUB_RELEASE_TRANSIENT,
			(object) array( 'error' => true ),
			WP_CAREHUB_GITHUB_RELEASE_FAIL_TTL
		);
		return null;
	}

	$cached_release = (object) array(
		'tag_name'    => $release->tag_name,
		'package_url' => $package,
	);
	set_site_transient( WP_CAREHUB_GITHUB_RELEASE_TRANSIENT, $cached_release, WP_CAREHUB_GITHUB_RELEASE_CACHE_TTL );

	return $cached_release;
}

/**
 * Merge cached GitHub release info into the plugin update transient.
 *
 * @param object $transient Update plugins transient.
 * @return object
 */
function wp_carehub_check_for_updates( $transient ) {
	if ( empty( $transient->checked ) ) {
		return $transient;
	}

	$plugin_slug = plugin_basename( __FILE__ );
	if ( ! isset( $transient->checked[ $plugin_slug ] ) ) {
		return $transient;
	}

	$release = wp_carehub_get_github_release();
	if ( null === $release ) {
		return $transient;
	}

	$remote_version  = ltrim( $release->tag_name, 'v' );
	$current_version = ltrim( $transient->checked[ $plugin_slug ], 'v' );
	$icons           = wp_carehub_update_icons();
	$package         = isset( $release->package_url ) ? $release->package_url : '';

	if ( isset( $transient->response[ $plugin_slug ] ) ) {
		unset( $transient->response[ $plugin_slug ] );
	}
	if ( isset( $transient->no_update[ $plugin_slug ] ) ) {
		unset( $transient->no_update[ $plugin_slug ] );
	}

	if ( version_compare( $current_version, $remote_version, '<' ) && '' !== $package ) {
		$plugin_data = get_plugin_data( WP_CAREHUB_PLUGIN_FILE );

		$transient->response[ $plugin_slug ] = (object) array(
			'id'            => $plugin_slug,
			'slug'          => dirname( $plugin_slug ),
			'plugin'        => $plugin_slug,
			'new_version'   => $remote_version,
			'url'           => $plugin_data['PluginURI'],
			'package'       => $package,
			'tested'        => get_bloginfo( 'version' ),
			'compatibility' => array(),
			'icons'         => $icons,
		);
	} else {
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

	return $transient;
}

// Add plugin information to the details popup.
add_filter( 'plugins_api', 'wp_carehub_plugin_info', 20, 3 );
function wp_carehub_plugin_info( $res, $action, $args ) {
	if ( 'plugin_information' !== $action || ! is_object( $args ) ) {
		return $res;
	}

	$plugin_slug = plugin_basename( __FILE__ );

	if ( ! isset( $args->slug ) || $args->slug !== dirname( $plugin_slug ) ) {
		return $res;
	}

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
			'changelog'   => '<p><a href="https://github.com/byintention/wp-carehub/releases">View releases</a></p>',
		),
		'download_link'  => 'https://github.com/byintention/wp-carehub/releases/latest',
		'requires'       => '5.6',
		'requires_php'   => '7.4',
		'tested'         => get_bloginfo( 'version' ),
		'icons'          => wp_carehub_update_icons(),
	);

	return $res;
}
