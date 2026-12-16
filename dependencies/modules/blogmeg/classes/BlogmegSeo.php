<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Builds schema.org JSON-LD and the XML documents (RSS 2.0, sitemap) from
 * plain arrays. No database or request access, so it is unit tested.
 */
class BlogmegSeo
{
    /**
     * BlogPosting / Article for one post.
     *
     * @param array $p keys: type, url, headline, description, images[], date_published, date_modified,
     *                 author_name, author_url, publisher_name, publisher_logo, publisher_url, language,
     *                 section, keywords[], word_count
     *
     * @return array
     */
    public static function postingJsonLd(array $p)
    {
        $type = (isset($p['type']) && in_array($p['type'], array('BlogPosting', 'Article', 'NewsArticle'), true)) ? $p['type'] : 'BlogPosting';
        $data = array(
            '@context' => 'https://schema.org',
            '@type' => $type,
            'mainEntityOfPage' => array('@type' => 'WebPage', '@id' => (string) $p['url']),
            'url' => (string) $p['url'],
            'headline' => BlogmegTools::cut((string) $p['headline'], 110),
        );
        if (!empty($p['description'])) {
            $data['description'] = (string) $p['description'];
        }
        if (!empty($p['images'])) {
            $data['image'] = array_values(array_unique(array_map('strval', (array) $p['images'])));
        }
        if (!empty($p['date_published'])) {
            $data['datePublished'] = (string) $p['date_published'];
        }
        if (!empty($p['date_modified'])) {
            $data['dateModified'] = (string) $p['date_modified'];
        }
        if (!empty($p['author_name'])) {
            $author = array('@type' => 'Person', 'name' => (string) $p['author_name']);
            if (!empty($p['author_url'])) {
                $author['url'] = (string) $p['author_url'];
            }
            $data['author'] = $author;
        } elseif (!empty($p['publisher_name'])) {
            $data['author'] = array('@type' => 'Organization', 'name' => (string) $p['publisher_name']);
            if (!empty($p['publisher_url'])) {
                $data['author']['url'] = (string) $p['publisher_url'];
            }
        }
        if (!empty($p['publisher_name'])) {
            $publisher = array('@type' => 'Organization', 'name' => (string) $p['publisher_name']);
            if (!empty($p['publisher_url'])) {
                $publisher['url'] = (string) $p['publisher_url'];
            }
            if (!empty($p['publisher_logo'])) {
                $publisher['logo'] = array('@type' => 'ImageObject', 'url' => (string) $p['publisher_logo']);
            }
            $data['publisher'] = $publisher;
        }
        if (!empty($p['language'])) {
            $data['inLanguage'] = (string) $p['language'];
        }
        if (!empty($p['section'])) {
            $data['articleSection'] = (string) $p['section'];
        }
        if (!empty($p['keywords'])) {
            $data['keywords'] = implode(', ', array_map('strval', (array) $p['keywords']));
        }
        if (!empty($p['word_count'])) {
            $data['wordCount'] = (int) $p['word_count'];
        }

        return $data;
    }

    /**
     * Blog (listing pages) with the posts shown on the page.
     *
     * @param string $url
     * @param string $name
     * @param string $description
     * @param array $posts each: url, headline, date_published
     *
     * @return array
     */
    public static function blogJsonLd($url, $name, $description, array $posts)
    {
        $data = array(
            '@context' => 'https://schema.org',
            '@type' => 'Blog',
            '@id' => (string) $url,
            'url' => (string) $url,
            'name' => (string) $name,
        );
        if ((string) $description !== '') {
            $data['description'] = (string) $description;
        }
        $items = array();
        foreach ($posts as $post) {
            $item = array('@type' => 'BlogPosting', 'headline' => BlogmegTools::cut((string) $post['headline'], 110), 'url' => (string) $post['url']);
            if (!empty($post['date_published'])) {
                $item['datePublished'] = (string) $post['date_published'];
            }
            $items[] = $item;
        }
        if (count($items)) {
            $data['blogPost'] = $items;
        }

        return $data;
    }

