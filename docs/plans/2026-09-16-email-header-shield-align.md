# Right-align monthly summary email shield icon

**Status:** done  
**Date:** 2026-09-16

## Goal

Move the CareHub shield icon from the left of the monthly summary email title to the right side of the header.

## Changes

1. Restructure the email header in `includes/class-wp-carehub-email.php` as a two-column table (title and site/month on the left, shield on the right) for email-client compatibility.
2. Update header CSS so the icon is right-aligned instead of inline with the heading.
