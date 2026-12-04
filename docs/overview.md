# WP CareHub — technical overview

WP CareHub (0.4.1) is a WordPress admin plugin that summarises site maintenance for the previous calendar month and the last 30 days. It does not record updates itself. Almost every panel is a query against tables written by other plugins, rendered in wp-admin and again in a monthly HTML email.

Requires WordPress 5.0+, PHP 7.4+, MySQL 5.6+. Text domain: `wp-carehub`.

## What it depends on

| Plugin | Tables | Used for |
| --- | --- | --- |
| [Simple History](https://wordpress.org/plugins/simple-history/) | `{prefix}simple_history`, `{prefix}simple_history_contexts` | Plugin, theme, and core updates; admin notes; backup events |
| [BadgerBackup](https://github.com/byintention/badger-backup) | (via Simple History messages) | Logs each backup download. CareHub’s admin-bar “Log manual download” writes the same kind of row |
| [Wordfence](https://wordpress.org/plugins/wordfence/) | `{prefix}wfblockediplog` | Top blocked IPs |

Missing plugins degrade the matching section. The dashboard shows a warning when Simple History is inactive, and a prompt when `wfblockediplog` is absent. Every Simple History fetcher returns an empty array when `{prefix}simple_history` is missing, so the page and the monthly email still render.

## Layout

| Path | Role |
| --- | --- |
| `wp-carehub.php` | Bootstrap, constants, `plugins_loaded` init, email cron registration, GitHub update checker |
| `includes/class-wp-carehub.php` | Main controller: admin hooks, admin bar, note popup, two AJAX handlers, unused notes table on activate |
| `includes/class-wp-carehub-admin.php` | Enqueues CSS/JS and localizes nonces for users who can `manage_options` |
| `includes/class-wp-carehub-dashboard.php` | Menu, period queries, panel HTML, backup-refresh AJAX, firewall query used by email |
| `includes/class-wp-carehub-email.php` | Monthly cron, recipients, HTML email |
| `templates/dashboard.php` | Admin page: tabs, panels, inline Wordfence table |
| `assets/js/wp-carehub.js` | Tabs, admin-note popup, backup logging, test-email trigger |
| `assets/css/wp-carehub.css` | Dashboard, popup, and admin-bar styles (no build step) |

`wp_carehub()` returns the singleton stored in `$wp_carehub_instance`, or `null` before `plugins_loaded`.

## Bootstrap

1. Direct access aborts if `WPINC` is not defined.
2. Constants: `WP_CAREHUB_VERSION` (must match the plugin header), `WP_CAREHUB_PLUGIN_FILE`, `WP_CAREHUB_PLUGIN_DIR`, `WP_CAREHUB_PLUGIN_URL`.
3. Class files are required, then `WP_CareHub_Email::init()` attaches the cron callback immediately (before the main class exists).
4. On `plugins_loaded`, `wp_carehub_init()` constructs `WP_CareHub` once and calls `run()` (currently empty).
5. The constructor builds `WP_CareHub_Admin` and `WP_CareHub_Dashboard`, loads the textdomain from `languages/`, and registers hooks.

### Hooks registered by `WP_CareHub`

| Hook | Callback | Purpose |
| --- | --- | --- |
| `admin_enqueue_scripts`, `wp_enqueue_scripts` | `WP_CareHub_Admin::enqueue_styles` / `enqueue_scripts` | Assets on admin and front, only for `manage_options` |
| `admin_menu` | `WP_CareHub_Dashboard::add_admin_menu` | Top-level **CareHub** menu (capability `edit_pages`, position 80) |
| `admin_bar_menu` (priority 500) | `admin_bar_item` | Toolbar menu for `manage_options` |
| `admin_footer`, `wp_footer` | `intention_add_history_pop` | Note popup markup for `manage_options` |
| `wp_ajax_simple_history_custom_log` | `simple_history_custom_log` | Write a Simple History row |
| `wp_ajax_wp_carehub_send_test_email` | `ajax_send_test_email` | Send the monthly email immediately |
| `plugin_action_links_{basename}` | `add_action_links` | “Dashboard” link on the Plugins screen |
| activation | `activate` | `dbDelta` of `{prefix}carehub_admin_notes` |

`WP_CareHub_Dashboard::__construct` also registers `wp_ajax_wp_carehub_refresh_backups`.

The menu capability (`edit_pages`) is wider than the page callback, which returns immediately unless the user can `manage_options`. Editors can see the menu item and get an empty page.

Activation creates `{prefix}carehub_admin_notes` (`id`, `user_id`, `note_content`, `created_at`). Nothing reads or writes that table. Admin notes are Simple History rows.

## Dashboard

`display_dashboard()` includes `templates/dashboard.php`. The template calls `wp_carehub()->get_dashboard()` and bails if the singleton is missing. It warns if Simple History is not active (`simple-history/index.php` or `simple-history/simple-history.php`), then renders two tab panels:

- **Last calendar month** — `display_panel_content( 'month' )`
- **Last 30 days** — `display_panel_content( 'days' )`

Each panel loads plugin updates, admin notes, backups, core updates, and theme updates. A firewall block sits under the tabs and queries Wordfence directly in the template (top 5 IPs, all stored rows, not filtered by the active tab). Wordfence only retains those rows for about 30 days; the template says so.

Tab switching is client-side in `initDashboard()`. Both panels are already rendered, so switching does not refetch.

### How each section is queried

All activity except firewall blocks comes from Simple History. Message text is matched with `LIKE`. Context columns are joined from `simple_history_contexts`.

| Method | Message match | Context keys | Extra filters |
| --- | --- | --- | --- |
| `get_plugin_updates()` | `%updated plugin%` | `plugin_name` (inner join) | — |
| `get_admin_notes()` | — | `action_type` = `Manual log`, `_user_id` | `logger = SimpleLogger`, `level = info`. Display name resolved with `get_userdata()` |
| `get_core_updates()` | `%updated WordPress to%` | `new_version` | — |
| `get_theme_updates()` | `%Updated theme%` | `theme_name`, `theme_version` (pivoted per row) | — |
| `get_backups()` | `%backup%` | `backup_type`, `backup_size` | The UI always prints “Backup downloaded”; type and size are selected but not shown |
| `get_firewall_blocks()` | — | Wordfence `wfblockediplog` | `GROUP BY ip, countryCode`, `SUM(blockCount)`, default limit 5. Binary IP via `inet_ntop()`, `::ffff:` stripped |

There is no item cap on admin notes. Dates are formatted with `date_i18n()`.

### Period windows

`month` is the previous calendar month. `days` is the trailing 30 days through today. The bounds are not identical across methods:

- Plugin updates use `gmdate()` and end at the first instant of the current month (`<=` that timestamp).
- Admin notes use `date()` and end at 23:59:59 on the last day of the previous month (or end of today for `days`).
- Core, theme, and backups use `date()` and end at the first instant of the current month, or `current_time( 'mysql' )` for `days`.

`date()` follows PHP’s default timezone; `gmdate()` is UTC; `current_time( 'mysql' )` is site-local. A row near midnight at a month boundary can appear in one panel and not another.

## Admin bar and AJAX

The toolbar parent is **CareHub**, shown only to `manage_options`. Children:

1. **Add admin note** — opens `#intention_add_history_pop`. Submit posts `simple_history_custom_log` with nonce `simple_history_log_nonce` (localized as `simpleHistoryParams`). Context includes `action_type: Manual log`. The handler checks the nonce and `manage_options`, sanitizes the message, JSON-decodes `context`, and fires `do_action( 'simple_history_log', $message, $context )`. Empty messages return HTTP 400.
2. **Log manual download** — posts the same action with message `User downloaded backup file` and `action_type: Backup downloaded`, then calls `wp_carehub_refresh_backups` for both periods and replaces `.backups` markup. BadgerBackup writes its own Simple History row when a download starts, so CareHub does not watch the backup plugin’s download control.
3. **Send test email** — posts `wp_carehub_send_test_email` with nonce `wp_carehub_nonce` (`wp_carehub_params`). The handler runs `WP_CareHub_Email::send_monthly_summary()` and returns JSON success. That path also reschedules the next cron event if none is queued.

There is no `wp_ajax_nopriv_*` handler. Styles, scripts, and nonces are not printed for users who cannot `manage_options`, including on the front end where the admin bar can appear.

`refreshBackupPanels()` posts to the global `ajaxurl`. That global exists in wp-admin. On the front end the localized URL is `wp_carehub_params.ajaxurl`, so a manual backup log from the front-end admin bar can write the history row and then fail to refresh the (absent) dashboard panels.

## Monthly email

`WP_CareHub_Email` uses a single WP-Cron event, hook `wp_carehub_monthly_email`.

- **Activate:** if nothing is scheduled, queue one event for the 1st of next month at 08:00 in `wp_timezone()`.
- **Deactivate:** unschedule that timestamp.
- **Send:** build a new `WP_CareHub_Dashboard`, load the `month` period plus `get_firewall_blocks()`, render an inline-styled HTML mail, and `wp_mail()` it. After a successful call it schedules the following month’s 1st at 08:00 if the hook is not already queued. A failed `wp_mail()` still reschedules.

Recipients: the comma-separated constant `WP_CAREHUB_EMAIL_RECIPIENTS` in `wp-config.php`, filtered with `is_email()`. If the constant is missing or yields no valid addresses, the recipient is `admin_email`.

The message subject is `[{site}] CareHub Monthly Summary — {Month Year}` for the previous calendar month. Sections match the dashboard, including the top five firewall IPs. The shield image is `assets/images/icon-carehub-email.png`.

The test-email admin-bar action calls the same send method, so a test also advances the cron if it was not already scheduled.

## Updates from GitHub

CareHub is not on WordPress.org. The plugin header `Update URI` is `https://github.com/byintention/wp-carehub`. `wp_carehub_check_for_updates` filters `site_transient_update_plugins` and overwrites `response` or `no_update` for this plugin only.

Latest release is `GET https://api.github.com/repos/byintention/wp-carehub/releases/latest` (3s timeout, `Accept: application/vnd.github+json`, `User-Agent: WP-CareHub/<version>`). A successful payload (`tag_name` and the `wp-carehub.zip` asset URL) is stored in the site transient `wp_carehub_github_release` for 12 hours. A failure, including a release with no matching asset, is stored for 30 minutes so admin requests do not block on an unreachable host.

A live request runs only during cron, or in wp-admin on the Plugins, Updates, or update screens (`get_current_screen()` or `$pagenow`). Other requests use the cache or return null.

The remote tag is compared with `version_compare()` after stripping a leading `v`. A newer release is offered only when an asset named `wp-carehub.zip` has a `browser_download_url` beginning with `https://github.com/byintention/wp-carehub/releases/download/`. That zip is built by `.github/workflows/release.yml` on `v*` tags. Source archives are not installed.

`plugins_api` (`plugin_information`, priority 20) supplies the “View details” modal from the local plugin header. The changelog section links to the GitHub releases page and is not read from `docs/changelog.md`. Other actions and slugs are returned unchanged.

## Capabilities

| Surface | Capability |
| --- | --- |
| See the CareHub menu | `edit_pages` |
| See dashboard markup, admin bar, popup, assets | `manage_options` |
| `simple_history_custom_log`, `wp_carehub_refresh_backups`, `wp_carehub_send_test_email` | nonce, then `manage_options` |

Nonces: `simple_history_log_nonce` for history writes, `wp_carehub_nonce` for backup refresh and the test email.

## Related docs

- User-facing summary: `README.md`
- Change history: `docs/changelog.md`
- Security and packaging notes: `docs/audits.md`
- Tests: `TESTING.md`, `tests/`
