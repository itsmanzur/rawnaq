# Handoff: where the free plugin stands

Last updated: 2026-12-27. If `git log` shows newer work than this, trust git and correct this file.

## Right now

**Version 1.10.0 is ready in `main` but not published.** WordPress.org had 1.8.0 on 2026-12-27, so sites get the changes of 1.9.0 and 1.10.0 together. There is no git tag for 1.8.0 or 1.9.0.

It is released together with Rawnaq Pro and the demo site, free plugin first.

## Next steps, in order

1. **New screenshots: waiting for the maintainer's yes.** 26 pictures and four small bug fixes are in [pull request 9](https://github.com/itsmanzur/rawnaq/pull/9). Show them, and merge it after a yes. Its picture 25 still shows the old green dashboard: after both are in `main`, run the GitHub workflow "screenshots" again. Check whether it is already merged: `git branch -r --merged origin/main` lists `claude/project-thread-yynlw0`.
2. **New animated banner and icon: waiting for the maintainer's yes.** All new pictures are stored in the branch [`rawnaq-assets`](https://github.com/itsmanzur/rawnaq/tree/rawnaq-assets/rawnaq-assets), which is never merged into `main`. Get them without leaving `main`: `git fetch origin rawnaq-assets`, then `git restore --source=origin/rawnaq-assets --worktree rawnaq-assets`. After a yes, on a new branch from `main`:
   - copy the two banner GIFs to `assets-wp-org/banners/` and the two icon GIFs to `assets-wp-org/icons/`, without the `-still.png` files,
   - delete every PNG and SVG in those two folders. WordPress.org prefers svg, then png, then jpg, then gif, so an old still picture would hide the animation,
   - copy `rawnaq-assets/source/` over `assets-wp-org/generator/`, then delete the `rawnaq-assets/` folder before you commit,
   - the old icon is also in `rawnaq-site/assets/rawnaq-icon-256.png`.

   After a no, leave the present ones; the release doesn't depend on them.
3. **Release**, when the maintainer says so: RELEASE.md.

## What is new since the version people have (1.8.0)

The full list is in the changelog of `readme.txt`. In short:

- Template library in the block editor: 16 sections, 7 pages and a full architecture website, added with one click.
- All blocks are edited directly on the canvas.
- Before/After Slider (the 12th free module) and a page for every project.
- The "Quiet" look. New installs start with it; existing sites keep their look.
- Cloudflare Turnstile for Smart Form; dynamic tags and global colours in Elementor.
- The plugin's dashboard has the minimal look (ink, stone, paper, walnut) instead of green, also in dark mode and on phones.
- New search-friendly title and rewritten readme.

## Tested, and not tested

- Tested: all blocks on WordPress 6.5 and 7.2; every widget on a real Elementor page; the library home pages in Astra, GeneratePress, Kadence and Twenty Twenty-One.
- **Not tested:** real Divi (paid), real Turnstile keys, changing settings by hand in Elementor, updating a site from 1.8.0 to 1.10.0 with saved settings, WordPress.org's Plugin Check on the final zip. Do the last two before the release.

## Known, left as it is

- "Sticky" in Scroll Progress + TOC doesn't stick. Changing it could affect live sites.
- The Divi modules are Divi 4 style and run in compatibility mode in Divi 5.

## Ideas for after the release (not decided)

The library in Elementor; native Divi 5 modules.

---

## Keeping this file useful

Every pull request that changes something a person would notice also updates this file:

- **Right now** and **Next steps**: true at the moment the pull request is merged. Remove what is done.
- **What is new**: one line per change, written for someone who wasn't there.
- Decisions of the maintainer, with the date, if a later session would otherwise ask again.
- What was not tested.

After a release, empty "What is new", write the released version and date under "Right now", and start again. Keep the file under two pages; history is in git.
