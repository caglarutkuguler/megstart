# MEG Theme Settings

**Version:** 1.3.0

Version 1.3.0 · PrestaShop 1.7.0 – 9.x

Settings for the MEG themes sold on [megventure.com](https://megventure.com).
It comes with the theme and has three jobs: a setup wizard, the colour scheme,
and an optional listing on the megventure.com reference page.

## Setup wizard

When a MEG theme is turned on, the theme page, the Module Manager and the
dashboard show one line with a link, **Complete the setup**, until the wizard
is finished or the reminder is hidden. The wizard is the module's
configuration page and stays there afterwards; every step can be opened and
saved again at any time.

1. **Colours.** The theme's colour schemes, each with a small preview.
2. **Modules.** The modules the theme brought, with their state. A module can
   be installed, switched off or switched on. PrestaShop's own `ps_` modules
   are not listed.
3. **Module settings.** The settings a new shop needs first, in one form:
   - WhatsApp Chat: number, floating button, button on product pages;
   - Quote Request Pro: recipient addresses, floating button;
   - Product FAQ: questions on the home page, how many, ask-a-question form;
   - Smart Scroll Buttons: back to top, scroll to bottom;
   - Social Share Buttons: product pages, floating bar;
   - Report an Issue: on or off.

   A module that is off shows no fields. Nothing is written when one value is
   wrong. Every module keeps its own settings page for the rest.
4. **Home page.** The opening text (a heading and a text per language,
   stored in the Custom text block module), with a small picture of the home
   page that shows where it sits: in the coloured band under the menu, above
   the first shelf. Then the number of products on the first shelf, and the
   New products, Best sellers and Products on sale shelves. A shelf whose
   module is not in the shop cannot be ticked. A text that holds markup the
   wizard would not write (pictures, classes, styles) was written on the
   Custom text block page; it is left alone unless the merchant asks to
   replace it.
5. **megventure.com.** The optional connection described below. The step can
   be passed without connecting.
6. **Summary.** What was chosen, a link to the shop, and **Finish setup**.

The wizard runs in the back office only. It adds nothing to the storefront and
makes no request outside the shop; the only request this module can make is
the megventure.com connection, after the Connect button.

Settings of other modules are written the way those modules write them:
`WHATSAPPMEG_PHONE`, `WHATSAPPMEG_FLOAT_ON`, `WHATSAPPMEG_PROD_ON`,
`MEGFAQ_ON_HOME`, `MEGFAQ_HOME_COUNT`, `MEGFAQ_ASK`, `BTTM_FRONT_ENABLE`,
`BTTM_FRONT_ENABLE_STB`, `SP_SHOW_PRODUCT`, `SP_SHOW_FLOATING`,
`REPORTBROKENLINK_ENABLED`, `HOME_FEATURED_NBR`, the quote module's settings
row and the Custom text block's text. They belong to those modules:
uninstalling MEG Theme Settings removes only its own `MTS_` keys.

## First hero slide

When the theme brings Hero Slider (`flexslider`) and the shop has no slide yet,
the theme's picture `assets/img/hero.jpg` becomes the first slide, with a
headline, a line of text and a button to the new products page. This happens
once per theme, on the first back office page after the theme is turned on.
The slide is an ordinary Hero Slider slide: change or delete it on that
module's page. Deleting it does not bring it back.

## HTML in the opening text

Both fields accept HTML, through an allow list (`classes/MtsHtml.php`):

- heading: `strong, b, em, i, u, s, small, sub, sup, br, a`;
- text: those and `p, ul, ol, li, h3, h4, blockquote`;
- a link keeps its `href` only, and only when it is `http(s)://`, `mailto:`,
  `tel:`, a path on the shop (`/...`) or an anchor (`#...`).

The input is parsed and written again from the parsed tree, so what is stored
is never the typed markup itself. Scripts, styles, frames, forms, pictures,
SVG and the like go with their content; any other unlisted tag loses its
markup and keeps its text; every attribute goes (event handlers, `style`,
`class`, `target`); comments go; text is escaped again. A heading holds 300
characters and a text 3000, tags included; a longer one is refused, not cut.
Text that is not UTF-8 is refused. PrestaShop's own check of the Custom text
block runs after that. `tests/HtmlTest.php` holds the attack strings.

## Colour scheme

The first wizard step shows the active theme's colour schemes. The chosen scheme reaches the storefront as one inline `<style>`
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
php tests/WizardTest.php
php tests/HtmlTest.php
```
