# Changelog

All notable changes to **Quote Request Pro - Ask For a Custom Price** (`priceandorder`).

## 2.1.8

### Fixed

- **Installing this module in the same step as another MEG Venture module no longer stops with an error.** When two of our modules were installed in one request, for example by a theme that brings its modules along, PHP stopped with "Cannot declare class MegVentureReviewNudge". The class now has its own name in this module (`PriceandorderReviewNudge`). Settings and behaviour are unchanged.

## 2.1.7

### Changed

- The quote form uses the theme's own form styles (form-control, form-check, alert, card, btn btn-primary) in the side block and in the floating dialog, so it matches Classic, Hummingbird and their child themes. The module no longer sets its own red accent, borders or fonts; the floating button is the theme's primary button.
- The urgency choice is a proper group with a caption (fieldset / legend), and every radio button and checkbox has its own label.
- Name, e-mail, phone, address, town and destination fields tell the browser what they hold (`autocomplete`); e-mail, phone and quantity open the matching keyboard on phones.
- Each field is checked before sending; the message appears right under the field, is announced to screen readers and moves the focus to the first field to correct. The server now also answers with the field that is wrong, shown under that field.
- The send button is locked with a "Sending your request..." label while the request runs, so a double click sends one request.
- Controls are at least 44 px high. Stylesheet and scripts are versioned, and the update clears compiled templates and the combined CSS/JS cache.

### Fixed

- The server's answers (missing product description, invalid e-mail, missing name, consent not given) were shown in English in every shop language; they are now translated in all nine languages.

## 2.1.6

### Added

- With multistore active, the configuration page shows a notice in the All shops and shop group contexts, and refuses to save settings, change a request's status or delete a request there, because those belong to a single shop. Pick one shop in the shop selector to do them.

### Fixed

- Multistore only: opening the configuration page switched the back-office shop context to All shops and left it there for the rest of the request. The previous shop or group context is now restored, also after install.

### Changed

- The logo in the quote e-mails is now read explicitly for the shop the request was sent from, like the shop name and the sender address already were.

## 2.1.5

### Added

- The configuration page links to the free MEG Venture Updates module, which installs updates for this module in one click. The line is hidden once that module is installed.

## 2.1.4

### Security

- **Admin quote and settings actions ignored GET.** Toggle status, delete, and
  settings save now require `POST`. The Requests tab uses small POST forms
  instead of query-string links, so a crafted admin URL or browser prefetch
  cannot change or delete a request.
- **Promo image upload no longer trusts the filename suffix.** The file must
  be a real uploaded image (`is_uploaded_file`), pass an allowlisted client
  extension, and map to JPEG/PNG/GIF/WEBP via `getimagesize`; the stored
  extension comes from that map after `ImageManager::resize` re-encodes.
- **Promo upload folder denies PHP execution on Apache.** `views/img/uploads/`
  ships with an `.htaccess` (`php_flag engine off` + script extension deny,
  Apache 2.2/2.4). Install, upgrade to 2.1.4, configure, and upload all call
  `ensureUploadDirectory()` so the file is recreated if the folder is remade.
- **Storefront link and image URLs are HTML-escaped** in the quote form (and
  matching admin preview/dashboard URLs), so a merchant-saved `http(s)` value
  that contains a quote cannot break out of an `href`/`src` attribute.
- **Quote submissions must be POST.** A GET with `priceandorder_submit` is
  rejected.
- **Visitor fields cannot inject mail headers or HTML.** Single-line fields
  strip CR/LF/NUL; notification mail variables are HTML-escaped before send.

### Tests

- `tests/SecurityGuardsTest.php` — static guards for the fixes above.
- `tests/QuoteFieldLimitsTest.php` — CR/LF stripping and product LF keep.
- `TEST_CHECKLIST.md` — manual verification for 2.1.4.

## 2.1.3

Security hardening and stability improvements. Recommended for all shops.

This is a maintenance release: no feature changes and no configuration changes.
Existing settings and saved quote requests are kept, and the upgrade step runs
automatically when the module is updated.

## 2.1.2

### Fixed

- **A long phone number, address or town could lose the whole request.** The
  form's `maxlength` attributes are a convenience for the visitor, not a
  limit: anything posting straight at the module's own controller could send
  a field of any length. The row was then wider than its column, `ObjectModel`
  refused it, and the visitor was told to "please try again" while a genuine
  request went nowhere. Every posted string is now cut to the width of its own
  column before the row is built -- name and address and town and destination
  at 255 characters, phone and quantity at 64, the product description at 2000
  as before. The cut counts characters, not bytes, so accented and non-Latin
  text is not left half-written.
- **The phone field promised more than the column could hold.** Its
  `maxlength` said 70 where the column is 64.
- **A refused save left no trace.** When the row cannot be written, the
  failure is now recorded in Advanced Parameters, Logs with the shop and the
  e-mail address, instead of only showing the visitor a generic message.

### Tests

- `tests/QuoteFieldLimitsTest.php` - seventeen checks over the field limits:
  every column width, an untouched short value, tag stripping and trimming, a
  missing field, multi-byte text cut by characters and still valid UTF-8, and
  the form's own `maxlength` attributes measured against the columns. Plain
  PHP, no PrestaShop and no database.

## 2.1.1

### Fixed

- **Two lines of the Tutorial & Help tab showed a literal `&mdash;`.** The
  source strings and all eight translations spelled the dash as an HTML
  entity (the Dutch one as a broken `-mdash;`), and PrestaShop escapes module translations once more when it
  renders them, so the entity itself reached the screen instead of a dash.
  They now use the real character.

## 2.1.0

### Added

- A single review-request line on the module's own configuration page. It
  appears at the earliest 21 days after installing, asks once for a short
  review on megventure.com, and disappears forever after a click, a
  "No thanks", or three unanswered views. It makes no outbound request of any
  kind and stores nothing beyond three prefixed configuration values, which
  uninstalling removes.

## 2.0.7

### Fixed

- **Dashboard notification card overflowed in longer languages.** The
  "View quote requests" button had `flex: none` with `white-space: nowrap`
  in a single flex row alongside the message text, so on narrower dashboard
  columns (and with longer translated strings, e.g. French "Voir les
  demandes de devis") the button refused to shrink and forced the text into
  a one-word-per-line column while the button itself overflowed the card,
  overlapping neighboring dashboard widgets. The icon+text group and the
  button are now separate flex items that wrap onto their own line when
  there isn't room for both, and the button gets an `ellipsis` safety net
  for the rare case a translation is wider than the available column.

## 2.0.6

### Fixed

- **Upgrade could disable the module on shops still running a pre-2.0.1
  install.** The 2.0.1 upgrade step registered the Dashboard notification
  hook on `displayDashboardTop`, for which this class has never implemented
  a `hookDisplayDashboardTop()` method - `Hook::registerHook()` throws
  `PrestaShopModuleException` for that on `_PS_MODE_DEV_` shops, failing the
  upgrade step and disabling the module. `upgrade-2.0.2.php` already
  supersedes this (it unregisters `displayDashboardTop` and moves the
  notification to `dashboardZoneOne`, which the class does implement), so
  2.0.1's step is now a no-op. 2.0.2's own registration is also hardened to
  never let a live `registerHook()` call decide the step's success.
