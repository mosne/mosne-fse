# mosne-fse

The `wp-content` folder of mosne.it, organised like the mosne-ai scaffold (https://github.com/mosne/mosne-ai).

## Layout

- `themes/mosne-fse/`: the Mosne theme. It is being rebuilt on the scaffold's mosne-base. Read its `README.md` first.
- `plugins/mosne-works/`: the Works post type. Not in use yet: Works still comes from ACF. Read `docs/product/mosne-works.md` before activating it.
- `plugins/mosne-blocks/`: our reusable blocks. Read `docs/development/blocks.md` before adding a block, JavaScript or an npm package, in plugins or the theme.
- `docs/development/hosting.md`: the cache, the DNS and the host's limits. Read it before changing a cache setting or measuring the site's speed.
- `docs/product/`, `docs/design/`, `docs/security/`: specifications. Read the relevant ones before building, and update them when a decision changes.
- `.claude/skills/`: WordPress skills. `.claude/skills/README.md` lists their sources.

## Choosing a skill

- Unsure what kind of task it is: `wordpress-router`.
- Patterns: `wp-patterns`. Images in patterns, templates or pages: `wp-media-images`.
- Blocks, block themes, Interactivity API, plugins, REST API: the matching `wp-*` skill.

## Rules

- The site is live on mosne.it since 2026-12-29. Work on the local site first and let Paolo check it there. Every change on live needs Paolo's own yes for that change. Read `docs/development/publishing.md` first. Don't add an upload workflow without explicit approval.
- `npm run publish-theme` uploads the theme's changed files to live, and `npm run publish-content` the pages, posts, works and synced patterns you name. Run the one you need with `-- --check` first, show Paolo what will change, and publish only after Paolo's yes for it.
- Merging into `main` publishes nothing. After a change on live, bring `main` in line with a pull request, and update the matching document in `docs/` in the same pull request.
- Templates and template parts saved in the Site Editor win over the theme's files. Check for a saved copy before changing one.
- Existing pages and works store the names of the ACF blocks (`acf/*`), the ACF fields (`color`, `link`, `images`), the `works` post type and the `work-category` taxonomy. Don't rename or remove one before its content is converted.
- There is one `node_modules`, at the root. Run npm only there. Plugins and themes with JavaScript are npm workspaces. Don't commit `node_modules/` or `build/`. The theme's `dist/` is committed for now: run `npm run build` before committing a change to its SCSS or JavaScript.
- `npm run pull-live` copies the live site into the local one and replaces the local database. Never run it while local changes are not on the live site yet. Read `docs/development/pull-live.md`, and ask before running it. It must never write to the live server.
- Blocks must be accessible: follow the matching W3C ARIA pattern, and test with the keyboard and with reduced motion.
- Never commit credentials, database dumps or `uploads/`.
- Images come from the Media Library. In patterns and templates, leave image blocks empty.
- Sanitize input, escape output, and check nonces and capabilities on every action that changes data.
