# SEO and visibility in AI answers

Agreed on 2026-12-26, after a check of the live site and of the local copy.

## In the theme

- **Structured data:** `inc/schema.php` describes each work (`CreativeWork`) and, on the home and About pages, who Mosne is. It completes Yoast's data through the `wpseo_schema_graph` filter, and prints its own when Yoast is off, as on the local site. What is set in Yoast wins.
- The team comes from the pages under About. The services, city and certification are written in `mosne_schema_organization()`: update them when they change on the site.
- **FAQs:** they use the Yoast FAQ block, which prints its own `FAQPage` data. Don't add ours. `_faq.scss` gives it the style of the articles. Google no longer shows FAQ results, but the data stays valid for other readers.
- **Yoast on the local site:** version 29.1, as on the live site. Yoast doesn't refresh its index outside production, so after `npm run pull-live` empty the local `yoast_indexable` table, or old titles and descriptions show.
- **Headings:** on the Works page, the works are h3 under their year. `archive-works.php` sets the level, because the card is also saved in the Site Editor.

## In the content

Content is in the database, not in Git, and `npm run pull-live` replaces the local one. This table notes what changed and whether it is on the live site. The changes marked 2026-12-29 were published together that day: see [Publish on the live site](../development/publishing.md).

| Page | Change | Local | Live |
| --- | --- | --- | --- |
| Home | The opening sentence is a level 1 heading: size Extra Large, weight Regular, line height 1.1 | Done | 2026-12-29 |
| Home | "Accessibiliy" becomes "Accessibility", "Architecure" becomes "Architecture" | Done | 2026-12-29 |
| Home | "In other words…" is shorter, and opens with a new first text that says who Mosne is, for agencies and studios first and clients second. French is marked with `lang="fr"`. New Yoast title and meta description | Done | 2026-12-29 |
| Home and About | Five fewer mentions of "WordPress" in the texts, repeated last, after the other changes of both pages | Done | 2026-12-29 |
| Blog: Mosne Text to Speech Block | New text, title, excerpt, Yoast title and meta description, corrected button links, and a Yoast FAQ. Same address | Done | 2026-12-29 |
| Blog: Mosne Hero, Mosne Button Icons, Mosne Extensions | New texts, titles, excerpts, Yoast titles and meta descriptions, and corrected links. A Yoast FAQ on the first two. Images of Hero and Extensions moved from GitHub to the Media Library. Same addresses | Done | 2026-12-29 |
| Works archive | Text below the list, in English and French, in `templates/archive-works.html`. Google title and meta description in the Yoast settings | Done | 2026-12-29 |
| Home | Each "What we do" block opens a short text in a window, in English and French, the French in italics. Needs the Mosne Blocks plugin, built and active | Done | 2026-12-29 |
| About | New texts for studios and agencies first, a "Seven years at Be API" section, a "Working with agencies" section with a linked list of agencies, service titles "Web design", "Web development", "WordPress training" and "Website maintenance", first title "Mosne, since 1998", the Opquast certification credited to Paolo, spelling corrected, French marked with `lang="fr"`. New Yoast title and meta description | Done | 2026-12-29 |
| Contact | New texts for studios and agencies first, in English and French, with the roles and the answer time. At the top, the general email is a filled button, then each person has a line: the name links to the team page, with an email and a WhatsApp icon; below, English on the left and French on the right. New Yoast title and meta description. The "Tell us about your project" section is hidden on this page only, by `inc/call-to-action.php`, because its button opens this page | Done | 2026-12-29, lines per person 2027-01-02 |
| Team pages | The same icons under the job titles. They come from one synced pattern per person ("Contacts Paolo", "Contacts Margherita", "Contacts Gennaro"), shared with the Contact page: edit the pattern, not the pages. Each person has a circle in the color of their team button. Paolo's picture is the sharing image in Yoast, because a featured image would show on the page | Done | 2027-01-02 |
| Dance Claudio Dance | The link field becomes `https://www.typewolf.com/site-of-the-day/claudio-dance`: claudio.dance no longer exists | Done | 2026-12-29 |
| Didier Delmas, Retard | The link field is emptied. The old addresses, `https://didierdelmas.com/` and `www.retard-magazine.com/`, now show gambling sites | Done | Done, by Paolo |
| FARPO, Black & White (2026), SACI, Prismata, Be—beau, Francesca Noli, T293 (2023), Studio Matthews, Dance Claudio Dance, Armani Silos | New text, and a Yoast meta description | Done | 2026-12-29 |
| The other 150 works | New English text, credits kept and links to the partners updated, and a Yoast meta description | Done | 2026-12-29 |
| Categories (5 of the blog, 24 of the works) | The Description field of each category holds the English text, then the French one. The French paragraph has the class `has-secondary-color has-text-color` and its text sits in `<bdo dir="ltr" lang="fr">`. `_term-description.scss` puts the two paragraphs side by side from 782px. Both languages take the same number of lines on desktop. The Google title and description are in Yoast, in English. The slug `adwarded` is misspelled: keep it, or the address changes | Done | 2026-12-30 |
| Studios and agencies | New page at `/studios-agencies/`, in English and French, for studios and agencies that need a developer. Linked from the footer and from "Working with agencies" on About | Done | 2026-12-30 |
| Paris College of Art, Be—beau, T293 (2023) | Texts rewritten as case studies on the existing pages, so that no second page competes with them in Google. Same addresses | Done | 2026-12-30 |
| Simo Neri 2026 | New work, with its own images. It takes the place of the 2013 one in the home page's Art row, which is a list chosen by hand in the block: the "selected" category doesn't add a work there. The 2013 page stays | Done | 2026-12-30 |
| Black & White (2026) | Rewritten as a case study in three chapters, with new images and alternative texts. Same address. The 2010 page stays | Done | 2026-12-30 |

## llms.txt

Yoast writes `/llms.txt` again every week. By default it lists the five works edited last. "Cornerstone content" is on in Yoast, and five works are marked so that they come first: FARPO, Be—beau, Studio Matthews, Dance Claudio Dance and That's contemporary. To change the list, turn cornerstone content on or off in the Yoast settings of a work.

The file also shows the site's tagline, from Settings > General: "WordPress partner for studios and agencies in Paris", on the live site since 2026-12-29.

## Still open

- Meta descriptions for the articles that were not rewritten.
- About 30 works link to a client website that no longer answers, is for sale or is parked.
- Alternative texts: almost none of the work images has one. Only the newest case studies do.
- French paragraphs on English pages.
- On the live site, in Yoast: media pages and the default sharing image.
