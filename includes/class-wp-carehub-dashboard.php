<?php
/**
 * The dashboard-specific functionality of the plugin.
 */
class WP_CareHub_Dashboard {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * Whether `{prefix}simple_history` exists. Null until checked.
	 *
	 * @var bool|null
	 */
	private $history_table_exists = null;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param    string $plugin_name       The name of this plugin.
	 * @param    string $version           The version of this plugin.
	 */
	public function __construct( $plugin_name = null, $version = null ) {
		// Provide safe defaults so the class can be instantiated without arguments.
		$this->plugin_name = $plugin_name ? $plugin_name : 'wp-carehub';
		$this->version     = $version ? $version : ( defined( 'WP_CAREHUB_VERSION' ) ? WP_CAREHUB_VERSION : '1.0.0' );

		// Add AJAX handler for refreshing backups.
		add_action( 'wp_ajax_wp_carehub_refresh_backups', array( $this, 'ajax_refresh_backups' ) );
	}

	/**
	 * Whether the Simple History log table is present.
	 *
	 * One check per dashboard instance. A missing table must return an empty
	 * list from the fetchers so the page and email can still render.
	 *
	 * @return bool
	 */
	private function simple_history_table_exists() {
		if ( null !== $this->history_table_exists ) {
			return $this->history_table_exists;
		}

		global $wpdb;

		$table_exists = $wpdb->get_var(
			$wpdb->prepare(
				'SHOW TABLES LIKE %s',
				$wpdb->prefix . 'simple_history'
			)
		);

		$this->history_table_exists = ! empty( $table_exists );

		return $this->history_table_exists;
	}

	/**
	 * Add the plugin menu to the WordPress admin.
	 */
	public function add_admin_menu() {
		// Add SVG icon to the menu.
		add_action( 'admin_head', array( $this, 'add_menu_icon_style' ) );

		add_menu_page(
			__( 'WP CareHub', 'wp-carehub' ),    // Page title.
			__( 'CareHub', 'wp-carehub' ),       // Menu title.
			'edit_pages',                      // Capability.
			$this->plugin_name,                // Menu slug.
			array( $this, 'display_dashboard' ), // Callback function.
			'data:image/svg+xml;base64,' . base64_encode( file_get_contents( WP_CAREHUB_PLUGIN_DIR . 'assets/images/icon.svg' ) ), // SVG icon.
			80                                 // Position.
		);
	}

