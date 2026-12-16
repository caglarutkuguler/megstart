# Price Alert — Release notes

_Only customer-relevant changes are listed. Internal refactoring, tests and housekeeping are omitted._

## 1.0.2 — 2026-11-29

### Fixed
- Every form of the configuration page (settings, run now, test e-mail, delete) carries a token of the module, checked on top of the PrestaShop admin token; a request without it changes nothing. PrestaShop 9.0 ran the configuration page for a request without a valid admin token

## 1.0.1 — 2026-11-28

### Fixed
- A visitor who is not signed in could change or re-arm somebody else's confirmed alert (mode, target price, currency) by typing that address, and the answer showed whether the address already had an alert. Such alerts are now left unchanged, and the form answers exactly as for a new alert; the same answer is given when the address reached its alert limit
- The form token is bound to the signed-in customer, so another website cannot create alerts in a customer's name through their browser
- PrestaShop 1.7.0: the alert form now appears on product pages; it never did on this version
- Classic theme: the labels of the form were aligned to the right

## 1.0.0 — 2026-11-28

### New
- First release: price-drop and target-price alerts, double opt-in, combination-aware checks, cron (URL and CLI), 9-language e-mails, My Account page, back office grid with statistics and CSV export, psgdpr export and delete, honeypot and rate limits, diagnostics tab
