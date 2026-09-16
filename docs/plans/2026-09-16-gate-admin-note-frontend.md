# Gate CareHub front-end admin UI and harden AJAX

**Status:** done  
**Date:** 2026-09-16

## Goal

Stop CareHub admin-note popup markup, CSS/JS, and nonces from loading for logged-out and non-admin visitors. Harden related AJAX handlers with `manage_options`.

## Changes

1. Gate `intention_add_history_pop()` behind `manage_options`; add labelled textarea.
2. Gate `enqueue_styles()` / `enqueue_scripts()` behind `manage_options`.
3. Remove `wp_ajax_nopriv_simple_history_custom_log`; require `manage_options` in handler.
4. Require `manage_options` in `ajax_refresh_backups()`.
5. Update AJAX tests accordingly.
