# Skills

Claude Code loads every folder here that contains a `SKILL.md`.

| Skills | Source |
|---|---|
| `claude-to-wordpress` | Mockup-to-block-theme method, translated from French and condensed. Includes scripts, references and a starter theme. |
| `wp-media-images` | Written for this project. How images get from the Media Library into pages, with a script that moves theme images there. |
| The other 17 (`blueprint`, `wordpress-router`, `wp-*`) | Adapted from [WordPress/agent-skills](https://github.com/WordPress/agent-skills) at commit `e6d9f2b`, GPL-2.0-or-later. See `LICENSE-wordpress-agent-skills`. |

## Changes to the WordPress skills (2026-12-25)

- Every description is shorter, because Claude reads all of them in every session.
- Script paths start with `.claude/skills/`, so they work from the repository root.
- `wordpress-router` no longer points to skills that don't exist, and knows about `claude-to-wordpress`, `wp-patterns` and `wp-env`.
- `blueprint` keeps its step and bundle details in `references/`.
- `wp-ability-development` is condensed.
- `wp-plugin-directory-guidelines`, `wp-abilities-audit` and `wpds` are left out on purpose.
- `wp-patterns` asks for empty image blocks instead of theme files.
- `wp-abilities-verify` no longer validates audit documents, which came from `wp-abilities-audit`.

When updating from upstream, reapply these changes.
