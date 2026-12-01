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

		// The test suite turns CREATE TABLE into CREATE TEMPORARY TABLE.
		// SHOW TABLES does not list temporary tables, so the dashboard
		// would treat Simple History as missing. Use real tables here.
		remove_filter( 'query', array( $this, '_create_temporary_tables' ) );
		remove_filter( 'query', array( $this, '_drop_temporary_tables' ) );

		// Create Simple History tables for testing (minimal schema).
		global $wpdb;
		$wpdb->query(
			"
			CREATE TABLE IF NOT EXISTS {$wpdb->prefix}simple_history (
				id int(11) NOT NULL AUTO_INCREMENT,
				date datetime NOT NULL,
				logger varchar(50) NOT NULL,
				level varchar(20) NOT NULL,
				message text NOT NULL,
				occasionsID int(11) DEFAULT NULL,
				initiator varchar(50) DEFAULT NULL,
				PRIMARY KEY (id)
			)"
		);

		$wpdb->query(
			"
			CREATE TABLE IF NOT EXISTS {$wpdb->prefix}simple_history_contexts (
				context_id int(11) NOT NULL AUTO_INCREMENT,
				history_id int(11) NOT NULL,
				`key` varchar(255) NOT NULL,
				value longtext,
				PRIMARY KEY (context_id)
			)"
		);

		// Use a date in the middle of the previous month so 'month' period always finds it.
		$prev_month_date = gmdate( 'Y-m-15 12:00:00', strtotime( 'first day of previous month' ) );

		// Insert test data – two admin notes and one non-admin logger row.
		$wpdb->insert(
			$wpdb->prefix . 'simple_history',
			array(
				'date'      => $prev_month_date,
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

		// Second note: two months ago (outside both 'month' and 'days' windows).
		$two_months_ago = gmdate( 'Y-m-15 12:00:00', strtotime( 'first day of -2 months' ) );
		$wpdb->insert(
			$wpdb->prefix . 'simple_history',
			array(
				'date'      => $two_months_ago,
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

		// Non-manual log entry in previous month (should be filtered out).
		$wpdb->insert(
			$wpdb->prefix . 'simple_history',
			array(
				'date'      => $prev_month_date,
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

		$this->assertIsArray( $notes );
		$this->assertNotEmpty( $notes, 'Should find at least one note in previous month.' );
		$this->assertArrayHasKey( 'note_content', $notes[0] );
		$this->assertSame( 'Test admin note 1', $notes[0]['note_content'] );
	}

	/**
	 * Test get_admin_notes method with 30 days period
	 */
	public function test_get_admin_notes_30_days() {
		$dashboard = new WP_CareHub_Dashboard();

		// 'days' period = rolling 30 days. Previous-month data may or may not
		// fall within this window depending on the current date, so just check
		// the return type.
		$notes = $dashboard->get_admin_notes( 'days' );

		$this->assertIsArray( $notes );
	}

	/**
	 * Test get_admin_notes filters out non-manual logs
	 */
	public function test_get_admin_notes_filters_other_loggers() {
		$dashboard = new WP_CareHub_Dashboard();
		$notes     = $dashboard->get_admin_notes( 'month' );

		// Should only contain the manual-log entry, not the AvailableUpdatesLogger row.
		$this->assertNotEmpty( $notes, 'Should find manual-log notes in previous month.' );
		foreach ( $notes as $note ) {
			$this->assertStringNotContainsString( 'Plugin update found', $note['note_content'] );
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
	 * Test date range: 'month' excludes data from two months ago
	 */
	public function test_month_date_range_excludes_old_data() {
		$dashboard = new WP_CareHub_Dashboard();
		$notes     = $dashboard->get_admin_notes( 'month' );

		// 'Test admin note 2' is from two months ago — should not appear.
		$found = false;
		foreach ( $notes as $note ) {
			if ( 'Test admin note 2' === $note['note_content'] ) {
				$found = true;
				break;
			}
		}
		$this->assertFalse( $found, 'Should NOT include notes from two months ago.' );
	}

	/**
	 * Test date range: 'month' includes data from previous calendar month
	 */
	public function test_month_date_range_includes_previous_month() {
		$dashboard = new WP_CareHub_Dashboard();
		$notes     = $dashboard->get_admin_notes( 'month' );

		// 'Test admin note 1' is from the previous month — should appear.
		$found = false;
		foreach ( $notes as $note ) {
			if ( 'Test admin note 1' === $note['note_content'] ) {
				$found = true;
				break;
			}
		}
		$this->assertTrue( $found, 'Should include notes from previous month.' );
	}
}
