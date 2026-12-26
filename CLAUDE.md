# mosne-fse

The `wp-content` folder of mosne.it, organised like the mosne-ai scaffold (https://github.com/mosne/mosne-ai).

## Layout

- `themes/mosne-fse/`: the Mosne theme. It is being rebuilt on the scaffold's mosne-base. Read its `README.md` first.
- `plugins/mosne-works/`: the Works post type. Not in use yet: Works still comes from ACF. Read `docs/product/mosne-works.md` before activating it.
- `plugins/mosne-blocks/`: our reusable blocks. Read `docs/development/blocks.md` before adding a block, JavaScript or an npm package, in plugins or the theme.
- `docs/product/`, `docs/design/`, `docs/security/`: specifications. Read the relevant ones before building, and update them when a decision changes.
- `.claude/skills/`: WordPress skills. `.claude/skills/README.md` lists their sources.

## Choosing a skill

- Unsure what kind of task it is: `wordpress-router`.
- Patterns: `wp-patterns`. Images in patterns, templates or pages: `wp-media-images`.
- Blocks, block themes, Interactivity API, plugins, REST API: the matching `wp-*` skill.

## Rules

- Work is local only. Don't add an upload workflow, and never deploy to or change a live site, without explicit approval.
- Existing pages and works store the names of the ACF blocks (`acf/*`), the ACF fields (`color`, `link`, `images`), the `works` post type and the `work-category` taxonomy. Don't rename or remove one before its content is converted.
- There is one `node_modules`, at the root. Run npm only there. Plugins and themes with JavaScript are npm workspaces. Don't commit `node_modules/` or `build/`. The theme's `dist/` is committed for now: run `npm run build` before committing a change to its SCSS or JavaScript.
- `npm run pull-live` copies the live site into the local one and replaces the local database. Read `docs/development/pull-live.md`, and ask before running it. It must never write to the live server.
- Blocks must be accessible: follow the matching W3C ARIA pattern, and test with the keyboard and with reduced motion.
- Never commit credentials, database dumps or `uploads/`.
- Images come from the Media Library. In patterns and templates, leave image blocks empty.
- Sanitize input, escape output, and check nonces and capabilities on every action that changes data.
