---
name: claude-to-wordpress
description: "Use to create, redesign or modernize a custom WordPress site or block theme from a visual reference: design in local HTML first, then convert to a theme fully editable in Gutenberg. Also use to replace Elementor, Divi, Astra or another page builder, or to diagnose a WordPress site that looks generic or that the client can't edit. A message starting with \"Site details:\" plus an image is this skill's brief."
---

# Claude to WordPress

Design in local HTML, where one iteration takes seconds, then convert the approved mockup into a block theme. The design lives in files, not in page content, and the client can edit everything without code.

## Two rules that come first

**Rule 0: design phase 2 as if phase 4 didn't exist.** Never drop an idea because it may be hard to convert to blocks. Doing so removes depth, overlap and movement one by one, and the result passes every check yet looks bland. If a component proves too rich to convert, decide that in phase 4, with the finished design in front of you.

**Rule 0b: the visual register belongs to the reference.** Freedom of technique is not freedom of style. Read these seven invariants off the reference and reproduce them:

| Invariant | What to read |
|---|---|
| 1. Type class | Serif or sans? How many families? Any italics? |
| 2. Color system | How many non-neutral colors? "No accent" is a valid answer. |
| 3. Light background | Cold white, gray, off-white, beige? |
| 4. Page structure | Full-width bands, or inset rounded blocks? |
| 5. Geometry | Corner radius, rotation, diagonals |
| 6. Dominant alignment | Centered or left headings? Symmetric grids? |
| 7. Density and scale | Many small elements or a few large ones? Body-to-heading ratio |

To change an invariant, **ask the client before coding and wait for the answer**. Thinking your version looks better is not a reason.

## The ten rules

1. Require a visual reference (image or URL). Without one, designs drift to the generic.
2. Never mock up without real photos.
3. Nothing goes to WordPress before the mockup is approved.
4. The home page is a page, never a template. Content in `front-page.html` can't be edited in the page editor.
5. Zero `core/html` blocks. Build with groups, headings, paragraphs and images.
6. Images live in the media library and their blocks carry the attachment `id`. In patterns and templates, image blocks stay empty. See the `wp-media-images` skill.
7. Interactive variants (tabs, selectors) all exist in the page; the script only toggles a class.
8. No third-party theme underneath the design.
9. Accept the work in the editor, not only on the front end.
10. Measure pixel fidelity by comparing computed styles; don't judge it by eye.

## Phases

Don't start a phase until the previous one's exit is met. Read the matching section of `references/phases.md` before each phase.

| Phase | Exit |
|---|---|
| 0. Preparation | Project folder in the user's working directory |
| 1. Brief | Design plan announced; any invariant question answered |
| 2. Mockup | Home page HTML passes the register gate and the client approves it |
| 3. Inner pages | All pages, shared CSS and JS |
| 4. Block theme | Complete theme, still offline |
| 5. Deployment | Backup taken, theme and content on the site |
| 6. Acceptance | All five gates pass, otherwise back to phase 4 |

## Brief

```
Site details:
[Name]
[Activity]
[Description]
[Contact]

Pages:
Home
[...]

Reference:
Image attached
```

If the image is missing, ask for it. Otherwise don't ask about what the brief leaves out: write content from the activity and description, reuse the name and contact exactly, and use Unsplash photos unless some are supplied. The only mandatory questions are changes to an invariant.

## Design direction

With a reference, treat these as questions to ask it. Without one, they are requirements:

- One element dominates the page.
- The strong color covers real area, not two thin bands.
- Neighboring sections differ in scale, width, alignment or density.
- At least one element breaks out of its container.
- A characterful typeface carries real content.
- The concept is visible without an explanation.

Copying a reference's section order while replacing its surface is the most common failure. Before showing a mockup, open the reference and the screenshot **side by side** and complete the register gate in `references/phases.md`.

## Conversion principle

Copy `assets/starter-theme/` into `themes/<slug>/`. Put the mockup's CSS classes on the blocks with `className`, use `"layout":{"type":"default"}` on every group, and leave flex and grid to the stylesheet.

## Not covered by native blocks

Tell the client early: forms need Contact Form 7 through `core/shortcode`; WooCommerce brings its own templates; the multilingual plugin must be chosen before phase 4; images still need a compression pass.

## Files

| File | When |
|---|---|
| `references/phases.md` | Before each phase: commands, deployment steps, gate scripts |
| `references/gutenberg-blocks.md` | Throughout phase 4 |
| `references/pitfalls.md` | When something unexpected happens |
| `scripts/serve.js` | Phase 2: local server without dependencies |
| `scripts/wp.sh` | Phase 5: call the site's MCP endpoint over HTTP |
| `assets/starter-theme/` | Phase 4: theme to copy |
