# Hosting, cache and DNS

mosne.it is hosted at o2switch. Its DNS is managed at Cloudflare, not in cPanel. This repository is public, so server addresses, logins and private client details never go in these files.

## Cache

Since 2026-12-30, the pages are cached by **LS Cache**, which o2switch requires for a main domain. It replaced TigerCache. The two can't run together.

| Where | Setting |
| --- | --- |
| cPanel | LiteSpeed LS Cache on, TigerCache off |
| LiteSpeed Cache plugin | Guest Mode off: it loaded the first visit twice |
| LiteSpeed Cache plugin | Remove Query Strings off: browsers keep files for a year, and the version number tells them to load the new one |
| LiteSpeed Cache plugin | Browser cache on |

- **Don't apply one of the plugin's profiles** (Advanced, Aggressive, Extreme). They replace these settings and turn Guest Mode back on.
- **Check it:** a page that comes from the cache has the header `x-lsadc-cache: hit`. The first visit after emptying the cache is a miss.
- **After a change:** empty the cache in the plugin. The first visitor may still get the old page once. Not tested yet: whether the cache refreshes by itself when a page is edited.
- **On the local site**, the plugin stays off.

## DNS

- Change the records at Cloudflare. The DNS page in cPanel is not the one in use.
- Turning LS Cache on gave the site a new address. `mosne.it` and `www` point to it, and email stays on the previous address.
- Email has its own `mail` record, and the MX record points to `mail.mosne.it`. Don't point either back to `mosne.it`: email could stop arriving.
- All these records are "DNS only" (grey cloud).
- Before changing one, take a screenshot of the list. Change email first, send a test message, and only then change the website.

## Good to know

- **Visit limit:** o2switch answers with error 429 after a few quick page loads. Leave about 15 seconds between pages in automated checks, and don't trust a speed test with refused files. Paolo wants to keep this limit, because it protects the site from bots.
- **Compression** used to go on and off on all files. o2switch changed something on the server on 2026-12-30, and it has stayed on in every check since.

## Speed

Lighthouse performance on the live site, on 2026-12-30, with LS Cache:

| Page | Mobile | Desktop |
| --- | --- | --- |
| Home | 99 to 100 | 100 |
| FARPO | 100 | Not measured |
| Open-source category | 100 | 100 |
