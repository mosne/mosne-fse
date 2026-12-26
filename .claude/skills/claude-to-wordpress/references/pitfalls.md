# Pitfalls

Failures seen on real projects. No phase 6 gate can catch the first two.

## Design

**"This has nothing to do with my reference."** The section order was kept but the surface was replaced. The design requirements were applied as orders although a reference existed. Put the reference and screenshot side by side and realign the seven invariants, not the composition. Ask the client about anything that can't be realigned.

**Clean mockup, no enthusiasm.** Ideas were dropped because they looked hard to convert (rule 0). Check three things on the screenshot: can you name the dominant element, do neighboring sections differ, is the concept visible without explanation? Rework the composition (scale, rhythm, overlap) instead of making small fixes. Don't add a font or accent the reference lacks. If the reference is calm and uniform, the page should be too.

## Local server

**`EPERM: uv_cwd` or `Operation not permitted`.** macOS is blocking the current directory, not the served files. Start the server from `/tmp` with an absolute `ROOT`.

## Theme and blocks

**Components lose their style after conversion.** The DOM changed. Put the classes on the blocks with `className`.

**The page is about 300 px shorter and headings touch paragraphs.** The spacing reset is too broad. See "Resetting automatic spacing" in `gutenberg-blocks.md`.

**The home page can't be edited, or is missing from Pages.** `front-page.html` calls patterns directly. Create a real page, reduce the template to header + post-content + footer, and set it as the static home page.

**The mobile menu opens white on white.** Block CSS prints after `style.css`. See "Navigation" in `gutenberg-blocks.md`.

**The editor shows collapsed columns or vertical button text.** `assets/editor.css` is missing or not registered.

**Every image is broken after an update.** The pages point to theme files that are gone. Images belong in the media library: see the `wp-media-images` skill.

## Deployment

**Critical error after writing a theme option.** The option received the wrong type, such as an array instead of a string. Read the default before writing. To find the source, then retest in a new request:

```php
ob_start();
try { wp_head(); $r = 'ok'; }
catch (\Throwable $e) { $r = get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine(); }
ob_end_clean();
return $r;
```

**A CSS fix has no effect.** One of three caches is serving the old file. Compare the served `?ver=` and file with `curl`, then follow phase 5.7.

**404 on every page during tests.** The cache-buster is a reserved WordPress parameter such as `?m=1`. Use `?fresh=<n>`.

**A layout change takes minutes.** The design is being pushed into page content. Keep design in files; use page content only for content.

**Raw MCP calls over HTTP fail.** Send `initialize`, reuse the returned `Mcp-Session-Id` header, then send `notifications/initialized`. Replies may be event streams, so parse the `data:` line. `scripts/wp.sh` does all this.

## Measuring

**Black screenshots or 0 px heights.** Smooth scrolling is still moving. See "Measuring reliably" in `phases.md`.
