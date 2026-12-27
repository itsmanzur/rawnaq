# Releasing the free plugin

Order for a joint release: **free plugin, then Rawnaq Pro, then the demo site.** Editing Pro 1.2.0 blocks needs the free 1.10.0, so the free one must be live first.

A WordPress.org release can't be taken back and a version number can't be used twice. Start only after the maintainer's clear go-ahead, and stop if a check below fails.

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

## 4. Tag and GitHub release

```bash
git tag v1.10.0 && git push origin v1.10.0
```

Create a GitHub release from the tag with the changelog entry as text and the zip attached (`gh release create v1.10.0 dist/rawnaq-1.10.0.zip`, or on the website).

## 5. WordPress.org (SVN)

This needs the maintainer's WordPress.org SVN sign-in. It stays on their computer: never ask for the password in chat, and never put it in a file or a command. Look for a saved sign-in or an existing SVN folder first. With TortoiseSVN only, prepare the folder and let the maintainer press Commit.

```bash
svn checkout --depth immediates https://plugins.svn.wordpress.org/rawnaq svn-rawnaq   # outside this repository
cd svn-rawnaq
svn update --set-depth infinity trunk assets
svn update --set-depth immediates tags        # tags/1.10.0 must not exist yet
```

1. Make `trunk/` the exact contents of the `rawnaq` folder in the checked zip. Windows: `robocopy UNPACKED\rawnaq trunk /MIR /XD .svn`. Elsewhere: `rsync -rc --delete --exclude=.svn UNPACKED/rawnaq/ trunk/`.
2. Make `assets/` the pictures of `assets-wp-org/banners`, `icons` and `screenshots`, all directly in `assets/`, without subfolders. Not `generator`. Delete live pictures that we no longer have: the new screenshots are JPG, and an old PNG with the same number must go. The banner and icon are GIFs: delete `icon.svg` and every `banner-*.png` and `icon-*.png` from `assets/`, or WordPress.org shows the old still ones.
3. `svn status`: `svn add --force trunk assets` for new files, `svn rm` for the ones marked `!`.
4. `svn cp trunk tags/1.10.0`
5. Read `svn status` once more, then `svn commit -m "Release 1.10.0"`.

## 6. After the upload

- If WordPress.org sends a confirmation email for the release, the maintainer must click it.
- WordPress.org holds a new version for some hours while it scans it. Until the plugin page shows the new version, say "uploaded, waiting", not "live".
- When it is live: check title, banner, icon and screenshots on the page, and update a test site from the dashboard.
- Then release Pro: `../rawnaq-pro/RELEASE.md`.
- Update HANDOFF.md, commit and push.

Something wrong in a published version: fix it and release a higher number. Never change a published tag.
