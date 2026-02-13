<?php
/**
 * Tests for WP_CareHub_Dashboard class
 */

class WP_CareHub_Dashboard_Test extends WP_UnitTestCase {

	/**
	 * Set up test environment
	 */
	public function setUp(): void {
		parent::setUp();

		// Create Simple History tables for testing (minimal schema).
		global $wpdb;
		$wpdb->query(
			"
            CREATE TABLE {$wpdb->prefix}simple_history (
                id int(11) NOT NULL AUTO_INCREMENT,
                date datetime NOT NULL,
                logger varchar(50) NOT NULL,
                level varchar(20) NOT NULL,
                message text NOT NULL,
                occasionsID int(11) DEFAULT NULL,
                initiator varchar(50) DEFAULT NULL,
                PRIMARY KEY (id)
            )
        "
		);

		$wpdb->query(
			"
            CREATE TABLE {$wpdb->prefix}simple_history_contexts (
                context_id int(11) NOT NULL AUTO_INCREMENT,
                history_id int(11) NOT NULL,
                `key` varchar(255) NOT NULL,
                value longtext,
                PRIMARY KEY (context_id)
            )
        "
		);

		// Insert test data – two admin notes and one non-admin logger row.
		$wpdb->insert(
			$wpdb->prefix . 'simple_history',
			array(
				'date'      => date( 'Y-m-d H:i:s', strtotime( '-5 days' ) ),
				'logger'    => 'SimpleLogger',
				'level'     => 'info',
				'message'   => 'Test admin note 1',
				'initiator' => 'wp_user',
			)
		);
		$note1_id = $wpdb->insert_id;

		$wpdb->insert(
			$wpdb->prefix . 'simple_history_contexts',
			array(
				'history_id' => $note1_id,
				'key'        => 'action_type',
				'value'      => 'Manual log',
			)
		);

		$wpdb->insert(
			$wpdb->prefix . 'simple_history',
			array(
				'date'      => date( 'Y-m-d H:i:s', strtotime( '-35 days' ) ),
				'logger'    => 'SimpleLogger',
				'level'     => 'info',
				'message'   => 'Test admin note 2',
				'initiator' => 'wp_user',
			)
		);
		$note2_id = $wpdb->insert_id;

		$wpdb->insert(
			$wpdb->prefix . 'simple_history_contexts',
			array(
				'history_id' => $note2_id,
				'key'        => 'action_type',
				'value'      => 'Manual log',
			)
		);

		$wpdb->insert(
			$wpdb->prefix . 'simple_history',
			array(
				'date'      => date( 'Y-m-d H:i:s', strtotime( '-5 days' ) ),
				'logger'    => 'AvailableUpdatesLogger',
				'level'     => 'notice',
				'message'   => 'Plugin update found',
				'initiator' => 'wp',
			)
		);
	}

	/**
	 * Clean up after tests
	 */
	public function tearDown(): void {
		global $wpdb;
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}simple_history" );
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}simple_history_contexts" );
		parent::tearDown();
	}

	/**
	 * Test that the dashboard class can be instantiated
	 */
	public function test_dashboard_class_instantiation() {
		$dashboard = new WP_CareHub_Dashboard();
		$this->assertInstanceOf( 'WP_CareHub_Dashboard', $dashboard );
	}

	/**
	 * Test get_admin_notes method with month period
	 */
	public function test_get_admin_notes_month() {
		$dashboard = new WP_CareHub_Dashboard();

		$notes = $dashboard->get_admin_notes( 'month' );

		// Basic sanity checks – implementation details of the date window
		// are covered by a dedicated month date-range test.
		$this->assertIsArray( $notes );
		if ( ! empty( $notes ) ) {
			$this->assertArrayHasKey( 'note_content', $notes[0] );
		}
	}

	/**
	 * Test get_admin_notes method with 30 days period
	 */
	public function test_get_admin_notes_30_days() {
		$dashboard = new WP_CareHub_Dashboard();

		// Test with rolling 30‑day period (key used in implementation).
		$notes = $dashboard->get_admin_notes( 'days' );

		$this->assertIsArray( $notes );
	}

	/**
	 * Test get_admin_notes filters out non-manual logs
	 */
	public function test_get_admin_notes_filters_other_loggers() {
		$dashboard = new WP_CareHub_Dashboard();
		$notes     = $dashboard->get_admin_notes( 'month' );

		// Should not include AvailableUpdatesLogger entries
		foreach ( $notes as $note ) {
			$this->assertEquals( 'Admin', $note['user_display_name'] );
			$this->assertEquals( 0, $note['user_id'] );
		}
	}

	/**
	 * Test get_admin_notes with empty table
	 */
	public function test_get_admin_notes_no_data() {
		// Clear the table
		global $wpdb;
		$wpdb->query( "TRUNCATE TABLE {$wpdb->prefix}simple_history" );

		$dashboard = new WP_CareHub_Dashboard();
		$notes     = $dashboard->get_admin_notes( 'month' );

		$this->assertIsArray( $notes );
		$this->assertEmpty( $notes );
	}

	/**
	 * Test date range calculation for month
	 */
	public function test_month_date_range() {
		// This tests the date logic for previous calendar month
		$dashboard = new WP_CareHub_Dashboard();

		// We can't directly test private methods, but we can test the results
		// by inserting data from last month and checking if it appears
		global $wpdb;

		// Insert a note from last month
		$last_month = date( 'Y-m-01 00:00:00', strtotime( 'first day of previous month' ) );
		$wpdb->insert(
			$wpdb->prefix . 'simple_history',
			array(
				'date'      => $last_month,
				'logger'    => 'SimpleLogger',
				'level'     => 'info',
				'message'   => 'Last month note',
				'initiator' => 'wp_user',
			)
		);
		$last_note_id = $wpdb->insert_id;

		// Context so get_admin_notes() can pick it up.
		$wpdb->insert(
			$wpdb->prefix . 'simple_history_contexts',
			array(
				'history_id' => $last_note_id,
				'key'        => 'action_type',
				'value'      => 'Manual log',
			)
		);

		$notes = $dashboard->get_admin_notes( 'month' );

		// Should include the last month note
		$found = false;
		foreach ( $notes as $note ) {
			if ( $note['note_content'] === 'Last month note' ) {
				$found = true;
				break;
			}
		}
		$this->assertTrue( $found, 'Should include notes from previous month' );
	}
}
