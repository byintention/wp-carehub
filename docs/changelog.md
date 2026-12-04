2026-12-04
Pointed the BadgerBackup download links at github.com/byintention/badger-backup.

2026-12-01
Admin-bar CareHub item now opens the main dashboard. Version 0.4.1.

2026-12-01
Release workflow builds the zip outside the checkout so it does not nest an empty plugin directory.

2026-12-01
Version 0.4.0 installs the cleaned GitHub release zip. The full Gitea source archive is no longer offered.

2026-12-01
Recorded that the GitHub move is how releases stop shipping the full repository archive.

2026-12-01
Pointed the test runner at the Local site that contains the plugin and that site's MySQL socket.

2026-12-01
AJAX tests define DOING_AJAX so wp_send_json uses wp_die and the suite can finish.

2026-12-01
Dashboard tests create real Simple History tables so SHOW TABLES can see them.

2026-11-27
Escaped the Simple History install warning: URL via esc_url, link HTML via wp_kses, plus a translators comment.

2026-11-27
Guarded theme and backup queries when Simple History is missing, so the dashboard and monthly email render empty sections.

2026-11-27
README now lists BadgerBackup and notes the Backups panel includes any Simple History message containing "backup".

2026-11-27
Removed the BackupWordPress `.download-action` click logger. BadgerBackup records downloads in Simple History itself.

2026-11-27
Added docs/overview.md covering bootstrap, dashboard queries, admin-bar AJAX, monthly email, and the Gitea updater.

2026-11-26
Removed public simple-test.php, excluded dev/test files from release zip, and untracked .DS_Store, config.codekit3 and PHPUnit cache.

2026-09-16
Doubled the CareHub shield size in the monthly summary email header.

2026-09-16
Moved the CareHub shield to the right side of the monthly summary email header.

2026-09-16
Removed the 10-item cap so the dashboard and monthly email show all admin notes in the period.

2026-09-16
Gated admin-note popup, assets, and AJAX behind manage_options; removed nopriv log endpoint.

2026-09-16
Removed leftover changelog.mdc; 200-changelog.mdc is the single changelog rule.

2026-09-16
Moved Windsurf overview and project review into .cursor; skipped HTML/workspace duplicates; excluded .cursor from release zip.

2026-06-05
Updated 001-audits.mdc globs to plugin source paths instead of non-existent src/ folder.

2026-06-05
Updated 000-planning.mdc for docs/plans/ per-file workflow and planning.md index.

2026-06-05
Moved plans to docs/plans/YYYY-MM-DD-slug.md; planning.md is now an index of active and completed plans.

2026-06-04
Updated 050-tooling and 100-frontend-rules for WP CareHub plugin paths, CodeKit, PHPUnit, and admin UI conventions.

2026-06-04
Merged changelog.mdc into 200-changelog.mdc; single always-on rule for docs/changelog.md two-line entries.
