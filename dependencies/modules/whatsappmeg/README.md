# WhatsApp Chat by MEG Venture

**Version 1.0.0** · PrestaShop 1.7.0 – 9.x · PHP 5.6+ · no override · no external service · free

A floating WhatsApp button, an "Ask on WhatsApp" button on product pages and a widget for CMS pages.
A click opens a plain `https://wa.me/` link with a pre-filled message. The module loads no third-party
script, sets no cookie, stores no visitor data and sends nothing to any server of its own.

## What it does

- **Floating button** at the bottom right or left, round or with a label, with its own colour, size and offsets.
  With more than one agent, or when the panel is set to always, a click opens a small panel that lists the agents.
- **Greeting bubble** next to the button (off by default), shown after a delay and dismissed with a cross.
- **Product page button** ("Ask on WhatsApp"), placed next to the add-to-cart button or in the additional
  information block. The message can use the product name, link and reference.
- **CMS widget**: `{widget name='whatsappmeg' label='...' message='...' agent=2}` in a CMS page, a custom
  HTML block or a theme template. All three parameters are optional.
- **Multiple agents**, each with name, role, photo, phone number, a message per language, an order and an
  on/off switch.
- **Working hours**: one global weekly schedule plus an optional schedule per agent, checked in the visitor's
  browser against the time zone you choose. Outside the hours the module can ignore the hours, show a note,
  or hide the button. Offline agents can be listed with an Offline tag or left out.
- **Page and device selection**: show the floating button on any combination of home, category, product,
  CMS, search, cart, checkout, account and other pages, and on all devices, desktop only or mobile only.
- **Message placeholders**: `{page_title}`, `{page_url}` and `{store_name}`; on the product button also `{product_name}` and `{reference}`.
- **Cookie consent**: when the free MEG Venture eucookie module is active and the option is on, the button
  appears only after the visitor accepted cookies.
- **Nine languages** in the back office and on the front: English, Turkish, French, Spanish, German,
  Italian, Dutch, Polish, Portuguese. Texts that visitors read are entered per language.
- **Diagnostics tab**: checks the destination number, the agents, the hours, the colour contrast, the cookie
  consent setting and the environment, and tells what to fix.
- **Agent CSV import and export**, with a check-only run and a per-row error list.
- Works with the Classic and Hummingbird themes; multistore aware (settings and agents are kept per shop).

## Install

1. Back office, Modules, Module Manager, Upload a module, choose `whatsappmeg-1.0.0.zip`.
2. Open the module's configuration page. Enter the default WhatsApp number in international form
   (for example `+90 532 123 45 67`) or pick a default country code and write the number without it.
3. Save. The floating button appears on the shop straight away; add agents in the Agents tab if you want a list.

## Configuration

| Tab | What it holds |
|---|---|
| Settings | number, default country, pre-filled message, floating button (side, offsets, size, colours, label, panel, delay), pages, devices, greeting bubble, product page button, cookie consent |
| Working hours | time zone, global weekly hours, offline behaviour, note shown when offline |
| Agents | add, edit, switch on or off, delete; photo (cropped to a square) |
| Import and export | download all agents as CSV, a sample file, or import a file |
| Diagnostics | the checks listed above |

A number is accepted with spaces, dashes, brackets, `+` or `00`; it is stored as digits only. A number that
starts with a single leading `0` takes the default country code.

### Working hours format

One text per day, `HH:MM-HH:MM`, several ranges separated by commas (`09:00-12:00, 13:00-18:00`). An empty
day means closed. A range that ends after midnight (`22:00-02:00`) continues on the next day.

## Agent CSV

Columns: `agent_id, name, phone, avatar, is_active, sort_order, shop_id, hours_mode, hours_mon .. hours_sun,
role_<iso>, message_<iso>` (one `role_` and one `message_` column per language of the shop). A row with an
`agent_id` updates that agent and changes only the columns present in the file; a row without one creates an
agent. A row with a problem is skipped and listed, the others are imported. `shop_id` 0 means all shops. The
`avatar` column is the name of a file that is already in the photo folder.

## Compatibility notes

- The product button uses `displayProductActions` (add-to-cart area) or `displayProductAdditionalInfo`. A
  custom theme without these hooks needs the widget instead; the Diagnostics tab warns about it.
- With CSS and JavaScript combining on, clear the cache once after installing or updating
  (Advanced Parameters, Performance).
- Working hours are evaluated in the visitor's browser, in the time zone you set, using the visitor's device
  clock. A visitor whose device clock is wrong sees the wrong open or closed state.

## Security notes

- Every form of the configuration page carries a token of the module, checked on top of the PrestaShop admin token;
  a request without it changes nothing.
- Agent photos are decoded and saved again as 160 x 160 JPEG files with a random name in `img/whatsappmeg/`; the
  folder gets an `.htaccess` that refuses to run scripts. Apache and LiteSpeed read it; on **nginx** add the same rule
  to the server block:

```nginx
location ~* ^/img/whatsappmeg/.*\.(php[0-9]?|phtml|phar|pht|pl|py|cgi|sh|shtml)$ {
    deny all;
}
```

## Uninstall

Removes its settings, its agent tables and the agent photos folder (`img/whatsappmeg/`).

## Licence

Proprietary, all rights reserved to MEG Venture. Free to install and use.
