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
        
        // Create a simple history table for testing
        global $wpdb;
        $wpdb->query("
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
        ");
        
        // Create a user for testing
        $this->user_id = $this->factory->user->create([
            'role' => 'administrator'
        ]);
        
        // Set up WP_CareHub instance
        $this->carehub = new WP_CareHub();
        
        wp_set_current_user($this->user_id);
    }

    /**
     * Clean up after tests
     */
    public function tearDown(): void {
        global $wpdb;
        $wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}simple_history");
        wp_set_current_user(0);
        parent::tearDown();
    }

    /**
     * Test AJAX endpoint exists and is registered
     */
    public function test_ajax_endpoint_registered() {
        $this->assertTrue(has_action('wp_ajax_simple_history_custom_log'));
        $this->assertTrue(has_action('wp_ajax_nopriv_simple_history_custom_log'));
    }

    /**
     * Test adding a simple admin note via AJAX
     */
    public function test_add_admin_note_via_ajax() {
        // Create nonce
        $_POST['security'] = wp_create_nonce('simple_history_log_nonce');
        $_POST['message'] = 'Test admin note from AJAX';
        $_POST['context'] = json_encode(['action_type' => 'Manual log']);
        
        // Mock the AJAX call
        try {
            ob_start();
            $this->carehub->simple_history_custom_log();
            $output = ob_get_clean();
        } catch (Exception $e) {
            // Expected to die() after successful AJAX
            $this->assertStringContains('wp_die', $e->getMessage());
        }
        
        // Check if the note was added to database
        global $wpdb;
        $note = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}simple_history WHERE message = %s",
                'Test admin note from AJAX'
            )
        );
        
        $this->assertNotNull($note);
        $this->assertEquals('Test admin note from AJAX', $note->message);
        $this->assertEquals('SimpleLogger', $note->logger);
        $this->assertEquals('info', $note->level);
    }

    /**
     * Test AJAX with empty message
     */
    public function test_add_admin_note_empty_message() {
        $_POST['security'] = wp_create_nonce('simple_history_log_nonce');
        $_POST['message'] = '';
        $_POST['context'] = json_encode(['action_type' => 'Manual log']);
        
        // Capture the JSON error response
        try {
            ob_start();
            $this->carehub->simple_history_custom_log();
            $output = ob_get_clean();
        } catch (Exception $e) {
            $this->assertStringContains('wp_die', $e->getMessage());
        }
        
        // Check that no note was added
        global $wpdb;
        $count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}simple_history");
        $this->assertEquals(0, $count);
    }

    /**
     * Test AJAX without nonce
     */
    public function test_add_admin_note_no_nonce() {
        $_POST['message'] = 'Test admin note';
        $_POST['context'] = json_encode(['action_type' => 'Manual log']);
        // No nonce provided
        
        try {
            ob_start();
            $this->carehub->simple_history_custom_log();
            $output = ob_get_clean();
        } catch (Exception $e) {
            // Should fail with nonce check
            $this->assertTrue(true); // Expected to fail
        }
        
        // Check that no note was added
        global $wpdb;
        $count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}simple_history");
        $this->assertEquals(0, $count);
    }

    /**
     * Test adding admin note with special characters
     */
    public function test_add_admin_note_special_characters() {
        $_POST['security'] = wp_create_nonce('simple_history_log_nonce');
        $_POST['message'] = 'Test note with "quotes" & special chars!';
        $_POST['context'] = json_encode(['action_type' => 'Manual log', 'test' => 'value']);
        
        try {
            ob_start();
            $this->carehub->simple_history_custom_log();
            $output = ob_get_clean();
        } catch (Exception $e) {
            $this->assertStringContains('wp_die', $e->getMessage());
        }
        
        // Check if the note was added correctly
        global $wpdb;
        $note = $wpdb->get_row(
            $wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}simple_history WHERE message = %s",
                'Test note with "quotes" & special chars!'
            )
        );
        
        $this->assertNotNull($note);
        $this->assertEquals('Test note with "quotes" & special chars!', $note->message);
    }

    /**
     * Test that notes appear in dashboard after AJAX submission
     */
    public function test_notes_appear_in_dashboard() {
        // First add a note via AJAX simulation
        $_POST['security'] = wp_create_nonce('simple_history_log_nonce');
        $_POST['message'] = 'Dashboard test note';
        $_POST['context'] = json_encode(['action_type' => 'Manual log']);
        
        try {
            ob_start();
            $this->carehub->simple_history_custom_log();
            $output = ob_get_clean();
        } catch (Exception $e) {
            $this->assertStringContains('wp_die', $e->getMessage());
        }
        
        // Now check if dashboard retrieves it
        $dashboard = new WP_CareHub_Dashboard();
        $notes = $dashboard->get_admin_notes('month');
        
        $this->assertIsArray($notes);
        $this->assertNotEmpty($notes);
        
        $found = false;
        foreach ($notes as $note) {
            if ($note['note_content'] === 'Dashboard test note') {
                $found = true;
                break;
            }
        }
        $this->assertTrue($found, 'Note should appear in dashboard results');
    }

}
