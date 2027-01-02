# Publish on the live site

The new version of the site went live on mosne.it on 2026-12-29. There is no staging site and no automatic upload: merging a pull request publishes nothing.

## Rules

- Make the change on the local site first, and let Paolo check it there.
- Each change on the live site needs Paolo's yes. A yes covers only what was shown.
- Never import a local database into the live site, whole or in part. Update only the items that changed.
- Save the old version before replacing anything, on the server outside the public folder and on the Mac.
- Ask Paolo not to edit the live site while you publish, and say when it is finished.

## Theme files: `npm run publish-theme`

Run it in the root folder. It needs the same `.env.live` file and SSH access as [pull-live](pull-live.md#set-up).

| Command | What it does |
| --- | --- |
| `npm run publish-theme -- --check` | Shows what is different, and uploads nothing |
| `npm run publish-theme` | Shows the same, asks you to type `yes`, then publishes |
| `npm run publish-theme -- --restore` | Undoes the last publication, after you type `yes` |

1. Run the check. Besides the files and their differences, it warns about files edited directly on the live site, and templates with a copy saved in the Site Editor (see below).
2. Once Paolo has said yes to these changes, publish.
3. Check the pages in a browser, on desktop and phone sizes, slowly: [the host blocks fast visits](hosting.md#good-to-know).
4. Open a pull request, so that `main` matches the live site.

What it does for you:

- **Before:** it builds the theme, and stops if this folder misses changes that are on `main`.
- **Backup:** it saves the live files on the server, in `~/mosne-publish/` outside the public folder, and on the Mac, in `backups/live-theme/` next to the WP-CLI script.
- **Upload:** it sends only the changed files, and checks them on the server before putting them in place.
- **After:** it empties the cache and opens the home page. If the upload is cut, or the home page shows an error, it puts the old files back by itself.

What it never does: change texts, settings, images or plugins, or remove a theme file that is only on the live site. It lists those files, to remove by hand.

## Plugin files

There is no command yet. Save the live files, upload the changed ones and empty the cache by hand. Run `npm run build` first: the `build/` folder of `plugins/mosne-blocks/` is not in Git, and without it the slider and the windows of the home page don't work.

## Templates saved in the Site Editor

A template or template part changed in the Site Editor is saved in the database, and WordPress then ignores the theme's file. Publishing the file alone changes nothing on the page. Update both, and save the old copy first.

On the live site this applies at least to the footer, the search results and the blog's category pages (`archive.html`). The small links at the bottom of the footer are a navigation menu, "Footer navigation". Menus are in the database too, so change them in the Site Editor.

## Content: `npm run publish-content`

Pages, posts, works and synced patterns are in the database, not in Git. Edit them on the local site, then publish the ones you name. It uses the same `.env.live` file, and the local site must be running.

| Command | What it does |
| --- | --- |
| `npm run publish-content -- --list` | Lists everything that differs between the two sites. Changes nothing |
| `npm run publish-content -- --check contact` | Shows the old and new text of one page. Changes nothing |
| `npm run publish-content -- contact` | Shows the same, asks you to type `yes`, then publishes |
| `npm run publish-content -- --restore` | Undoes the last publication, after you type `yes` |

Name an item by its address or its path, such as `home`, `about/paolo-tesei` or `works/simo-neri-2026`. You can name several. A new item must be published on the local site first.

**Published:**

- **Every item:** title, text, excerpt, featured image, template, and Yoast's title, description and sharing image.
- **Works:** also gallery, color, link and categories. **Posts:** also categories and tags.
- **New pages, posts and works:** created with the same address, date and order. Publish a new parent page before its children, or name both.
- **New images:** uploaded to the same month folder, with their title, caption, description and alternative text. WordPress makes the other sizes on the server. The preview lists them, with their weight.
- **Synced patterns** that the item uses, new or changed. A pattern changes on every page that uses it.

**Not published:**

- A changed address, date or order of an item that is already online. `--list` shows a different date or order.
- Changes to an image that is already online, such as its alternative text or a new file with the same name: an image is recognised by its file name.
- New categories and tags. Create them on the live site first: the command stops and lists the missing ones.
- Menus, settings, and templates saved in the Site Editor. Add a new page to the menu by hand.

What it does for you:

- **IDs and addresses:** they differ between the two sites, so it translates them.
- **Edited on the live site:** if the live text was never on this Mac, it warns you and asks you to type `replace` instead of `yes`.
- **Backup:** it saves the old version on the server and on the Mac, in `backups/live-content/` next to the WP-CLI script. WordPress keeps a revision too.
- **If something fails:** it puts the old texts back by itself.
- **Undo:** the old version comes back, new items go to the Trash, and the images uploaded with them are removed from the live Media Library. An image that something else uses by then stays. They all stay on the Mac. The undo stops if an item was edited on the live site since.

After publishing, check the page in a browser, and note changes to Yoast texts in [SEO](../product/seo.md#in-the-content).

For anything this command doesn't cover, use a script run with WP-CLI on the server. It must check the original value before each save, write the old values to a file first, and use WordPress's own functions. Run it once without saving, then for real.

## Go back

Use `npm run publish-theme -- --restore` for theme files and `npm run publish-content -- --restore` for content. Otherwise, put back the saved files, the saved Site Editor copy or the old values, then empty the cache. A full copy of the database and files, made just before the first publication, is on the Mac. It is for emergencies only.

## Not tested yet

Safari, Firefox, a real phone and a screen reader, on the live site.
