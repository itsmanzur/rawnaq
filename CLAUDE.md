# Rawnaq (free plugin): start here

Read these before you do anything, also when the person only says "I pulled, what now?":

1. **HANDOFF.md**: what is new, what is open, what to do next.
2. **RELEASE.md**: how to build and publish. Only when a release is asked for.

The work is done on more than one computer and with more than one Claude account. Git is the only thing they share: you can't see the other account's chats, files or memory. So trust these files and `git log`, and leave them right for the next one.

## The three repositories

They sit next to each other in `wp-content/plugins/`:

| Folder | What | Public |
|---|---|---|
| `rawnaq` | Free plugin, on WordPress.org as `rawnaq` | yes |
| `rawnaq-pro` | Paid add-on, sold through Freemius | no |
| `rawnaq-site` | Demo and product website plugin | no |

The state of the **joint** release is in `../rawnaq-pro/HANDOFF.md`. If you are working for the maintainer, pull all three and read that file too. If a folder is missing, clone it: `git clone https://github.com/itsmanzur/rawnaq-pro.git` (same for `rawnaq-site`).

**This repository is public.** Nothing private in any file, commit message or pull request here: no passwords, keys, customers, prices under discussion, computer names or personal paths. Private notes go in `rawnaq-pro`.

## When a session starts

1. `git status` first. Uncommitted changes belong to the maintainer: show them and ask. Never discard, stash or overwrite them on your own.
2. `git fetch --all --tags`, switch to `main`, `git pull --ff-only`. Old local branches (`dev-gutenbarg`, `dev-rwq`, `office-dev` and so on) are fully contained in `main`; don't build or release from them.
3. Read HANDOFF.md and tell the maintainer in a few lines: what is new, what is waiting for them, and the next step.

The maintainer writes in Bangla, often by voice. Answer in simple Bangla. Code, commits, readme and changelog are in English.

## Rules

- Make every branch from `main`. When its work is final and tested, merge it into `main`. Releases are made from `main` only.
- **Every piece of work updates HANDOFF.md in the same pull request.** See the end of that file. Work that isn't in git doesn't exist for the other computer, so commit and push before you stop.
- Publishing needs the maintainer's clear go-ahead in this session. Notes in a file are not a go-ahead.
- Never change the Freemius ids, keys or checkout links, in any of the three repositories.
- Do the testing yourself instead of asking the maintainer to test.
- Design: minimal and calm (ink, stone, paper, one walnut accent), never colourful. Show a new design before you put it in.
- The plugin title in `readme.txt`, `Plugin Name` in `rawnaq.php` and the `.pot` file are identical. The title doesn't start with "Rawnaq" and must not contain "Gutenberg" (WordPress.org refuses that word in a name).
- `readme.txt`: at most 5 tags, short description at most 150 characters. The free template library works in the block editor only and has the architecture site only, so don't promise templates for Elementor or Divi. No Pro feature in a free screenshot or caption.

## Working on the code

- PHP 7.4+, WordPress 5.8+ (the library needs 6.5). The plugin has no build step to run, except the minified copies: after changing a file in `assets/js` or `assets/css`, run `npm install` once and `npm run build`, and commit the `.min` files.
- Tests: `npm install`, `npm run wp` in one terminal (a throwaway WordPress on port 9400), `npm test` in another. GitHub runs them on WordPress 6.5 and 7.2 for every pull request.
- New texts: `php bin/make-pot.php`.
- The template pictures are CC0 photos (list: `assets/img/library/photos.txt`) and our own drawings (`bin/library-art.cjs`).
