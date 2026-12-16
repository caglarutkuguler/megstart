# Changelog

All notable changes to this module are documented here (Keep a Changelog format).

## 1.0.2 - 2026-11-29

### Security

- Every form of the configuration page (settings, working hours, agents, agent actions, CSV import) carries a token of the module, checked on top of the PrestaShop admin token; a request without it changes nothing. PrestaShop 9.0 ran the configuration page for a request without a valid admin token.
- The agent photo folder gets an .htaccess that refuses to run scripts; the README has the same rule for nginx.

## 1.0.1 - 2026-11-28

### Fixed

- PrestaShop 1.7.0 to 1.7.5: the Ask on WhatsApp button now appears on product pages; it never did on these versions. Their themes have no place under the add to cart button, so the button is shown in the additional information block instead.
- Classic theme on phones: the Ask on WhatsApp button next to the add to cart button was pushed past the screen edge (375 px); the row now wraps.
- The photo field offered WebP files that the upload then refused; it now offers JPEG, PNG and GIF only.

### Security

- Photos whose header declares more than 6000 pixels on a side are refused before decoding (a small file could otherwise exhaust the memory of the request).
- CSV export: cells that a spreadsheet would run as a formula (= + - @) get an apostrophe in front; the import removes it again.

## 1.0.0 - 2026-11-28

### Added

- First release. A floating WhatsApp button with an optional agent panel and greeting bubble, an "Ask on WhatsApp" button on product pages, and a widget for CMS pages. Every link is a plain wa.me link; the module loads no third-party script and sets no cookie.
- Several agents with photo, role, number and a message per language; working hours globally and per agent, with an offline note or hiding; page and device selection; message placeholders for the page title, address and shop name.
- The button waits for cookie consent when the MEG Venture eucookie module is active and the option is on.
- Diagnostics tab, and agent import and export as CSV with a check-only run.
- Nine languages: English, Turkish, French, Spanish, German, Italian, Dutch, Polish, Portuguese.
- Works with the Classic and Hummingbird themes on PrestaShop 1.7.0 to 9.x; multistore aware.
