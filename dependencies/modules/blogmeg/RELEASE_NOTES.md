# Blog - Posts, Categories, Tags, Authors and Comments — Release notes

_Only customer-relevant changes are listed. Internal refactoring, tests and housekeeping are omitted._

## 1.0.3 — 2026-12-13

### Fixed
- Home page block "From our blog" on Hummingbird (PrestaShop 9 default theme) and other themes whose home zone is edge-to-edge: the block now has the same width, centring and side margins as the neighbouring blocks (featured products, best sellers). Before, the cards started at the left edge of the browser window and "All posts" sat in the middle of the window, far right of the cards
- The cards of the home page and product page blocks fill the row: 1 column on phones, 2 on tablets, 3 or 4 on computers depending on the number of posts (4 posts = 4 columns, 3 = 3, 2 = 2). Before, the grid kept empty columns on the right (up to 7 columns for 3 posts on a wide screen). Cards of a row have the same height
- Inside a theme container (Classic, its children, product page) the block keeps the container's width without adding a second side margin, whatever the hook it is shown in
- The block title and "All posts" follow the theme: centred title and "All posts" at the right edge under the cards on Classic, title on the left and "All posts" centred on the Hummingbird home page; the spacing above and below matches the other home page blocks

## 1.0.2 — 2026-12-09

### Improved
- Comment form: required fields carry an asterisk and their labels use the theme's label classes; the consent checkbox is the theme's `form-check`. Colours of messages and errors follow the theme (`--bs-danger` / `--bs-success`) instead of fixed values
- Each field is checked before sending (name, e-mail, comment, consent); the message appears right under the field, is linked to it (`aria-describedby`, `aria-invalid`), is announced to screen readers and moves the focus to the first field to correct. Server answers are shown under their fields the same way
- The send button shows "Sending..." and is locked while the comment is sent; it is released again after a back / forward navigation
- The e-mail field opens the e-mail keyboard on phones. Search box and comment controls are at least 44 px high

## 1.0.1 — 2026-11-29

### Fixed
- Every back-office form, action link and bulk action of the blog (posts, categories, authors, comments, settings, import tools) carries a token of the module, checked on top of the PrestaShop admin token; a request without it changes nothing. PrestaShop 9.0 ran a module's configuration page for a request without a valid admin token
- PHP 5.6: an error while loading the MEG Venture news block on the configuration page was not caught
