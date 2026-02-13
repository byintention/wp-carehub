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

		// Create a user for testing
		$this->user_id = $this->factory->user->create(
			array(
				'role' => 'administrator',
			)
		);

		// Set up WP_CareHub instance
		$this->carehub = new WP_CareHub();

		wp_set_current_user( $this->user_id );
	}

	/**
	 * Clean up after tests
	 */
	public function tearDown(): void {
		wp_set_current_user( 0 );
		parent::tearDown();
	}

	/**
	 * Test AJAX endpoint exists and is registered
	 */
	public function test_ajax_endpoint_registered() {
		$this->assertTrue( has_action( 'wp_ajax_simple_history_custom_log' ) );
		$this->assertTrue( has_action( 'wp_ajax_nopriv_simple_history_custom_log' ) );
	}

	/**
	 * Test adding a simple admin note via AJAX
	 */
	public function test_add_admin_note_via_ajax() {
		$before = did_action( 'simple_history_log' );

		// Create nonce
		$_POST['security'] = wp_create_nonce( 'simple_history_log_nonce' );
		$_POST['message']  = 'Test admin note from AJAX';
		$_POST['context']  = json_encode( array( 'action_type' => 'Manual log' ) );

		// Mock the AJAX call
		try {
			ob_start();
			$this->carehub->simple_history_custom_log();
			$output = ob_get_clean();
		} catch ( \WPDieException $e ) {
			// Expected to die() after JSON response in test environment.
		} catch ( \Exception $e ) {
			// Fallback if WPDieException is not available.
		}

		$after = did_action( 'simple_history_log' );
		$this->assertSame( $before + 1, $after, 'simple_history_log action should be fired once.' );
	}

	/**
	 * Test AJAX with empty message
	 */
	public function test_add_admin_note_empty_message() {
		$before = did_action( 'simple_history_log' );

		$_POST['security'] = wp_create_nonce( 'simple_history_log_nonce' );
		$_POST['message']  = '';
		$_POST['context']  = json_encode( array( 'action_type' => 'Manual log' ) );

		// Capture the JSON error response
		try {
			ob_start();
			$this->carehub->simple_history_custom_log();
			$output = ob_get_clean();
		} catch ( \WPDieException $e ) {
			// Expected to die() after JSON error.
		} catch ( \Exception $e ) {
			// Fallback.
		}

		$after = did_action( 'simple_history_log' );
		$this->assertSame( $before, $after, 'No log action should be fired for empty message.' );
	}

	/**
	 * Test AJAX without nonce
	 */
	public function test_add_admin_note_no_nonce() {
		$before = did_action( 'simple_history_log' );

		$_POST['message'] = 'Test admin note';
		$_POST['context'] = json_encode( array( 'action_type' => 'Manual log' ) );
		// No nonce provided

		try {
			ob_start();
			$this->carehub->simple_history_custom_log();
			$output = ob_get_clean();
		} catch ( \WPDieException $e ) {
			// Expected to die() because of invalid nonce.
		} catch ( \Exception $e ) {
			// Fallback.
		}

		$after = did_action( 'simple_history_log' );
		$this->assertSame( $before, $after, 'No log action should be fired when nonce is missing.' );
	}

	/**
	 * Test adding admin note with special characters
	 */
	public function test_add_admin_note_special_characters() {
		$before = did_action( 'simple_history_log' );

		$_POST['security'] = wp_create_nonce( 'simple_history_log_nonce' );
		$_POST['message']  = 'Test note with "quotes" & special chars!';
		$_POST['context']  = json_encode(
			array(
				'action_type' => 'Manual log',
				'test'        => 'value',
			)
		);

		try {
			ob_start();
			$this->carehub->simple_history_custom_log();
			$output = ob_get_clean();
		} catch ( \WPDieException $e ) {
			// Expected to die() after JSON response.
		} catch ( \Exception $e ) {
			// Fallback.
		}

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