	/**
	 * Add custom styles for the admin menu icon
	 */
	public function add_menu_icon_style() {
		echo '<style>
			#adminmenu .toplevel_page_wp-carehub .wp-menu-image img {
				width: 20px;
				height: 20px;
				padding: 8px 0;
			}
		</style>';
	}

	/**
	 * Render the dashboard display.
	 */
	public function display_dashboard() {
		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Include the dashboard template.
		include_once WP_CAREHUB_PLUGIN_DIR . 'templates/dashboard.php';
	}

	/**
	 * Get plugin updates for the specified period.
	 *
	 * @param string $period The time period to get updates for ('month' or 'days').
	 * @return array Array of plugin update data.
	 */
	public function get_plugin_updates( $period = 'month' ) {
		global $wpdb;

		try {
			if ( ! $this->simple_history_table_exists() ) {
				return array();
			}

			if ( $period === 'month' ) {
				$start_date = gmdate( 'Y-m-01 00:00:00', strtotime( 'first day of last month' ) );
				$end_date   = gmdate( 'Y-m-01 00:00:00' );
			} else {
				$start_date = gmdate( 'Y-m-d 00:00:00', strtotime( '-30 days' ) );
				$end_date   = current_time( 'mysql' );
			}

			$query = $wpdb->prepare(
				"SELECT sh.*, shc.value AS plugin_name
                FROM {$wpdb->prefix}simple_history sh
                JOIN {$wpdb->prefix}simple_history_contexts shc ON sh.id = shc.history_id
                WHERE sh.date >= %s
                AND sh.date <= %s
                AND sh.message LIKE %s
                AND shc.key = 'plugin_name'
                ORDER BY sh.date DESC",
				$start_date,
				$end_date,
				'%updated plugin%'
			);

			$results = $wpdb->get_results( $query );
			return is_array( $results ) ? $results : array();

		} catch ( Exception $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'WP CareHub Error in get_plugin_updates: ' . $e->getMessage() );
			}
			return array();
		}
	}

	/**
	 * Get admin notes for the specified period.
	 *
	 * @param string $period The time period to get notes for ('month' or 'days').
	 * @return array Array of admin note data.
	 */
	public function get_admin_notes( $period = 'month' ) {
		global $wpdb;
		try {
			if ( ! $this->simple_history_table_exists() ) {
				return array();
			}

			// Set date range based on period.
			if ( $period === 'month' ) {
				$start_date = date( 'Y-m-01 00:00:00', strtotime( 'first day of previous month' ) );
				$end_date   = date( 'Y-m-t 23:59:59', strtotime( 'last day of previous month' ) ); // End of last day of previous month.
			} else {
				$start_date = date( 'Y-m-d 00:00:00', strtotime( '-30 days' ) );
				$end_date   = date( 'Y-m-d 23:59:59' ); // End of today.
			}

			// Ensure dates are in the correct format for MySQL.
			$start_date = date( 'Y-m-d H:i:s', strtotime( $start_date ) );
			$end_date   = date( 'Y-m-d H:i:s', strtotime( $end_date ) );

			// Query filtered for manual logs, with user_id from Simple History contexts.
			$query = $wpdb->prepare(
				"SELECT 
                    sh.id,
                    sh.date,
                    sh.message AS note_content,
                    sh.logger,
                    sh.level,
                    shc_user.value AS user_id
                FROM {$wpdb->prefix}simple_history sh
                LEFT JOIN {$wpdb->prefix}simple_history_contexts shc ON sh.id = shc.history_id AND shc.`key` = 'action_type'
                LEFT JOIN {$wpdb->prefix}simple_history_contexts shc_user ON sh.id = shc_user.history_id AND shc_user.`key` = '_user_id'
                WHERE sh.date >= %s
                AND sh.date <= %s
                AND sh.logger = 'SimpleLogger'
                AND sh.level = 'info'
                AND shc.value = 'Manual log'
                ORDER BY sh.date DESC",
				$start_date,
				$end_date
			);

			$results = $wpdb->get_results( $query );

			if ( ! is_array( $results ) ) {
				return array();
			}

			$admin_notes = array();
			foreach ( $results as $note ) {
				$user_id      = ! empty( $note->user_id ) ? absint( $note->user_id ) : 0;
				$display_name = __( 'Unknown', 'wp-carehub' );

				if ( $user_id ) {
					$user = get_userdata( $user_id );
					if ( $user ) {
						$display_name = $user->display_name;
					}
				}

				$admin_notes[] = array(
					'id'                => $note->id ?? 0,
					'date'              => $note->date ?? '',
					'note_content'      => isset( $note->note_content ) ? stripslashes( $note->note_content ) : '',
					'user_id'           => $user_id,
					'user_display_name' => $display_name,
				);
			}

			return $admin_notes;

		} catch ( Exception $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'WP CareHub Error in get_admin_notes: ' . $e->getMessage() );
			}
			return array();
		}
	}

	/**
	 * Get core updates for the specified period.
	 *
	 * @param string $period The time period to get updates for ('month' or 'days').
	 * @return array Array of core update data.
	 */
	public function get_core_updates( $period = 'month' ) {
		global $wpdb;

		try {
			if ( ! $this->simple_history_table_exists() ) {
				return array();
			}

			if ( $period === 'month' ) {
				$start_date = date( 'Y-m-01 00:00:00', strtotime( 'first day of last month' ) );
				$end_date   = date( 'Y-m-01 00:00:00' );
			} else {
				$start_date = date( 'Y-m-d 00:00:00', strtotime( '-30 days' ) );
				$end_date   = current_time( 'mysql' );
			}

			$query = $wpdb->prepare(
				"SELECT sh.*, shc.value as version 
                FROM {$wpdb->prefix}simple_history sh
                LEFT JOIN {$wpdb->prefix}simple_history_contexts shc ON sh.id = shc.history_id
                WHERE sh.message LIKE %s
                AND shc.key = 'new_version'
                AND sh.date >= %s
                AND sh.date <= %s
                ORDER BY sh.date DESC",
				'%updated WordPress to%',
				$start_date,
				$end_date
			);

			$results = $wpdb->get_results( $query );
			return is_array( $results ) ? $results : array();

		} catch ( Exception $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'WP CareHub Error in get_core_updates: ' . $e->getMessage() );
			}
			return array();
		}
	}

	/**
	 * Get theme updates for the specified period.
	 *
	 * @param string $period The time period to get updates for ('month' or 'days').
	 * @return array Array of theme update data.
	 */
	public function get_theme_updates( $period = 'month' ) {
		global $wpdb;

		if ( ! $this->simple_history_table_exists() ) {
			return array();
		}

		if ( $period === 'month' ) {
			$start_date = date( 'Y-m-01 00:00:00', strtotime( 'first day of last month' ) );
			$end_date   = date( 'Y-m-01 00:00:00' );
		} else {
			$start_date = date( 'Y-m-d 00:00:00', strtotime( '-30 days' ) );
			$end_date   = current_time( 'mysql' );
		}

		$query = $wpdb->prepare(
			"SELECT sh.*, 
                MAX(CASE WHEN shc.key = 'theme_name' THEN shc.value END) as theme_name,
                MAX(CASE WHEN shc.key = 'theme_version' THEN shc.value END) as theme_version
            FROM {$wpdb->prefix}simple_history sh
            LEFT JOIN {$wpdb->prefix}simple_history_contexts shc ON sh.id = shc.history_id
            WHERE sh.message LIKE %s
            AND sh.date >= %s
            AND sh.date <= %s
            GROUP BY sh.id
            ORDER BY sh.date DESC",
			'%Updated theme%',
			$start_date,
			$end_date
		);

		$results = $wpdb->get_results( $query );
		return is_array( $results ) ? $results : array();
	}

	/**
	 * Get backups for the specified period.
	 *
	 * @param string $period The time period to get backups for ('month' or 'days').
	 * @return array Array of backup data.
	 */
	public function get_backups( $period = 'month' ) {
		global $wpdb;

		if ( ! $this->simple_history_table_exists() ) {
			return array();
		}

		if ( $period === 'month' ) {
			$start_date = date( 'Y-m-01 00:00:00', strtotime( 'first day of last month' ) );
			$end_date   = date( 'Y-m-01 00:00:00' );
		} else {
			$start_date = date( 'Y-m-d 00:00:00', strtotime( '-30 days' ) );
			$end_date   = current_time( 'mysql' );
		}

		$query = $wpdb->prepare(
			"SELECT sh.*, 
                MAX(CASE WHEN shc.key = 'backup_type' THEN shc.value END) as backup_type,
                MAX(CASE WHEN shc.key = 'backup_size' THEN shc.value END) as size
            FROM {$wpdb->prefix}simple_history sh
            LEFT JOIN {$wpdb->prefix}simple_history_contexts shc ON sh.id = shc.history_id
            WHERE sh.message LIKE %s
            AND sh.date >= %s
            AND sh.date <= %s
            GROUP BY sh.id
            ORDER BY sh.date DESC",
			'%backup%',
			$start_date,
			$end_date
		);

		$results = $wpdb->get_results( $query );
		return is_array( $results ) ? $results : array();
	}

	/**
	 * Display the panel content based on the time period.
	 *
	 * @param string $period The time period to display ('month' or 'days').
	 */
	public function display_panel_content( $period = 'month' ) {
		$is_month_period = ( $period === 'month' );
		$period_label    = $is_month_period ? __( 'last calendar month', 'wp-carehub' ) : __( 'last 30 days', 'wp-carehub' );

		// Get data for the period.
		$plugin_updates = $this->get_plugin_updates( $period );
		$admin_notes    = $this->get_admin_notes( $period );
		$core_updates   = $this->get_core_updates( $period );
		$theme_updates  = $this->get_theme_updates( $period );
		$backups        = $this->get_backups( $period );
		?>
		<div class="col1">
			<!-- Plugin Updates -->
			<div class="padded plugin-updates">
				<h3><span class="dashicons dashicons-admin-plugins"></span> <?php echo esc_html( sprintf( __( 'Plugin Updates (%d)', 'wp-carehub' ), count( $plugin_updates ) ) ); ?></h3>
				<?php if ( ! empty( $plugin_updates ) ) : ?>
					<table>
						<tbody>
							<?php foreach ( $plugin_updates as $index => $update ) : ?>
								<tr>
									<!--<td class="numbering"><?php echo (int) ( $index + 1 ); ?>.</td>-->
									<td class="date"><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $update->date ) ) ); ?></td>
									<td class="plugin-name">
										<?php echo esc_html( $update->plugin_name ); ?>
										<?php if ( ! empty( $update->version ) ) : ?>
											<span class="version"><?php echo esc_html( $update->version ); ?></span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p class="info no-items"><span class="dashicons dashicons-info"></span> <?php esc_html_e( 'No plugin updates found in this period.', 'wp-carehub' ); ?></p>
				<?php endif; ?>
			</div>

			
		</div>

		<div class="col2">
			
			<!-- Admin Notes -->
			<div class="padded admin-notes">
				<h3><span class="dashicons dashicons-edit"></span> <?php echo esc_html( sprintf( __( 'Admin Notes (%d)', 'wp-carehub' ), count( $admin_notes ) ) ); ?></h3>
				<?php if ( ! empty( $admin_notes ) ) : ?>
					<table>
						<tbody>
							<?php foreach ( $admin_notes as $note ) : ?>
								<tr>
									<td class="date"><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $note['date'] ) ) ); ?></td>
									<td class="user">
										<?php echo esc_html( $note['user_display_name'] ); ?>
									</td>
									<td class="note-content">
										<?php echo wp_kses_post( $note['note_content'] ); ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php else : ?>
					<p class="info no-items"><span class="dashicons dashicons-info"></span> <?php esc_html_e( 'No admin notes found in this period.', 'wp-carehub' ); ?></p>
				<?php endif; ?>
			</div>
		
		
			<!-- Backups -->
			<div class="padded backups">
				<h3><span class="dashicons dashicons-backup"></span> <?php echo esc_html( sprintf( __( 'Backups (%d)', 'wp-carehub' ), count( $backups ) ) ); ?></h3>
				<?php if ( ! empty( $backups ) ) : ?>
					<table class="backup-list">
						<?php foreach ( $backups as $backup ) : ?>
							<tr>
								<?php
								echo '<td class="date">' . esc_html( date_i18n( 'M j, Y', strtotime( $backup->date ) ) ) . '</td>';
								echo '<td>Backup downloaded</td>';
								?>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php else : ?>
					<p class="info no-items"><span class="dashicons dashicons-info"></span>
						<?php
						printf(
							esc_html__( 'No backups found in the %s.', 'wp-carehub' ),
							esc_html( $period_label )
						);
						?>
					</p>
				<?php endif; ?>
			</div>

			<!-- Core Updates -->
			<div class="padded core-updates">
				<h3><span class="dashicons dashicons-wordpress"></span> <?php esc_html_e( 'WordPress Updates', 'wp-carehub' ); ?></h3>
				<?php if ( ! empty( $core_updates ) ) : ?>
					<table class="update-list">
						<?php foreach ( $core_updates as $update ) : ?>
							<tr>
								<?php
								echo '<td class="date">' . esc_html( date_i18n( 'M j, Y', strtotime( $update->date ) ) ) . '</td>' . '<td>Updated to ' . esc_html( $update->version ) . '</td>';
								?>
							</tr>
						<?php endforeach; ?>
						</table>
				<?php else : ?>
					<p class="info no-items"><span class="dashicons dashicons-info"></span>
						<?php
						printf(
							esc_html__( 'No WordPress updates in the %s.', 'wp-carehub' ),
							esc_html( $period_label )
						);
						?>
					</p>
				<?php endif; ?>
			</div>

			<!-- Theme Updates -->
			<div class="padded theme-updates">
				<h3><span class="dashicons dashicons-admin-appearance"></span> <?php echo esc_html( sprintf( __( 'Theme Updates (%d)', 'wp-carehub' ), count( $theme_updates ) ) ); ?></h3>
				<?php if ( ! empty( $theme_updates ) ) : ?>
					<table class="update-list">
						<?php foreach ( $theme_updates as $update ) : ?>
							<tr>
								<?php
								echo '<td class="date">' . esc_html( date_i18n( 'M j, Y', strtotime( $update->date ) ) ) . '</td>' . '<td>' . esc_html( $update->theme_name ) . ' ' . esc_html( $update->theme_version ) . '</td>';
								?>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php else : ?>
					<p class="info no-items"><span class="dashicons dashicons-info"></span>
						<?php
						printf(
							esc_html__( 'No theme updates in the %s.', 'wp-carehub' ),
							esc_html( $period_label )
						);
						?>
					</p>
				<?php endif; ?>
			</div>

			
		</div>
		<?php
	}

	/**
	 * AJAX handler for refreshing the backups list
	 *
	 * @since 1.0.0
	 */
	public function ajax_refresh_backups() {
		check_ajax_referer( 'wp_carehub_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorised.', 403 );
		}

		$period  = isset( $_POST['period'] ) ? sanitize_text_field( $_POST['period'] ) : 'month';
		$backups = $this->get_backups( $period );

		ob_start();
		if ( ! empty( $backups ) ) :
			?>
			<table class="backup-list">
				<?php foreach ( $backups as $backup ) : ?>
					<tr>
						<td class="date"><?php echo esc_html( date_i18n( 'M j, Y', strtotime( $backup->date ) ) ); ?></td>
						<td>Backup downloaded</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php
		else :
			$period_label = $period === 'month' ?
				__( 'last calendar month', 'wp-carehub' ) :
				__( 'last 30 days', 'wp-carehub' );
			?>
			<p class="info no-items"><span class="dashicons dashicons-info"></span>
				<?php
				printf(
					esc_html__( 'No backups found in the %s.', 'wp-carehub' ),
					esc_html( $period_label )
				);
				?>
			</p>
			<?php
		endif;

		wp_send_json_success(
			array(
				'html' => ob_get_clean(),
			)
		);
	}

	/**
	 * Get top firewall blocks from Wordfence.
	 *
	 * @param int $limit Maximum number of results to return.
	 * @return array Array of firewall block records.
	 */
	public function get_firewall_blocks( $limit = 5 ) {
		global $wpdb;

		$table_name   = $wpdb->prefix . 'wfblockediplog';
		$table_exists = $wpdb->get_var(
			$wpdb->prepare(
				'SHOW TABLES LIKE %s',
				$table_name
			)
		);

		if ( empty( $table_exists ) ) {
			return array();
		}

		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ip, countryCode AS country_code, SUM(blockCount) AS total_block_count
				FROM {$wpdb->prefix}wfblockediplog
				GROUP BY ip, countryCode
				ORDER BY total_block_count DESC
				LIMIT %d",
				$limit
			)
		);

		if ( ! is_array( $results ) ) {
			return array();
		}

		// Resolve IP addresses from binary to human-readable.
		foreach ( $results as $row ) {
			$row->ip_address = str_replace( '::ffff:', '', inet_ntop( $row->ip ) );
		}

		return $results;
	}
}
