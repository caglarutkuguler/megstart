# Changelog

All notable changes to this module are documented here. The format follows Keep a Changelog.

## [1.0.3] - 2026-12-09

### Changed
- The price alert form on the product page uses the theme's own form styles (form-control, form-check, btn btn-primary), so it matches Classic, Hummingbird and their child themes; the panel no longer sets its own background, and message colours follow the theme.
- Each field is checked before sending (e-mail, target price, consent). The message appears right under the field, is announced to screen readers and moves the focus to the field. A target price must be a number above zero and below the current price; the server's answer about a field (e-mail, target price, consent) is shown under that field too.
- Required fields carry an asterisk; the e-mail field opens the e-mail keyboard on phones, the target price the decimal keyboard.
- The send button shows "Sending..." and is locked while the alert is saved.
- Controls are at least 44 px high; the stylesheet is versioned and the update clears compiled templates and the combined CSS/JS cache.

## [1.0.2] - 2026-11-29

### Security
- Every form of the configuration page (settings, run now, test e-mail, delete) carries a token of the module, checked on top of the PrestaShop admin token; a request without it changes nothing. PrestaShop 9.0 ran the configuration page for a request without a valid admin token.

## [1.0.1] - 2026-11-28

### Security
- A visitor who is not signed in could change or re-arm somebody else's confirmed alert (mode, target price, currency) by typing that address, and the answer showed whether the address already had an alert. Such alerts are now left unchanged, and the form answers exactly as for a new alert; the same answer is given when the address reached its alert limit.
- The form token is bound to the signed-in customer, so another website cannot create alerts in a customer's name through their browser.
- cron.php carries the standard PrestaShop file guard.

### Fixed
- PrestaShop 1.7.0: the alert form now appears on product pages; it never did on this version.
- Classic theme: the labels of the form were aligned to the right.

## [1.0.0] - 2026-11-28

### Added
- First release: price-drop and target-price alerts, double opt-in, combination-aware checks, cron (URL and CLI), 9-language e-mails, My Account page, back office grid with statistics and CSV export, psgdpr export and delete, honeypot and rate limits, diagnostics tab.