    /**
     * BreadcrumbList; the last item may have no URL.
     *
     * @param array $links each: title, url
     *
     * @return array
     */
    public static function breadcrumbJsonLd(array $links)
    {
        $items = array();
        $pos = 0;
        foreach ($links as $link) {
            if (!isset($link['title']) || (string) $link['title'] === '') {
                continue;
            }
            ++$pos;
            $item = array('@type' => 'ListItem', 'position' => $pos, 'name' => (string) $link['title']);
            if (!empty($link['url'])) {
                $item['item'] = (string) $link['url'];
            }
            $items[] = $item;
        }

        return array('@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items);
    }

    /**
     * JSON for a <script type="application/ld+json"> block: < and > are
     * escaped, so text from a post can never close the script element.
     *
     * @param array $data
     *
     * @return string
     */
    public static function encode(array $data)
    {
        $flags = JSON_HEX_TAG | JSON_HEX_AMP;
        if (defined('JSON_UNESCAPED_SLASHES')) {
            $flags |= JSON_UNESCAPED_SLASHES;
        }
        if (defined('JSON_UNESCAPED_UNICODE')) {
            $flags |= JSON_UNESCAPED_UNICODE;
        }
        $json = json_encode($data, $flags);

        return $json === false ? '{}' : $json;
    }

    /**
     * XML text escaping (also drops characters XML 1.0 forbids).
     *
     * @param string $text
     *
     * @return string
     */
    public static function xml($text)
    {
        $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $text);

        return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
    }

    /**
     * RSS 2.0 document.
     *
     * @param array $channel title, link, description, language, self, updated
     * @param array $items each: title, link, description, date, author, categories[], image, content
     *
     * @return string
     */
    public static function rss(array $channel, array $items)
    {
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/">' . "\n";
        $out .= "<channel>\n";
        $out .= '<title>' . self::xml($channel['title']) . "</title>\n";
        $out .= '<link>' . self::xml($channel['link']) . "</link>\n";
        $out .= '<description>' . self::xml(isset($channel['description']) ? $channel['description'] : '') . "</description>\n";
        if (!empty($channel['language'])) {
            $out .= '<language>' . self::xml($channel['language']) . "</language>\n";
        }
        if (!empty($channel['self'])) {
            $out .= '<atom:link href="' . self::xml($channel['self']) . '" rel="self" type="application/rss+xml"/>' . "\n";
        }
        if (!empty($channel['updated'])) {
            $out .= '<lastBuildDate>' . self::xml(BlogmegTools::rssDate($channel['updated'])) . "</lastBuildDate>\n";
        }
        $out .= "<generator>blogmeg</generator>\n";
        foreach ($items as $item) {
            $out .= "<item>\n";
            $out .= '<title>' . self::xml($item['title']) . "</title>\n";
            $out .= '<link>' . self::xml($item['link']) . "</link>\n";
            $out .= '<guid isPermaLink="true">' . self::xml($item['link']) . "</guid>\n";
            if (!empty($item['date'])) {
                $out .= '<pubDate>' . self::xml(BlogmegTools::rssDate($item['date'])) . "</pubDate>\n";
            }
            if (!empty($item['author'])) {
                $out .= '<dc:creator>' . self::xml($item['author']) . "</dc:creator>\n";
            }
            if (!empty($item['categories'])) {
                foreach ((array) $item['categories'] as $cat) {
                    $out .= '<category>' . self::xml($cat) . "</category>\n";
                }
            }
            $out .= '<description>' . self::xml(isset($item['description']) ? $item['description'] : '') . "</description>\n";
            if (!empty($item['content'])) {
                $out .= '<content:encoded><![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', (string) $item['content']) . "]]></content:encoded>\n";
            }
            if (!empty($item['image'])) {
                $out .= '<enclosure url="' . self::xml($item['image']['url']) . '" length="' . (int) $item['image']['length'] . '" type="' . self::xml($item['image']['type']) . '"/>' . "\n";
            }
            $out .= "</item>\n";
        }
        $out .= "</channel>\n</rss>\n";

        return $out;
    }

    /**
     * XML sitemap with hreflang alternates and images.
     *
     * @param array $urls each: loc, lastmod, alternates [hreflang => url], images[]
     *
     * @return string
     */
    public static function sitemap(array $urls)
    {
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
        foreach ($urls as $u) {
            $out .= "<url>\n<loc>" . self::xml($u['loc']) . "</loc>\n";
            if (!empty($u['lastmod'])) {
                $out .= '<lastmod>' . self::xml(BlogmegTools::isoDate($u['lastmod'])) . "</lastmod>\n";
            }
            if (!empty($u['alternates']) && count($u['alternates']) > 1) {
                foreach ($u['alternates'] as $hreflang => $href) {
                    $out .= '<xhtml:link rel="alternate" hreflang="' . self::xml($hreflang) . '" href="' . self::xml($href) . '"/>' . "\n";
                }
            }
            if (!empty($u['images'])) {
                foreach ((array) $u['images'] as $img) {
                    $out .= '<image:image><image:loc>' . self::xml($img) . "</image:loc></image:image>\n";
                }
            }
            $out .= "</url>\n";
        }
        $out .= "</urlset>\n";

        return $out;
    }
}
