# Mosne FSE

WordPress **full site editing** theme for [mosne.it](https://mosne.it), built with `theme.json`, HTML templates/parts, PHP patterns, and ACF blocks.

WordPress.org-style metadata lives in [`readme.txt`](readme.txt). This file is for developers.

## Requirements

- WordPress 7.0+
- PHP 8.1+
- [Node.js LTS](https://nodejs.org/) and npm (to compile assets)
- [Advanced Custom Fields](https://www.advancedcustomfields.com/) (blocks are `acf/*`)

## Directory structure

```
mosne-fse/
├── src/                    # Theme asset sources
│   ├── index.js            # Imports global styles
│   ├── style.scss          # Global SCSS entry
│   ├── theme.js            # Global frontend JS: imports the custom cursor
│   └── cursor.js           # Custom cursor
├── dist/                   # Compiled, optimized assets (committed)
│   ├── style-index.css     # Global CSS (@wordpress/scripts naming)
│   ├── theme.js
│   └── blocks/<slug>/      # Per-block CSS / view JS
├── assets/
│   ├── scss/               # Shared SCSS partials (variables, mixins, core blocks)
│   └── fonts/              # Theme fonts referenced from theme.json
├── blocks/                 # ACF blocks (one folder per block)
│   └── <slug>/
│       ├── block.json      # Metadata + file: asset paths
│       ├── *.php           # ACF render template
│       ├── index.js        # Imports block style.scss for the build
│       ├── style.scss      # Block styles
│       └── view.js         # Frontend JS (when needed)
├── templates/              # FSE templates
├── parts/                  # Template parts
├── patterns/               # Block patterns
├── inc/                    # PHP includes (enqueue, block registration, helpers)
├── theme.json              # Global settings & styles
├── functions.php
├── package.json
└── webpack.config.js       # Extends @wordpress/scripts → output to dist/
```

## Compile assets

Run npm from the root of the repository, two folders up. Add `-w themes/mosne-fse` to run a command for this theme only.

Install dependencies once:

```bash
npm install
```

Development (watch + rebuild on change):

```bash
npm start
```

Production build (minify / optimize into `dist/`):

```bash
npm run build
```

Other scripts:

| Command | Purpose |
|---------|---------|
| `npm run lint:js -w themes/mosne-fse` | ESLint via `@wordpress/scripts` |
| `npm run lint:css -w themes/mosne-fse` | Stylelint via `@wordpress/scripts` |

After changing SCSS or JS, run `npm run build` (or keep `npm start` running) before reviewing the site. Publish the theme with `dist/` included so production does not need Node: see [Publish on the live site](../../docs/development/publishing.md).

### CSS output names

`@wordpress/scripts` names extracted CSS as `{stylesheet}-{entry}.css`. This theme uses `index` entries that import `style.scss`, so compiled files are `style-index.css` (same convention as `create-block`).

## How assets are loaded

### Theme (global)

[`inc/assets.php`](inc/assets.php) enqueues:

- `dist/style-index.css`
- `dist/theme.js`, as a script module (dependencies/version from `dist/theme.asset.php`)

Editor styles use the same CSS via `add_editor_style( 'dist/style-index.css' )`.

There is **no jQuery** dependency. Interactive blocks use the WordPress Interactivity API.

### Structured data

[`inc/schema.php`](inc/schema.php) tells search engines what each work is and who Mosne is. It completes Yoast SEO's data. See [docs/product/seo.md](../../docs/product/seo.md).

### Search bar

A search button stays at the bottom right of the screen and opens into a field, as in the Ipsum theme. At the end of the page it rests on the footer.

- Content: `patterns/hidden-search-bar.php`, through the `search-bar` template part. It uses the core Search block and its own JavaScript.
- Place: [`inc/search-bar.php`](inc/search-bar.php) adds it after the footer of every template with block hooks, including templates saved in the Site Editor. There you can move or remove it.
- Look: `assets/scss/blocks/_search-bar.scss`.
- Results: [`inc/search.php`](inc/search.php) adds the categories of the works to the WordPress search, which only looks at titles and texts.

WordPress caches the list of patterns until the theme's version changes. After adding a pattern, raise the version in `style.css`.

### Category pages

- **Blog:** `templates/archive.html` lists the posts like the Blog page, with the same card. Tags, authors and dates use it too.
- **Works:** `templates/taxonomy.html` shows the works as circles.
- **Description:** both show the category's Description field under the title, English on the left and French on the right from 782px. Look: `assets/scss/blocks/_term-description.scss`. How to write the texts: [docs/product/seo.md](../../docs/product/seo.md#in-the-content).

### Call to action

[`inc/call-to-action.php`](inc/call-to-action.php) hides a section when its only button opens the current page, such as "Tell us about your project" on the contact page. A section with several buttons always stays: on a team member's page, the team list also links to that same page.

### Cookie banner

The banner comes from the Complianz plugin. `assets/scss/blocks/_cookie-banner.scss` makes it slide in with `transform`, because the plugin's own movement counts as a layout shift and lowers the speed score. It doesn't slide with reduced motion.

### Gallery buttons

From 992px, the previous and next buttons of `acf/custom-gallery` sit outside the images when there is room, and over them when there isn't, so the page never scrolls sideways.

### Custom cursor

The same as in mosne-base, in the [mosne-ai scaffold](https://github.com/mosne/mosne-ai/blob/main/docs/design/mosne-base.md#custom-cursor): a dot trails the mouse, grows over links and buttons, and inverts the colors under it. The normal cursor stays visible. It doesn't load for touch, reduced motion or forced colors.

- Movement: `src/cursor.js`, with [OneLoop.js](https://oneloopjs.com/). Size and growth: `assets/scss/blocks/_cursor.scss`.
- To remove it: its line in `src/theme.js`, those two files, the line in `src/style.scss`, and `npm uninstall oneloop.js -w themes/mosne-fse`.

### Blocks

[`inc/register-blocks.php`](inc/register-blocks.php) only discovers folders under `blocks/` and calls `register_block_type()`. Styles and scripts are **not** registered in PHP.

Each [`block.json`](blocks/selected-works/block.json) declares assets with WordPress `file:` paths, for example:

```json
{
  "style": "file:../../dist/blocks/selected-works/style-index.css",
  "viewScriptModule": "file:../../dist/blocks/selected-works/view.js"
}
```

- `style` — editor + frontend CSS  
- `viewScriptModule` — frontend-only JS on the Interactivity API (loaded when the block is present)

ACF render templates (`acf.renderTemplate`) stay next to `block.json` and are unchanged.

## Adding a new ACF block

1. Create `blocks/my-block/` with `block.json`, render PHP, `style.scss`, and `index.js` (`import './style.scss';`).
2. Add `view.js` only if the block needs frontend JS.
3. Point `style` / `viewScriptModule` (Interactivity API) in `block.json` at the matching files under `dist/blocks/my-block/`.
4. Add webpack entries in [`webpack.config.js`](webpack.config.js).
5. Run `npm run build`.

Registration is automatic via the `blocks/*` glob—no PHP asset handles required.

## License

GPL-2.0-or-later. See [`readme.txt`](readme.txt) and [`CREDITS.md`](CREDITS.md).
