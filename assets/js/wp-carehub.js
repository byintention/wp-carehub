/**
 * WP CareHub Admin JavaScript
 */
(function($) {
    'use strict';

    // Document ready
    $(function() {

        // Initialize the dashboard
        initDashboard();

        $('#wp-admin-bar-intention_add_history_log .ab-sub-wrapper').css('opacity','1');
	
        // Get user name from WordPress toolbar code.
        //const matches = document.body.className.match(/logged-in-(\d+)/);
        const currentUserId = $( '.username' ).html();
        
        //console.log( currentUserId );
        
        // Ensure simpleHistoryParams is defined, this show if AJAX scripts are loaded
        if (typeof simpleHistoryParams === 'undefined') {
            console.error( 'Simple History params not loaded' );
            return;
        }

        function addSimpleHistoryEntry( message, additionalContext = {} ) {
            // Check if ajaxurl and nonce are available
            if ( !simpleHistoryParams.ajaxurl || !simpleHistoryParams.nonce ) {
                console.error( 'AJAX URL or nonce not configured' );
                return;
            }
            
            // Add class to popup so spinner shows
            $('#intention_add_history_pop').addClass( 'iahp-submitting' );
            
            // Return the jqXHR so callers can use .done() / .fail() / .always().
            return $.ajax({
                url: simpleHistoryParams.ajaxurl,
                method: 'POST',
                data: {
                    action: 'simple_history_custom_log',
                    security: simpleHistoryParams.nonce,
                    message: message,
                    context: JSON.stringify({
                        timestamp: new Date().toISOString(),
                        ...additionalContext
                    })
                },
                
                success: function( response ) {
                    //console.log( 'History entry added successfully:', response.data );
                    $('#intention_add_history_pop').addClass( 'iahp-success' );
                    $('#intention_add_history_pop .iahp-response').html( '<div class="iahp-positive">History entry added</div>' );
                    $('#intention_add_history_pop').removeClass( 'iahp-submitting' );
                    setTimeout(function() {
                        $('#intention_add_history_pop').removeClass( 'iahp-active' );
                    }, 1000);
                    
                },
                error: function( xhr, status, error ) {
                    //console.error( 'AJAX request failed:', error );
                    //console.log( 'Response:', xhr.responseJSON );
                    $('#intention_add_history_pop').addClass( 'iahp-error' );
                    $('#intention_add_history_pop').removeClass( 'iahp-submitting' );
                    $('#intention_add_history_pop .iahp-response').html( '<div class="iahp-negative">' + xhr.responseJSON.data + '</div>' );
                }
            });
        }


        function logBackupDownload() {
            return addSimpleHistoryEntry('User downloaded backup file', {
                user_id: currentUserId,
                action_type: 'Backup downloaded'
            });
        }

        function refreshBackupPanels() {
            ['month', 'days'].forEach(function(period) {
                var panelId       = period === 'month' ? '#panel-1' : '#panel-2';
                var $panelBackups = $(panelId + ' .backups');

                if (!$panelBackups.length) {
                    return;
                }

                var $panelBody = $panelBackups.find('.backup-list, .no-items').first();
                if (!$panelBody.length) {
                    $panelBody = $('<div class="backup-list"></div>').appendTo($panelBackups);
                }

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'wp_carehub_refresh_backups',
                        period: period,
                        nonce: wp_carehub_params.nonce
                    },
                    success: function(response) {
                        if (response && response.success && response.data && response.data.html) {
                            $panelBody.html(response.data.html);
                        } else {
                            $panelBody.html('<p class="error">Error refreshing backups. Please refresh the page.</p>');
                        }
                    },
                    error: function() {
                        $panelBody.html('<p class="error">Error refreshing backups. Please refresh the page.</p>');
                    }
                });
            });
        }

        // Log manual download from admin bar child item.
        $('#wp-admin-bar-carehub_log_download a').on('click', function(e) {
            e.preventDefault();

            var $link = $(this);
            var originalText = $link.text();
            $link.text('Logging...');

            logBackupDownload().done(function() {
                $link.text('Logged!');
                setTimeout(function() { $link.text(originalText); }, 1500);
                refreshBackupPanels();
            }).fail(function() {
                $link.text('Error — try again');
                setTimeout(function() { $link.text(originalText); }, 2000);
            });
        });

        // Auto-log when BackupWordPress download link is clicked.
        $(document).on('click', '.download-action', function() {
            logBackupDownload();
        });


        // Send test summary email from admin bar child item.
        $('#wp-admin-bar-carehub_test_email a').on('click', function(e) {
            e.preventDefault();

            var $link = $(this);
            var originalText = $link.text();
            $link.text('Sending...');

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'wp_carehub_send_test_email',
                    nonce: wp_carehub_params.nonce
                },
                success: function(response) {
                    if (response && response.success) {
                        $link.text('Sent!');
                    } else {
                        $link.text('Error — try again');
                    }
                    setTimeout(function() { $link.text(originalText); }, 2000);
                },
                error: function() {
                    $link.text('Error — try again');
                    setTimeout(function() { $link.text(originalText); }, 2000);
                }
            });
        });

        // Open admin note popup from admin bar child item.
        $('#wp-admin-bar-carehub_add_note a').on('click', function(e) {
            e.preventDefault();
            // Reset styles from previous use.
            $('#intention_add_history_pop').removeClass( 'iahp-success' );
            $('#intention_add_history_pop textarea').val( '' );
            $('#intention_add_history_pop .iahp-response').html( '' );
            $('#intention_add_history_pop').removeClass( 'iahp-error' );
            // Show popup.
            $('#intention_add_history_pop').addClass('iahp-active');
        });

        // Add admin note when submit button is clicked
        $('#intention_add_history_form button').click(function(event) {

            event.preventDefault();
            event.stopPropagation();
            var logEntry = $('#intention_add_history_text').val();
            
            //console.log( logEntry );
            
            addSimpleHistoryEntry( logEntry, {
                user_id: currentUserId,
                action_type: 'Manual log'
            });
        });
        
        $( '.popClose' ).click(function() {
            $( '#intention_add_history_pop' ).removeClass( 'iahp-active' );
        });


    });

    /**
     * Initialize the dashboard functionality
     */
    function initDashboard() {
        // Tab switching
        $('.tabList button').on('click', function(e) {
            e.preventDefault();
            
            const $button = $(this);
            const tabId = $button.attr('id');
            const panelId = $button.attr('aria-controls');
            const period = $button.data('id') === '1' ? 'month' : 'days';
            
            // Update active states
            $('.tabList li').removeClass('active').attr('aria-selected', 'false');
            $('.tabList button').removeClass('active').attr('aria-selected', 'false');
            $button.parent().addClass('active').attr('aria-selected', 'true');
            
            // Show selected panel
            $('.tabContent').removeClass('active');
            $('#' + panelId).addClass('active');
            
            
        });
        
        
        
        
    }
    
    
    
    /**
     * Show a notice message
     * 
     * @param {string} type The type of notice (success, error, warning, info)
     * @param {string} message The message to display
     */
    function showNotice(type, message) {
        const $notice = $(
            '<div class="notice notice-' + type + ' is-dismissible">' +
            '<p>' + message + '</p>' +
            '<button type="button" class="notice-dismiss">' +
            '<span class="screen-reader-text">Dismiss this notice.</span>' +
            '</button>' +
            '</div>'
        );
        
        $('.wp-carehub-wrap').prepend($notice);
        
        // Auto-remove notice after 5 seconds
        setTimeout(function() {
            $notice.fadeOut(500, function() {
                $(this).remove();
            });
        }, 5000);
    }
    
})(jQuery);
