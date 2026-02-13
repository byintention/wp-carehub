# WP CareHub Project Overview

## 1. Stack & Runtime
- **Platform:** WordPress plugin targeting WP 5.0+, PHP 7.4+, MySQL 5.6+. Uses standard WP hook API, i18n helpers, admin menu/page APIs, AJAX endpoints, and WP file/HTTP utilities.@README.md#15-74 @wp-carehub.php#13-188
- **Frontend assets:** Vanilla JS (jQuery dependency provided by WP core) in `assets/js/wp-carehub.js` and compiled CSS in `assets/css/wp-carehub.css`, both enqueued for admin + frontend contexts.@includes/class-wp-carehub-admin.php#37-84
- **External plugins leveraged for data:** Simple History (activity logs/admin notes), BackupWordPress (backup events), Wordfence (firewall stats). They are optional but required for full dashboard fidelity.@README.md#27-55 @templates/dashboard.php#23-111
- **Update distribution:** Custom updater polls Gitea releases and injects metadata into WP’s update UI.@wp-carehub.php#50-188

## 2. Repo Layout
| Path | Purpose |
| --- | --- |
| `wp-carehub.php` | Plugin bootstrap, constant definitions, dependency includes, plugin init hook, and custom update/feed filters. |
| `includes/class-wp-carehub.php` | Main controller: wires hooks, AJAX handlers, activation logic, exposes dashboard instance. |
| `includes/class-wp-carehub-admin.php` | Handles CSS/JS enqueue + script localization. |
| `includes/class-wp-carehub-dashboard.php` | Menu registration, dashboard rendering helpers, data fetchers, backup refresh AJAX. |
| `templates/dashboard.php` | Server-rendered admin UI (tabs, notices, firewall table) powered by dashboard class. |
| `assets/` | Compiled CSS, JS, SVG icon. |
| `tests/`, `phpunit.xml`, `run-tests.sh`, `bin/install-wp-tests.sh` | PHPUnit bootstrap + helpers, automation scripts, CI/pre-commit hook support. |
| `README.md`, `TESTING.md` | Feature summary, install instructions, detailed testing guide. |

## 3. Initialization & Hooks
1. **Bootstrap:** Abort direct access, define constants/dirs, require class files, then hook `wp_carehub_init` on `plugins_loaded` to instantiate `WP_CareHub` and call `run()`.@wp-carehub.php#13-188
2. **Admin/front hooks (in `define_admin_hooks`):** enqueue CSS/JS for admin+front, add admin menu entry, admin-bar button + popup markup (admin/footer + wp_footer), register AJAX endpoints (`wp_ajax_simple_history_custom_log` and nopriv variant), add optional plugin action link.@includes/class-wp-carehub.php#52-125
3. **Activation:** Creates `wp_carehub_admin_notes` table (future use).@includes/class-wp-carehub.php#165-182
4. **Custom update handling:** Hooks `site_transient_update_plugins` to talk to Gitea API and `plugins_api` to populate modal details.@wp-carehub.php#50-188

## 4. Dashboard Architecture
### Rendering Flow
- `WP_CareHub_Dashboard::add_admin_menu()` registers `CareHub` top-level menu with base64 SVG icon and ensures icon CSS is injected via `admin_head`.@includes/class-wp-carehub-dashboard.php#33-61
- `display_dashboard()` loads `templates/dashboard.php`, which:
  - Warns if Simple History missing.
  - Renders tablist for “Last calendar month” vs “Last 30 days”.
  - For each panel, calls `display_panel_content($period)` to emit plugin updates, admin notes, backups, core/theme updates.
  - Shows “Top Firewall Blocks” summary (Wordfence table guarded for existence).@templates/dashboard.php#13-114

### Data Fetchers (`includes/class-wp-carehub-dashboard.php`)
- **Plugin updates:** Query Simple History + contexts for `%updated plugin%` entries filtered by period, returning plugin name/context metadata.@includes/class-wp-carehub-dashboard.php#76-123
- **Admin notes:** Filter Simple History records tagged with `action_type = 'Manual log'`, limiting to 10 newest entries and returning sanitized arrays (defaulting to “Admin” user display).@includes/class-wp-carehub-dashboard.php#125-205
- **Core updates:** Detect `'%updated WordPress to%'` and join context for new version.@includes/class-wp-carehub-dashboard.php#208-262
- **Theme updates:** Aggregate contexts for `theme_name`/`theme_version` with `%Updated theme%` message filtering.@includes/class-wp-carehub-dashboard.php#264-299
- **Backups:** Detect `%backup%` messages with backup type/size contexts, reused by AJAX refresh endpoint to update UI after manual log action.@includes/class-wp-carehub-dashboard.php#300-537
- **Firewall stats:** In template, query Wordfence `wfblockediplog`; fallback messaging prompts plugin install when table absent.@templates/dashboard.php#67-111

### Admin Note Popup & Backup Logging (JS)
- `assets/js/wp-carehub.js`:
  - Makes admin-bar button visible, toggles modal, submits notes via `simpleHistoryParams` (nonce + AJAX URL). Handles spinner, success/error messaging inside popup.
  - Hooks “Log manual download” button: logs Simple History entry via AJAX, then triggers `wp_carehub_refresh_backups` for both period panels, displaying loading indicators and error fallbacks.
  - Implements tab switching + notice helper for dynamic messaging.@assets/js/wp-carehub.js#13-235
- CSS defines nested rules for cards, tabs, modal, backups panel states, responsive stacking, and admin-bar button icon styling.@assets/css/wp-carehub.css#1-303

## 5. Testing & Tooling
- **Quick smoke test:** `simple-test.php` accessible via browser for minimal verification.@TESTING.md#5-13
- **PHPUnit workflow:** `run-tests.sh` installs WP test suite in Local’s MySQL, runs tests, and cleans up. `bin/install-wp-tests.sh` supports manual setup. `phpunit.xml` configures suite.@TESTING.md#16-54
- **Test coverage:**
  - `WP_CareHub_Dashboard_Test`: spins up Simple History schema, seeds logs, validates data fetchers (filtering, date ranges, empty states).@tests/test-wp-carehub-dashboard.php#6-215
  - `WP_CareHub_AJAX_Test`: ensures AJAX actions registered, nonce enforcement, empty message handling, and `simple_history_log` firing for valid submissions.@tests/test-wp-carehub-ajax.php#6-138
- **Pre-commit hook:** `pre-commit-test.sh` runs syntax checks + tests before commits; can be invoked manually or bypassed with `--no-verify`.@TESTING.md#89-114

## 6. Notable Considerations
1. **Template instantiation:** `templates/dashboard.php` creates a new `WP_CareHub` just to fetch the dashboard instance, which duplicates constructor side effects. Consider injecting the existing dashboard instance via global or dependency container in future refactors.@templates/dashboard.php#13-16
2. **Table creation vs usage:** Activation hook creates `carehub_admin_notes` table, yet current logging relies entirely on Simple History (external). Alignment on storage strategy might be needed.
3. **Asset scope:** `WP_CareHub_Admin` currently enqueues assets on all admin + frontend screens; previously commented screen checks could be reinstated to limit load.
4. **Optional dependencies:** Dashboard degrades gracefully (e.g., warns when Simple History absent, fallback messaging for Wordfence/backup data), but documentation should remind users to install recommended plugins.

---

## References

https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/

https://developer.wordpress.org/coding-standards/wordpress-coding-standards/javascript/

https://developer.wordpress.org/coding-standards/wordpress-coding-standards/html/

## Todo

- Build API to allow reporting of updates to a central server




_Last updated: January 7, 2026_
