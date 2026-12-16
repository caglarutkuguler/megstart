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
 * Read side of the storefront: which posts are visible in a shop and a
 * language, and the arrays the templates print. A post is visible when it is
 * enabled, associated with the shop, has a title in the language and its
 * publication date has passed.
 */
class BlogmegRepository
{
    /** @var int */
    protected $idLang;
    /** @var int */
    protected $idShop;
    /** @var Link */
    protected $link;
    /** @var string */
    protected $dateFormat;
    /** @var array */
    protected static $categoryCache = array();

    /**
     * @param int $idLang
     * @param int $idShop
     * @param Link $link
     * @param string $dateFormat PHP date() format
     */
    public function __construct($idLang, $idShop, $link, $dateFormat = 'Y-m-d')
    {
        $this->idLang = (int) $idLang;
        $this->idShop = (int) $idShop;
        $this->link = $link;
        $this->dateFormat = (string) $dateFormat !== '' ? (string) $dateFormat : 'Y-m-d';
    }

    /** @return int */
    public function getIdLang()
    {
        return $this->idLang;
    }

    /** @return int */
    public function getIdShop()
    {
        return $this->idShop;
    }

    /** @return Link */
    public function getLink()
    {
        return $this->link;
    }

    protected function visibleFrom($withLang = true)
    {
        $sql = ' FROM `' . _DB_PREFIX_ . 'blogmeg_post` p'
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post_shop` ps ON ps.`id_blogmeg_post` = p.`id_blogmeg_post` AND ps.`id_shop` = ' . $this->idShop;
        if ($withLang) {
            $sql .= ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post_lang` pl ON pl.`id_blogmeg_post` = p.`id_blogmeg_post` AND pl.`id_lang` = ' . $this->idLang
                . ' AND pl.`title` <> \'\' AND pl.`slug` <> \'\'';
        }

