# Mosne Works

> **Not in use yet on this site.** Works and its categories still come from ACF, in `themes/mosne-fse/acf-json/`. Don't activate the plugin next to them: both register the `works` post type. The template notes below describe mosne-base, the scaffold's theme.

`plugins/mosne-works/` adds Works, a post type for portfolio projects. It is a plugin, not part of the theme, so the works stay when a site changes theme.

| | |
| --- | --- |
| Labels | Work, Works |
| Post type key | `works`. Don't change it on a site that already has works: they would disappear from the admin |
| Addresses | `/works/` for the list, `/works/<name>/` for one work |
| Fields | Title, content, featured image, excerpt, revisions |
| Categories, custom fields, settings | None |

- **Pages:** `mosne-base` has a template for one work (`single-works`) and for the list (`archive-works`). The list shows square images, so give every work a featured image. One work shows it cropped to 3:2.
- **Home page:** the Selected Work section of `mosne-base` shows the five newest works.
- **Address conflict:** don't create a page with the address `/works/`. The list takes it.
- **Activation:** uploading the files doesn't turn the plugin on. Activate it once per site under Plugins, which also sets up the addresses.
- **Removal:** deactivating or deleting the plugin keeps the works in the database. They come back when it is activated again.
- **Rights:** the same as for posts.
