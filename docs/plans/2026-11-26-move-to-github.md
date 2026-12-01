# Move plugin from Gitea to GitHub

**Status:** pending

Move the repo, releases and in-plugin updater from `gitea.com/byintention/wp-carehub` to a public `github.com/byintention/wp-carehub`. At the same time, fix the release and updater findings from the 2026-11-24 security scan.

## Decisions
- GitHub repo: `byintention/wp-carehub`, **public**, so client sites need no access tokens.
- Gitea: publish one bridge release so existing installs move to GitHub, then **archive** the repo (archived repos still serve the API, so late updaters still find the bridge).
- First GitHub release: **v0.4.0**.

## Rollout order

```mermaid
sequenceDiagram
    participant Dev
    participant GitHub
    participant Gitea
    participant OldSite as "Site on 0.3.7"
    participant NewSite as "Site on 0.4.0"
    Dev->>GitHub: Push main and tags, then tag v0.4.0
    GitHub->>GitHub: Actions builds clean zip asset
    Dev->>Gitea: Push v0.4.0 tag and create release manually
    OldSite->>Gitea: Polls releases/latest, installs v0.4.0 zipball
    NewSite->>GitHub: Polls releases/latest, installs release asset from then on
    Dev->>Gitea: Archive repo once sites have updated
```

## Steps

### 1. Create the GitHub repo (manual, by Nick)
- Create the empty public repo `byintention/wp-carehub` on GitHub.
- Locally: `git remote rename main gitea`, `git remote add origin git@github.com:byintention/wp-carehub.git`, `git push -u origin main --tags`.

### 2. Release workflow
- Add `.github/workflows/release.yml`, triggered on tags `v*`, with `permissions: contents: write`. It will:
  - Fail the build if the tag (minus `v`) doesn't match both the `Version:` header and `WP_CAREHUB_VERSION` in `wp-carehub.php`.
  - Build the zip with the same rsync excludes as today (plus `.github`), with a top-level `wp-carehub/` folder, named `wp-carehub.zip`.
  - Publish it with `softprops/action-gh-release@v2`.
- Delete `.gitea/`.

### 3. Updater in `wp-carehub.php`
- Header: add `Update URI: https://github.com/byintention/wp-carehub`, so WordPress core never asks WordPress.org about this slug. Update `Plugin URI` if it should point to GitHub.
- Rename the constants, functions and transient from `gitea` to `github`. The new transient name `wp_carehub_github_release` means the old Gitea cache isn't reused.
- API URL: `https://api.github.com/repos/byintention/wp-carehub/releases/latest`, with headers `Accept: application/vnd.github+json` and an explicit `User-Agent`. The unauthenticated limit of 60 requests an hour per IP is fine with the existing 12-hour cache and 30-minute failure backoff.
- Use the release **asset** `browser_download_url` for the asset named `wp-carehub.zip`, never `zipball_url`. Accept it only if it is `https://github.com/byintention/wp-carehub/releases/download/...`. No matching asset means no update.
- `wp_carehub_check_for_updates()`: always overwrite `$transient->response[ $plugin_slug ]` and `no_update` with our data, instead of returning early when they're already set.
- `wp_carehub_plugin_info()`: return `$res` (not `false`) for other actions and slugs. Change `download_link` to the GitHub releases page, and replace the stale hard-coded changelog with a link to the GitHub releases page.

### 4. Version and docs
- Bump to `0.4.0` in both the header and `WP_CAREHUB_VERSION`.
- Update the Gitea references in `.cursor/overview.md`, `.cursor/rules/050-tooling.mdc`, `README.md` and `docs/audits.md`. Add an audit entry for the updater hardening and the outstanding `zipball_url` issue being resolved.
- Add a changelog entry.

### 5. Bridge and archive (manual, by Nick)
1. Push tag `v0.4.0` to GitHub, then check that the Actions run attaches `wp-carehub.zip` and the version check passes.
2. Test on demosite2: temporarily set the installed version to 0.3.9 in a copy, or install 0.3.7, and confirm WordPress offers and installs 0.4.0 from GitHub.
3. Push the `v0.4.0` tag to the `gitea` remote and create a release for it in the Gitea web UI. 0.3.7 sites install Gitea's source archive one last time. That copy includes dev files, but WordPress replaces the whole folder on the next GitHub update.
4. Once client sites show 0.4.0, archive the Gitea repo. Don't delete it.

## Out of scope
- The other security scan items (AJAX context allowlist, the low-severity hardening).
- Switching to the WP 5.8+ `update_plugins_{hostname}` filter. The current transient filter is kept to limit risk.
