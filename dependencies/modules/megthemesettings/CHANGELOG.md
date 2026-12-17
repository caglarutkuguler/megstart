# Changelog

All notable changes to **MEG Theme Settings** (`megthemesettings`).

## [1.3.0] - 2026-12-17

### Added

- When the theme brings Hero Slider and the shop has no slide yet, the theme's own picture (`assets/img/hero.jpg`) becomes the first slide, with a headline, a line of text and a button to the new products page, so the home page opens with a hero. It happens once per theme, on the first back office page after the theme is turned on, and only reads and writes files inside the shop. New key: `MTS_HERO_SEEDED`, removed on uninstall.
- Hero Slider leads the home page when the wizard reorders the home page blocks.

## [1.2.0] - 2026-12-17

### Added

- Home page step: a small picture of the home page shows where the opening text sits, drawn with the chosen colours.
- The heading and the text of the opening text accept HTML. An allow list keeps `strong, b, em, i, u, s, small, sub, sup, br, a` in a heading and also `p, ul, ol, li, h3, h4, blockquote` in a text; a link keeps a checked address only. Scripts, styles, frames, forms, pictures, every attribute and every comment are removed before anything is stored. `tests/HtmlTest.php` runs 60 attack strings through both fields.

### Changed

- A heading holds 300 characters and a text 3000, HTML tags included. A longer one is refused with a message instead of being cut.
- What was typed in the opening text fields stays in the form when the step is refused.

## [1.1.0] - 2026-12-17

### Added

- Setup wizard on the configuration page, in six steps: colours (with a preview of each scheme), the theme's modules (install, switch off, switch on), the first settings of those modules in one form, the home page (opening text, number of products on the first shelf, New products / Best sellers / Products on sale shelves), the optional megventure.com connection, and a summary.
- A one-line reminder with a link to the wizard on the theme page, the Module Manager and the dashboard while the active MEG theme has not been set up. It goes away when the setup is finished or the reminder is hidden. New hooks: `displayAdminAfterHeader`, `dashboardZoneOne` (PrestaShop 9 dashboard). New key: `MTS_WIZARD_DONE`, removed on uninstall.
- Translations of the back office texts: Turkish, German, Spanish, French, Italian, Dutch, Polish, Portuguese.

### Changed

- The colour scheme and the megventure.com connection are now wizard steps; they work as before. The wizard itself makes no request outside the shop.
- Updating from 1.0.x marks a shop that already runs a MEG theme as set up, so it sees no reminder.

## [1.0.1] - 2026-12-16

### Added

- Each scheme colour is also sent as an `r,g,b` variable (`--meg-ink-rgb`, `--meg-primary-rgb`, `--meg-pop-rgb`, `--meg-tint-rgb`), so a theme can recolour the parts of Hummingbird that are built on `rgba()`.

## [1.0.0] - 2026-12-16

### Added

- Colour scheme choice for MEG themes, sent to the storefront as one inline rule of CSS variables. First theme: `megstart` with the schemes market, harbour and violet.
- Optional connection to megventure.com, started only by the **Connect to megventure.com** button. A shop already connected through MEG Venture Updates uses that connection.
- Optional listing on the megventure.com reference page. While connected, the back office reports the shop address, the active MEG theme and its version, the PrestaShop and PHP versions and the listing choice, at most once in seven days.
