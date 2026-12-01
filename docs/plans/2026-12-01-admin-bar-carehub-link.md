# Link the admin-bar CareHub item to the dashboard

**Status:** done  
**Date:** 2026-12-01

## Goal

The top admin-bar CareHub item uses `href="#"`, so it does not open a page. Point it at the main CareHub dashboard and release that as 0.4.1.

## Changes

1. In `WP_CareHub::admin_bar_item()`, set the parent item `href` to `admin_url( 'admin.php?page=wp-carehub' )`. Leave the child quick actions on `#`; their click handlers already call `preventDefault()`.
2. Update the parent tooltip from “CareHub quick actions” to “Open the CareHub dashboard”.
3. Bump `Version:` and `WP_CAREHUB_VERSION` in `wp-carehub.php` from `0.4.0` to `0.4.1`.
4. Prepend a changelog line in `docs/changelog.md` and add a `0.4.1` section to `README.md`. Update the version named in `docs/overview.md`.
