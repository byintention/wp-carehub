# Remove admin notes 10-item limit

**Status:** done  
**Date:** 2026-09-16

## Goal

Show all admin notes in the selected period on the CareHub dashboard and in the monthly email summary, instead of capping at 10.

## Changes

1. Remove `LIMIT 10` from `get_admin_notes()` in `includes/class-wp-carehub-dashboard.php`.
2. Keep the existing date-range filter (previous calendar month or last 30 days).
