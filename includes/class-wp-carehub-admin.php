<?php
/**
 * The admin-specific functionality of the plugin.
 */
class WP_CareHub_Admin {

    /**
     * Register the stylesheets for the admin area.
     */
    public function enqueue_styles() {
        // Only load on our plugin pages
        //$screen = get_current_screen();
        //if (strpos($screen->base, 'wp-carehub') === false) {
        //    return;
       // }

        wp_enqueue_style(
            'wp-carehub-admin',
            WP_CAREHUB_PLUGIN_URL . 'assets/css/wp-carehub.css',
            array(),
            WP_CAREHUB_VERSION,
            'all'
        );
    }

    /**
     * Register the JavaScript for the admin area.
     */
    public function enqueue_scripts() {
        // Only load on our plugin pages
        //$screen = get_current_screen();
        //if (strpos($screen->base, 'wp-carehub') === false) {
        //    return;
       // }

        wp_enqueue_script(
            'wp-carehub-admin',
            WP_CAREHUB_PLUGIN_URL . 'assets/js/wp-carehub.js',
            array('jquery'),
            WP_CAREHUB_VERSION,
            true
        );

        // Localize script with data if needed
        //wp_localize_script('wp-carehub-admin', 'wpCareHubData', array(
        //    'ajaxurl' => admin_url('admin-ajax.php'),
        //    'nonce' => wp_create_nonce('wp-carehub-nonce'),
        //));

        // Localize the script with nonce and other parameters
        wp_localize_script(
            'wp-carehub-admin', // Match the script handle
            'simpleHistoryParams',   // Global JS object name
            [
                'ajaxurl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('simple_history_log_nonce')
            ]
        );

    }

}
