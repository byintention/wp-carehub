<?php
/**
 * The core plugin class.
 */
class WP_CareHub {
	/**
	 * The loader that's responsible for maintaining and registering all hooks.
	 */
	protected $admin;
	protected $dashboard;

	/**
	 * Get the dashboard instance.
	 *
	 * @return WP_CareHub_Dashboard The dashboard instance.
	 */
	public function get_dashboard() {
		return $this->dashboard;
	}

	/**
	 * Initialize the class and set its properties.
	 */
	public function __construct() {
		$this->load_dependencies();
		$this->set_locale();
		$this->define_admin_hooks();

		// Activation and deactivation hooks.
		register_activation_hook( WP_CAREHUB_PLUGIN_FILE, array( $this, 'activate' ) );
	}

	/**
	 * Load the required dependencies for this plugin.
	 */
	private function load_dependencies() {
		$this->admin     = new WP_CareHub_Admin( 'wp-carehub', WP_CAREHUB_VERSION );
		$this->dashboard = new WP_CareHub_Dashboard( 'wp-carehub', WP_CAREHUB_VERSION );
	}

	/**
	 * Define the locale for this plugin for internationalization.
	 */
	private function set_locale() {
		load_plugin_textdomain(
			'wp-carehub',
			false,
			dirname( dirname( plugin_basename( __FILE__ ) ) ) . '/languages/'
		);
	}

