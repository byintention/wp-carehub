# Reporting API for period counts

**Status:** pending  
**Created:** 2026-09-16

Add a simple authenticated REST endpoint that returns counts of plugin/core/theme updates, admin notes, backups, and firewall blocks for the current calendar month, last calendar month, or last 30 days — so a central server can pull a per-site report.

## Goals

1. **One GET endpoint** returning JSON counts (not full activity lists).
2. **Three periods:** `current` (this calendar month through now), `last` (previous calendar month), `days` (rolling last 30 days).
3. **Auth without a WP login** so a central reporter can call each site with a shared secret.
4. **Align date handling** so API counts match the dashboard and email for the same window.

## Current state

- No REST routes exist (`register_rest_route` is unused).
- Dashboard fetchers in `includes/class-wp-carehub-dashboard.php` already query Simple History for plugin/core/theme updates, admin notes, and backups, but only for `'month'` (last calendar month) and `'days'` (rolling 30 days). There is no **current month** period.
- Date logic is duplicated in each getter, with mixed `date()` / `gmdate()` / `current_time()`. Plugin updates use `gmdate()`; notes/core/theme/backups use `date()`. Sites not on UTC can disagree with themselves.
- Inclusive vs exclusive end bounds differ: most getters use `<= first of this month 00:00:00`; admin notes use last day `23:59:59`.
- `get_theme_updates()` and `get_backups()` do not check that Simple History tables exist (plugin/core/notes do). Missing Simple History can produce SQL errors instead of empty results.
- Each getter runs its own `SHOW TABLES LIKE` query.
- Firewall: `get_firewall_blocks()` reads Wordfence `wfblockediplog` with **no date filter** and returns the top 5 IPs. The dashboard notes Wordfence only retains ~30 days. Block rows use `unixday` + `blockCount` (Wordfence schema).
- Overview todo: “Build API to allow reporting of updates to a central server.”

```mermaid
flowchart LR
  subgraph today [Today]
    Dashboard[WP_CareHub_Dashboard]
    SH[Simple History]
    WF[Wordfence wfblockediplog]
    Dashboard --> SH
    Dashboard --> WF
  end

  subgraph target [Target]
    API[WP_CareHub_API REST]
    Central[Central reporter]
    Central -->|GET + API key| API
    API --> Dashboard
  end
```

## Endpoint

`GET /wp-json/wp-carehub/v1/report`

| Query | Values | Default | Meaning |
|-------|--------|---------|---------|
| `period` | `current`, `last`, `days` | `current` | Window to count |

Invalid `period` → `400` with a short error message.

Register the arg with REST `enum` validation so WordPress rejects unknown values before the callback.

### Example response

```json
{
  "site": {
    "name": "Example Site",
    "url": "https://example.com"
  },
  "period": "current",
  "generated_at": "2026-09-16T17:24:00+01:00",
  "range": {
    "start": "2026-09-01 00:00:00",
    "end": "2026-09-16 17:24:00",
    "label": "September 2026"
  },
  "counts": {
    "plugin_updates": 3,
    "core_updates": 0,
    "theme_updates": 1,
    "updates_total": 4,
    "admin_notes": 2,
    "backups": 1,
    "firewall_blocks": 150
  },
  "sources": {
    "simple_history": true,
    "wordfence": true
  }
}
```

- `updates_total` = plugin + core + theme counts.
- `backups` = count of Simple History `%backup%` rows (same source as the dashboard backup list).
- `firewall_blocks` = `SUM(blockCount)` for the period, not unique IPs.
- Missing Simple History / Wordfence tables → zeros for those counts and `sources.*` = `false`. Backups and updates/notes all depend on Simple History.
- `generated_at` is ISO 8601 in site timezone so a central collector can stamp when the pull happened.
- Calendar bounds use **site timezone** (`wp_timezone()`), matching the monthly email.
- `range.label`: `F Y` for `current`/`last`; `Last 30 days` for `days`.

## Auth

Pull-style reporting: the caller is not a logged-in admin.

1. On activation (and on first register if missing), store a 32-char key in option `wp_carehub_api_key`.
2. Optional override: constant `WP_CAREHUB_API_KEY` in wp-config (wins when defined and non-empty).
3. Accept the key as `X-WP-CareHub-Key` header **or** `Authorization: Bearer {key}`.
4. Compare with `hash_equals()` (constant-time). Empty stored key never matches.
5. Also allow `current_user_can( 'manage_options' )` so a logged-in admin can hit the URL in a browser for a smoke test.

No query-string `?key=` (avoids access-log leakage). Unauthenticated / wrong key → same `401` (do not distinguish missing vs invalid).

Show the endpoint URL and current key in a small **Reporting API** box on the existing CareHub dashboard (copyable `<code>`, no new settings page — that is a separate pending plan).

## Data / date-range changes

Add one helper on `WP_CareHub_Dashboard`:

`get_period_range( $period )` → `array( 'start' => ..., 'end' => ... )` (MySQL datetimes in site timezone)

