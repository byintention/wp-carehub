# Email settings page and optional date format

**Status:** pending  
**Created:** 2026-06-05

Add a CareHub Settings admin page for monthly email recipients and optional day-in-dates formatting, replacing the wp-config constant entirely.

## Goals

1. **Settings UI** for monthly summary email recipients (replacing `WP_CAREHUB_EMAIL_RECIPIENTS` in wp-config — removed entirely).
2. **Optional day in email table dates** — when off, show month only (`Jan`); when on, keep current `Jan 15` style (`date_i18n( 'M j' )`). Year stays in the email subject/header only.

## Current state

- Recipients: `includes/class-wp-carehub-email.php` `get_recipients()` reads `WP_CAREHUB_EMAIL_RECIPIENTS`, else `admin_email`.
- Email dates: five places in `build_email_html()` use `date_i18n( 'M j', ... )` (lines 225, 242, 259, 276, 294).
- Admin menu: single top-level page in `includes/class-wp-carehub-dashboard.php` (`wp-carehub`); no settings page yet.
- Plugins list link in `includes/class-wp-carehub.php` points to Dashboard only.

```mermaid
flowchart LR
  subgraph today [Today]
    WpConfig[wp-config constant]
    EmailClass[WP_CareHub_Email]
    WpConfig --> EmailClass
  end

  subgraph target [Target]
    SettingsPage[CareHub Settings page]
    Option[wp_carehub_settings option]
    SettingsPage --> Option
    Option --> EmailClass
  end
```

## Storage design

Single WordPress option: **`wp_carehub_settings`** (array), registered via Settings API.

| Key | Type | Default | Purpose |
|-----|------|---------|---------|
| `email_recipients` | string | `''` | Newline or comma-separated addresses |
| `email_include_day_in_dates` | bool | `true` | `true` → `M j`; `false` → `M` |

**Recipient resolution** (new public/static helper on settings or email class):

1. Parse `email_recipients` → trim, split on commas/newlines → `is_email` filter
2. If empty after validation → fall back to `get_option( 'admin_email' )` (same as today when constant unset)

No migration from wp-config (per your choice). README will note the constant is removed.

## New files

### `includes/class-wp-carehub-settings.php`

- `OPTION_NAME = 'wp_carehub_settings'`
- `register()` — hooks `admin_menu`, `admin_init`
- `add_settings_page()` — submenu under CareHub:
  - Slug: `wp-carehub-settings`
  - Title: **Settings**
  - Capability: **`manage_options`** (stricter than dashboard's `edit_pages`; appropriate for email config)
- `register_settings()` — `register_setting()` with sanitize callback:
  - Recipients: sanitize_textarea_field, then validate each address; drop invalid with admin notice on save (prefer **admin notice** listing skipped addresses)
  - Checkbox: `(bool)`
- `get_settings()` / `get( $key, $default )` — merged with defaults
- `render_settings_page()` — standard WP settings form (`settings_fields`, `do_settings_sections`, `submit_button`)

### `templates/settings.php`

Settings fields markup (keeps PHP presentation separate, matching `templates/dashboard.php`):

- **Email recipients** — `<textarea>` with description: one address per line or comma-separated; empty = site admin email
- **Include day in activity dates** — checkbox with description: off shows month only (`Jan`) in email tables

Minimal styling: reuse `.wrap` / WordPress form-table; no new CSS unless needed.

## Changes to existing files

### `includes/class-wp-carehub-email.php`

- Replace `get_recipients()` to read from `WP_CareHub_Settings::get( 'email_recipients' )` (or dedicated `get_recipients()` on settings class)
- Remove all `WP_CAREHUB_EMAIL_RECIPIENTS` references
- Add private `format_activity_date( $mysql_date )`:
  ```php
  $format = WP_CareHub_Settings::get( 'email_include_day_in_dates', true ) ? 'M j' : 'M';
  return date_i18n( $format, strtotime( $mysql_date ) );
  ```
- Replace five inline `date_i18n( 'M j', ... )` calls with `self::format_activity_date()`

### `includes/class-wp-carehub.php`

- Require and instantiate settings class in `load_dependencies()`
- Call `$this->settings->register()` from `define_admin_hooks()`
- Update `add_action_links()` to add **Settings** link → `admin.php?page=wp-carehub-settings` (recommend **both**: Dashboard + Settings)

### `wp-carehub.php`

- `require_once` for new settings class

### `README.md`

- Replace wp-config section with Settings page instructions
- Document date toggle behaviour

## Out of scope

- Changing dashboard UI dates (`includes/class-wp-carehub-dashboard.php` still uses `M j, Y`) — email only unless you ask later
- Cron schedule settings (still 1st of month 08:00)
- PHPUnit tests (none exist for email today; optional follow-up)

## Verification checklist

- Save settings with valid emails → test email (admin bar) arrives at those addresses
- Empty recipients → test email goes to `admin_email`
- Invalid addresses on save → admin notice; valid ones still saved
- Day checkbox on → email rows show `Jan 15`
- Day checkbox off → email rows show `Jan`
- `WP_CAREHUB_EMAIL_RECIPIENTS` in wp-config has no effect (code removed)
- Settings page requires `manage_options`

## Tasks

- [ ] Create `includes/class-wp-carehub-settings.php` with option storage, sanitization, and settings page registration
- [ ] Add `templates/settings.php` with recipients textarea and include-day checkbox
- [ ] Require settings class in `wp-carehub.php`; register hooks and Settings plugin link in `class-wp-carehub.php`
- [ ] Update `WP_CareHub_Email` to read recipients from settings; remove wp-config constant support
- [ ] Add `format_activity_date()` helper and apply optional `M j` vs `M` formatting in `build_email_html()`
- [ ] Update `README.md` for settings-based recipients and date toggle
