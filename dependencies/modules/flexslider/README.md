# Hero Slider — Full-Width Homepage Banner and Video

A modern, responsive full-width slideshow for your PrestaShop home page. Show
banners, promotions and **videos** with headlines and call-to-action buttons —
with a fade or slide transition, autoplay, an optional Ken Burns zoom, and slides
per language. **No jQuery, no bundled slider library, works with any theme.**

- **Module:** `flexslider`
- **Version:** 2.1.0
- **Compatibility:** PrestaShop 1.7, 8 and 9
- **License:** Academic Free License (AFL 3.0)

---

## Features

- **Image _and_ video slides.** Paste a YouTube or Vimeo link on any slide to
  add a play button; the video opens in an elegant lightbox over your shop —
  finally delivering on the old module's "can play videos" promise.
- **Promotion overlays.** Each slide can carry a headline, a line of text and a
  call-to-action button, aligned left, centre or right. Leave them empty for a
  plain banner.
- **Fade or slide** transition, with autoplay, adjustable slide duration, loop,
  navigation arrows and dots, and pause-on-hover.
- **Full-browser-width** option — edge to edge, scrollbar-aware so it never adds
  a phantom horizontal scrollbar (no fragile "insert before the container" hack).
- **Attach to header** — optionally remove the empty gap the theme leaves above
  the slider so a top hero sits flush under the header.
- Optional **Ken Burns** slow-zoom effect and a **fixed-height** mode that crops
  every slide to the same height.
- **Slides per language**, or once for **all languages**.
- **Pick where it shows right on the configuration page** — home page, top of
  every page, or footer — with no trip to Design → Positions. Also available as
  a `{widget name='flexslider'}` tag for any theme template.
- **Touch swipe, keyboard arrows, ARIA roles** and full `prefers-reduced-motion`
  support (autoplay and the zoom are disabled for visitors who ask for less
  motion).
- Works **without JavaScript**: the first slide and all links still render.

## Quick start

1. Install the module.
2. Open its configuration page.
3. Under **Slides**, pick a language tab (or **All languages**) and upload your
   first image. Wide images (at least 1600 px) look best.
4. Optionally add a headline, some text, a button, a link, or a YouTube / Vimeo
   video link.
5. Under **Display settings**, choose fade or slide, autoplay speed, arrows,
   dots, full width, height and caption alignment.
6. Under **Where to show the slider**, turn on the home page (or top / footer).
   It ships on the home page.

## Settings

| Setting | What it does |
|---|---|
| Transition | Fade (cross-fade) or Slide (horizontal). |
| Autoplay / Slide duration | Advance automatically; duration is milliseconds per slide (1000–30000). |
| Loop | Return to the first slide after the last one. |
| Navigation arrows / dots | Show side arrows and/or clickable dots. |
| Pause on hover | Stop autoplay while the pointer is over the slider. |
| Ken Burns zoom | Slow zoom on the active image (needs a fixed height). |
| Full browser width | Stretch the slider edge to edge. |
| Attach to the header | Remove the theme's empty gap above the slider so it sits flush under the header (top hero). |
| Slider height (px) | 0 = follow the image; a fixed value crops every slide to the same height. |
| Caption alignment | Left, centre or right. |
| Where to show the slider | Home page / top of every page / footer. |

Per slide you can set: image, headline, text, button label, link URL, "open in
new tab", a YouTube/Vimeo video link, alt text, and visibility.

## Upgrading from 1.3.x

Upgrading is automatic. On first load of 2.0.0 the module:

- creates its new table and moves every slide and setting across;
- keeps your existing slide image files exactly where they are (the `front_` /
  `admin_` thumbnails in `uploads/thumbs/`);
- maps the old global "multi-language" switch — if it was **off**, your
  default-language slides become **All languages** slides so they keep showing
  to everyone; if it was **on**, each language keeps its own set;
- carries over your animation (fade/slide), loop and control-nav choices, keeps
  the slider full-width to match 1.x, and turns autoplay on;
- removes the two legacy tables and deletes the old jQuery FlexSlider library,
  the icon font, the admin image sprites and the backward-compatibility shims.

No manual steps are needed. Slides whose original file name used characters
beyond letters, digits, `-` and `_` may need re-uploading.

## Troubleshooting

These were **manual instructions** in 1.x; 2.0.0 turns most of them into
automatic checks shown in the **Status** panel on the configuration page.

- **The slider doesn't appear.** It only renders when at least one *visible*
  slide exists for the current language (or under All languages), and when the
  module is attached to a position. The Status panel tells you which is missing.
- **403 / images not displaying.** The uploads folder must be writable. Set
  `modules/flexslider/uploads` and its `thumbs` sub-folder to `755`. The Status
  panel flags this automatically.
- **Two sliders on the home page.** PrestaShop ships its own "Image slider"
  (`ps_imageslider`) on the home page. Disable one of the two. The Status panel
  warns when both are active.
- **A slide shows "image missing" in the admin.** Its image file is gone from
  `uploads/thumbs/`. Edit the slide and upload the image again.
- **The video link is rejected.** Only YouTube and Vimeo links are recognised
  (e.g. `youtu.be/…`, `youtube.com/watch?v=…`, `vimeo.com/…`). Leave the field
  empty for an image-only slide.
- **Ken Burns does nothing.** It needs a fixed **Slider height** so there is
  room to zoom into; with height 0 (automatic) it is skipped.

## What changed since 1.x (and why)

1.x concatenated `Tools::getValue()` straight into `INSERT`/`UPDATE` statements
(SQL injection) and passed the uploaded file name to `unlink()`/`rename()` (path
traversal). 2.0.0 stores every slide through an ObjectModel (bound and escaped
by the core) and only ever handles image names it generated itself. The bundled
jQuery FlexSlider library, the icon font and ~50 admin sprite images are gone,
replaced by one small dependency-free script and a stylesheet. The old
`hookHeader` that printed markup into `<head>` and the JavaScript that dragged
the slider in front of `section#wrapper` are replaced by the standard
`WidgetInterface` and `actionFrontControllerSetMedia`.

## Multistore

With PrestaShop multistore turned on, slides belong to one shop each: every shop
shows only its own slides, and slides are added, edited, hidden, moved and
deleted while a single shop is selected in the shop selector. In the **All
shops** or a shop-group context the configuration page shows a notice and refuses
slide changes, so a slide can never be written into the wrong shop. The display
settings (transition, speed, height and so on) are normal PrestaShop settings:
a value saved in the All shops context becomes the default for every shop that
has none of its own.

- Upgrading to 2.1.0 gives the existing slides to the default shop and, when more
  than one shop exists, copies them to every other shop, so each shop keeps
  showing what it showed before. A shop created later starts without slides.
- Copied slides share one image file. Deleting or replacing an image removes the
  file only when no other slide still uses it.
- With a single shop nothing changes and no notice is shown.

## Uninstall

Uninstalling removes the module, its settings, its database table and all
uploaded slide images.

## Credits

© 2019–2026 MEG Venture. The "Ken Burns" and cross-fade effects are plain CSS;
no third-party slider library is used.