| `$period` | Range |
|-----------|--------|
| `current` | First day of this month 00:00:00 → now |
| `last` or `month` | First day of last month 00:00:00 → last day of last month 23:59:59 |
| `days` | Now minus 30 days 00:00:00 → now |

`month` remains an alias of `last` so existing dashboard/email callers (`get_* ( 'month' )`) keep working.

Wire **all** Simple History getters through this helper: plugin, core, theme, admin notes, **backups**. Dashboard tabs stay on `month` / `days` only.

New method: `get_firewall_block_count( $period )`

- If `wfblockediplog` is missing → `0`.
- Else `SUM(blockCount)` where `unixday` is in the period (`unixday` = UTC day index, `floor( unix_timestamp / 86400 )`).
- Document the 30-day Wordfence retention: `last` (and even late-month `current`) may be incomplete. `days` is the window Wordfence actually keeps.

API counts reuse the existing getters (`count()` on the arrays) plus the new firewall sum. No list payloads.

## Recommended fixes (in scope)

These are small, on the same files, and needed for the API to be trustworthy:

1. **One date helper** — stop per-method `date()` / `gmdate()` / `current_time()` splits so dashboard, email, and API agree on the same window.
2. **Inclusive last-month end** — use last day `23:59:59`, not `<= first of this month 00:00:00`, so a midnight-on-the-1st event is not counted in the wrong month.
3. **Table-exists guards** — `get_theme_updates()` and `get_backups()` should return `array()` when Simple History is absent, matching plugin/core/notes.
4. **Cached availability checks** — private `simple_history_available()` / `wordfence_log_available()` so one report request does not run five `SHOW TABLES` queries.
5. **Constant-time API key compare** — `hash_equals()` as above.
6. **REST arg schema** — `period` enum on `register_rest_route` rather than ad-hoc string checks only.

Do **not** change dashboard tab labels, email cron, or the undated “top 5 IPs” firewall table on the dashboard (Wordfence’s own 30-day retention already bounds that UI).

## New files

### `includes/class-wp-carehub-api.php`

- Namespace-free class matching the rest of the plugin.
- `register()` → `rest_api_init`.
- `permission_callback` / `handle_report`.
- `get_api_key()` / `ensure_api_key()` (option + constant).

## Changes to existing files

### `wp-carehub.php`

- `require_once` the API class.

### `includes/class-wp-carehub.php`

- Instantiate/register API from `load_dependencies()` / `run()` or `define_admin_hooks()` (REST hook is fine here).
- Generate key in `activate()`.

### `includes/class-wp-carehub-dashboard.php`

- `get_period_range()`.
- Existing fetchers (including backups) use it; add Simple History guards on theme + backups.
- Availability helpers.
- `get_firewall_block_count()`.

### `templates/dashboard.php`

- Small Reporting API box (URL + key). Reuse existing padded/info classes; add CSS only if needed.

### `README.md`

- Document the URL, `period` values (`current` / `last` / `days`), header auth, constant override, backup count source, and Wordfence 30-day caveat.

### Tests

- `tests/WP_CareHub_API_Test.php`: 401 without key; 200 with header; `period=last` vs `current` vs `days` counts from seeded Simple History rows (updates, notes, **backups**); invalid period → 400; firewall table absent → `0` + `wordfence: false`.
- Extend dashboard tests so `get_period_range( 'current' )` and theme/backup empty-table behaviour do not regress.

## Out of scope

- Full activity lists (still counts only).
- Changing dashboard tabs / email cron / dashboard top-5 firewall table.
- Email settings page (still a separate pending plan).
- Pushing reports to a central server (this is pull-only).
- Rate limiting, IP allowlists.

## Verification checklist

- `curl` with `X-WP-CareHub-Key` and `period=current` returns JSON counts for this month, including `backups`.
- `period=last` matches dashboard “Last calendar month” update, note, and backup counts.
- `period=days` matches dashboard “Last 30 days” counts.
- No header / wrong key → 401.
- Logged-in admin in browser can open the REST URL and see JSON.
- Site without Simple History / Wordfence returns zeros and `sources.*` false (no SQL errors).
- Dashboard shows the key; wp-config constant overrides the option.
- Last-month window uses site timezone, not UTC, on a non-UTC site.

## Tasks

- [ ] Add `get_period_range()` (site timezone; inclusive last-month end) and route plugin/core/theme/notes/**backup** fetchers through it (`current` / `last` / `month` / `days`)
- [ ] Guard `get_theme_updates()` and `get_backups()` when Simple History is absent; cache table-exists checks
- [ ] Add `get_firewall_block_count( $period )` using Wordfence `unixday`
- [ ] Create `WP_CareHub_API` REST route (`period` enum including `days`), key storage, `hash_equals` permission callback
- [ ] Bootstrap/register the class; generate key on activation
- [ ] Show endpoint URL + key on the CareHub dashboard
- [ ] PHPUnit coverage for auth, all three periods, backup counts, and missing sources
- [ ] Document in `README.md`
