---
name: wp-media-images
description: "Use when a WordPress pattern, template or page contains images: leave them empty in theme files, upload real images to the site's Media Library, link blocks by attachment ID, or replace theme asset URLs in existing pages."
compatibility: "Targets WordPress 7.0+. The script needs WP-CLI on the site."
---

# Images from the Media Library

WordPress only makes thumbnails, intermediate sizes and `srcset` for images in the Media Library. An image loaded from a theme folder is sent at full size to every screen, even as WebP.

## The rule

| Where | What the block holds |
|---|---|
| Patterns, templates, template parts | An **empty** image block. Never a theme file URL, a placeholder service or an attachment ID |
| Pages and posts on a site | An image from **that site's** Media Library, with its attachment ID and URL |
| Lists of posts or works | `core/post-featured-image` in a Query Loop, which needs no URL |

Attachment IDs differ on every site, so never copy one into a theme file or from one site to another.

Theme files that aren't content are fine: `screenshot.png`, and icons or textures used by the CSS.

## Empty blocks for theme files

The editor shows a placeholder to click. Visitors see nothing until an image is chosen. Keep the ratio on the block, so the layout is ready.

```html
<!-- wp:image {"aspectRatio":"4/3","scale":"cover","sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img alt="" style="aspect-ratio:4/3;object-fit:cover"/></figure>
<!-- /wp:image -->
```

```html
<!-- wp:media-text -->
<div class="wp-block-media-text is-stacked-on-mobile"><figure class="wp-block-media-text__media"></figure><div class="wp-block-media-text__content"><!-- wp:paragraph -->
<p>Text</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:media-text -->
```

For a Cover, leave out `url` and the `img`, and set an `overlayColor` so its text stays readable.

Choose `sizeSlug` for the space the image fills: `thumbnail` for avatars, `large` for most content, `full` only for images wider than 1024px.

## Fill a page on a site

Get approval first on a live or staging site. Always write the alternative text for the real image.

**In the editor.** Click the placeholder and upload. For an image that points to a theme file, select it and press **Upload to Media Library** in its toolbar: WordPress copies the file and links the block. It empties the alternative text, so write it again.

**With WP-CLI.** Upload the file, then use the ID it prints:

```bash
wp media import photo.webp --title="Studio" --alt="Two people at a large table" --porcelain
wp eval 'echo wp_get_attachment_image_url( 14, "large" );'
```

**Over the REST API**, for hosts without WP-CLI: `POST /wp-json/wp/v2/media` with an application password of a user who can upload files. Read the credentials from the environment. The answer holds `id` and `media_details.sizes`.

The three parts must agree, or the editor or `srcset` breaks: the `id` attribute, the `wp-image-<id>` class, and a URL from that attachment.

```html
<!-- wp:image {"id":14,"aspectRatio":"4/3","scale":"cover","sizeSlug":"large","linkDestination":"none"} -->
<figure class="wp-block-image size-large"><img src="https://site/wp-content/uploads/2026/12/studio-1024x768.webp" alt="Two people at a large table" class="wp-image-14" style="aspect-ratio:4/3;object-fit:cover"/></figure>
<!-- /wp:image -->
```

## Replace theme images in an existing page

A page keeps its own copy of a pattern, so changing the pattern doesn't change the page. With WP-CLI, [`replace-theme-images.php`](scripts/replace-theme-images.php) uploads each theme image that a page's Image blocks use and links the blocks to the uploads:

```bash
wp eval-file .claude/skills/wp-media-images/scripts/replace-theme-images.php <page-id>         # lists the changes
wp eval-file .claude/skills/wp-media-images/scripts/replace-theme-images.php <page-id> apply   # makes them
```

Undo it from the page's revisions. It reports other blocks that use theme images, such as Cover, to change by hand.

**Order matters.** Delete an image file from the theme only after no page on any site uses it, in a later pull request. A deployment that mirrors the repository deletes the file on the server and breaks the pages that still point to it.

## Verification

- `grep -rnE '<img[^>]+src=|wp:cover [^>]*"url"' themes/*/patterns themes/*/templates themes/*/parts` finds nothing.
- On the page, every image has a `srcset` and a URL under `/uploads/`. An image smaller than every intermediate size has no `srcset`.
- The editor reports no invalid blocks.
