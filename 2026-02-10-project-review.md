# WP CareHub — Project Review

**Date:** 10 February 2026
**Plugin version:** 0.2.3
**PHPCS standard:** WordPress (via WPCS 3.x)

---

## What Is WP CareHub?

WP CareHub is a WordPress plugin that gives site administrators a single dashboard showing everything that happened on the site during a care period — plugin updates, WordPress core updates, theme updates, backups, and manual admin notes.

Think of it like a monthly report card for a WordPress website. If you maintain websites for clients, this plugin collects all the maintenance activity into one place so you can quickly see what was done and when.

### How it works in plain language

1. **It reads history, it doesn't create it.** The plugin relies on [Simple History](https://wordpress.org/plugins/simple-history/) to record events (updates, backups, etc.). CareHub queries that log and presents the data in its own dashboard.
2. **Admin notes.** Site admins can add short notes (e.g. "Fixed contact form styling") via a popup accessible from the WordPress admin bar. These notes are saved through Simple History's logging system.
3. **Dashboard tabs.** The CareHub admin page has tabs for Plugin Updates, Admin Notes, Core Updates, Theme Updates, Backups, and Firewall Blocks. Each tab shows data for either "last calendar month" or "last 30 days".
4. **Self-updating.** The plugin checks a private Gitea repository for new releases and plugs into WordPress's built-in update system, so updates appear in the normal WordPress dashboard.
5. **External plugin awareness.** It checks whether recommended companion plugins (Simple History, BackupWordPress, Wordfence) are active and shows notices if they are missing.

### Tech stack

| Layer | Technology |
|---|---|
| Language | PHP 7.4+, JavaScript (jQuery), CSS |
| Platform | WordPress 5.0+ |
| Database | MySQL via `$wpdb` (reads Simple History tables) |
| Build tools | None — plain source files, no compilation step |
| Testing | PHPUnit (unit tests), simple-test.php (browser smoke tests) |
| Code standards | WordPress Coding Standards (PHPCS) |
| Update delivery | Gitea API → WordPress transient-based update checker |

### File structure

```
wp-carehub/
├── wp-carehub.php                          Main plugin bootstrap + update checker
├── includes/
│   ├── class-wp-carehub.php                Core controller — hooks, AJAX, admin bar
│   ├── class-wp-carehub-admin.php          Enqueues CSS/JS, localises scripts
│   └── class-wp-carehub-dashboard.php      Admin menu, data queries, panel rendering
├── templates/
│   └── dashboard.php                       Dashboard HTML template
├── assets/
│   ├── css/wp-carehub.css                  Admin styles
│   ├── js/wp-carehub.js                    Tab switching, AJAX note submission
│   └── images/icon.svg                     Menu icon
├── tests/                                  PHPUnit tests
├── simple-test.php                         Browser-based smoke tests
├── README.md                               Plugin readme
├── TESTING.md                              Testing guide
└── overview.md                             Architecture overview
```

---

## Code Review — PHPCS Results

**Total: 129 errors, 50 warnings across 6 files.**

### Summary by file

| File | Errors | Warnings |
|---|---|---|
| `wp-carehub.php` | 17 | 16 |
| `includes/class-wp-carehub.php` | 26 | 3 |
| `includes/class-wp-carehub-admin.php` | 4 | 0 |
| `includes/class-wp-carehub-dashboard.php` | 61 | 21 |
| `templates/dashboard.php` | 15 | 6 |
| `simple-test.php` | 6 | 4 |

### Issues grouped by category

#### 1. Inline comments not ending with punctuation (≈40 errors)

Almost every file has inline comments (`// like this`) that don't end with a full stop, exclamation mark, or question mark. This is the single most common issue.

**Fix:** Add a `.` to the end of every inline comment.

#### 2. Missing or incorrect doc comments (≈15 errors)

- **Missing file doc comments** — `class-wp-carehub.php`, `class-wp-carehub-admin.php`, `class-wp-carehub-dashboard.php` all lack a `/** @file */` header.
- **Wrong style function comments** — `wp_carehub_init()`, `simple_history_custom_log()`, `intention_add_history_pop()` use `//` instead of `/** */`.
- **Missing function doc comments** — `wp_carehub_check_for_updates()`, `wp_carehub_plugin_info()`.
- **Missing `@param` tags** — `admin_bar_item()` is missing `@param $admin_bar`.
- **Missing `@var` tags** — Class properties in `class-wp-carehub.php`.

**Fix:** Add proper PHPDoc blocks to all functions, classes, and files.

#### 3. Security — escaping output (≈8 errors)

- `templates/dashboard.php` lines 38–39: `__()` and `admin_url()` output not escaped.
- `simple-test.php`: Multiple `echo` statements output unescaped data.

**Fix:** Wrap output in `esc_html()`, `esc_url()`, or `esc_attr()` as appropriate. Use `esc_html__()` instead of `__()` when echoing directly.

#### 4. Security — input handling (3 errors)

- `class-wp-carehub.php` line 105: `$_POST['message']` not unslashed before `sanitize_text_field()`.
- `class-wp-carehub.php` line 107: `$_POST['context']` not unslashed and not sanitized.
- `class-wp-carehub-dashboard.php` line 506: `$_POST['period']` not unslashed.

**Fix:** Use `wp_unslash()` before sanitisation, e.g. `sanitize_text_field( wp_unslash( $_POST['message'] ) )`. For the JSON context field, use `sanitize_text_field( wp_unslash( ... ) )` or validate the decoded array.

#### 5. SQL — unprepared queries (≈10 errors)

