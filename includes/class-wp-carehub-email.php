<?php
/**
 * Monthly email summary functionality for WP CareHub.
 *
 * @package WP_CareHub
 */

/**
 * Class WP_CareHub_Email
 *
 * Handles scheduling and sending a monthly email summary
 * of site activity (updates, notes, backups).
 */
class WP_CareHub_Email {

	/**
	 * The cron hook name.
	 *
	 * @var string
	 */
	const CRON_HOOK = 'wp_carehub_monthly_email';

	/**
	 * Register the cron hook callback.
	 */
	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'send_monthly_summary' ) );
	}

	/**
	 * Schedule the first cron event on plugin activation.
	 */
	public static function activate() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			$next_first = self::get_next_first_of_month();
			wp_schedule_single_event( $next_first, self::CRON_HOOK );
		}
	}

	/**
	 * Clear the scheduled cron event on plugin deactivation.
	 */
	public static function deactivate() {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
	}

	/**
	 * Get the Unix timestamp for the 1st of next month at 08:00 site time.
	 *
	 * @return int Unix timestamp.
	 */
	private static function get_next_first_of_month() {
		$timezone   = wp_timezone();
		$now        = new DateTime( 'now', $timezone );
		$next_first = new DateTime( 'first day of next month 08:00:00', $timezone );

		return $next_first->getTimestamp();
	}

	/**
	 * Get the list of recipient email addresses.
	 *
	 * Reads from the WP_CAREHUB_EMAIL_RECIPIENTS constant if defined,
	 * otherwise falls back to the site admin email.
	 *
	 * @return array Array of email addresses.
	 */
	private static function get_recipients() {
		if ( defined( 'WP_CAREHUB_EMAIL_RECIPIENTS' ) && ! empty( WP_CAREHUB_EMAIL_RECIPIENTS ) ) {
			$emails = array_map( 'trim', explode( ',', WP_CAREHUB_EMAIL_RECIPIENTS ) );
			$emails = array_filter( $emails, 'is_email' );
			if ( ! empty( $emails ) ) {
				return $emails;
			}
		}

		return array( get_option( 'admin_email' ) );
	}

	/**
	 * Send the monthly summary email and schedule the next one.
	 */
	public static function send_monthly_summary() {
		$dashboard = new WP_CareHub_Dashboard();

		$plugin_updates = $dashboard->get_plugin_updates( 'month' );
		$core_updates   = $dashboard->get_core_updates( 'month' );
		$theme_updates  = $dashboard->get_theme_updates( 'month' );
		$admin_notes    = $dashboard->get_admin_notes( 'month' );
		$backups         = $dashboard->get_backups( 'month' );
		$firewall_blocks = $dashboard->get_firewall_blocks();

		$site_name  = get_bloginfo( 'name' );
		$site_url   = home_url();
		$month_name = date_i18n( 'F Y', strtotime( 'first day of last month' ) );

		$subject = sprintf(
			/* translators: 1: site name, 2: month name. */
			__( '[%1$s] CareHub Monthly Summary — %2$s', 'wp-carehub' ),
			$site_name,
			$month_name
		);

		$body = self::build_email_html(
			$site_name,
			$site_url,
			$month_name,
			$plugin_updates,
			$core_updates,
			$theme_updates,
			$admin_notes,
			$backups,
			$firewall_blocks
		);

		$recipients = self::get_recipients();
		$headers    = array( 'Content-Type: text/html; charset=UTF-8' );

		wp_mail( $recipients, $subject, $body, $headers );

		// Schedule the next send for the 1st of the following month.
		$next_first = self::get_next_first_of_month();
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_single_event( $next_first, self::CRON_HOOK );
		}
	}

	/**
	 * Build the HTML email body.
	 *
	 * @param string $site_name      The site name.
	 * @param string $site_url       The site URL.
	 * @param string $month_name     Human-readable month string.
	 * @param array  $plugin_updates Plugin update records.
	 * @param array  $core_updates   Core update records.
	 * @param array  $theme_updates  Theme update records.
	 * @param array  $admin_notes    Admin note records.
	 * @param array  $backups        Backup records.
	 * @param array  $firewall_blocks Firewall block records.
	 * @return string HTML email body.
	 */
	private static function build_email_html( $site_name, $site_url, $month_name, $plugin_updates, $core_updates, $theme_updates, $admin_notes, $backups, $firewall_blocks = array() ) {
		ob_start();
		?>
		<!DOCTYPE html>
		<html lang="en">
		<head>
			<meta charset="UTF-8" />
			<meta name="viewport" content="width=device-width, initial-scale=1.0" />
			<title><?php echo esc_html( $site_name ); ?> — CareHub Summary</title>
			<style>
				body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen-Sans, Ubuntu, Cantarell, "Helvetica Neue", sans-serif; font-size: 14px; color: #1d2327; line-height: 1.5; margin: 0; padding: 0; background: #f0f0f1; }
				.wrapper { max-width: 600px; margin: 20px auto; background: #fff; border: 1px solid #ccd0d4; border-radius: 4px; }
				.header { background: #1d2327; color: #fff; padding: 20px 30px; border-radius: 4px 4px 0 0; }
				.header-inner { width: 100%; border-collapse: collapse; font-size: inherit; }
				.header-inner td { padding: 0; border-bottom: none; vertical-align: middle; }
				.header h1 { margin: 0; font-size: 20px; font-weight: 600; line-height: 24px; }
				.header p { margin: 5px 0 0; font-size: 13px; color: #a0a5aa; }
				.header-icon { text-align: right; width: 48px; }
				.header-icon img { display: block; height: 48px; width: auto; margin: 0 0 0 auto; }
				.content { padding: 30px; }
				.section { margin-bottom: 25px; }
				.section:last-child { margin-bottom: 0; }
				.section h2 { font-size: 16px; margin: 0 0 10px; padding-bottom: 8px; border-bottom: 1px solid #eee; color: #1d2327; }
				.count { color: #646970; font-weight: normal; }
				table { width: 100%; border-collapse: collapse; font-size: 13px; }
				td { padding: 6px 10px 6px 0; border-bottom: 1px solid #f0f0f1; vertical-align: top; }
				td.date { color: #646970; width: 90px; white-space: nowrap; }
				td.user { color: #646970; width: 100px; }
				.empty { color: #646970; font-style: italic; font-size: 13px; }
				.summary { background: #f6f7f7; padding: 20px 30px; border-bottom: 1px solid #eee; }
				.summary-grid { display: flex; flex-wrap: wrap; gap: 10px 20px; }
				.summary-item { flex: 1 1 45%; }
				.summary-item .num { font-size: 22px; font-weight: 700; color: #1d2327; }
				.summary-item .label { font-size: 12px; color: #646970; text-transform: uppercase; letter-spacing: 0.5px; }
				.footer { padding: 15px 30px; background: #f6f7f7; border-top: 1px solid #eee; border-radius: 0 0 4px 4px; font-size: 12px; color: #646970; }
				.footer a { color: #2271b1; text-decoration: none; }
			</style>
		</head>
		<body>
			<div class="wrapper">
				<div class="header">
					<table class="header-inner" width="100%" cellpadding="0" cellspacing="0" border="0" role="presentation">
						<tr>
							<td class="header-text" valign="middle">
								<h1>CareHub Monthly Summary</h1>
								<p><?php echo esc_html( $site_name ); ?> — <?php echo esc_html( $month_name ); ?></p>
							</td>
							<td class="header-icon" valign="middle" align="right" width="48">
								<img src="<?php echo esc_url( WP_CAREHUB_PLUGIN_URL . 'assets/images/icon-carehub-email.png' ); ?>" alt="CareHub" width="48" height="48" style="display:block;height:48px;width:auto;margin:0 0 0 auto;" />
							</td>
						</tr>
					</table>
				</div>

				<div class="summary">
					<div class="summary-grid">
						<div class="summary-item">
							<span class="num"><?php echo count( $core_updates ); ?></span>
							<span class="label">WordPress Updates</span>
						</div>
						<div class="summary-item">
							<span class="num"><?php echo count( $plugin_updates ); ?></span>
							<span class="label">Plugin Updates</span>
						</div>
						<div class="summary-item">
							<span class="num"><?php echo count( $theme_updates ); ?></span>
							<span class="label">Theme Updates</span>
						</div>
						<div class="summary-item">
							<span class="num"><?php echo count( $admin_notes ); ?></span>
							<span class="label">Admin Notes</span>
						</div>
						<div class="summary-item">
							<span class="num"><?php echo count( $backups ); ?></span>
							<span class="label">Backups</span>
						</div>
						<div class="summary-item">
							<span class="num"><?php echo count( $firewall_blocks ); ?></span>
							<span class="label">IPs Blocked</span>
						</div>
					</div>
				</div>

				<div class="content">

					<!-- WordPress Core Updates -->
					<div class="section">
						<h2>WordPress Updates <span class="count">(<?php echo count( $core_updates ); ?>)</span></h2>
						<?php if ( ! empty( $core_updates ) ) : ?>
							<table>
								<?php foreach ( $core_updates as $update ) : ?>
									<tr>
										<td class="date"><?php echo esc_html( date_i18n( 'M j', strtotime( $update->date ) ) ); ?></td>
										<td>Updated to <?php echo esc_html( $update->version ); ?></td>
									</tr>
								<?php endforeach; ?>
							</table>
						<?php else : ?>
							<p class="empty">No WordPress core updates.</p>
						<?php endif; ?>
					</div>

					<!-- Plugin Updates -->
					<div class="section">
						<h2>Plugin Updates <span class="count">(<?php echo count( $plugin_updates ); ?>)</span></h2>
						<?php if ( ! empty( $plugin_updates ) ) : ?>
							<table>
								<?php foreach ( $plugin_updates as $update ) : ?>
									<tr>
										<td class="date"><?php echo esc_html( date_i18n( 'M j', strtotime( $update->date ) ) ); ?></td>
										<td><?php echo esc_html( $update->plugin_name ); ?></td>
									</tr>
								<?php endforeach; ?>
							</table>
						<?php else : ?>
							<p class="empty">No plugin updates.</p>
						<?php endif; ?>
					</div>

					<!-- Theme Updates -->
					<div class="section">
						<h2>Theme Updates <span class="count">(<?php echo count( $theme_updates ); ?>)</span></h2>
						<?php if ( ! empty( $theme_updates ) ) : ?>
							<table>
								<?php foreach ( $theme_updates as $update ) : ?>
									<tr>
										<td class="date"><?php echo esc_html( date_i18n( 'M j', strtotime( $update->date ) ) ); ?></td>
										<td><?php echo esc_html( $update->theme_name ); ?> <?php echo esc_html( $update->theme_version ); ?></td>
									</tr>
								<?php endforeach; ?>
							</table>
						<?php else : ?>
							<p class="empty">No theme updates.</p>
						<?php endif; ?>
					</div>

					<!-- Admin Notes -->
					<div class="section">
						<h2>Admin Notes <span class="count">(<?php echo count( $admin_notes ); ?>)</span></h2>
						<?php if ( ! empty( $admin_notes ) ) : ?>
							<table>
								<?php foreach ( $admin_notes as $note ) : ?>
									<tr>
										<td class="date"><?php echo esc_html( date_i18n( 'M j', strtotime( $note['date'] ) ) ); ?></td>
										<td class="user"><?php echo esc_html( $note['user_display_name'] ); ?></td>
										<td><?php echo esc_html( $note['note_content'] ); ?></td>
									</tr>
								<?php endforeach; ?>
							</table>
						<?php else : ?>
							<p class="empty">No admin notes.</p>
						<?php endif; ?>
					</div>

					<!-- Backups -->
					<div class="section">
						<h2>Backups Downloaded <span class="count">(<?php echo count( $backups ); ?>)</span></h2>
						<?php if ( ! empty( $backups ) ) : ?>
							<table>
								<?php foreach ( $backups as $backup ) : ?>
									<tr>
										<td class="date"><?php echo esc_html( date_i18n( 'M j', strtotime( $backup->date ) ) ); ?></td>
										<td>Backup downloaded</td>
									</tr>
								<?php endforeach; ?>
							</table>
						<?php else : ?>
							<p class="empty">No backups downloaded.</p>
						<?php endif; ?>
					</div>

					<!-- Firewall Blocks -->
					<div class="section">
						<h2>Top Firewall Blocks <span class="count">(<?php echo count( $firewall_blocks ); ?>)</span></h2>
						<?php if ( ! empty( $firewall_blocks ) ) : ?>
							<table>
								<tr><td style="font-weight:600;">IP Address</td><td style="font-weight:600;">Country</td><td style="font-weight:600;">Blocks</td></tr>
								<?php foreach ( $firewall_blocks as $block ) : ?>
									<tr>
										<td><?php echo esc_html( $block->ip_address ); ?></td>
										<td><?php echo esc_html( strtoupper( $block->country_code ) ); ?></td>
										<td><?php echo esc_html( $block->total_block_count ); ?></td>
									</tr>
								<?php endforeach; ?>
							</table>
						<?php else : ?>
							<p class="empty">No firewall blocks recorded.</p>
						<?php endif; ?>
					</div>

				</div>

				<div class="footer">
					Sent by <a href="<?php echo esc_url( $site_url ); ?>/wp-admin/admin.php?page=wp-carehub">WP CareHub</a> on <?php echo esc_html( $site_name ); ?>.
				</div>
			</div>
		</body>
		</html>
		<?php
		return ob_get_clean();
	}
}
