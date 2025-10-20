<?php
/**
 * The dashboard-specific functionality of the plugin.
 */
class WP_CareHub_Dashboard {

    /**
     * The ID of this plugin.
     */
    private $plugin_name = 'wp-carehub';

    /**
     * Add the plugin menu to the WordPress admin.
     */
    public function add_admin_menu() {
        add_menu_page(
            __('WP CareHub', 'wp-carehub'),    // Page title
            __('CareHub', 'wp-carehub'),       // Menu title
            'edit_pages',                      // Capability
            $this->plugin_name,                // Menu slug
            array($this, 'display_dashboard'), // Callback function
            'dashicons-shield',                // Icon
            80                                 // Position
        );
    }

    /**
     * Render the dashboard display.
     */
    public function display_dashboard() {
        // Check user capabilities
        if (!current_user_can('manage_options')) {
            return;
        }

        // Include the dashboard template
        include_once WP_CAREHUB_PLUGIN_DIR . 'templates/dashboard.php';
    }

    /**
     * Get plugin updates for the specified period.
     *
     * @param string $period The time period to get updates for ('month' or 'days').
     * @return array Array of plugin update data.
     */
    public function get_plugin_updates($period = 'month') {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'simple_history';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'");
        
        if (!$table_exists) {
            return [];
        }

        $date_condition = $period === 'month' 
            ? "DATE_SUB(DATE_FORMAT(NOW(), '%Y-%m-01'), INTERVAL 1 month) AND DATE_FORMAT(NOW(), '%Y-%m-01')"
            : "DATE_SUB(NOW(), INTERVAL 30 DAY) AND NOW()";

        $query = $wpdb->prepare(
            "SELECT sh.*, shc.value AS plugin_name
            FROM {$wpdb->prefix}simple_history sh
            JOIN {$wpdb->prefix}simple_history_contexts shc ON sh.id = shc.history_id
            WHERE sh.date BETWEEN $date_condition
            AND sh.message LIKE %s
            AND shc.key = 'plugin_name'
            ORDER BY sh.date DESC",
            '%updated plugin%'
        );

        return $wpdb->get_results($query);
    }

    /**
     * Get admin notes for the specified period.
     *
     * @param string $period The time period to get notes for ('month' or 'days').
     * @return array Array of admin note data.
     */
    public function get_admin_notes($period = 'month') {
        global $wpdb;
        $table_name = $wpdb->prefix . 'simple_history';
        $table_exists = $wpdb->get_var("SHOW TABLES LIKE '$table_name'");
        
        if (!$table_exists) {
            return [];
        }
        
        // Set date range based on period
        if ($period === 'month') {
            $start_date = date('Y-m-01 00:00:00', strtotime('first day of last month'));
            $end_date = date('Y-m-01 00:00:00');
        } else {
            $start_date = date('Y-m-d 00:00:00', strtotime('-30 days'));
            $end_date = current_time('mysql');
        }
        
        $query = $wpdb->prepare(
            "SELECT 
                sh.id,
                sh.date,
                sh.message AS note_content,
                shc_user.value AS user_id,
                shc_user_login.value AS user_login
            FROM {$wpdb->prefix}simple_history sh
            LEFT JOIN {$wpdb->prefix}simple_history_contexts shc_action ON (
                sh.id = shc_action.history_id 
                AND shc_action.key = 'action_type'
                AND shc_action.value = 'manual log'
            )
            LEFT JOIN {$wpdb->prefix}simple_history_contexts shc_user ON (
                sh.id = shc_user.history_id 
                AND shc_user.key = 'user_id'
            )
            LEFT JOIN {$wpdb->prefix}simple_history_contexts shc_user_login ON (
                sh.id = shc_user_login.history_id 
                AND shc_user_login.key = '_user_login'
            )
            WHERE sh.logger = 'SimpleLogger'
            AND shc_action.history_id IS NOT NULL
            AND sh.date >= %s 
            AND sh.date <= %s
            ORDER BY sh.date DESC",
            $start_date,
            $end_date
        );

        $results = $wpdb->get_results($query);
        
        $admin_notes = [];
        foreach ($results as $note) {
            $user = get_user_by('login', $note->user_login);
            $admin_notes[] = [
                'id' => $note->id,
                'date' => $note->date,
                'note_content' => stripslashes( $note->note_content ),
                'user_id' => $note->user_id,
                'user_display_name' => $user->display_name,
            ];
        }
        
        return $admin_notes;
    }

