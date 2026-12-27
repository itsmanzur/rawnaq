# Handoff: where the free plugin stands

Last updated: 2026-12-27. If `git log` shows newer work than this, trust git and correct this file.

## Right now

**Version 1.10.0 is live on WordPress.org since 2026-12-27** (tag `v1.10.0`, commit ad2f8f9). The download was compared with our package: identical. The page shows the new title, the GIF banner and icon, and the 26 screenshots. Before it, sites had 1.8.0, so they get the changes of 1.9.0 and 1.10.0 together.

## Next steps, in order

1. **Rawnaq Pro, then the demo site.** Nothing is left to publish for the free plugin.
2. **For the next release:** RELEASE.md. The two repository secrets are set and the upload by GitHub works: dry run first, then the tag. A cloud session may not be allowed to push the tag; push it from a computer then.

## What is new since the version people have (1.10.0)

Nothing yet.

Decisions that still count:

- The banner and icon in `assets-wp-org/` are GIFs only, on purpose: WordPress.org prefers svg, then png, then jpg, then gif, so a still picture next to them would hide the animation. How to change them: `assets-wp-org/generator/render.cjs`.
- After a design change, run the GitHub workflow "screenshots" on a branch: it takes the 26 screenshots again and commits them there. Look at all 26 before you merge.
- The maintainer wants no SVN program on the computers (2026-12-27). GitHub uploads a release when its tag is pushed.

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
