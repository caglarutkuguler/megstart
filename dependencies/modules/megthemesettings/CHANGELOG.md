# Changelog

All notable changes to **MEG Theme Settings** (`megthemesettings`).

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
