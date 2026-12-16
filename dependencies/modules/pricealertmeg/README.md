# Price Alert (pricealertmeg)

**Version:** 1.0.0

Free PrestaShop module by MEG Venture. Visitors ask to be e-mailed when a product gets cheaper, either on any price drop or when it reaches a target price. Works on PrestaShop 1.7.0 to 9.x, with the classic and Hummingbird themes.

## Features

- "Notify me when the price drops" button on the product page, for guests (e-mail) and signed-in customers.
- Combination aware: an alert follows the combination the visitor was looking at, not the whole product.
- Double opt-in for guests (optional for customers). Confirm and unsubscribe pages use a POST button, so mail scanners cannot trigger them.
- Prices are checked for the currency, country and customer of each alert (specific prices, group prices and tax included).
- Cron: a module URL with a secret token, or `php cron.php` on the command line. Runs are locked, so two runs never overlap.
- Alert e-mails in English, Turkish, French, Spanish, German, Italian, Dutch, Polish and Portuguese, each with an unsubscribe link.
- "My price alerts" page in the customer account.
- Back office: overview and statistics, filterable alert grid, CSV export, sent-mail log, settings, diagnostics.
- GDPR: export and delete hooks for the psgdpr module; alerts also go when a customer is deleted.
- Spam protection: honeypot field, signed form token with minimum fill time, per-IP rate limit (IP stored only as a salted hash), per-address limits.
- Full-page-cache safe: the product page markup is the same for every visitor; price, e-mail and form token come from an AJAX call.
- No overrides. Settings use the `PAMEG_` prefix and are removed on uninstall.

## Install

1. Upload the zip in Module Manager, or copy the `pricealertmeg` folder to `modules/`.
2. Install the module and open Configure.
3. Add the cron call shown on the Cron tab to your server cron (about once an hour).

## Requirements

PrestaShop 1.7.0 or newer, PHP 5.6 or newer.

## License

Free to use. All rights reserved to MEG Venture.