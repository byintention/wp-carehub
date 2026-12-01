# Audits

## 2026-11-27 — Simple History warning output escaped

- The missing-plugin notice in `templates/dashboard.php` now builds the install link with `esc_url()` and prints the translated string through `wp_kses()`, allowing only an `<a href>` tag.

## 2026-11-26 — Dev and test files removed from shipped plugin

- Deleted `simple-test.php`, which bootstrapped WordPress and was publicly reachable without authentication.
- Release zip (`.gitea/workflows/release.yml`) now excludes tests, bin, docs, composer/PHPUnit files, shell scripts and testing guides.
- Untracked `.DS_Store`, `config.codekit3` and `.phpunit.cache/`.
- Outstanding: the in-plugin updater still installs Gitea's `zipball_url` (full repo archive) rather than the cleaned release asset.

## 2026-09-16 — Front-end admin UI and AJAX capability gating

Admin-note popup markup, CSS/JS enqueue (including nonces), and related AJAX handlers are gated behind `current_user_can( 'manage_options' )`, matching the CareHub admin-bar menu.

- Removed `wp_ajax_nopriv_simple_history_custom_log` (anonymous visitors previously received a usable nonce on public pages).
- `simple_history_custom_log` and `wp_carehub_refresh_backups` now require `manage_options` after nonce verification.
- `wp_carehub_send_test_email` already required `manage_options`; left unchanged.
