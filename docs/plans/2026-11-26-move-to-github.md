# Move plugin from Gitea to GitHub

**Status:** pending

Move the repo, releases and in-plugin updater from `gitea.com/byintention/wp-carehub` to a public `github.com/byintention/wp-carehub`. At the same time, fix the release and updater findings from the 2026-11-24 security scan.

## Progress

- 2026-12-01: Steps 2–4 are in 0.4.0. Origin is `git@github-intention:byintention/wp-carehub.git` (`~/.ssh/id_intention`, the hello@byintention.co key). The [v0.4.0 Actions run](https://github.com/byintention/wp-carehub/actions/runs/46718359922) attached `wp-carehub.zip`. That zip has one empty nested `wp-carehub/` directory; the workflow on `main` builds outside the checkout so the next tag does not. `main` and tag `v0.4.0` are on Gitea over SSH as `byintention`. Remaining: create the Gitea release in the web UI (the tag alone is not a release), then archive Gitea once sites have updated.

## Decisions
- GitHub repo: `byintention/wp-carehub`, **public**, so client sites need no access tokens.
- Gitea: publish one bridge release so existing installs move to GitHub, then **archive** the repo (archived repos still serve the API, so late updaters still find the bridge).
- First GitHub release: **v0.4.0**.

## Decision (2026-12-01)

A self-hosted `gitea-runner` on Ubuntu 24 is rejected. gitea.com has no hosted runners on the free plan (Gitea staff, November 2025), so tag workflows are cancelled and `.gitea/workflows/release.yml` never attaches `wp-carehub-vX.Y.Z.zip`. A runner would leave installs on the full archive anyway: `wp-carehub.php` stores `zipball_url` and offers that as `package`. The cleaned zip is never downloaded.

This move is how that stops. GitHub-hosted Actions build `wp-carehub.zip`. The updater uses that asset's `browser_download_url` and refuses `zipball_url`.

Two defects in the Gitea workflow are left as they are and disappear when `.gitea/` is deleted in step 2: `runs-on: ubuntu` does not match a runner's default `ubuntu-latest` label, and the default job image has no `rsync` or `zip`.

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
- The current remote is named `main` and points at `https://gitea.com/byintention/wp-carehub.git`. Locally: `git remote rename main gitea`, `git remote add origin git@github.com:byintention/wp-carehub.git`, `git push -u origin main --tags`.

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
3. Push the `v0.4.0` tag to the `gitea` remote and create a release for it in the Gitea web UI. Sites on 0.3.7 only understand Gitea `zipball_url`, so they install that source archive, dev files included. The archive contains the GitHub updater.
   - The first cleaned package is the next GitHub release after 0.4.0. Installing the GitHub `wp-carehub.zip` by hand skips the dirty archive.
   - WordPress replaces the plugin directory on a successful update, which removes dev files already on disk.
4. Once client sites show 0.4.0, archive the Gitea repo. Don't delete it.

## Out of scope
- The other security scan items (AJAX context allowlist, the low-severity hardening).
- Switching to the WP 5.8+ `update_plugins_{hostname}` filter. The current transient filter is kept to limit risk.
- A self-hosted Gitea runner, and fixes to `.gitea/workflows/release.yml`. That directory is deleted in step 2.
