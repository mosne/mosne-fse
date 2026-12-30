# mosne-fse

The `wp-content` folder of [mosne.it](https://mosne.it), organised like the [mosne-ai](https://github.com/mosne/mosne-ai) scaffold.

| Path | Purpose |
|---|---|
| `CLAUDE.md` | Instructions Claude Code reads in every session |
| `.claude/skills/` | WordPress development skills ([list and sources](.claude/skills/README.md)) |
| `docs/` | [Specifications and guides](docs/README.md) |
| `themes/mosne-fse/` | The Mosne theme ([guide](themes/mosne-fse/README.md)) |
| `plugins/mosne-works/` | Works, a post type for portfolio projects. Not in use yet ([specification](docs/product/mosne-works.md)) |
| `plugins/mosne-blocks/` | Reusable blocks, starting with an accessible slider ([guide](docs/development/blocks.md)) |
| `package.json`, `webpack.config.js`, `bin/` | Shared tools that compile the JavaScript and blocks |

## Use it

1. Use this folder as the `wp-content` of a WordPress 7.2 install, or later.
2. With Node.js 24.15 or later, run `npm install` and `npm run build` in this folder.
3. Install Advanced Custom Fields Pro, then activate the Mosne FSE theme.

To work with the real content, [copy the live site](docs/development/pull-live.md) into the local one.

Nothing in this repository uploads to a server. To change mosne.it, follow [Publish on the live site](docs/development/publishing.md).
