# JavaScript and blocks

Each of our plugins and themes with JavaScript is an [npm workspace](https://docs.npmjs.com/cli/using-npm/workspaces): it lists its own packages in its own `package.json`, and they are all installed in the one `node_modules` at the root of the repository, which is also `wp-content`.

## Set up

You need Node.js 24.15 or later. With nvm, `nvm install` reads the version from `.nvmrc`. Then, in the root folder:

```
npm install
npm run build
```

`build/` folders are not in Git. After switching branches or pulling, run both again, or the local site shows missing or old blocks.

## Commands

Run them all from the root folder.

| Command | What it does |
| --- | --- |
| `npm start` | Compiles every workspace, then again at each change. Stop it with Ctrl+C |
| `npm run build` | Compiles everything once, for production |
| `npm run new-block -- <name>` | Creates a block in Mosne Blocks |
| `npm run new-block -- <name> themes/<theme>` | Creates it in a theme, or in another plugin with `plugins/<plugin>` |
| `npm install <package> -w themes/<theme>` | Adds an npm package to a theme, or to a plugin with `-w plugins/<plugin>` |

`new-block` runs WordPress's create-block with its Interactivity API template. For a block without interaction, add `--template standard`. Other create-block options work too. If the plugin or theme isn't a workspace yet, `new-block` makes it one. To do it by hand, copy the `package.json` of `plugins/mosne-blocks` into it, add its path to `workspaces` in the root `package.json`, and run `npm install`.

Add `-w plugins/<plugin>` or `-w themes/<theme>` to `npm start` or `npm run build` to run it for that one only.

## Where a block goes

- **`plugins/mosne-blocks/`**: reusable blocks. They stay when the site changes theme.
- **A theme**: blocks that only make sense with that design. `mosne-fse` still keeps its older blocks in `blocks/`: see its [README](../../themes/mosne-fse/README.md).
- **Another plugin**: blocks that need that plugin's data. Copy the registration function from `mosne-blocks.php` into it.

WordPress only shows a plugin's blocks once the plugin is active on that site.

Each block is a folder in `src/`, compiled into `build/`. Its name starts with the plugin's or theme's folder, such as `mosne-blocks/slider`. Pages store that name, so don't change it once the block is used.

## The Mosne theme

`themes/mosne-fse/` still has its own `webpack.config.js` and compiles into `dist/`, which is in Git. That lasts until its blocks are rebuilt. The rest of this guide applies to it: run npm from the root folder.

Its JavaScript is moving to the Interactivity API, one block at a time. The look must not change.

| Block | State |
| --- | --- |
| `acf/custom-gallery`, the images of a work | Done. Store `mosne-fse/custom-gallery` |
| `acf/selected-works` | Still vanilla JavaScript |

A block that has moved declares `viewScriptModule` in its `block.json`, and its `view.js` goes in `modulesConfig` in the theme's `webpack.config.js`. WordPress only fills in the directives when the block's HTML is well formed: a stray closing tag leaves them all unprocessed.

## Rules

- List each workspace by its path in the root `package.json`, never as `plugins/*` or `themes/*`. A plugin or theme installed only on your site can have a `package.json` too, and npm would install its packages and run its build.
- Run npm only in the root folder, never inside a plugin or theme.
- When two workspaces use the same package, use the same version. With two versions, npm would put the second one in a `node_modules` inside a workspace.
- Tools go in the root `package.json`. A workspace lists only the packages that its own code imports.
- Don't give a workspace's `package.json` a name. npm uses the folder's, so a copied theme never clashes with the original.
- The build settings are WordPress's own. What we add is in `webpack.config.js`, at the root.
- Give each block its own Interactivity API store, named like the block. The template names the store after the plugin, which blocks would then share.
- Follow the matching [W3C ARIA pattern](https://www.w3.org/WAI/ARIA/apg/patterns/). Test with the keyboard, on a phone and with reduced motion.
- After changing what `save` outputs, add a deprecation, or existing pages show an invalid block.

## Slider

`mosne-blocks/slider` holds `mosne-blocks/slide` blocks, and each slide holds any blocks.

| Setting | Default |
| --- | --- |
| Slides side by side | 1, up to 4. From 600px of slider width it shows two at most, from 900px all of them, below that one |
| Show arrows, Show dots | On. They hide by themselves when every slide fits |
| Name for screen readers | Empty. With a name, the slider becomes a page landmark |

- **No library.** The slides scroll natively with CSS scroll snap, so swiping works without JavaScript. The Interactivity API runs the arrows and dots.
- **Accessibility:** it follows the W3C's [grouped carousel pattern](https://www.w3.org/WAI/ARIA/apg/patterns/carousel/). The arrow keys scroll the slides, focus on something in a hidden slide brings it into view, and arrows and dots announce the new slide.
- **No autoplay**, on purpose: moving content needs a pause control and distracts readers.
- Keep the arrows or the dots on: some people can't swipe.
- Colors follow the text color of the slider.
- **Tested** in Safari, Firefox and on mobile. Not yet tested with a screen reader.
