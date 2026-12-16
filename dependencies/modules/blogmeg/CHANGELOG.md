# Changelog

All notable changes to this module are documented here (Keep a Changelog format).

## 1.0.3 - 2026-12-13

### Fixed

- Home page block "From our blog" on Hummingbird (PrestaShop 9 default theme) and other themes whose home zone is edge-to-edge: the block now has the same width, centring and side margins as the neighbouring blocks (featured products, best sellers). Before, the cards started at the left edge of the browser window and "All posts" sat in the middle of the window, far right of the cards.
- The cards of the home page and product page blocks fill the row: 1 column on phones, 2 on tablets, 3 or 4 on computers depending on the number of posts (4 posts = 4 columns, 3 = 3, 2 = 2). Before, the grid kept empty columns on the right (up to 7 columns for 3 posts on a wide screen). Cards of a row have the same height.
- Inside a theme container (Classic, its children, product page) the block keeps the container's width without adding a second side margin, whatever the hook it is shown in.
- The block title and "All posts" follow the theme: centred title and "All posts" at the right edge under the cards on Classic, title on the left and "All posts" centred on the Hummingbird home page; the spacing above and below matches the other home page blocks.

### Notes

- Block markup: an inner wrapper with the theme container class (reset by front.css when an ancestor is already a container or row); grid column class from Blogmeg::widgetColumns(). No fallback width in front.css: Hummingbird puts its Bootstrap rules in cascade layers, which an unlayered module rule would override.
- The upgrade clears compiled templates and the combined CSS cache.
- New test: tests/WidgetLayoutTest.php.

## 1.0.2 - 2026-12-09

### Changed

- Comment form: required fields carry an asterisk and their labels use the theme's label classes; the consent checkbox is the theme's `form-check`. Colours of messages and errors follow the theme (`--bs-danger` / `--bs-success`) instead of fixed values.
- Each field is checked before sending (name, e-mail, comment, consent); the message appears right under the field, is linked to it (`aria-describedby`, `aria-invalid`), is announced to screen readers and moves the focus to the first field to correct. Server answers are shown under their fields the same way.
- The send button shows "Sending..." and is locked while the comment is sent; it is released again after a back / forward navigation.
- The e-mail field opens the e-mail keyboard on phones. Search box and comment controls are at least 44 px high.

## 1.0.1 - 2026-11-29

### Security

- Every back-office form, action link and bulk action of the blog (posts, categories, authors, comments, settings, import tools) carries a token of the module, checked on top of the PrestaShop admin token; a request without it changes nothing. PrestaShop 9.0 ran a module's configuration page for a request without a valid admin token.
- README: the nginx rule for the image folder, as the .htaccess file does on Apache.

### Fixed

- PHP 5.6: an error while loading the MEG Venture news block on the configuration page was not caught.

## 1.0.0 - 2026-11-28

### Added

- Blog with posts, nested categories, tags and authors, in every language of the shop and per shop in multistore.
- Friendly URLs under a configurable prefix (`blog` by default) for the blog home, posts, categories, tags, authors, search, RSS feed and sitemap; a previous prefix redirects (301) to the new one.
- Meta title and description, canonical URL and hreflang alternates on every page; JSON-LD BlogPosting (or Article / NewsArticle), Blog, ProfilePage and BreadcrumbList (only when the theme does not print one); Open Graph image and article dates on posts.
- Cover images resized to 480, 800 and 1200 px with WebP copies, printed with srcset.
- Scheduled publishing: a post with a future date appears by itself at that time; drafts and scheduled posts can be previewed with a signed link.
- Related products under a post and related posts on product pages; related posts under a post (chosen by hand, then by shared tags, then by category).
- Optional, moderated comments with replies, consent checkbox, privacy page link, e-mail notification, spam protection (hidden field, time token, rate limit, link limit, blocked words) and GDPR module export and deletion.
- Blocks: latest posts on the home page, latest / featured posts, categories or tags in the shop columns, a blog sidebar, and `{widget name="blogmeg"}` for theme templates.
- RSS 2.0 feed and XML sitemap with hreflang alternates and images; the blog pages are added to the Google sitemap module when it is installed.
- Search within the blog.
- Back office: Blog menu with posts, categories, authors and comments lists and forms (TinyMCE editor), settings, CSV export and import of posts, a read-only import from SmartBlog tables, and a diagnostics tab.
- Translations: English, Turkish, French, German, Spanish, Italian, Dutch, Polish, Portuguese.

### Security

- Comment tokens are tied to the signed-in customer and comments are accepted only from pages of the shop (Origin / Referer check), so another site cannot post a comment in a customer's name.
- Cover images are checked by content, limited to 12 MB and 40 megapixels, decoded and written again by GD (anything appended to the file is dropped), scaled to at most 2400 px, stored under random names, and the image folder gets an `.htaccess` that refuses to run scripts.