    /**
     * Get core updates for the specified period.
     *
     * @param string $period The time period to get updates for ('month' or 'days').
     * @return array Array of core update data.
     */
    public function get_core_updates($period = 'month') {
        global $wpdb;
        
        if ($period === 'month') {
            $start_date = date('Y-m-01 00:00:00', strtotime('first day of last month'));
            $end_date = date('Y-m-01 00:00:00');
        } else {
            $start_date = date('Y-m-d 00:00:00', strtotime('-30 days'));
            $end_date = current_time('mysql');
        }
            
        $query = $wpdb->prepare(
            "SELECT sh.*, shc.value as version 
            FROM {$wpdb->prefix}simple_history sh
            LEFT JOIN {$wpdb->prefix}simple_history_contexts shc ON sh.id = shc.history_id
            WHERE sh.message LIKE %s
            AND sh.date >= %s
            AND sh.date <= %s
            AND shc.key = 'new_version' 
            ORDER BY sh.date DESC",
            '%updated WordPress to%',
            $start_date,
            $end_date
        );

        return $wpdb->get_results($query);
    }

    /**
     * Get theme updates for the specified period.
     *
     * @param string $period The time period to get updates for ('month' or 'days').
     * @return array Array of theme update data.
     */
    public function get_theme_updates($period = 'month') {
        global $wpdb;
        
        if ($period === 'month') {
            $start_date = date('Y-m-01 00:00:00', strtotime('first day of last month'));
            $end_date = date('Y-m-01 00:00:00');
        } else {
            $start_date = date('Y-m-d 00:00:00', strtotime('-30 days'));
            $end_date = current_time('mysql');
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

        return $wpdb->get_results($query);
    }

    /**
     * Get backups for the specified period.
     *
     * @param string $period The time period to get backups for ('month' or 'days').
     * @return array Array of backup data.
     */
    public function get_backups($period = 'month') {
        global $wpdb;
        
        if ($period === 'month') {
            $start_date = date('Y-m-01 00:00:00', strtotime('first day of last month'));
            $end_date = date('Y-m-01 00:00:00');
        } else {
            $start_date = date('Y-m-d 00:00:00', strtotime('-30 days'));
            $end_date = current_time('mysql');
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

        return $wpdb->get_results($query);
    }

    /**
     * Display the panel content based on the time period.
     *
     * @param string $period The time period to display ('month' or 'days').
     */
    public function display_panel_content($period = 'month') {
        $is_month_period = ($period === 'month');
        $period_label = $is_month_period ? __('last calendar month', 'wp-carehub') : __('last 30 days', 'wp-carehub');
        
        // Get data for the period
        $plugin_updates = $this->get_plugin_updates($period);
        $admin_notes = $this->get_admin_notes($period);
        $core_updates = $this->get_core_updates($period);
        $theme_updates = $this->get_theme_updates($period);
        $backups = $this->get_backups($period);
        ?>
        <div class="col1">
            <!-- Plugin Updates -->
            <div class="padded plugin-updates">
                <h3><span class="dashicons dashicons-admin-plugins"></span> <?php echo esc_html(sprintf(__('Plugin Updates (%d)', 'wp-carehub'), count($plugin_updates))); ?></h3>
                <?php if (!empty($plugin_updates)) : ?>
                    <table>
                        <tbody>
                            <?php foreach ($plugin_updates as $index => $update) : ?>
                                <tr>
                                    <!--<td class="numbering"><?php echo (int) ($index + 1); ?>.</td>-->
                                    <td class="date"><?php echo esc_html(date_i18n('M j, Y', strtotime($update->date))); ?></td>
                                    <td class="plugin-name">
                                        <?php echo esc_html($update->plugin_name); ?>
                                        <?php if (!empty($update->version)) : ?>
                                            <span class="version"><?php echo esc_html($update->version); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p class="no-items"><?php esc_html_e('No plugin updates found in this period.', 'wp-carehub'); ?></p>
                <?php endif; ?>
            </div>

            <!-- Admin Notes -->
            <div class="padded admin-notes">
                <h3><span class="dashicons dashicons-edit"></span> <?php echo esc_html(sprintf(__('Admin Notes (%d)', 'wp-carehub'), count($admin_notes))); ?></h3>
                <?php if (!empty($admin_notes)) : ?>
                    <table>
                        <tbody>
                            <?php foreach ($admin_notes as $note) : ?>
                                <tr>
                                    <td class="date"><?php echo esc_html(date_i18n('M j, Y', strtotime($note['date']))); ?></td>
                                    <td class="user">
                                    <?php
                                        if (!empty($note['user_id'])) :      
                                            echo esc_html(sprintf(
                                                __('%s', 'wp-carehub'),
                                                $note['user_id']
                                            ));
                                        endif; ?>
                                    </td>
                                    <td class="note-content">
                                        <?php echo wp_kses_post( $note[ 'note_content' ] ); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p class="no-items"><?php esc_html_e('No admin notes found in this period.', 'wp-carehub'); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="col2">
            <!-- Core Updates -->
            <div class="padded core-updates">
                <h3><span class="dashicons dashicons-wordpress"></span> <?php esc_html_e('WordPress Updates', 'wp-carehub'); ?></h3>
                <?php if (!empty($core_updates)) : ?>
                    <table class="update-list">
                        <?php foreach ($core_updates as $update) : ?>
                            <tr>
                                <?php 
                                echo '<td class="date">' . esc_html(date_i18n('M j, Y', strtotime($update->date))) . '</td>' . '<td>Updated to ' . esc_html($update->version) . '</td>';
                                ?>
                            </tr>
                        <?php endforeach; ?>
                        </table>
                <?php else : ?>
                    <p class="no-items">
                        <?php 
                        printf(
                            esc_html__('No WordPress updates in the %s.', 'wp-carehub'),
                            esc_html($period_label)
                        );
                        ?>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Theme Updates -->
            <div class="padded theme-updates">
                <h3><span class="dashicons dashicons-admin-appearance"></span> <?php echo esc_html(sprintf(__('Theme Updates (%d)', 'wp-carehub'), count($theme_updates))); ?></h3>
                <?php if (!empty($theme_updates)) : ?>
                    <table class="update-list">
                        <?php foreach ($theme_updates as $update) : ?>
                            <tr>
                                <?php 
                                echo '<td class="date">' . esc_html(date_i18n('M j, Y', strtotime($update->date))) . '</td>' . '<td>' . esc_html($update->theme_name) . ' ' . esc_html($update->theme_version) . '</td>';
                                ?>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else : ?>
                    <p class="no-items">
                        <?php 
                        printf(
                            esc_html__('No theme updates in the %s.', 'wp-carehub'),
                            esc_html($period_label)
                        );
                        ?>
                    </p>
                <?php endif; ?>
            </div>

            <!-- Backups -->
            <div class="padded backups">
                <h3><span class="dashicons dashicons-backup"></span> <?php echo esc_html(sprintf(__('Backups (%d)', 'wp-carehub'), count($backups))); ?></h3>
                <?php if (!empty($backups)) : ?>
                    <table class="backup-list">
                        <?php foreach ($backups as $backup) : ?>
                            <tr>
                                <?php 
                                echo '<td class="date">' . esc_html( date_i18n( 'M j, Y', strtotime( $backup->date) ) ) . '</td>';
                                echo '<td>Backup downloaded</td>';
                                ?>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else : ?>
                    <p class="no-items">
                        <?php 
                        printf(
                            esc_html__('No backups found in the %s.', 'wp-carehub'),
                            esc_html($period_label)
                        );
                        ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    // Add more methods for other dashboard functionality as needed.
}
