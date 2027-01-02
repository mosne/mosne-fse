# Sizes and spacing

Agreed on 2026-12-25. The blocks, layouts, colours and shapes stay as designed; these are only the sizes. Values run from phone to desktop.

| What | Size | Line height |
| --- | --- | --- |
| Step numbers of "Our process" on the About page (`huge`) | 36 to 80px | 1.1 |
| Page titles (`x-large`) | 27 to 40px | 1.1 |
| Section titles, pills from 782px, blog titles (`large`) | 20 to 24px | 1.2, blog titles 1.25 |
| Subtitles in articles (h3) | 18 to 20px | 1.3 |
| Text, menu, site title (`medium`) | 16 to 18px | 1.65, site title 1.4 |
| Pills below 782px (`$button-size-phone`) | 14 to 17px, smaller than `medium` only under 375px | 1.65 |
| Buttons, small text (`small`) | 14 to 15px | 1.65 |

| Space | Size |
| --- | --- |
| Between blocks | 18 to 24px |
| Above the line that opens a section, above an article's section titles | 33 to 48px |
| Above an article's subtitles | 25 to 32px |
| Between a title and its text in an article | 12px |

- Presets and line heights are in `theme.json`. What it can't set is in `assets/scss/blocks/_sizes.scss`.
- Styles saved in the Site Editor win over `theme.json`: they set h1 to `x-large`, h2 to `large` and h3 to `medium`, so the larger heading sizes in `theme.json` never show.
- The step buttons of "Our process" take the size of the pills on phones below 1024px already, because their columns are narrow (`assets/scss/blocks/_modal.scss`).
- Below 782px, where the columns stack, the number of each step sits beside its button (same file).
- Quotes: corners of 23px on a phone to 30px, the visible corners of the small buttons (`theme.json`). The strip of checks on the right is 15px wide, and 45px from 782px (`assets/scss/blocks/_quote.scss`). The checks are those of the selected works on hover. The color can be changed on each quote.
- Write `0px`, not `0`, for the page padding in `theme.json` (`styles.spacing.padding`). WordPress also uses these values in a `clamp()` for the open phone menu, where a `0` without a unit removes all the padding.
- The open phone menu (below 600px) is styled in `assets/scss/blocks/_navigation.scss`, with CSS only, over the core Navigation block. The links have the size of the h2 (`large`). The X sits exactly where the menu icon is, which depends on the 48px logo: change both together. The page shows through a 45% dark background with a 40px blur, darkened with `brightness(0.7)`. Don't make it lighter: over a white picture the links are at 4.8:1, and 4.5:1 is the minimum. The background is solid without blur support or with reduced transparency.
- The header stays at the top on every screen, over a 70% dark background with a 40px blur (`assets/scss/blocks/_header.scss`). The lowest contrast of its text, over white pictures, is 4.9:1. The blur is on `::before`: on the header itself it would keep the open phone menu inside the header.
- Write the blur as the normal case, and the solid background inside `@media (prefers-reduced-transparency: reduce)`. Never the other way round with `not`: Safari and Firefox don't know this query, and skip the whole block.
- `--mosne-header-height` is the 48px logo and the space around it. `--mosne-below-header` is where other sticky elements stop, such as the years of the works archive, and where links inside a page stop. Use it for new ones.
- The phone menu slides in from the right in 0.5s, and not with reduced motion. `--mosne-menu-from` sets the side. It closes at once, because the core block removes its layout when it closes.
- On the home page, the h2 titles are regular and go from 20.7px on a phone to 28.8px, as on the live site (`_sizes.scss`). The other pages keep bold titles.
- The years on the works archive are regular and very large: `clamp(2rem, 10vw, 10rem)`, their original size. The space below them is the spacing preset 40.
- The page titles of About, Blog, Works and Contact start at the same point and height, at the left edge of the content width. On the Blog page the post titles start there too (`mosne-post-list` in `_columns.scss`): the date sits in the space before them from 1100px, and above them on smaller screens.
- On Contact, and in the circle sections of About, everything starts at one of two edges: section titles, lines and circles at the wide width, the rest at the page title. The French texts have a third one. The class `mosne-title-columns` on a Columns block puts its second column at the page title, and `mosne-logo-start` on the logo image does it for the logo.

## Hover on buttons

On hover, a color comes in from the left in 0.35 seconds and the text is underlined, on all the button styles and the Modal buttons (`assets/scss/blocks/_button-fill.scss`). It is the light gray `contrast`, and the stronger pink `secondary` on the pink buttons, where the gray hardly shows. The plus sign of the Modal buttons makes a quarter turn. It needs a mouse or a trackpad, or keyboard focus. With reduced motion, the color changes at once.

The gallery arrows and the round search button change color at once. The icon buttons of the Contact page have no hover effect from the theme.
