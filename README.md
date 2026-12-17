# MEG Start

**Version:** 1.2.0

Version 1.2.0 · PrestaShop 9.1 · child theme of Hummingbird

A free, general-purpose storefront theme from [megventure.com](https://megventure.com).
It redraws Hummingbird, the theme that ships with PrestaShop 9.1: its own header,
product card, product page, category page, cart and footer, one font, and three
colour schemes.

## Requirements

- PrestaShop 9.1 with the Hummingbird theme present in `themes/hummingbird`
  (it ships with PrestaShop 9.1).

## The design

One rule runs through every page: ink outlines two pixels wide on everything
that can be pressed or typed in, and a thick ink line, the shelf line, under
everything that is for sale.

- Home page: opens with a hero (Hero Slider). The theme's own picture is the
  first slide until you replace it; your opening text is the introduction under it.
- Header: logo and a wide search field on the first row, departments on their
  own row under it, closed by an ink line.
- Type: Figtree everywhere, large tight headings.
- Buttons and fields: one height, one radius, no capitals. The main button is
  filled; every other button is white with an ink outline that fills on hover.
- Product card: picture on a tinted tile with a shelf line, name and price
  left-aligned.
- Product page: large title and price. Quantity is a minus button, the number and a plus
  button, each large enough to tap; it shares one row and one height with
  "Add to cart"; a button a module adds beside them takes the full width
  of the next row. Price alert, sharing and issue report are one row of links.
- Category page: filters under ink lines, square page numbers; on a phone the
  products come first.
- Cart: lines separated by ink rules; the order summary is a tinted card with
  a large total and a full-width checkout button.
- Footer: newsletter band in the scheme colour, footer under a shelf line.

## What it changes

- One stylesheet, `assets/css/megstart.css` (about 24 KB before compression).
  Hummingbird keeps its styles in cascade layers; this file sits outside them, so
  it wins over the parent theme without `!important`. PrestaShop merges it into
  the theme's single cached stylesheet, so the page loads no extra CSS file.
- One font, Figtree (variable, 28 KB, served from the theme folder, SIL Open Font
  License in `assets/fonts/OFL.txt`). No request to a font service.
- No template is overridden and no JavaScript is added.
- Home page: the image slider and the banner are taken off the home hook. The
  Custom text block is the opening band and six featured products stand under it
  on one shelf, as links without buttons. New products, best sellers, questions
  and answers and the blog follow.

## Modules that come with the theme

All free. Importing the theme copies them to the shop's `modules` folder, and
turning the theme on installs them.

| Module | Folder | Version | Where it shows |
| --- | --- | --- | --- |
| MEG Theme Settings | `megthemesettings` | 1.3.0 | Setup wizard, colour scheme |
| Hero Slider | `flexslider` | 2.1.0 | Home page hero: picture, headline, button |
| Blog | `blogmeg` | 1.0.3 | Home page (after posts are written), own pages |
| Product FAQ and Customer Questions | `megfaq` | 1.4.1 | Product page; home page, once a shared entry is published |
| Quote Request Pro | `priceandorder` | 2.1.8 | Button on every page |
| WhatsApp Chat | `whatsappmeg` | 1.0.2 | Every page, after a number is entered |
| Smart Scroll Buttons | `backtotopmeg` | 2.2.3 | Every page |
| Price Alert | `pricealertmeg` | 1.0.3 | Product page, customer account |
| Social Share Buttons | `socialpower` | 3.1.2 | Product page |
| Report an Issue | `reportbrokenlink` | 4.2.2 | Product page |

A shop that already has one of these modules gets its files replaced by the
version in the theme package. Switching to another theme turns all ten off;
switching back to MEG Start turns them on again.

## Installing

**Design > Theme & Logo > Add new theme**, choose the zip, then **Use this theme**
on MEG Start. The zip is about 1.7 MB; a server whose PHP upload limit is 2 MB or
less needs the limit raised, or the `megstart` folder copied to `themes/` by FTP.

## Setup wizard

After **Use this theme**, the theme page shows a line with the link **Complete
the setup**. It opens MEG Theme Settings, where six short steps pick the
colours, switch the theme's modules on or off, fill in their first settings
(WhatsApp number, quote address, questions on the home page and so on), set
the home page's opening text (HTML allowed, filtered through an allow list) and shelves, and offer the optional megventure.com
connection. Every step can be opened again later under **Modules > MEG Theme
Settings > Configure**. The wizard makes no request outside the shop.

## Colour schemes

Market, harbour and violet. Choose one in the first step of **MEG Theme Settings**, which comes with
the theme (`dependencies/modules/megthemesettings`). Without that module the theme
uses the market scheme.

## Not in this version

- PrestaShop 1.7 and 8 (they have no Hummingbird; a Classic-based edition is planned).
- A quote form as a home page section: Quote Request Pro shows as a button on
  every page.
