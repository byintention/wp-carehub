# Audits

## 2026-09-16 — Front-end admin UI and AJAX capability gating

Admin-note popup markup, CSS/JS enqueue (including nonces), and related AJAX handlers are gated behind `current_user_can( 'manage_options' )`, matching the CareHub admin-bar menu.

- Removed `wp_ajax_nopriv_simple_history_custom_log` (anonymous visitors previously received a usable nonce on public pages).
- `simple_history_custom_log` and `wp_carehub_refresh_backups` now require `manage_options` after nonce verification.
- `wp_carehub_send_test_email` already required `manage_options`; left unchanged.
