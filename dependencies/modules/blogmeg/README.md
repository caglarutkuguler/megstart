# Blog - Posts, Categories, Tags, Authors and Comments

**Version 1.0.3** · PrestaShop 1.7.0 – 9.x · PHP 5.6+ · no override · free

A blog that lives inside the shop: posts with cover images and scheduled
publishing, categories (nested), tags and authors, friendly URLs in every
language, structured data, an RSS feed, an XML sitemap, moderated comments,
products linked to posts and blog blocks for the home page, product pages and
the shop columns. Works with the Classic and Hummingbird themes and their child
themes, on desktop and mobile.

## Pages and addresses

All addresses sit under one prefix, `blog` by default (Settings > Blog
pages > Blog address). With friendly URLs on:

| Page | Address |
|---|---|
| Blog home (paginated with `?page=2`) | `/en/blog` |
| Post | `/en/blog/<post-slug>` |
| Category (posts of subcategories included) | `/en/blog/category/<slug>` |
| Tag | `/en/blog/tag/<slug>` |
| Author | `/en/blog/author/<slug>` |
| Search | `/en/blog/search?q=...` |
| RSS 2.0 feed | `/en/blog/rss` |
| XML sitemap (all languages, hreflang alternates, images) | `/en/blog/sitemap.xml` |

When the prefix is changed, the previous one (up to five) keeps answering with a
301 redirect to the same page under the new prefix. Without friendly URLs the
blog uses PrestaShop's `index.php?fc=module&module=blogmeg&controller=...`
addresses.

Slugs are per language. A post exists in a language when it has a slug there:
the default language always, any other language once a summary or content is
written in it (or a slug is typed). Opening a post with the slug of another
language (the language switcher keeps the old slug) redirects to the right slug,
or to the blog home when the post is not translated.

## SEO

- Meta title and description per post, category and blog home; the post title
  and the beginning of the text are used when empty.
- Canonical URL and hreflang alternates on every page (only the languages the
  post is written in). On early 1.7 cores, whose themes cannot print
  alternates, the module prints them itself.
- JSON-LD: `BlogPosting` (or `Article` / `NewsArticle`) with headline, images,
  dates, author, publisher with the shop logo, language, section, keywords and
  word count; `Blog` on listing pages; `ProfilePage` on author pages;
  `BreadcrumbList` unless the theme already prints one (themes of PrestaShop
  8.1+ do; setting *Breadcrumb structured data*).
- Open Graph `og:image` and `article:published_time` / `modified_time` on posts.
- Tag pages and search results are `noindex` (tag pages can be indexed with a
  setting); missing pages answer 404 with `noindex`.
- XML sitemap of the blog, and the blog pages are added to the sitemap of the
  PrestaShop module *Google sitemap* (gsitemap) when it is installed
  (hook `gSitemapAppendUrls`).

## Writing posts (Blog menu in the back office)

- **Posts**: title, slug, summary and content (TinyMCE editor of PrestaShop),
  cover image, main and other categories, tags, author, publication date and
  time (a future date schedules the post), enabled, featured, comments on/off,
  related products and related posts (search by name or reference, or type
  IDs), meta title and description, shop association. *Preview* opens drafts and
  scheduled posts with a signed link (`noindex`).
- **Categories**: nested, with description, meta fields, position and shop
  association. **Authors**: name, job title, biography, website (used in
  structured data), optional link to an employee. **Comments**: publish, mark as
  spam, edit or delete, one by one or in bulk.
- Cover images go to `img/blogmeg/` (outside the module folder). Uploads are
  checked by content (JPEG, PNG, GIF, WebP; at most 12 MB and 40 megapixels),
  written again by GD under a random name (at most 2400 px; GIF becomes PNG),
  and the folder gets an `.htaccess` that refuses to run scripts (on nginx,
  deny `.php` under `/img/` in the server configuration). The module
  writes copies 480, 800 and 1200 px wide (never upscaled) and, when the
  server's GD can, WebP copies of each; templates print a `<picture>` with
  `srcset`. *Diagnostics > Regenerate* writes them again.

### nginx

`.htaccess` files are read by Apache and LiteSpeed only. On **nginx** add the same protection for the image folder
to the server block:

```nginx
location ~* ^/img/blogmeg/.*\.(php[0-9]?|phtml|phar|pht|pl|py|cgi|sh|shtml)$ {
    deny all;
}
```

## Blocks

| Where | What | Setting |
|---|---|---|
| Home page (`displayHome`) | latest posts | on, 3 posts |
| Product page (`displayFooterProduct`) | posts the product is linked to | on, 3 posts; nothing shown when no post links the product |
| Left / right column of shop pages | latest, featured, categories or tags | off |
| Blog pages | own sidebar: search, categories with counts, latest posts, tag cloud | right |
| Theme templates | `{widget name="blogmeg" type="latest" limit="3"}` (`type`: latest, featured, categories, tags) | |

## Comments

Optional (globally and per post), moderated by default (comments of signed-in
customers can be published at once), with a required consent checkbox and an
optional link to the privacy page. Spam protection without third-party services:
a hidden field robots fill, a signed time token (sending faster than the minimum
seconds after the visitor starts typing is refused), at most one comment every
30 seconds per visitor address (only a keyed hash of the address is stored), a
link limit and a blocked-words list (both send the comment to Spam). The shop
receives an e-mail about each new comment (setting). With the official GDPR
module, comments are part of the customer data export and deletion.
Comment tokens are tied to the visitor's account and comments are accepted only
from the shop's own pages.

## Full-page cache

Blog pages print nothing that belongs to the visitor: the comment form asks the
comment endpoint for its token (and, for a signed-in customer, name and e-mail)
when the visitor starts typing, by POST, never cached. Pages can therefore be
kept by a page cache. A scheduled post appears on cached pages when their cache
expires.

## Import / Export

- CSV export and import of posts, one row per post and language (columns:
  `post_id, language, title, slug, summary, content, meta_title,
  meta_description, cover_alt, default_category, categories, tags, author,
  date_publish, active, featured, allow_comments, product_ids,
  related_post_ids, cover`). Import creates posts, or updates the post with the
  same `post_id`. Categories are matched by slug and must exist; authors are
  created when missing. Cover images are not part of the file.
- **SmartBlog**: when the `smart_blog_*` tables of the SmartBlog module are in
  the shop database, the import copies categories (with their tree), posts,
  tags, comments and cover images from `modules/smartblog/images/`. It only
  reads them and uses no SmartBlog code; columns are recognised by name and the
  unknown ones are listed. Each copied row is remembered, so the import can be
  run again and copies only what is new.

## Diagnostics

Configuration page > Diagnostics: tables, friendly URLs, a blog address that
collides with a shop page, image folder and GD/WebP, hooks, back-office menu,
theme structured data, Google sitemap and GDPR modules, posts published /
scheduled / drafts and the next publication, comments waiting, page cache
modules, SmartBlog tables.

## Multistore

Posts and categories are associated with shops; each shop has its own settings
(blog address included), lists, feed and sitemap. Comments belong to the shop
they were written in.

## Privacy

The storefront makes no request to any third party. The configuration page shows
a line about the free MEG Venture Updates module (a static link) and a small
"You might also like" block loaded from megventure.com.

## Uninstall

Deletes the blog tables, the settings, the back-office menu and the cover images
in `img/blogmeg/`.

## Tests

`php tests/ToolsTest.php`, `php tests/ImageTest.php` (GD), `php tests/Php56CompatTest.php`,
`php tests/TranslationCoverageTest.php` (no PrestaShop needed).
