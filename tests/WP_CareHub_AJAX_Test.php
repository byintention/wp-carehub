<?php
/**
 * Tests for WP CareHub AJAX functionality
 */

class WP_CareHub_AJAX_Test extends WP_UnitTestCase {

	/**
	 * Set up test environment
	 */
	public function setUp(): void {
		parent::setUp();

		// wp_send_json() calls exit unless this is an Ajax request.
		if ( ! defined( 'DOING_AJAX' ) ) {
			define( 'DOING_AJAX', true );
		}

		// Create a user for testing.
		$this->user_id = $this->factory->user->create(
			array(
				'role' => 'administrator',
			)
		);

		// Set up WP_CareHub instance.
		$this->carehub = new WP_CareHub();

		wp_set_current_user( $this->user_id );

		// Install a wp_die handler that throws an exception so tests don't hang.
		add_filter( 'wp_die_ajax_handler', array( $this, 'get_die_handler' ) );
		add_filter( 'wp_die_handler', array( $this, 'get_die_handler' ) );
	}

	/**
	 * Return a wp_die handler that throws WPDieException.
	 *
	 * @return callable
	 */
	public function get_die_handler() {
		return array( $this, 'die_handler' );
	}

	/**
	 * Custom wp_die handler for tests.
	 *
	 * @param string $message The die message.
	 * @throws WPDieException Always.
	 */
	public function die_handler( $message ) {
		throw new WPDieException( $message );
	}

	/**
	 * Helper: call the AJAX handler inside a buffer so PHPUnit's OB tracking stays clean.
	 */
	private function call_ajax_handler() {
		$ob_level = ob_get_level();
		ob_start();
		try {
			$this->carehub->simple_history_custom_log();
		} catch ( WPDieException $e ) {
			// Expected.
		}
		// Drain any extra buffers opened by wp_send_json_*.
		while ( ob_get_level() > $ob_level ) {
			ob_end_clean();
		}
	}

	/**
	 * Clean up after tests
	 */
	public function tearDown(): void {
		unset( $_POST['security'], $_POST['message'], $_POST['context'] );
		unset( $_REQUEST['security'] );
		wp_set_current_user( 0 );
		parent::tearDown();
	}

	/**
	 * Test AJAX endpoint exists and is registered
	 */
	public function test_ajax_endpoint_registered() {
		$this->assertNotFalse( has_action( 'wp_ajax_simple_history_custom_log' ) );
		$this->assertFalse( has_action( 'wp_ajax_nopriv_simple_history_custom_log' ) );
	}

	/**
	 * Test adding a simple admin note via AJAX
	 */
	public function test_add_admin_note_via_ajax() {
		$before = did_action( 'simple_history_log' );

		$nonce             = wp_create_nonce( 'simple_history_log_nonce' );
		$_POST['security'] = $nonce;
		$_REQUEST['security'] = $nonce;
		$_POST['message']  = 'Test admin note from AJAX';
		$_POST['context']  = wp_json_encode( array( 'action_type' => 'Manual log' ) );

		$this->call_ajax_handler();

		$after = did_action( 'simple_history_log' );
		$this->assertSame( $before + 1, $after, 'simple_history_log action should be fired once.' );
	}

	/**
	 * Test AJAX rejects users without manage_options
	 */
	public function test_add_admin_note_requires_manage_options() {
		$subscriber_id = $this->factory->user->create(
			array(
				'role' => 'subscriber',
			)
		);
		wp_set_current_user( $subscriber_id );

		$before = did_action( 'simple_history_log' );

		$nonce             = wp_create_nonce( 'simple_history_log_nonce' );
		$_POST['security'] = $nonce;
		$_REQUEST['security'] = $nonce;
		$_POST['message']  = 'Should not be logged';
		$_POST['context']  = wp_json_encode( array( 'action_type' => 'Manual log' ) );

		$this->call_ajax_handler();

		$after = did_action( 'simple_history_log' );
		$this->assertSame( $before, $after, 'No log action should be fired without manage_options.' );
	}

	/**
	 * Test AJAX with empty message
	 */
	public function test_add_admin_note_empty_message() {
		$before = did_action( 'simple_history_log' );

		$nonce             = wp_create_nonce( 'simple_history_log_nonce' );
		$_POST['security'] = $nonce;
		$_REQUEST['security'] = $nonce;
		$_POST['message']  = '';
		$_POST['context']  = wp_json_encode( array( 'action_type' => 'Manual log' ) );

		$this->call_ajax_handler();

		$after = did_action( 'simple_history_log' );
		$this->assertSame( $before, $after, 'No log action should be fired for empty message.' );
	}

	/**
	 * Test AJAX without nonce
	 */
	public function test_add_admin_note_no_nonce() {
		$before = did_action( 'simple_history_log' );

		$_POST['message'] = 'Test admin note';
		$_POST['context'] = wp_json_encode( array( 'action_type' => 'Manual log' ) );

		$this->call_ajax_handler();

		$after = did_action( 'simple_history_log' );
		$this->assertSame( $before, $after, 'No log action should be fired when nonce is missing.' );
	}

	/**
	 * Test adding admin note with special characters
	 */
	public function test_add_admin_note_special_characters() {
		$before = did_action( 'simple_history_log' );

		$nonce             = wp_create_nonce( 'simple_history_log_nonce' );
		$_POST['security'] = $nonce;
		$_REQUEST['security'] = $nonce;
		$_POST['message']  = 'Test note with "quotes" & special chars!';
		$_POST['context']  = wp_json_encode(
			array(
				'action_type' => 'Manual log',
				'test'        => 'value',
			)
		);

		$this->call_ajax_handler();

		$after = did_action( 'simple_history_log' );
		$this->assertSame( $before + 1, $after, 'simple_history_log action should be fired for special character message.' );
	}

	/**
	 * Test that notes appear in dashboard after AJAX submission
	 */
	public function test_notes_appear_in_dashboard() {
		$this->markTestSkipped( 'Requires Simple History plugin to be active to verify dashboard integration.' );
	}
}
