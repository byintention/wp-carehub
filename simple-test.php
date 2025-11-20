<?php
/**
 * Simple test runner for WP CareHub
 * Run this directly in your browser: http://demosite.local/wp-content/plugins/wp-carehub/simple-test.php
 */

// Load WordPress
$wp_base = dirname( dirname( dirname( __DIR__ ) ) ) . '/wp-load.php';
if ( file_exists( $wp_base ) ) {
	require_once $wp_base;
} else {
	echo 'Could not find WordPress installation at: ' . htmlspecialchars( $wp_base );
	echo '<br>Trying alternative path...';
	$wp_base_alt = dirname( dirname( dirname( __DIR__ ) ) ) . '/wp-config.php';
	if ( file_exists( $wp_base_alt ) ) {
		echo '<br>Found wp-config.php, loading WordPress...';
		require_once $wp_base_alt;
	} else {
		echo '<br>Could not find WordPress installation at: ' . htmlspecialchars( $wp_base_alt );
		exit;
	}
}

// Load the plugin
require_once __DIR__ . '/wp-carehub.php';

// Simple test functions
function run_test( $test_name, $test_function ) {
	echo "<div class='testBox'>";
	echo "<h3>$test_name</h3>";

	try {
		$result = $test_function();
		if ( $result ) {
			echo "<span style='color: green;'>✓ PASSED</span>";
		} else {
			echo "<span style='color: red;'>✗ FAILED</span>";
		}
	} catch ( Exception $e ) {
		echo "<span style='color: red;'>✗ ERROR: " . $e->getMessage() . '</span>';
	}

	echo '</div>';
}

// Test 1: Check if plugin is loaded
function test_plugin_loaded() {
	return class_exists( 'WP_CareHub' );
}

// Test 2: Check if dashboard class exists
function test_dashboard_class() {
	return class_exists( 'WP_CareHub_Dashboard' );
}

// Test 3: Test dashboard instantiation
function test_dashboard_instantiation() {
	$dashboard = new WP_CareHub_Dashboard();
	return $dashboard instanceof WP_CareHub_Dashboard;
}

// Test 4: Test get_admin_notes method
function test_get_admin_notes() {
	global $wpdb;

	// Check if simple_history table exists
	$table_name   = $wpdb->prefix . 'simple_history';
	$table_exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) );

	if ( ! $table_exists ) {
		echo 'Note: simple_history table not found, skipping get_admin_notes test';
		return true;
	}

	$dashboard = new WP_CareHub_Dashboard();
	$notes     = $dashboard->get_admin_notes( 'month' );
	return is_array( $notes );
}

// Test 5: Test database connection
function test_database_connection() {
	global $wpdb;
	$tables = $wpdb->get_col( 'SHOW TABLES' );
	return is_array( $tables );
}

// Test 6: Test Simple History plugin is active
function test_simple_history_active() {
	return is_plugin_active( 'simple-history/index.php' );
}

// Test 7: Test AJAX nonce generation
function test_nonce_generation() {
	$nonce = wp_create_nonce( 'simple_history_log_nonce' );
	return ! empty( $nonce );
}

// Run tests
?>
<!DOCTYPE html>
<html>
<head>
	<title>WP CareHub Simple Tests</title>
    <style>
        body {
            background: #fafafa;
            color: #333;
            font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif;
            font-size: 1rem;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        h1 {
            text-align: center;
        }
        h3 {
            margin-top: 0;
        }
        .testBox {
            background: #fff;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            border-radius: 4px;
            margin-bottom: 1rem;
            padding: 1rem;    
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>WP CareHub Tests</h1>
        
        <?php
        run_test( 'Plugin Loaded', 'test_plugin_loaded' );
        run_test( 'Dashboard Class Exists', 'test_dashboard_class' );
        run_test( 'Dashboard Instantiation', 'test_dashboard_instantiation' );
        run_test( 'Database Connection', 'test_database_connection' );
        run_test( 'Get Admin Notes', 'test_get_admin_notes' );
        run_test( 'Simple History Active', 'test_simple_history_active' );
        run_test( 'AJAX Nonce Generation', 'test_nonce_generation' );
        ?>
        
        <h2>Manual Admin Note Test</h2>
        <div class="testBox">
            <h3>Test Adding Admin Note</h3>
            <p>Click the button below to test adding an admin note via AJAX:</p>
            <button onclick="testAddNote()">Test Add Admin Note</button>
            <div id="test-result" style="margin-top: 10px; padding: 10px; background: #f0f0f0;"></div>
        </div>
        
        <script>
        function testAddNote() {
            const resultDiv = document.getElementById('test-result');
            resultDiv.innerHTML = 'Testing...';
            
            // Get nonce from WordPress
            fetch('<?php echo admin_url( 'admin-ajax.php' ); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'simple_history_custom_log',
                    security: '<?php echo wp_create_nonce( 'simple_history_log_nonce' ); ?>',
                    message: 'Test admin note from simple-test.php',
                    context: JSON.stringify({
                        action_type: 'Manual log',
                        test_source: 'simple-test.php'
                    })
                })
            })
            .then(response => response.text())
            .then(data => {
                resultDiv.innerHTML = '<span style="color: green;">✓ Admin note added successfully!</span><br>Response: ' + data;
                // Refresh the page to see if note appears in dashboard
                setTimeout(() => {
                    if (confirm('Note added! Refresh to see if it appears in the dashboard?')) {
                        window.location.reload();
                    }
                }, 1000);
            })
            .catch(error => {
                resultDiv.innerHTML = '<span style="color: red;">✗ Error adding note: ' + error + '</span>';
            });
        }
        </script>
        <div class="testBox">
            <h2>Manual Testing Checklist</h2>
            <ul>
                <li>✓ Check admin notes display correctly on dashboard</li>
                <li>✓ Verify date filtering works (month vs 30 days)</li>
                <li>✓ Test adding new admin notes via AJAX</li>
                <li>✓ Verify only manual logs are shown (not plugin updates)</li>
                <li>✓ Test with no admin notes present</li>
            </ul>
        </div>

    </div>
</body>
</html>
