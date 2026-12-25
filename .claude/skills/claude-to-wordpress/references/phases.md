# Phases in detail

Contents: [0 Preparation](#0-preparation) · [1 Brief](#1-brief) · [2 Mockup](#2-mockup) · [3 Inner pages](#3-inner-pages) · [4 Block theme](#4-block-theme) · [5 Deployment](#5-deployment) · [6 Acceptance](#6-acceptance)

## 0. Preparation

Create the project in the user's working directory. Move it elsewhere only if a real write test fails there, and tell the user when you do. No design plugin is needed, and WordPress isn't involved until phase 5.

## 1. Brief

Before coding, announce in this order:

1. **Reference reading**: the seven invariants, observed and not interpreted.
2. **Subject**: business, audience, the page's single purpose.
3. **Palette**: 4 to 6 named hex values sampled from the reference.
4. **Typefaces**: the class comes from the reference; only the exact family is a choice.
5. **What I'm adding**: everything absent from the reference. Often nothing. If an invariant appears here, ask and wait.

Redo the plan if it would suit any site in the sector, or if "What I'm adding" runs past two lines.

## 2. Mockup

One page, the home page, in local HTML and CSS.

### Local server

```bash
cd /tmp && ROOT=/path/to/project/site nohup node /path/to/skill/scripts/serve.js > /tmp/serve.log 2>&1 &
sleep 1 && tail -1 /tmp/serve.log
```

`ROOT` is the folder holding `index.html`. The server takes the next free port if 4321 is busy, so read the port in the log. Never kill the process using the port. Start it from `/tmp`: macOS can block a protected *current directory*, but `ROOT` can point anywhere.

### Photos

Use the client's photos first, then Unsplash. Settle them before the first screenshot. Take Unsplash ids from a results page instead of guessing:

```js
[...document.querySelectorAll('figure img[src*="images.unsplash.com/photo-"]')]
  .slice(0, 16).map(i => ({ id: (i.src.match(/photo-[\w-]+/) || [''])[0], alt: (i.alt || '').slice(0, 70) }));
```

Download from `https://images.unsplash.com/{id}?w=1200&q=80&fm=jpg&fit=crop`.

### Iteration

1. Write the full page with real content, never lorem ipsum.
2. Take one screenshot and fix what it shows.
3. Spend at least one round on the design itself: move the page closer to the reference. Fixing an icon size doesn't count.
4. Pass the register gate.
5. Show the client. After three rounds, question the brief.

### Register gate

The phase 6 gates compare the site with the mockup. Only this one compares the mockup with the reference. Open both images in the same message, then measure the mockup:

```js
const cs = e => getComputedStyle(e);
const heads = [...document.querySelectorAll('h1,h2,h3')];
const boxes = [...document.querySelectorAll('section,article,figure,aside')];
const tint = c => { const [r, g, b] = c.match(/\d+/g).map(Number);
  return Math.max(r, g, b) - Math.min(r, g, b) > 18 ? c : null; };
({
  families: [...new Set([cs(document.body).fontFamily, ...heads.map(t => cs(t).fontFamily)])],
  italics: heads.filter(t => cs(t).fontStyle === 'italic').length,
  background: cs(document.body).backgroundColor,
  nonNeutral: [...new Set(boxes.flatMap(e => [cs(e).backgroundColor, cs(e).color]).map(tint).filter(Boolean))],
  radii: [...new Set(boxes.map(e => cs(e).borderRadius))],
  rotated: boxes.filter(e => cs(e).transform !== 'none' && !cs(e).transform.startsWith('matrix(1, 0, 0, 1')).length,
  centered: heads.filter(t => cs(t).textAlign === 'center').length + ' / ' + heads.length,
  bodyVsHeading: cs(document.body).fontSize + ' / ' + (heads[0] && cs(heads[0]).fontSize),
})
```

Fill in a table with one row per invariant: `Invariant | Reference | Mockup (measured) | Verdict`. The only verdicts are **matches** and **approved by the client**, with their words quoted. "Close", "equivalent" or "adapted" means it fails: fix the mockup before showing it.

### Before approval

- No composition choice was made with conversion in mind.
- The main heading fits on two lines, with `hyphens: none` and `text-wrap: balance`.
- No empty rectangles or placeholder fills.
- Components of the same type share padding and baselines.
- No horizontal scroll at 390 px.

## 3. Inner pages

The design system is now fixed. Move CSS and JS to shared files and generate inner pages by script from one skeleton, so the header and footer are identical everywhere.

| Mockup | Becomes |
|---|---|
| Header, footer | `parts/header.html`, `parts/footer.html` |
| Each reusable section | A file in `patterns/` |
| `styles.css` | `theme.json` + `style.css` |
| `app.js` | `assets/app.js` |

## 4. Block theme

Follow `gutenberg-blocks.md`. Start from `assets/starter-theme/`:

```
my-theme/              folder name = slug passed to switch_theme()
├── style.css          theme header, mockup CSS, Gutenberg adjustments
├── theme.json         tokens, with blockGap at "0px"
├── functions.php      fonts (site and editor), styles, script, pattern category
├── parts/             header.html, footer.html
├── templates/         front-page and page (header + post-content + footer), index, 404
├── patterns/          one PHP file per reusable section
└── assets/            app.js, editor.css
```

Keep the mockup's photos outside the theme, in an `images/` folder of the project. Image blocks in patterns stay empty, and step 5.3 imports the photos: see the `wp-media-images` skill.

Replace every `my-theme` and `My Theme`.

## 5. Deployment

Get the user's approval before writing to a live site, and prefer a staging copy.

### Access

The steps below need to run PHP and upload files on the site. SSH with WP-CLI (`wp eval-file`) or any MCP connection offering both will do. The commands shown use the **Novamira** plugin:

| Need | Ability |
|---|---|
| Run PHP | `novamira/execute-php` with `{"code": "…"}` |
| Write non-PHP files | `novamira/write-file`, `novamira/edit-file` |
| Upload large files | `novamira/create-upload-link` |
| One-time wp-admin session | `novamira/create-admin-access-link` |
| List everything available | `novamira-mcp-adapter/discover-abilities` |

```bash
./scripts/wp.sh novamira/execute-php '{"code":"return get_option(\"blogname\");"}'
```

`wp.sh` reads `WP_API_URL`, `WP_API_USERNAME` and `WP_API_PASSWORD` from the environment. The values are in `manifest.json` inside the plugin's `.mcpb` bundle, which is a zip. The bundle contains an application password in clear text: keep it out of the project, never commit it, and revoke it in *Users → Profile → Application Passwords* if it leaks.

Follow the steps in order. Pages need the attachment IDs, so images are imported before the pages are created.

### 5.0 Back up

Take a full host or database backup, then export the content. Report slug collisions, because step 5.5 overwrites pages with the same slug. Save outside the web root, since `uploads/` is public:

```php
global $wpdb;
$rows = $wpdb->get_results("SELECT ID, post_name, post_title, post_status, post_type, post_content
  FROM {$wpdb->posts} WHERE post_type IN ('page','post')
  AND post_status NOT IN ('auto-draft','revision')", ARRAY_A);
$file = dirname(ABSPATH) . '/backup-before-theme.json';
$ok = file_put_contents($file, wp_json_encode([
  'date' => current_time('mysql'), 'theme' => get_stylesheet(),
  'show_on_front' => get_option('show_on_front'), 'page_on_front' => get_option('page_on_front'),
  'blogname' => get_option('blogname'), 'permalinks' => get_option('permalink_structure'),
  'content' => $rows], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
return $ok ? $file : 'BACKUP FAILED: stop here';
```

Keep the old theme installed so you can roll back with `switch_theme()`.

### 5.1 Package and upload

```bash
zip -rq my-theme.zip my-theme -x '*.DS_Store'
```

The archive must contain a folder named exactly like the slug. Novamira only writes `.php` files inside its sandbox, so `functions.php` and patterns must travel in the zip. Call `create-upload-link` with `{"path":"wp-content/uploads/theme.zip","overwrite":true}`, then use the `upload_url` and `upload_token` it returns:

```bash
curl -X PUT -H "X-Novamira-Upload-Token: $TOKEN" --data-binary @my-theme.zip "$UPLOAD_URL"
```

### 5.2 Unpack and activate

```php
require_once ABSPATH . 'wp-admin/includes/file.php';
WP_Filesystem();
// Clear old files, otherwise deleted patterns survive.
foreach (['patterns', 'templates', 'parts'] as $d) {
  foreach (glob(get_theme_root() . "/my-theme/$d/*") ?: [] as $f) @unlink($f);
}
$r = unzip_file(ABSPATH . 'wp-content/uploads/theme.zip', get_theme_root());
if (is_wp_error($r)) return $r->get_error_message();
wp_clean_themes_cache();
switch_theme('my-theme');
```

### 5.3 Import images

Zip the photos and upload them like the theme, to `wp-content/uploads/import.zip`. Unpack them into `wp-content/uploads/import/`, run this for each photo, then delete the zip and the folder:

```php
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
$tmp = wp_tempnam($slug);
copy(WP_CONTENT_DIR . "/uploads/import/$slug.jpg", $tmp);
$id = media_handle_sideload(['name' => "$slug.jpg", 'tmp_name' => $tmp], 0, $alt);
if (is_wp_error($id)) return $id->get_error_message();
wp_update_post(['ID' => $id, 'post_name' => $slug]);
update_post_meta($id, '_wp_attachment_image_alt', $alt);
```

Keep the `slug → id` map for the `id` attribute of each image block.

### 5.4 Create the form

Pages reference the form's shortcode, so create it first. Contact Form 7 must be active. Reuse an existing form with the same title:

```php
if (!class_exists('WPCF7_ContactForm')) return 'Install and activate contact-form-7 first.';
$title = 'My Theme: contact request';
$found = get_posts(['post_type' => 'wpcf7_contact_form', 'title' => $title, 'posts_per_page' => 1, 'post_status' => 'any']);
$form = $found ? WPCF7_ContactForm::get_instance($found[0]->ID) : WPCF7_ContactForm::get_template(['title' => $title]);
$form->set_properties(['form' => $form_html_with_mockup_classes, 'mail' => [/* Reply-To: the visitor's email */]]);
$id = $form->save(); // [contact-form-7 id="…"] in a core/shortcode block
```

### 5.5 Create the pages

Upload the content as JSON, because a page can reach 90 KB. `wp_slash()` keeps the backslashes in block attributes:

```php
$pages = json_decode(file_get_contents(ABSPATH . 'wp-content/uploads/content.json'), true);
foreach ($pages as $pg) {
  $data = ['post_type' => 'page', 'post_title' => $pg['title'], 'post_name' => $pg['slug'],
           'post_status' => 'publish', 'post_content' => $pg['content']];
  $existing = get_page_by_path($pg['slug']);
  if ($existing) { $data['ID'] = $existing->ID; wp_update_post(wp_slash($data)); }
  else { wp_insert_post(wp_slash($data)); }
}
```

### 5.6 Set the static home page

Easy to forget, and the site isn't editable without it:

```php
update_option('show_on_front', 'page');
update_option('page_on_front', get_page_by_path('home')->ID);
```

On a new site, also set permalinks to `/%postname%/`. On an existing site, changing them breaks its URLs, so ask first.

### 5.7 Purge and verify

Page cache, browser cache and theme-header cache can each hide a fix. After every change to `style.css` or `theme.json`:

1. Raise `Version:` in `style.css`, which changes the assets' `?ver=`.
2. Purge the host's page cache, then run `wp_clean_themes_cache(true); wp_cache_flush();`, plus `WP_Theme_JSON_Resolver::clean_cached_data();` if `theme.json` changed.
3. Check with `curl` that the served file is identical to the local one and the HTML references the new version.
4. In the browser, use `?fresh=<n>`. Never use `?m=`, `?p=`, `?s=`, `?cat=` or `?tag=`: WordPress reserves them.

Finally, delete `theme.zip` and `content.json` from `uploads/`, where they are public.

## 6. Acceptance

Run all five gates without being asked.

### Gate 1: blocks, server side

```php
function count_blocks($blocks, &$n) {
  foreach ($blocks as $b) {
    if (empty($b['blockName'])) continue;
    $n[$b['blockName']] = ($n[$b['blockName']] ?? 0) + 1;
    if (!empty($b['innerBlocks'])) count_blocks($b['innerBlocks'], $n);
  }
}
$n = []; count_blocks(parse_blocks(get_page_by_path('home')->post_content), $n);
return ['total' => array_sum($n), 'raw_html' => $n['core/html'] ?? 0,
  'non_core' => count(array_filter(array_keys($n), fn($k) => strpos($k, 'core/') !== 0))];
```

Pass: `raw_html` and `non_core` are both 0.

### Gate 2: blocks, in the editor

Open `post.php?post=ID&action=edit` and run in the console:

```js
const flat = bs => bs.reduce((a, b) => a.concat([b], flat(b.innerBlocks || [])), []);
const all = flat(wp.data.select('core/block-editor').getBlocks());
const invalid = all.filter(b => b.isValid === false);
({ total: all.length, invalid: invalid.length, names: invalid.map(b => b.name),
   images: all.filter(b => b.name === 'core/image').length,
   linked: all.filter(b => b.name === 'core/image' && b.attributes.id).length });
```

Pass: `invalid` is 0 and `linked` equals `images`.

For a one-time wp-admin session, call `create-admin-access-link`, then use the values it returns. The resulting URL lasts 60 seconds:

```bash
curl -s -X POST -H "X-Novamira-Admin-Access-Token: $TOKEN" \
  -H "X-Novamira-Admin-Access-Nonce: $NONCE" "$EXCHANGE_URL"
```

### Gate 3: rendering

Images return HTTP 200, the intended fonts are applied, interactions work **while logged out**, there is no horizontal scroll at 390 px, and the admin bar doesn't cover the header.

### Gate 4: pixel fidelity

Run this on the mockup, then on the site, at the same viewport (1440×900). Change only the selectors, then diff the two results:

```js
document.documentElement.style.scrollBehavior = 'auto';
for (let y = 0; y < document.documentElement.scrollHeight; y += 800) {
  window.scrollTo({ top: y, behavior: 'instant' }); await new Promise(r => setTimeout(r, 120)); }
window.scrollTo({ top: 0, behavior: 'instant' }); await new Promise(r => setTimeout(r, 2500));
const SEL = ['.hero', '.hero-title', '.services-grid', '.service-card', '.site-footer'];
const P = ['fontSize','fontFamily','fontWeight','lineHeight','letterSpacing','color','backgroundColor',
  'display','gridTemplateColumns','gap','paddingTop','paddingBottom','marginTop','marginBottom'];
const out = {};
for (const s of SEL) {
  const e = document.querySelector(s); if (!e) { out[s] = null; continue; }
  const c = getComputedStyle(e), r = e.getBoundingClientRect();
  out[s] = Object.fromEntries([['w', Math.round(r.width)], ['h', Math.round(r.height)], ['x', Math.round(r.x)], ...P.map(p => [p, c[p]])]);
}
out.__page = document.documentElement.scrollHeight;
JSON.stringify(out);
```

Pass: page height and every component within 2 px, with no differing property. Repeated +24 px means leftover `blockGap`. Margins all at 0 mean the reset is too broad. A few pixels per form field come from Contact Form 7's wrapper spans.

### Gate 5: editor fidelity

```js
const doc = document.querySelector('iframe[name="editor-canvas"]').contentDocument;
const m = s => { const e = doc.querySelector(s); if (!e) return null; const r = e.getBoundingClientRect();
  return { pos: getComputedStyle(e).position, w: Math.round(r.width), h: Math.round(r.height) }; };
({ canvas: doc.documentElement.clientWidth, photo: m('.hero-photo'), wrap: m('.hero .wrap'), button: m('.wp-block-button') });
```

Pass: out-of-flow layers are still `absolute`, wrappers have their intended width, and no button collapses into vertical text. If this fails, check `assets/editor.css`.

### Measuring reliably

Turn off smooth scrolling before measuring. Large JPEGs can take about five seconds to decode, so check `img.complete && img.naturalWidth > 0` before calling an image broken.
