# Changelog

All notable changes to **MEG Theme Settings** (`megthemesettings`).

## [1.0.1] - 2026-12-16

### Added

- Each scheme colour is also sent as an `r,g,b` variable (`--meg-ink-rgb`, `--meg-primary-rgb`, `--meg-pop-rgb`, `--meg-tint-rgb`), so a theme can recolour the parts of Hummingbird that are built on `rgba()`.

## [1.0.0] - 2026-12-16

### Added

- Colour scheme choice for MEG themes, sent to the storefront as one inline rule of CSS variables. First theme: `megstart` with the schemes market, harbour and violet.
- Optional connection to megventure.com, started only by the **Connect to megventure.com** button. A shop already connected through MEG Venture Updates uses that connection.
- Optional listing on the megventure.com reference page. While connected, the back office reports the shop address, the active MEG theme and its version, the PrestaShop and PHP versions and the listing choice, at most once in seven days.
