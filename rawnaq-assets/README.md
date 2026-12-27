# Rawnaq pictures for WordPress.org

This branch only stores pictures. **Don't merge it into `main`** and don't release from it.

| Folder | What | Status on 2026-12-27 |
|---|---|---|
| `banner/` | Animated banner, 1544x500 and 772x250 (`.gif`), and a still of each | waiting for the maintainer's yes |
| `icon/` | Animated logo, 256x256 and 128x128 (`.gif`), and a still of each | waiting for the maintainer's yes |
| `screenshots/` | The 26 screenshots; `screenshots-all.jpg` shows them on one sheet | waiting for the maintainer's yes (pull request 9) |
| `source/` | Files the banner and icon are made from | |

On WordPress.org use the `.gif` files only. A still picture with the same name next to them would hide the animation. The `-still.png` files are for other places.

To get the files without leaving `main`:

    git fetch origin rawnaq-assets
    git restore --source=origin/rawnaq-assets --worktree rawnaq-assets

What to do with them after a yes is in HANDOFF.md on `main`. New pictures of this kind are added here too.
