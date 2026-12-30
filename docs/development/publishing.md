# Publish on the live site

The new version of the site went live on mosne.it on 2026-12-29. There is no staging site and no automatic upload: merging a pull request publishes nothing.

## Rules

- Make the change on the local site first, and let Paolo check it there.
- Each change on the live site needs Paolo's yes. A yes covers only what was shown.
- Never import a local database into the live site, whole or in part. Update only the items that changed.
- Save the old version before replacing anything, on the server outside the public folder and on the Mac.
- Ask Paolo not to edit the live site while you publish, and say when it is finished.

## Code

1. Run `npm run build` in the root folder. The theme's `dist/` is in Git, but the `build/` folder of `plugins/mosne-blocks/` is not: without it, the slider and the windows of the home page don't work.
2. Save the live files, then upload the changed ones to the theme or the plugin.
3. Look for a copy saved in the Site Editor (see below).
4. Empty the cache of the LiteSpeed Cache plugin.
5. Check the pages in a browser, on desktop and phone sizes, slowly: [the host blocks fast visits](hosting.md#good-to-know).
6. Open a pull request, so that `main` matches the live site.

## Templates saved in the Site Editor

A template or template part changed in the Site Editor is saved in the database, and WordPress then ignores the theme's file. Publishing the file alone changes nothing on the page. Update both, and save the old copy first.

On the live site this applies at least to the footer, the search results and the blog's category pages (`archive.html`). The small links at the bottom of the footer are a navigation menu, "Footer navigation". Menus are in the database too, so change them in the Site Editor.

## Texts and Yoast fields

They are in the database, not in Git. To publish several at once, use a script run with WP-CLI on the server, as on 2026-12-29:

- It saves with WordPress's own functions, such as `wp_update_post()` and `update_post_meta()`, so WordPress keeps a revision of each text.
- Before each save, it checks the ID, the type, the slug and the original text. If someone edited the item on the live site in the meantime, it skips it and lists it.
- It writes the old values to a file first, to put back one item or everything.
- Run it once without saving, read the list, then run it for real.
- Existing content has the same IDs on both sites, because the local site is a copy of the live one. Content and images created locally since then get new IDs on the live site.

Note each change in [SEO](../product/seo.md#in-the-content).

## Go back

Put back the saved files, the saved Site Editor copy or the old values, then empty the cache. A full copy of the database and files, made just before the first publication, is on the Mac. It is for emergencies only.

## Not tested yet

Safari, Firefox, a real phone and a screen reader, on the live site.