        return $sql;
    }

    protected function visibleWhere()
    {
        return ' WHERE p.`active` = 1 AND p.`date_publish` <= \'' . pSQL(BlogmegTools::now()) . '\'';
    }

    /**
     * @param array $filters category (int, includes subcategories), tag (int), author (int),
     *                       search (string[]), featured (bool), exclude (int[]), ids (int[])
     *
     * @return string
     */
    protected function filterSql(array $filters)
    {
        $sql = '';
        if (!empty($filters['category'])) {
            $ids = array_merge(array((int) $filters['category']), BlogmegCategory::descendantIds((int) $filters['category']));
            $sql .= ' AND (p.`id_category_default` IN (' . implode(',', array_map('intval', $ids)) . ') OR EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'blogmeg_post_category` pc'
                . ' WHERE pc.`id_blogmeg_post` = p.`id_blogmeg_post` AND pc.`id_blogmeg_category` IN (' . implode(',', array_map('intval', $ids)) . ')))';
        }
        if (!empty($filters['tag'])) {
            $sql .= ' AND EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'blogmeg_post_tag` pt WHERE pt.`id_blogmeg_post` = p.`id_blogmeg_post` AND pt.`id_blogmeg_tag` = ' . (int) $filters['tag'] . ')';
        }
        if (!empty($filters['author'])) {
            $sql .= ' AND p.`id_author` = ' . (int) $filters['author'];
        }
        if (!empty($filters['featured'])) {
            $sql .= ' AND p.`featured` = 1';
        }
        if (!empty($filters['exclude'])) {
            $sql .= ' AND p.`id_blogmeg_post` NOT IN (' . implode(',', array_map('intval', (array) $filters['exclude'])) . ')';
        }
        if (isset($filters['ids'])) {
            $ids = array_map('intval', (array) $filters['ids']);
            $sql .= count($ids) ? ' AND p.`id_blogmeg_post` IN (' . implode(',', $ids) . ')' : ' AND 0';
        }
        if (!empty($filters['search'])) {
            foreach ((array) $filters['search'] as $word) {
                $like = '\'%' . pSQL(BlogmegTools::likeEscape($word)) . '%\'';
                $sql .= ' AND (pl.`title` LIKE ' . $like . ' OR pl.`summary` LIKE ' . $like . ' OR pl.`content` LIKE ' . $like . ')';
            }
        }

        return $sql;
    }

    /**
     * @param array $filters
     *
     * @return int
     */
    public function countPosts(array $filters = array())
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(DISTINCT p.`id_blogmeg_post`)' . $this->visibleFrom() . $this->visibleWhere() . $this->filterSql($filters), false);
    }

    /**
     * @param array $filters
     * @param int $limit
     * @param int $offset
     * @param string $order 'date' (newest first) or 'ids' (order of $filters['ids'])
     *
     * @return array raw rows
     */
    public function getPosts(array $filters = array(), $limit = 10, $offset = 0, $order = 'date')
    {
        $sql = 'SELECT p.`id_blogmeg_post`, p.`id_category_default`, p.`id_author`, p.`featured`, p.`allow_comments`, p.`date_publish`, p.`date_upd`, p.`cover`,'
            . ' pl.`title`, pl.`slug`, pl.`summary`, pl.`cover_alt`, pl.`meta_description`, LEFT(pl.`content`, 3000) AS `content_head`,'
            . ' a.`name` AS `author_name`, a.`slug` AS `author_slug`, a.`active` AS `author_active`,'
            . ' cl.`name` AS `category_name`, cl.`slug` AS `category_slug`'
            . $this->visibleFrom()
            . ' LEFT JOIN `' . _DB_PREFIX_ . 'blogmeg_author` a ON a.`id_blogmeg_author` = p.`id_author`'
            . ' LEFT JOIN `' . _DB_PREFIX_ . 'blogmeg_category_lang` cl ON cl.`id_blogmeg_category` = p.`id_category_default` AND cl.`id_lang` = ' . $this->idLang
            . $this->visibleWhere() . $this->filterSql($filters);
        if ($order === 'ids' && !empty($filters['ids'])) {
            $sql .= ' ORDER BY FIELD(p.`id_blogmeg_post`, ' . implode(',', array_map('intval', (array) $filters['ids'])) . ')';
        } else {
            $sql .= ' ORDER BY p.`date_publish` DESC, p.`id_blogmeg_post` DESC';
        }
        $sql .= ' LIMIT ' . max(0, (int) $offset) . ', ' . max(1, (int) $limit);
        $rows = Db::getInstance()->executeS($sql, true, false);

        return is_array($rows) ? $rows : array();
    }

    /**
     * Template array of one listed post.
     *
     * @param array $row from getPosts()
     * @param int $excerptLength
     *
     * @return array
     */
    public function presentCard(array $row, $excerptLength = 180)
    {
        $summary = trim((string) $row['summary']);
        $excerpt = $summary !== '' ? BlogmegTools::excerpt($summary, max($excerptLength, 400)) : BlogmegTools::excerpt($row['content_head'], $excerptLength);
        $card = array(
            'id' => (int) $row['id_blogmeg_post'],
            'title' => (string) $row['title'],
            'url' => BlogmegUrl::post($this->link, $row['slug'], $this->idLang, $this->idShop),
            'excerpt' => $excerpt,
            'date' => $this->formatDate($row['date_publish']),
            'date_iso' => BlogmegTools::isoDate($row['date_publish']),
            'featured' => (bool) $row['featured'],
            'cover' => $row['cover'] ? BlogmegImage::describe($row['cover'], $this->link) : null,
            'cover_alt' => (string) $row['cover_alt'] !== '' ? (string) $row['cover_alt'] : (string) $row['title'],
            'author' => null,
            'category' => null,
        );
        if ((int) $row['id_author'] && (string) $row['author_name'] !== '') {
            $card['author'] = array(
                'name' => (string) $row['author_name'],
                'url' => (int) $row['author_active'] ? BlogmegUrl::author($this->link, $row['author_slug'], $this->idLang, $this->idShop) : '',
            );
        }
        if ((int) $row['id_category_default'] && (string) $row['category_slug'] !== '' && $this->isCategoryVisible((int) $row['id_category_default'])) {
            $card['category'] = array(
                'name' => (string) $row['category_name'],
                'url' => BlogmegUrl::category($this->link, $row['category_slug'], $this->idLang, $this->idShop),
            );
        }

        return $card;
    }

    /**
     * @param array $rows
     * @param int $excerptLength
     *
     * @return array
     */
    public function presentCards(array $rows, $excerptLength = 180)
    {
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->presentCard($row, $excerptLength);
        }

        return $out;
    }

    /**
     * @param string $datetime
     *
     * @return string
     */
    public function formatDate($datetime)
    {
        $ts = strtotime((string) $datetime);

        return $ts ? date($this->dateFormat, $ts) : '';
    }

    /**
     * Visible post by slug in the current language.
     *
     * @param string $slug
     *
     * @return array|false
     */
    public function findPostBySlug($slug)
    {
        $row = Db::getInstance()->getRow(
            'SELECT p.`id_blogmeg_post`' . $this->visibleFrom() . $this->visibleWhere() . ' AND pl.`slug` = \'' . pSQL((string) $slug) . '\'',
            false
        );

        return $row ? (int) $row['id_blogmeg_post'] : false;
    }

    /**
     * A post that has this slug in another language (language switcher on a
     * post page keeps the slug of the language left behind).
     *
     * @param string $slug
     *
     * @return int
     */
    public function findPostIdBySlugAnyLanguage($slug)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT pl.`id_blogmeg_post` FROM `' . _DB_PREFIX_ . 'blogmeg_post_lang` pl'
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post_shop` ps ON ps.`id_blogmeg_post` = pl.`id_blogmeg_post` AND ps.`id_shop` = ' . $this->idShop
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post` p ON p.`id_blogmeg_post` = pl.`id_blogmeg_post`'
            . ' WHERE pl.`slug` = \'' . pSQL((string) $slug) . '\' AND p.`active` = 1 AND p.`date_publish` <= \'' . pSQL(BlogmegTools::now()) . '\'',
            false
        );
    }

    /**
     * Slug of a post in every language where it is visible.
     *
     * @param int $idPost
     *
     * @return array id_lang => slug
     */
    public function postSlugs($idPost)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT pl.`id_lang`, pl.`slug` FROM `' . _DB_PREFIX_ . 'blogmeg_post_lang` pl'
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post` p ON p.`id_blogmeg_post` = pl.`id_blogmeg_post`'
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post_shop` ps ON ps.`id_blogmeg_post` = p.`id_blogmeg_post` AND ps.`id_shop` = ' . $this->idShop
            . ' WHERE pl.`id_blogmeg_post` = ' . (int) $idPost . ' AND pl.`title` <> \'\' AND pl.`slug` <> \'\'',
            true,
            false
        );
        $out = array();
        foreach ((array) $rows as $row) {
            $out[(int) $row['id_lang']] = (string) $row['slug'];
        }

        return $out;
    }

    /**
     * Visible category by slug.
     *
     * @param string $slug
     * @param int|null $idLang
     *
     * @return int
     */
    public function findCategoryBySlug($slug, $idLang = null)
    {
        $sql = 'SELECT c.`id_blogmeg_category` FROM `' . _DB_PREFIX_ . 'blogmeg_category` c'
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_category_shop` cs ON cs.`id_blogmeg_category` = c.`id_blogmeg_category` AND cs.`id_shop` = ' . $this->idShop
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_category_lang` cl ON cl.`id_blogmeg_category` = c.`id_blogmeg_category`'
            . ($idLang !== 0 ? ' AND cl.`id_lang` = ' . (int) ($idLang ? $idLang : $this->idLang) : '')
            . ' WHERE c.`active` = 1 AND cl.`slug` = \'' . pSQL((string) $slug) . '\'';

        return (int) Db::getInstance()->getValue($sql, false);
    }

    /**
     * @param int $idCategory
     *
     * @return bool active and associated with the shop
     */
    public function isCategoryVisible($idCategory)
    {
        $key = $this->idShop . '-' . (int) $idCategory;
        if (!isset(self::$categoryCache[$key])) {
            self::$categoryCache[$key] = (bool) Db::getInstance()->getValue(
                'SELECT 1 FROM `' . _DB_PREFIX_ . 'blogmeg_category` c INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_category_shop` cs'
                . ' ON cs.`id_blogmeg_category` = c.`id_blogmeg_category` AND cs.`id_shop` = ' . $this->idShop
                . ' WHERE c.`active` = 1 AND c.`id_blogmeg_category` = ' . (int) $idCategory
            );
        }

        return self::$categoryCache[$key];
    }

    /**
     * @param int $idCategory
     *
     * @return array id_lang => slug
     */
    public function categorySlugs($idCategory)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_lang`, `slug` FROM `' . _DB_PREFIX_ . 'blogmeg_category_lang` WHERE `id_blogmeg_category` = ' . (int) $idCategory
            . ' AND `slug` <> \'\' AND `name` <> \'\''
        );
        $out = array();
        foreach ((array) $rows as $row) {
            $out[(int) $row['id_lang']] = (string) $row['slug'];
        }

        return $out;
    }

    /**
     * Category tree of the shop with the number of visible posts in each
     * (posts of subcategories included).
     *
     * @param bool $hideEmpty
     *
     * @return array nested: id, name, url, count, children
     */
    public function categoryTree($hideEmpty = true)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_blogmeg_category`, c.`id_parent`, cl.`name`, cl.`slug` FROM `' . _DB_PREFIX_ . 'blogmeg_category` c'
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_category_shop` cs ON cs.`id_blogmeg_category` = c.`id_blogmeg_category` AND cs.`id_shop` = ' . $this->idShop
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_category_lang` cl ON cl.`id_blogmeg_category` = c.`id_blogmeg_category` AND cl.`id_lang` = ' . $this->idLang
            . ' WHERE c.`active` = 1 AND cl.`name` <> \'\' AND cl.`slug` <> \'\' ORDER BY c.`position` ASC, cl.`name` ASC'
        );
        $rows = is_array($rows) ? $rows : array();
        $postsByCat = array();
        $pairs = Db::getInstance()->executeS(
            'SELECT p.`id_blogmeg_post` AS id_post, p.`id_category_default` AS id_cat' . $this->visibleFrom() . $this->visibleWhere()
            . ' UNION SELECT p.`id_blogmeg_post`, pc.`id_blogmeg_category`' . $this->visibleFrom()
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post_category` pc ON pc.`id_blogmeg_post` = p.`id_blogmeg_post`' . $this->visibleWhere(),
            true,
            false
        );
        foreach ((array) $pairs as $r) {
            $postsByCat[(int) $r['id_cat']][(int) $r['id_post']] = true;
        }
        $nodes = array();
        foreach ($rows as $row) {
            $nodes[(int) $row['id_blogmeg_category']] = $row;
        }
        $children = array();
        foreach ($rows as $row) {
            $parent = (int) $row['id_parent'];
            // A category whose parent is hidden or missing in this shop moves to the top level.
            if (!isset($nodes[$parent])) {
                $parent = 0;
            }
            $children[$parent][] = (int) $row['id_blogmeg_category'];
        }
        $link = $this->link;
        $idLang = $this->idLang;
        $idShop = $this->idShop;
        $build = function ($parent, $depth) use (&$build, $nodes, $children, $postsByCat, $hideEmpty, $link, $idLang, $idShop) {
            $out = array();
            $allPosts = array();
            if (!isset($children[$parent]) || $depth > 10) {
                return array($out, $allPosts);
            }
            foreach ($children[$parent] as $id) {
                list($kids, $kidPosts) = $build($id, $depth + 1);
                $posts = (isset($postsByCat[$id]) ? $postsByCat[$id] : array()) + $kidPosts;
                $allPosts = $allPosts + $posts;
                if ($hideEmpty && !count($posts)) {
                    continue;
                }
                $out[] = array(
                    'id' => $id,
                    'name' => (string) $nodes[$id]['name'],
                    'url' => BlogmegUrl::category($link, $nodes[$id]['slug'], $idLang, $idShop),
                    'count' => count($posts),
                    'children' => $kids,
                );
            }

            return array($out, $allPosts);
        };
        list($tree) = $build(0, 0);

        return $tree;
    }

    /**
     * Subcategories of one category (for the category page).
     *
     * @param int $idCategory
     *
     * @return array
     */
    public function subcategories($idCategory)
    {
        $find = function ($list) use (&$find, $idCategory) {
            foreach ($list as $node) {
                if ((int) $node['id'] === (int) $idCategory) {
                    return $node['children'];
                }
                $r = $find($node['children']);
                if ($r !== null) {
                    return $r;
                }
            }

            return null;
        };
        $r = $find($this->categoryTree(true));

        return $r === null ? array() : $r;
    }

    /**
     * Most used tags of the language among visible posts.
     *
     * @param int $limit
     *
     * @return array name, url, count, weight (1-5)
     */
    public function tagCloud($limit = 20)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT t.`id_blogmeg_tag`, t.`name`, t.`slug`, COUNT(DISTINCT p.`id_blogmeg_post`) AS n' . $this->visibleFrom()
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post_tag` pt ON pt.`id_blogmeg_post` = p.`id_blogmeg_post`'
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_tag` t ON t.`id_blogmeg_tag` = pt.`id_blogmeg_tag` AND t.`id_lang` = ' . $this->idLang
            . $this->visibleWhere() . ' GROUP BY t.`id_blogmeg_tag`, t.`name`, t.`slug` ORDER BY n DESC, t.`name` ASC LIMIT ' . max(1, (int) $limit),
            true,
            false
        );
        $rows = is_array($rows) ? $rows : array();
        $max = 1;
        foreach ($rows as $row) {
            $max = max($max, (int) $row['n']);
        }
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'name' => (string) $row['name'],
                'url' => BlogmegUrl::tag($this->link, $row['slug'], $this->idLang, $this->idShop),
                'count' => (int) $row['n'],
                'weight' => 1 + (int) floor(4 * ((int) $row['n'] - 1) / max(1, $max - 1)),
            );
        }
        usort($out, function ($a, $b) {
            return strcasecmp($a['name'], $b['name']);
        });

        return $out;
    }

    /**
     * @param string $slug
     *
     * @return array|false id, name
     */
    public function findTagBySlug($slug)
    {
        $row = Db::getInstance()->getRow(
            'SELECT `id_blogmeg_tag`, `name` FROM `' . _DB_PREFIX_ . 'blogmeg_tag` WHERE `id_lang` = ' . $this->idLang . ' AND `slug` = \'' . pSQL((string) $slug) . '\'',
            false
        );

        return $row ? array('id' => (int) $row['id_blogmeg_tag'], 'name' => (string) $row['name']) : false;
    }

    /**
     * Tags of a post in the current language.
     *
     * @param int $idPost
     *
     * @return array name, url
     */
    public function postTags($idPost)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT t.`name`, t.`slug` FROM `' . _DB_PREFIX_ . 'blogmeg_post_tag` pt INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_tag` t ON t.`id_blogmeg_tag` = pt.`id_blogmeg_tag`'
            . ' WHERE pt.`id_blogmeg_post` = ' . (int) $idPost . ' AND t.`id_lang` = ' . $this->idLang . ' ORDER BY t.`name` ASC'
        );
        $out = array();
        foreach ((array) $rows as $row) {
            $out[] = array('name' => (string) $row['name'], 'url' => BlogmegUrl::tag($this->link, $row['slug'], $this->idLang, $this->idShop));
        }

        return $out;
    }

    /**
     * @param string $slug
     *
     * @return int active author id
     */
    public function findAuthorBySlug($slug)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT `id_blogmeg_author` FROM `' . _DB_PREFIX_ . 'blogmeg_author` WHERE `active` = 1 AND `slug` = \'' . pSQL((string) $slug) . '\'',
            false
        );
    }

    /**
     * Related posts: the ones picked by hand first, then posts sharing tags,
     * then posts of the same category, newest first.
     *
     * @param int $idPost
     * @param int $idCategory
     * @param int $limit
     *
     * @return array cards
     */
    public function relatedPosts($idPost, $idCategory, $limit)
    {
        $limit = (int) $limit;
        if ($limit <= 0) {
            return array();
        }
        $picked = array();
        $rows = Db::getInstance()->executeS('SELECT `id_related` FROM `' . _DB_PREFIX_ . 'blogmeg_post_related` WHERE `id_blogmeg_post` = ' . (int) $idPost . ' ORDER BY `position` ASC');
        foreach ((array) $rows as $row) {
            $picked[] = (int) $row['id_related'];
        }
        $result = count($picked) ? $this->getPosts(array('ids' => $picked, 'exclude' => array($idPost)), $limit, 0, 'ids') : array();
        $have = array((int) $idPost);
        foreach ($result as $r) {
            $have[] = (int) $r['id_blogmeg_post'];
        }
        if (count($result) < $limit) {
            $tagged = Db::getInstance()->executeS(
                'SELECT pt2.`id_blogmeg_post`, COUNT(*) AS n FROM `' . _DB_PREFIX_ . 'blogmeg_post_tag` pt1'
                . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post_tag` pt2 ON pt2.`id_blogmeg_tag` = pt1.`id_blogmeg_tag` AND pt2.`id_blogmeg_post` != pt1.`id_blogmeg_post`'
                . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_tag` t ON t.`id_blogmeg_tag` = pt1.`id_blogmeg_tag` AND t.`id_lang` = ' . $this->idLang
                . ' WHERE pt1.`id_blogmeg_post` = ' . (int) $idPost . ' GROUP BY pt2.`id_blogmeg_post` ORDER BY n DESC LIMIT 50'
            );
            $ids = array();
            foreach ((array) $tagged as $row) {
                if (!in_array((int) $row['id_blogmeg_post'], $have, true)) {
                    $ids[] = (int) $row['id_blogmeg_post'];
                }
            }
            if (count($ids)) {
                foreach ($this->getPosts(array('ids' => $ids), $limit - count($result), 0, 'ids') as $r) {
                    $result[] = $r;
                    $have[] = (int) $r['id_blogmeg_post'];
                }
            }
        }
        if (count($result) < $limit && $idCategory) {
            foreach ($this->getPosts(array('category' => (int) $idCategory, 'exclude' => $have), $limit - count($result)) as $r) {
                $result[] = $r;
                $have[] = (int) $r['id_blogmeg_post'];
            }
        }

        return $this->presentCards(array_slice($result, 0, $limit));
    }

    /**
     * Visible posts linked to a product (product page block).
     *
     * @param int $idProduct
     * @param int $limit
     *
     * @return array cards
     */
    public function postsForProduct($idProduct, $limit)
    {
        $rows = Db::getInstance()->executeS('SELECT DISTINCT `id_blogmeg_post` FROM `' . _DB_PREFIX_ . 'blogmeg_post_product` WHERE `id_product` = ' . (int) $idProduct);
        $ids = array();
        foreach ((array) $rows as $row) {
            $ids[] = (int) $row['id_blogmeg_post'];
        }
        if (!count($ids) || (int) $limit <= 0) {
            return array();
        }

        return $this->presentCards($this->getPosts(array('ids' => $ids), (int) $limit));
    }
}
