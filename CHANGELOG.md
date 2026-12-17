# Changelog

All notable changes to **MEG Start** (`megstart`).

## 1.2.0 - 2026-12-17

### Added

- Home page hero. Hero Slider 2.1.0 comes with the theme and leads the home page. The theme's own picture (`assets/img/hero.jpg`, drawn for the theme) with a headline, a line of text and a button is its first slide until it is replaced in Hero Slider. The opening text is now the introduction under the hero. A shop that already has slides keeps them; nothing is added there.
- MEG Theme Settings 1.3.0, which places that first slide once.

### Changed

- Quantity: a minus button, the number and a plus button side by side, each large enough to tap, on the product page and in the cart.
- Icon and label sit on one line and in the middle of every button.
- Cart: product pictures fill their tile; no empty strip beside them.

## 1.1.0 - 2026-12-17

### Changed

- The design now goes beyond colour. One rule runs through every page: ink outlines two pixels wide on everything that can be pressed or typed in, and a thick ink line under everything that is for sale.
- Header: the logo and a wide search field on the first row, the departments on their own row under it.
- Type: Figtree on every element, large tight headings.
- Buttons and form fields: one height, one radius, no capitals; the main button is filled, every other button is white with an ink outline.
- Product card: picture on a tinted tile with a shelf line, name and price left-aligned, a full-width "Add to cart" button.
- Product page: large title and price; quantity and "Add to cart" share one row and one height, and a module button beside them (WhatsApp) takes the full width of the next row instead of sitting half-aligned; price alert, sharing and issue report are one row of text links; description and details on a tinted band.
- Category page: filters and category list under ink lines, square page numbers; on a phone the products come before the category list and the quote form.
- Cart: lines separated by ink rules, the order summary in a tinted card with a large total and a full-width checkout button.
- Footer: newsletter band in the scheme colour across the window, footer under a shelf line.

### Fixed

- Figtree was not applied to body text: the theme's styles sat in a cascade layer that lost to the parent theme. They are now outside any layer.

## [1.0.0] - 2026-12-16

### Added

- First version: a child theme of Hummingbird for PrestaShop 9.1 with the shelf-line product cards, ink header strip and footer line, the Figtree font served from the theme, and three colour schemes read from MEG Theme Settings.
- Home page without the image slider and banner; the Custom text block is the opening band.
- Home page opening shelf: six featured products under the opening band, on one shelf line, without buttons.
- Eight free MEG modules in `dependencies/modules`: Blog, Product FAQ, Quote Request Pro, WhatsApp Chat, Smart Scroll Buttons, Price Alert, Social Share Buttons, Report an Issue. Product FAQ (1.4.0) and Blog are placed on the home page.
- All bundled modules are installed when the theme is turned on. Product FAQ 1.4.1, Quote Request Pro 2.1.8, Smart Scroll Buttons 2.2.3 and Report an Issue 4.2.2 are the versions that can be installed in one step with each other.
- Setup wizard in MEG Theme Settings 1.2.0: colours, modules, their first settings and the home page in six steps, offered by a link on the theme page after the theme is turned on.