	/**
	 * Register all of the hooks related to the admin area functionality.
	 */
	private function define_admin_hooks() {
		// Enqueue admin styles and scripts.
		add_action( 'admin_enqueue_scripts', array( $this->admin, 'enqueue_styles' ) );
		add_action( 'admin_enqueue_scripts', array( $this->admin, 'enqueue_scripts' ) );

		// Enqueue front end styles and scripts.
		add_action( 'wp_enqueue_scripts', array( $this->admin, 'enqueue_styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this->admin, 'enqueue_scripts' ) );

		// Add admin menu.
		add_action( 'admin_menu', array( $this->dashboard, 'add_admin_menu' ) );

		// Add admin bar menu.
		add_action( 'admin_bar_menu', array( $this, 'admin_bar_item' ), 500 );

		// Add admin note popup to admin footer.
		add_filter( 'admin_footer', array( $this, 'intention_add_history_pop' ) );

		// Add admin note popup to front end footer in case site has admin bar there.
		add_filter( 'wp_footer', array( $this, 'intention_add_history_pop' ) );

		// Handle Ajax request for logged-in users.
		add_action( 'wp_ajax_simple_history_custom_log', array( $this, 'simple_history_custom_log' ) );

		// Handle AJAX request for sending test summary email.
		add_action( 'wp_ajax_wp_carehub_send_test_email', array( $this, 'ajax_send_test_email' ) );

		// Add settings link to plugins page.
		$plugin_basename = plugin_basename( dirname( __DIR__ ) . '/wp-carehub.php' );
		add_filter( 'plugin_action_links_' . $plugin_basename, array( $this, 'add_action_links' ) );
	}

	/**
	 * Add settings action link to the plugins page.
	 */
	// Not currently used - TBC.
	public function add_action_links( $links ) {
		$settings_link = array(
			'<a href="' . admin_url( 'admin.php?page=wp-carehub' ) . '">' . __( 'Dashboard', 'wp-carehub' ) . '</a>',
		);
		return array_merge( $settings_link, $links );
	}


	// AJAX Handler for manual Simple History logs.
	function simple_history_custom_log() {
		// Verify nonce.
		check_ajax_referer( 'simple_history_log_nonce', 'security' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorised.', 403 );
		}

		// Rest of the logging logic.
		$message = sanitize_text_field( $_POST['message'] ?? '' );
		$context = isset( $_POST['context'] ) ?
			json_decode( stripslashes( $_POST['context'] ), true ) :
			array();

		if ( empty( $message ) ) {
			wp_send_json_error( 'Message cannot be empty', 400 );
			wp_die();
		}

		do_action(
			'simple_history_log',
			$message,
			$context
		);

		wp_die();
	}

	/**
	 * AJAX handler for sending a test monthly summary email.
	 */
	public function ajax_send_test_email() {
		check_ajax_referer( 'wp_carehub_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorised.', 403 );
		}

		WP_CareHub_Email::send_monthly_summary();

		wp_send_json_success( array( 'message' => 'Test email sent.' ) );
	}

	/**
	 * Add a new button to WP admin top bar.
	 * TO-DO - check if simple history is installed.
	 */
	public function admin_bar_item( WP_Admin_Bar $admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Parent item with SVG icon matching the sidebar menu.
		$svg_icon = file_get_contents( WP_CAREHUB_PLUGIN_DIR . 'assets/images/icon.svg' );
		$svg_icon = str_replace( '#00D581', '#a0a5aa', $svg_icon );
		$icon_img = '<img src="data:image/svg+xml;base64,' . base64_encode( $svg_icon ) . '" class="carehub-bar-icon" alt="" />';

		$admin_bar->add_menu(
			array(
				'id'    => 'intention_add_history_log',
				'title' => $icon_img . __( 'CareHub', 'wp-carehub' ),
				'href'  => admin_url( 'admin.php?page=wp-carehub' ),
				'meta'  => array(
					'title' => __( 'Open the CareHub dashboard', 'wp-carehub' ),
				),
			)
		);

		// Child: Add admin note.
		$admin_bar->add_menu(
			array(
				'id'     => 'carehub_add_note',
				'parent' => 'intention_add_history_log',
				'title'  => __( 'Add admin note', 'wp-carehub' ),
				'href'   => '#',
				'meta'   => array(
					'title' => __( 'Add an item to Simple History', 'wp-carehub' ),
				),
			)
		);

		// Child: Log manual download.
		$admin_bar->add_menu(
			array(
				'id'     => 'carehub_log_download',
				'parent' => 'intention_add_history_log',
				'title'  => __( 'Log manual download', 'wp-carehub' ),
				'href'   => '#',
				'meta'   => array(
					'title' => __( 'Log a manual backup download', 'wp-carehub' ),
				),
			)
		);

		// Child: Send test summary email.
		$admin_bar->add_menu(
			array(
				'id'     => 'carehub_test_email',
				'parent' => 'intention_add_history_log',
				'title'  => __( 'Send test email', 'wp-carehub' ),
				'href'   => '#',
				'meta'   => array(
					'title' => __( 'Send a test monthly summary email', 'wp-carehub' ),
				),
			)
		);
	}


	/**
	 * Add a popup for a manual entry to Simple History logs.
	 */
	// TO-DO - check if simple history is installed.
	function intention_add_history_pop() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div id="intention_add_history_pop" class="white padded">';
		echo '<h3>Add an admin note</h3>';
		echo '<form id="intention_add_history_form"><label for="intention_add_history_text" class="screen-reader-text">Admin note</label><textarea id="intention_add_history_text"></textarea><button class="button button-primary">Add note</button><span class="spinner"></span></form><div class="iahp-response"></div>';
		echo '<span class="popClose"><svg version="1.1" id="Cross" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 20 20" enable-background="new 0 0 20 20" xml:space="preserve"><path fill="#c00" d="M14.348,14.849c-0.469,0.469-1.229,0.469-1.697,0L10,11.819l-2.651,3.029c-0.469,0.469-1.229,0.469-1.697,0 c-0.469-0.469-0.469-1.229,0-1.697l2.758-3.15L5.651,6.849c-0.469-0.469-0.469-1.228,0-1.697c0.469-0.469,1.228-0.469,1.697,0 L10,8.183l2.651-3.031c0.469-0.469,1.228-0.469,1.697,0c0.469,0.469,0.469,1.229,0,1.697l-2.758,3.152l2.758,3.15 C14.817,13.62,14.817,14.38,14.348,14.849z"/></svg></span>';
		echo '</div>';
	}

	/**
	 * Plugin activation function
	 */
	public function activate() {
		global $wpdb;
		$charset_collate = $wpdb->get_charset_collate();
		$table_name      = $wpdb->prefix . 'carehub_admin_notes';

		$sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            note_content longtext NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
            PRIMARY KEY  (id)
        ) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 */
	public function run() {
		// Plugin initialization code can go here.
	}
}
