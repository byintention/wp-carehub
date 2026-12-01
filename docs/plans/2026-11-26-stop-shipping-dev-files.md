# Stop shipping dev and test files

**Status:** done

Part of the 2026-11-24 security scan (finding: medium — dev/test files shipped to production).

## Problem
- `simple-test.php` loaded `wp-load.php` and was reachable without authentication on every install.
- The release zip included tests, bin scripts, docs, composer files, PHPUnit cache and testing guides.
- `.DS_Store`, `config.codekit3` and `.phpunit.cache/` were tracked in git despite being local artefacts.

## Steps
1. Delete `simple-test.php`; remove its references from `pre-commit-test.sh`, `TESTING.md`, `TESTING.html`.
2. Add rsync excludes in `.gitea/workflows/release.yml` for `vendor`, `tests`, `bin`, `docs`, `readme-assets`, `.phpunit.cache`, `.phpunit.result.cache`, `phpunit.xml.dist`, `composer.*`, `*.sh`, `TESTING.*`, `.cursorignore`.
3. Untrack `.DS_Store`, `assets/.DS_Store`, `config.codekit3`, `.phpunit.cache/` and add them to `.gitignore`.

## Known limitation
The in-plugin updater still installs Gitea's `zipball_url` source archive (all tracked files). Closed by [move-to-github](2026-11-26-move-to-github.md): sites move to the GitHub release asset. A self-hosted Gitea runner is not part of that fix.
