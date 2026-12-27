# Releasing the free plugin

Order for a joint release: **free plugin, then Rawnaq Pro, then the demo site.** Editing Pro 1.2.0 blocks needs the free 1.10.0, so the free one must be live first.

A WordPress.org release can't be taken back and a version number can't be used twice. How far the current release is, stands in HANDOFF.md under "Next steps". Start only after the maintainer's clear go-ahead, and stop if a check below fails.

## 1. Prepare

```bash
git switch main && git pull --ff-only && git fetch --tags
git status --short        # must print nothing
node bin/release-check.mjs .
```

The version stands in four places and must be the same: `Version:` and the version constant in `rawnaq.php`, `Stable tag` and the top changelog entry in `readme.txt`. Compare with the version live on https://wordpress.org/plugins/rawnaq/; ours must be higher.

HANDOFF.md must have no open step that belongs in this release. GitHub's tests must have passed on the last merged pull request.

## 2. Build the zip

Same commands on every computer. They need only git (on Windows: Git Bash, or PowerShell with `mkdir dist`):

```bash
mkdir -p dist
git -c core.autocrlf=false archive --format=zip --prefix=rawnaq/ -o dist/rawnaq-1.10.0.zip HEAD
```

It packs the committed files only. `.gitattributes` says what stays out (this file, tests, docs, `assets-wp-org`). `dist/` is not in git.

## 3. Check the zip

- Unpack it and run `node bin/release-check.mjs PATH/rawnaq --built`: 0 failed.
- Install it on a local WordPress with `WP_DEBUG` on. Activate, open the Rawnaq menu, open a page with a Rawnaq block: no errors.
- Update path: install the live version from WordPress.org, save some settings and a page, then upload the new zip over it. Settings and page must survive.
- Run the [Plugin Check](https://wordpress.org/plugins/plugin-check/) plugin on it. Errors block the release.

If anything changes after this, commit it, build again and check again.

## 4. Publish: push the tag

GitHub uploads to WordPress.org (`.github/workflows/wporg-deploy.yml`), so no computer needs an SVN program. It uses two repository secrets that only the maintainer can add, under Settings, Secrets and variables, Actions: `SVN_USERNAME` and `SVN_PASSWORD` (the SVN password from the WordPress.org profile, Account & Security). Never ask for them in chat, and never put them in a file or a command.

**First a dry run.** It does everything except the upload:

```bash
git push --force origin main:wporg-dry-run
```

Open the run under Actions, "Deploy to WordPress.org", and read the file list at the end of the upload step. Added and deleted files must match the release. In `assets/` the folder `blueprints` (the live preview) must stay. Pictures that are not in `assets-wp-org/` are deleted there; that is intended.

**Then publish.** Pushing the tag can't be taken back:

```bash
git tag v1.10.0 && git push origin v1.10.0
```

The run stops by itself if the tag and the version differ, if the commit is not in `main`, or if a check of the package fails. It puts the new version in `trunk` and `tags/`, replaces the pictures, and makes the GitHub release with the changelog and the zip. If it failed before the upload, fix the cause and use "Re-run jobs"; "already published" in its log means that nothing was uploaded.

The banner and icon are GIFs only, on purpose. A PNG, JPG or SVG next to them would hide the animation.

## 5. After the upload

- If WordPress.org sends a confirmation email for the release, the maintainer must click it.
- WordPress.org holds a new version for some hours while it scans it. Until the plugin page shows the new version, say "uploaded, waiting", not "live".
- When it is live: check title, banner, icon and screenshots on the page, and update a test site from the dashboard.
- Then release Pro: `../rawnaq-pro/RELEASE.md`.
- Update HANDOFF.md, commit and push.

Something wrong in a published version: fix it and release a higher number. Never change a published tag.
