# MEG Theme Settings

**Version:** 1.0.1

Version 1.0.1 · PrestaShop 1.7.0 – 9.x

Settings for the MEG themes sold on [megventure.com](https://megventure.com).
It comes with the theme and has two jobs: the colour scheme, and an optional
listing on the megventure.com reference page.

## Colour scheme

The configuration page shows the active theme and, when it is a MEG theme, its
colour schemes. The chosen scheme reaches the storefront as one inline `<style>`
rule with CSS variables (`--meg-ink`, `--meg-primary`, `--meg-pop`,
`--meg-tint`, and each again as `r,g,b` with the suffix `-rgb`). No file, no script and no request is added to the page.

Themes known to this version: `megstart` (schemes market, harbour, violet).

## megventure.com reference page

Nothing is sent to megventure.com until you click **Connect to megventure.com**
on the configuration page, sign in there and approve the shop. No password is
stored in the shop.

When MEG Venture Updates has already connected the shop, this module uses that
connection and shows no Connect button.

Once connected you can tick **List my shop on the megventure.com reference
page**. The listing applies while a MEG theme is active.

### What is sent, and when

While connected, the back office sends this to megventure.com at most once in
seven days, and once more when you press **Save and send**:

- the shop address;
- the name and version of the active MEG theme (empty when another theme is active);
- the PrestaShop and PHP versions;
- whether you asked to be listed.

Nothing about customers or orders is sent. The storefront never makes a request.

**Disconnect** removes this module's own connection and unticks the listing. A
connection made by MEG Venture Updates is managed in that module.

## Tests

```
php tests/SchemesTest.php
```
