# Copy the live site to the local site

`npm run pull-live` replaces the local site's database with the live one and downloads new and changed uploads. Run it again whenever the live site has changed.

It goes one way only. On the live server it reads the database and the uploads, and changes nothing. Everything edited on the local site since the last copy is replaced.

## Set up

1. The live server must accept your SSH key. On o2switch, first authorize your IP address in cPanel, then add your public key: [o2switch's guide](https://faq.o2switch.fr/guides/webmastering/connexion-ssh/). A changed IP address must be authorized again.
2. Connect once by hand with `ssh`, to check and accept the server's fingerprint. The tool refuses a server it doesn't know.
3. Copy `bin/env.live.example` to `.env.live` in the root folder, and fill it in. Git ignores that file. It holds no password.
4. Run `npm run pull-live -- --check`. It tests the connection, shows the sizes and copies nothing.

## Commands

| Command | What it does |
| --- | --- |
| `npm run pull-live` | Copies the database, then the uploads |
| `npm run pull-live -- --db` | The database only |
| `npm run pull-live -- --uploads` | The uploads only |
| `npm run pull-live -- --restore` | Puts back the local database as it was before the last copy |
| `npm run pull-live -- --check` | Tests the connection |

## Good to know

- **Safety:** the tool refuses to overwrite a site whose address isn't local. It backs up the local database first, keeps the five latest backups next to the WP-CLI script, in `backups/`, and puts the database back if the import fails.
- **Left on the server:** security logs, visitor statistics, themes, plugins, and PHP, SQL, log and archive files inside uploads.
- **Changed after the copy:** the site's address, active plugins (the local ones stay), search engine visibility (off), and saved sessions and application passwords (deleted).
- **Users:** they are copied, so sign in locally with a live username and password.
- **Personal data:** the copy and its backups contain users and comments. Never commit or share them.
- **Site Editor:** its changes to templates are in the database, so they are copied too and override the theme's files.
- **ACF Pro:** install it on the local site by hand, once. Without it, the `acf/*` blocks show nothing and the works don't exist. If you install it after a copy, open Settings > Permalinks once, or the works return "page not found".
- **Unpublished local work:** a copy replaces the local texts and settings. Don't run it while local changes are not on the live site yet.
- **Other plugins:** the local site has the live site's plugins, at the same versions, installed by hand and ignored by git. The ones for security, two-factor login, HTTPS, server cache, remote management and backups stay switched off here: they would lock the local site or act on accounts outside it. A copy keeps this choice.
- **Cookie banner:** after a copy, disconnect the plugin's website scan on the local site, because the copy brings the live account's connection with it.
- **Yoast:** after a copy, empty the local `yoast_indexable` table, or old titles and descriptions show.
