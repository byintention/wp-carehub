<?php
/**
 * Dashboard template for WP CareHub
 *
 * @package WP_CareHub
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Ensure plugin functions are loaded for helper checks.
if ( ! function_exists( 'is_plugin_active' ) ) {
	include_once ABSPATH . 'wp-admin/includes/plugin.php';
}

// Get the dashboard instance from the main plugin class.
$wp_carehub = function_exists( 'wp_carehub' ) ? wp_carehub() : null;
$dashboard  = $wp_carehub ? $wp_carehub->get_dashboard() : null;

if ( ! $dashboard ) {
	return;
}
?>

<div class="wrap wp-carehub-wrap">
	<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
	
	<?php
	// Check if Simple History is active.
	$simple_history_active = is_plugin_active( 'simple-history/index.php' ) || is_plugin_active( 'simple-history/simple-history.php' );

	if ( ! $simple_history_active ) {
		echo '<div class="notice notice-warning">';
		echo '<p>' .
			sprintf(
				__( 'WP CareHub needs the %1$sSimple History%2$s plugin to show core, plugin and theme updates. Please install and activate it for full functionality.', 'wp-carehub' ),
				'<a href="' . admin_url( 'plugin-install.php?s=simple+history&tab=search&type=term' ) . '">',
				'</a>'
			) .
			'</p>';
		echo '</div>';
	}
	?>
	
	<div class="tabs">
		<ul class="tabList" role="tablist" aria-label="<?php esc_attr_e( 'Time period tabs', 'wp-carehub' ); ?>">
			<li id="tabLink1" class="active">
				<button role="tab" id="tab-1" data-id="1" aria-selected="true" aria-controls="panel-1">
					<?php esc_html_e( 'Last calendar month', 'wp-carehub' ); ?>
				</button>
			</li>
			<li id="tabLink2">
				<button role="tab" id="tab-2" data-id="2" aria-selected="false" aria-controls="panel-2">
					<?php esc_html_e( 'Last 30 days', 'wp-carehub' ); ?>
				</button>
			</li>
		</ul>
		
		<div class="tabsPanel">
			<!-- Panel 1: Last Calendar Month -->
			<div id="panel-1" class="tabContent active" role="tabpanel" aria-labelledby="tab-1">
				<?php $dashboard->display_panel_content( 'month' ); ?>
			</div>
			
			<!-- Panel 2: Last 30 Days -->
			<div id="panel-2" class="tabContent" role="tabpanel" aria-labelledby="tab-2">
				<?php $dashboard->display_panel_content( 'days' ); ?>
			</div>
		</div>
	</div>
	
	<div class="clear"></div>
	
	<!-- Firewall Blocks Section -->
	<div class="firewall-blocks padded">
	<h3>Top Firewall Blocks</h3>
		<p class="info"><span class="dashicons dashicons-info"></span> Firewall blocks are only stored for 30 days</p>
		<?php
		global $wpdb;
		// Query to get blocked IPs, their timestamps, and country codes.
		// Check if the table exists.
		$table_name   = $wpdb->prefix . 'wfblockediplog';
		$table_exists = $wpdb->get_var( "SHOW TABLES LIKE '$table_name'" );
		if ( $table_exists ) {
			// Table exists, proceed with the query.
			$results = $wpdb->get_results(
				"
				SELECT ip, countryCode as country_code, SUM(blockCount) as total_block_count 
				FROM $table_name
				GROUP BY ip, countryCode
				ORDER BY total_block_count DESC
				LIMIT 5
			"
			);
			// Check if results are returned.
			if ( $results ) {
				echo '<table class="firewallBlockTable">';
				echo '<tr><th class="leftText">IP address</th><th>Country</th><th>Blocks</th></tr>';
				foreach ( $results as $row ) {
					// phpcs:ignore Squiz.PHP.CommentedOutCode.Found -- Debug print_r disabled.
					$ipv6_address = inet_ntop( $row->ip );
					echo '<tr>';
					// Output the IP address, formatted date, and country code.
					echo '<td class="leftText">' . esc_html( str_replace( '::ffff:', '', $ipv6_address ) ) . '</td><td><span class="country wf-flag wf-flag-' . esc_html( strtolower( $row->country_code ) ) . '"  title="' . esc_html( $row->country_code ) . '" style="font-size:0;">' . esc_html( $row->country_code ) .
						'</span></td><td>' . esc_html( $row->total_block_count ) . '</td>';
					echo '</tr>';
				}
				echo '</table>';
			} else {
				echo 'No blocked IPs found.';
			}
		} else {
			// Handle the case where the table does not exist.
			$results = array(); // Or handle the error as needed.
			// You can also log an error message or display a user-friendly message.
			error_log( "Table $table_name does not exist." );
			echo '<div class="info"><span class="dashicons dashicons-info"></span> Please install the WordFence plugin to see hackers blocked</div>';
		}
		?>
	</div>
	
	
</div>

<?php
// Add tab functionality if not already added by the dashboard class.
if ( ! method_exists( 'WP_CareHub_Dashboard', 'display_panel_content' ) ) {
	add_action(
		'admin_footer',
		function () {
			?>
		<script>
		jQuery(document).ready(function($) {
			// Tab functionality
			$('.tabList button').on('click', function(e) {
				e.preventDefault();
				
				// Remove active class from all tabs and panels
				$('.tabList button').removeClass('active').attr('aria-selected', 'false');
				$('.tabContent').removeClass('active');
				
				// Add active class to clicked tab
				$(this).addClass('active').attr('aria-selected', 'true');
				
				// Show corresponding panel
				var panelId = $(this).attr('aria-controls');
				$('#' + panelId).addClass('active');
			});
			
			// Dismissible notices
			$(document).on('click', '.notice-dismiss', function() {
				$(this).closest('.notice').fadeOut(200, function() {
					$(this).remove();
				});
			});
		});
		</script>
			<?php
		}
	);
}
