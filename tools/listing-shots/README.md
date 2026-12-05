# Listing screenshots

How `.wordpress-org/screenshot-N.png` is built. Nothing here ships to users —
`/tools`, `/design` and `/screenshots` are all in `.distignore`.

The pipeline is: a local development site → raw captures → a layout page in the
banner's colours → the final 1600×1000 PNGs.

```
tools/listing-shots/make-shot-content.php   demo pages on the dev site
tools/listing-shots/auth-cookies.php        6-hour login cookies for admin screens
tools/listing-shots/capture.js              drives Chrome, writes screenshots/listing/*.png
tools/listing-shots/jobs.json               one entry per raw capture
design/screenshots.html                     the layouts, one per #hash
design/fonts/                               Jost (display) and Inter (text), both OFL
tools/render.js                             renders a layout to PNG
```

## Running it

The dev site must have PinSpot active and the demo images in its media library.
`PINSPOT_WP` points at the WordPress root; it defaults to the `pinspot-dev`
Local site on the original machine.

```sh
# 1. Isolate the site for capture: a temporary mu-plugin that loads only this
#    plugin and a default theme, gated on the X-Listing-Shots header.
#    Delete it when you are done — it is not a security boundary.

# 2. Demo pages, then cookies (cookies.json is a password while it lasts:
#    scratch only, never commit it).
php tools/listing-shots/make-shot-content.php
php tools/listing-shots/auth-cookies.php

# 3. Raw captures at 2x into screenshots/listing/ (gitignored).
node tools/listing-shots/capture.js tools/listing-shots/jobs.json
node tools/listing-shots/capture.js tools/listing-shots/jobs.json tooltip,zoom   # just these

# 4. The finals. One size for all of them.
for i in $(seq 1 14); do
  node tools/render.js "design/screenshots.html#$i" ".wordpress-org/screenshot-$i.png" 1600 1000 1
done
```

Then rewrite `== Screenshots ==` in `readme.txt` so caption N matches
`screenshot-N.png`, and **open every raw capture and every final PNG** before
pushing. Pushing `.wordpress-org/**` to `main` runs the assets workflow, which
syncs them to SVN without a version bump.

## Things that cost time once already

- **`wp_insert_post()` unslashes `post_content`.** Without `wp_slash()` the
  backslashes in `json_encode`'s `\uXXXX` escapes are eaten, so an emoji or a
  `£` silently breaks the whole block's attribute JSON and the page renders
  empty. `make-shot-content.php` slashes; keep it that way.
- **Opening a tooltip resets the zoom** (`view.js`), so the zoom capture must
  not click a marker afterwards.
- **Shape hotspots have no `.pinspot__marker`** — click `.pinspot__shape`.
- **Gutenberg selects on real pointer events and its canvas is an iframe**, so
  `element.click()` does nothing there. Use the `canvasClick` step, which works
  out the position in page coordinates and clicks with the mouse.
- **An `eval` step shares one global scope**, so `const t = …` in two steps
  throws. Wrap each in an IIFE.
- Check attachments exist on disk before using them; two in this library are
  rows in the database with no file.