- `get_plugin_updates()`: `$date_condition` interpolated directly into SQL.
- `get_admin_notes()`, `get_core_updates()`, `get_theme_updates()`, `get_backups()`: `$query` variable passed to `$wpdb->get_results()` without being fully prepared.
- `templates/dashboard.php` line 85: `$table_name` interpolated into `SHOW TABLES LIKE`.

**Fix:** Use `$wpdb->prepare()` for all dynamic values. For the date conditions, pass them as `%s` placeholders. For `SHOW TABLES LIKE`, use `$wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name )`.

#### 6. Yoda conditions (6 errors)

WordPress standards require `'value' === $variable` (constant on the left). Found in `wp-carehub.php`, `class-wp-carehub-dashboard.php`.

**Fix:** Flip comparisons so the literal is on the left side.

#### 7. `date()` → `gmdate()` (≈14 errors)

All `date()` calls in `class-wp-carehub-dashboard.php` should use `gmdate()` to avoid timezone-related bugs.

**Fix:** Replace `date(` with `gmdate(` throughout.

#### 8. `error_log()` / `print_r()` in production (≈16 warnings)

Debug logging calls are scattered across `wp-carehub.php` and `class-wp-carehub.php`. These should be wrapped in `WP_DEBUG` checks or removed before release.

**Fix:** Wrap in `if ( defined( 'WP_DEBUG' ) && WP_DEBUG )` or remove entirely.

#### 9. Missing method visibility (2 errors)

`simple_history_custom_log()` and `intention_add_history_pop()` in `class-wp-carehub.php` lack `public`/`private`/`protected` visibility declarations.

**Fix:** Add `public` keyword.

#### 10. Missing translators comments (≈9 errors)

Translatable strings containing `%s` or `%d` placeholders need a `/* translators: ... */` comment on the line above so translators understand what the placeholder represents.

**Fix:** Add comments like `/* translators: %s: plugin name */` above each affected `__()` / `esc_html__()` call.

#### 11. Miscellaneous warnings

- `base64_encode()` used for the menu icon SVG — acceptable but flagged.
- `file_get_contents()` used for local SVG file — consider `wp_filesystem` but acceptable for a local file.
- Direct database queries without caching — expected for real-time log data, but could benefit from short transient caching.

---

## Code Review — Logic & Architecture Issues

### High priority

1. **Assets loaded globally.** `enqueue_styles()` and `enqueue_scripts()` load on every admin page and the frontend. The screen check is commented out. This adds unnecessary HTTP requests site-wide. Uncomment and refine the screen check, and only enqueue on the frontend when the admin bar is visible.

2. **Frontend hooks for admin-only features.** `wp_enqueue_scripts` and `wp_footer` hooks load CareHub assets and the admin-note popup on the public frontend. This should be gated behind `is_admin_bar_showing()` at minimum.

3. **`simple_history_custom_log` sends no success response.** The AJAX handler calls `wp_die()` after `do_action()` without sending `wp_send_json_success()`. The JS expects a JSON response, so this will cause silent failures on the frontend.

4. **`nopriv` AJAX handler registered.** `wp_ajax_nopriv_simple_history_custom_log` allows non-logged-in users to hit the AJAX endpoint. The nonce check will fail for anonymous users, but the handler should not be registered at all unless there's a specific use case.

### Medium priority

5. **Hardcoded user data in `get_admin_notes()`.** `user_id` is always `0` and `user_display_name` is always `'Admin'`. This should pull the actual user from the Simple History record.

6. **No capability check in AJAX handlers.** `simple_history_custom_log()` verifies the nonce but doesn't check `current_user_can()`. Any logged-in user (subscriber, contributor) can add admin notes.

7. **`get_plugin_updates()` SQL injection risk.** The `$date_condition` string is built with raw PHP and interpolated into the query. This isn't user-controlled input, but it bypasses `$wpdb->prepare()` which is a bad pattern.

8. **Inconsistent period handling.** Some methods use `'month'` to mean "last calendar month" while the date logic differs slightly between methods (some use `first day of previous month` vs `first day of last month`). This should be standardised.

### Low priority

9. **No uninstall hook.** The plugin doesn't clean up options or transients when uninstalled.

10. **Version constant not used consistently.** `WP_CAREHUB_VERSION` is defined but `$this->version` is set separately in the admin class constructor.

---

## JavaScript Review (`assets/js/wp-carehub.js`)

- **No major errors.** The JS is functional jQuery code.
- Tab switching, AJAX note submission, and backup download logging all work correctly.
- Minor: The success callback for adding a note reloads the page — consider appending the note to the DOM instead for a smoother UX.
- The `simpleHistoryParams` and `wp_carehub_params` localised objects are both available; only `simpleHistoryParams` is used for the note submission.

## CSS Review (`assets/css/wp-carehub.css`)

- **No errors.** Clean, well-structured CSS.
- Uses WordPress admin colour conventions appropriately.
- Responsive considerations are minimal — the dashboard may not render well on narrow screens.

---

## Recommended Next Steps

1. **Fix inline comment punctuation** — quickest win, removes ~40 errors.
2. **Add file and function doc comments** — removes ~15 errors.
3. **Fix escaping and input sanitisation** — critical for security.
4. **Replace `date()` with `gmdate()`** — simple find-and-replace.
5. **Fix Yoda conditions** — simple flip.
6. **Add visibility to methods** — two-line fix.
7. **Wrap or remove `error_log()` calls** — clean up for production.
8. **Address SQL preparation** — refactor queries to use `$wpdb->prepare()` properly.
9. **Gate asset loading** — uncomment screen check, add `is_admin_bar_showing()` for frontend.
10. **Add capability check to AJAX handler** and remove `nopriv` registration.
