# Converting HTML to native Gutenberg blocks

Goal: no `core/html` block remains, so everything can be edited visually.

## Two facts behind everything

1. Handwritten markup must match exactly what the block's `save()` would output. Otherwise the editor reports "unexpected or invalid content".
2. WordPress prints a block's CSS when it renders it, **after** `style.css`. At equal specificity the block wins, so overrides must be more specific, not just later.

## Principle

Put the mockup's classes on the block with `className`: `shot` on a `core/image` gives `figure.wp-block-image.shot`, and the mockup's selector still works. Use `"layout":{"type":"default"}` on every group. Flex and grid layouts add computed classes to the saved markup and cause invalid blocks, so leave them to the stylesheet.

| HTML | Block | Output |
|---|---|---|
| Container | `core/group` | `div.wp-block-group.my-class` |
| Heading | `core/heading` | `h2.wp-block-heading` |
| Text | `core/paragraph` | `p.my-class` |
| Image | `core/image` | `figure.wp-block-image` |
| Button | `core/buttons` + `core/button` | `a.wp-block-button__link` |
| List | `core/list` + `core/list-item` | `ul.wp-block-list` |
| Menu | `core/navigation` + `core/navigation-link` | `a.wp-block-navigation-item__content` |
| Quote | `core/quote` | `blockquote.wp-block-quote` |
| Form | `core/shortcode` | Contact Form 7 |

## Markup templates

### Group

```html
<!-- wp:group {"className":"my-class","layout":{"type":"default"}} -->
<div class="wp-block-group my-class"><!-- content --></div>
<!-- /wp:group -->
```

### Image

```html
<!-- wp:image {"id":14,"sizeSlug":"full","linkDestination":"none","className":"shot"} -->
<figure class="wp-block-image size-full shot"><img src="https://site/wp-content/uploads/photo.jpg" alt="Description" class="wp-image-14"/></figure>
<!-- /wp:image -->
```

- The custom class goes on the figure, so cropping rules target `.shot img`.
- Keep `img { height: auto }` in the theme, or the tag's `height` attribute beats the CSS `aspect-ratio`.

### Button

```html
<!-- wp:buttons {"className":"hero-buttons"} -->
<div class="wp-block-buttons hero-buttons"><!-- wp:button {"className":"btn-primary"} -->
<div class="wp-block-button btn-primary"><a class="wp-block-button__link wp-element-button" href="/contact/">Book a call</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->
```

The class lands on the wrapper, not the link. Style `.wp-block-button.btn-primary .wp-block-button__link` and neutralize the wrapper, or the pill and arrow appear twice:

```css
.wp-block-button.btn-primary { display: inline-block; background: none; border: 0; padding: 0; border-radius: 0; }
.wp-block-button.btn-primary::after { content: none; }
```

To hide a button on mobile, hide its `core/buttons` parent.

### Navigation

- Style `.site-menu .wp-block-navigation-item__content`; the active item has `.current-menu-item` on its `<li>`.
- The mobile panel (`"overlayMenu":"mobile"`) opens white on white unless overridden. This is the one justified `!important` in the front-end stylesheet:

```css
.wp-block-navigation.site-menu .wp-block-navigation__responsive-container.is-menu-open {
  background-color: var(--ink) !important; color: var(--white) !important;
}
```

- Test it logged out: host widgets in an admin session can cover it.

## Substitutions

**Inline SVG icons → CSS masks.** They hold nothing editable:

```css
.card::before {
  content: ''; display: block; width: 30px; height: 30px; background: var(--accent);
  -webkit-mask: center / contain no-repeat; mask: center / contain no-repeat;
}
.card-location::before {
  -webkit-mask-image: url("data:image/svg+xml,…"); mask-image: url("data:image/svg+xml,…");
}
```

A button arrow can stay a text pseudo-element: `content: "→"`.

**Decorative graphics and empty layers → CSS.** Draw bars, veils, glows and gradients with `::before` and `::after` on the parent. An empty group confuses the client, who deletes it.

**Tab buttons → paragraphs.** Use a `core/paragraph` with a class; the script adds `role`, `tabindex` and keyboard support.

**Typographic accents → bare `<em>`.** A class on inline elements inside headings or paragraphs invalidates the block. Use a plain `<em>` and style it by context: `.hero-title em { … }`.

## Contact Form 7

- Set textarea rows: `[textarea* message 40x6]`. The default is 10.
- Set fields to `display: block`, or the wrapper span adds 5 to 13 px each.
- Style `.wpcf7-not-valid-tip` and `.wpcf7-response-output`; hide `.wpcf7-spinner` if unwanted.

## Interactions without injected content

Every variant is in the page and the script toggles a class. Select by class, never by `id`.

```js
function wireTabs(triggerSelector, targets) {
  const items = [...document.querySelectorAll(triggerSelector)];
  items.forEach((el, i) => {
    el.setAttribute('role', 'button');
    el.setAttribute('tabindex', '0');
    const activate = () => {
      items.forEach(x => { x.classList.toggle('is-active', x === el); x.setAttribute('aria-pressed', String(x === el)); });
      Object.entries(targets).forEach(([sel, prefix]) =>
        document.querySelectorAll(sel).forEach(c => c.classList.toggle('is-active', c.classList.contains(prefix + (i + 1)))));
    };
    el.addEventListener('click', activate);
    el.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); activate(); } });
  });
}
wireTabs('.option', { '.caption': 'caption-' }); // .caption-1, .caption-2…
```

```css
.caption { display: none }
.caption.is-active { display: block }
```

Mark the first trigger and target `is-active` in the page content. In `editor.css`, show every variant so the client can edit the hidden ones.

## Resetting automatic spacing

Never write `.wp-block-group > * { margin-block: 0 }`. It overrides the components' own margins; it once cost 307 px of vertical rhythm that nobody saw. Instead:

1. In `theme.json`, set `settings.spacing.blockGap: true` and `styles.spacing.blockGap: "0px"`. Without this, WordPress adds 24 px between blocks.
2. As a safety net, use a zero-specificity reset:

```css
:where(.wp-block-group) > :where(*), :where(.wp-block-buttons) { margin-block: 0 }
figure.wp-block-image { margin: 0 }
```

## Making the editor match the site

Gutenberg forces `position: relative` on every block, so absolute layers fall back into the flow and columns collapse. Load a dedicated sheet with `add_editor_style( array( 'style.css', 'assets/editor.css' ) )`:

```css
.hero-photo, .hero-marker { position: absolute !important; }
.hero { min-height: 62vh !important; padding-block: 72px 52px !important; } /* no fixed header here */
.editor-styles-wrapper { background: #0A1124; }
```

Load the fonts in the editor too.

## Validation traps

- `core/quote`: `<cite>` goes after the inner blocks, inside the `blockquote`.
- `core/button`: the link needs both `wp-block-button__link` and `wp-element-button`.
- `core/list`: every `<li>` is a `core/list-item` with its own delimiters.

Only gate 2 confirms that blocks are valid.
