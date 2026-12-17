# Changelog

All notable changes to the Hero Slider module are documented here.

## 2.1.0

### Added

- Multistore support. Each shop now has its own slides and shows only those. Slides are managed while a single shop is selected; in the All shops or shop-group context the configuration page explains this and refuses slide changes.
- On upgrade, existing slides are kept for the default shop and, if you run more than one shop, copied to every other shop so nothing disappears from any storefront.
- A slide image is deleted from disk only when no slide in any shop still uses it.

## 2.0.4

### Added

- The configuration page links to the free MEG Venture Updates module, which installs updates for this module in one click. The line is hidden once that module is installed.

## 2.0.3

### Added

- Added a small "You might also like" promo widget to the configuration page — pulled live from megventure.com's own Promo Ads pool, showing a few other MEG Venture modules (including the new free MEG Venture Updates module). Fails silently if unreachable; never affects this page's own settings.

## 2.0.2

### Fixed

- Configure actions (positions, options, add / edit / delete / toggle / move)
  now require HTTP POST, so a forged GET link cannot delete slides or rewrite
  hero settings while an employee is logged in.
- Slide links must be a web address (http or https) or a path on your own
  site. Script links such as javascript: are refused, because HTML escaping
  alone does not stop them.

## 2.0.1

### Fixed

- **Fatal error on newer PrestaShop cores.** `implements WidgetInterface` resolves against the global namespace, but newer cores ship the interface only as `PrestaShop\PrestaShop\Core\Module\WidgetInterface` with no global alias, so the module died with `ClassNotFoundError` on those shops. Whichever name the shop provides is now aliased to the global one before the class declaration.

## 2.0.0

### Added
- **Video slides**: paste a YouTube or Vimeo link to add a play button that
  opens the video in a lightbox. (1.x advertised video support but never
  implemented it.)
- **Promotion overlays**: per-slide headline, text and call-to-action button
  with left/centre/right alignment.
- **Fade or slide** transition, autoplay with adjustable duration, loop,
  navigation arrows, navigation dots, pause-on-hover.
- **Full-browser-width** option using CSS, scrollbar-aware (subtracts the
  measured vertical scrollbar width so it never adds a phantom horizontal
  scrollbar).
- **Attach to header** option that removes the theme's empty gap above a top
  hero by measuring it and pulling the slider up (no global theme overrides).
- **Ken Burns** zoom effect and a **fixed-height** cropping mode.
- **Status panel** on the configuration page with live readiness checks
  (image library, folder permissions, at least one visible slide, position
  attached, conflicting PrestaShop Image slider module).
- **Position picker** on the configuration page (home / top / footer) and a
  `{widget name='flexslider'}` tag.
- Touch swipe, keyboard navigation, ARIA roles, respect for the visitor's
  reduced-motion setting, and lazy loading of off-screen slides.
- Turkish translation; regenerated English translation.
- `upgrade/upgrade-2.0.0.php` migrating 1.x data and deleting legacy files.

### Changed
- Rebuilt from scratch and renamed from “Responsive Full Width Image Slider”
  to “Hero Slider — Full-Width Homepage Banner and Video”.
- Slides are stored the standard PrestaShop way, and every uploaded image
  passes through one hardened image handler.
- The slider is now rendered in place as a standard PrestaShop widget,
  instead of being printed into the page head and moved by a script.
- Configuration page redesigned: tutorial, status checks, settings and a
  per-language slide manager with inline editing, reordering and show/hide.
- One slide table plus the shop's standard settings replaces the two
  hand-rolled tables of 1.x.

### Fixed
- **SQL injection**: 1.x built `INSERT`/`UPDATE` strings from `Tools::getValue()`
  with no escaping on title, url, caption and the slide id.
- **Path traversal**: 1.x used the browser-supplied file name when deleting
  or renaming files, so a crafted upload name could reach outside the upload
  folder.
- **Untrusted image type**: 1.x ran `ImageManager::isRealImage()` on the
  browser-declared name/MIME instead of the bytes on disk.
- **Broken video promise**: the module name and description claimed video
  playback that no code provided.
- **Fragile full-width hack**: `hookHeader` printed the slider into `<head>` and
  JavaScript moved it in front of `section#wrapper`; a broken
  `views/js/front/jquery.flexslider.js` path in `hookFooter` pointed at a file
  that never existed.
- **Dead admin JavaScript**: relied on `$.browser` (removed in jQuery 1.9) and a
  100 ms polling `setInterval` that never cleared.

### Removed
- The bundled jQuery FlexSlider v2.7.2 library (`jquery.flexslider.js`,
  `flexslider.css`), the FlexSlider icon font (`.eot/.svg/.ttf/.woff`), ~50
  admin theme sprite images and the sample images, the image-backed admin
  `style.css`, `adminslidertabs.js`, the `backward_compatibility/` shims, and
  the `de/es/hu/it/ro` translations.

## 1.3.4

Last legacy release (PrestaShop 1.5–1.6 era, jQuery FlexSlider based).
