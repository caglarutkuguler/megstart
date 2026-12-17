# MEG Start, Classic edition

**Version:** 1.0.0

Version 1.0.0 · PrestaShop 1.7 and 8 · child theme of Classic

A free, general-purpose storefront theme from [megventure.com](https://megventure.com)
for shops that run PrestaShop 1.7 or 8. It restyles Classic, the theme those
versions ship with. For PrestaShop 9.1 use the Hummingbird edition on the `main`
branch.

## Requirements

- PrestaShop 1.7 or 8 with the Classic theme present in `themes/classic`.
- Tested on PrestaShop 1.7.8.11 (PHP 7.4) and 8.2.0 (PHP 8.3).

## What it changes

- One stylesheet, `assets/css/megstart.css`, loaded after Classic's. Its first part
  repeats every Classic rule that uses Classic's accent colour with the scheme
  colour instead; the rest draws the ink header strip, the shelf line under
  product pictures and the opening band of the home page.
- One font, Figtree (variable, 28 KB, served from the theme folder, SIL Open Font
  License in `assets/fonts/OFL.txt`). No request to a font service.
- No template is overridden and no JavaScript is added.
- Home page: your custom text opens the page and six featured products stand
  under it on one shelf, followed by questions and answers and the blog.

## What turning the theme on does to the home page

The home page hook is set to Custom text, Featured products, Product FAQ and Blog.
Every other module leaves the home page: the image slider and the banner, and on
PrestaShop 8 also New products, Best sellers and Specials. Those three can be
put back in the **Home page** step of the setup wizard, the others under
**Design > Positions**. No other hook is changed.

## Modules that come with the theme

All free. Importing the theme copies them to the shop's `modules` folder, and
turning the theme on installs them.

| Module | Folder | Version |
| --- | --- | --- |
| MEG Theme Settings | `megthemesettings` | 1.2.0 |
| Blog | `blogmeg` | 1.0.3 |
| Product FAQ and Customer Questions | `megfaq` | 1.4.1 |
| Quote Request Pro | `priceandorder` | 2.1.8 |
| WhatsApp Chat | `whatsappmeg` | 1.0.2 |
| Smart Scroll Buttons | `backtotopmeg` | 2.2.3 |
| Price Alert | `pricealertmeg` | 1.0.3 |
| Social Share Buttons | `socialpower` | 3.1.2 |
| Report an Issue | `reportbrokenlink` | 4.2.2 |

A shop that already has one of these modules gets its files replaced by the
version in the theme package.

## Setup wizard

After **Use this theme**, the theme page shows a line with the link **Complete
the setup**. It opens MEG Theme Settings, where six short steps pick the
colours, switch the theme's modules on or off, fill in their first settings
(WhatsApp number, quote address, questions on the home page and so on), set
the home page's opening text (HTML allowed, filtered through an allow list) and shelves, and offer the optional megventure.com
connection. Every step can be opened again later under **Modules > MEG Theme
Settings > Configure**. The wizard makes no request outside the shop.

## Colour schemes

Market, harbour and violet. Choose one in the first step of **MEG Theme Settings**. Without that
module the theme uses the market scheme.

## Installing

**Design > Theme & Logo > Add new theme**, choose the zip, then **Use this theme**
on MEG Start. The zip is about 1.5 MB; a server whose PHP upload limit is 2 MB or
less needs the limit raised, or the `megstart` folder copied to `themes/` by FTP.
