# Handoff: where the free plugin stands

Last updated: 2026-12-27. If `git log` shows newer work than this, trust git and correct this file.

## Right now

**Version 1.10.0 is ready in `main` but not published.** WordPress.org had 1.8.0 on 2026-12-27, so sites get the changes of 1.9.0 and 1.10.0 together. There is no git tag for 1.8.0 or 1.9.0.

It is released together with Rawnaq Pro and the demo site, free plugin first.

## Next steps, in order

1. **Release** as in RELEASE.md. The maintainer gave the go-ahead on 2026-12-27. It waits for the two repository secrets `SVN_USERNAME` and `SVN_PASSWORD`, which only the maintainer can add. Then the dry run, then the tag.

## What is new since the version people have (1.8.0)

The full list is in the changelog of `readme.txt`. In short:

- Template library in the block editor: 16 sections, 7 pages and a full architecture website, added with one click.
- All blocks are edited directly on the canvas.
- Before/After Slider (the 12th free module) and a page for every project.
- The "Quiet" look. New installs start with it; existing sites keep their look.
- Cloudflare Turnstile for Smart Form; dynamic tags and global colours in Elementor.
- The plugin's dashboard has the minimal look (ink, stone, paper, walnut) instead of green, also in dark mode and on phones.
- New search-friendly title and rewritten readme.
- 26 new WordPress.org screenshots with captions in place of the 10 old ones. After a design change, run the GitHub workflow "screenshots" on a branch: it takes them again and commits them there. Look at all 26 before you merge.
- New animated banner and icon in `assets-wp-org/`, approved by the maintainer on 2026-12-27. They are GIFs only, on purpose: WordPress.org prefers svg, then png, then jpg, then gif, so a still picture next to them would hide the animation. That WordPress.org plays an animated banner is read from its import code; check it on the live page after the release. How to change them: `assets-wp-org/generator/render.cjs`.
- GitHub uploads a release to WordPress.org when its tag is pushed. The maintainer wants no SVN program on the computers (2026-12-27).
- Clean-up for Plugin Check: notes for translators, WordPress's own function for deleting files, and a safer text for the project question in Smart Form.
- Four small fixes: the Smart Form estimate after a click on a priced choice, the accent colour in the project window, wrapped numbers in the Material Calculator, the missing author name on project pages.

## Tested, and not tested

- Tested on 2026-12-27 with the release zip on WordPress 7.2: the update from 1.8.0 to 1.10.0 (settings and a page with all old blocks survive), all tests, PHP 7.4 syntax, and WordPress.org's Plugin Check (five of its speed checks could not run on the test site). Its error about the support link to GitHub in the dashboard is a false alarm; 1.8.0 has the same one.
- Tested: all blocks on WordPress 6.5 and 7.2; every widget on a real Elementor page; the library home pages in Astra, GeneratePress, Kadence and Twenty Twenty-One.
- **Not tested:** real Divi (paid), real Turnstile keys, changing settings by hand in Elementor.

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
