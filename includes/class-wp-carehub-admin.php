<?php
/**
 * The admin-specific functionality of the plugin.
 */
class WP_CareHub_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param    string $plugin_name       The name of this plugin.
	 * @param    string $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {
		$this->plugin_name = $plugin_name;
		$this->version     = $version;
	}

	/**
	 * Register the stylesheets for the admin area.
	 */
	public function enqueue_styles() {
		// Only load on our plugin pages.
		// $screen = get_current_screen();
		// if (strpos($screen->base, 'wp-carehub') === false) {
		// return;
		// } // End screen check.

		wp_enqueue_style(
			'wp-carehub-admin',
			WP_CAREHUB_PLUGIN_URL . 'assets/css/wp-carehub.css',
			array(),
			WP_CAREHUB_VERSION,
			'all'
		);
	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {
		wp_enqueue_script(
			'wp-carehub-admin',
			WP_CAREHUB_PLUGIN_URL . 'assets/js/wp-carehub.js',
			array( 'jquery' ),
			$this->version,
			true
		);

		// Localize the script with AJAX URL and nonce for backup refresh.
		wp_localize_script(
			'wp-carehub-admin',
			'wp_carehub_params',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wp_carehub_nonce' ),
			)
		);

		// Keep the existing simpleHistoryParams for backward compatibility.
		wp_localize_script(
			'wp-carehub-admin',
			'simpleHistoryParams',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'simple_history_log_nonce' ),
			)
		);
	}
}
