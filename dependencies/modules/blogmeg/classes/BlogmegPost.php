<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BlogmegPost extends ObjectModel
{
    /** @var int */
    public $id_category_default = 0;
    /** @var int */
    public $id_author = 0;
    /** @var bool */
    public $active = 1;
    /** @var bool */
    public $featured = 0;
    /** @var bool */
    public $allow_comments = 1;
    /** @var string publication date and time; the post is visible from then on */
    public $date_publish;
    /** @var string file name of the cover image under img/blogmeg/ */
    public $cover = '';
    /** @var string */
    public $date_add;
    /** @var string */
    public $date_upd;

    /** @var string|array */
    public $title;
    /** @var string|array */
    public $slug;
    /** @var string|array */
    public $summary;
    /** @var string|array */
    public $content;
    /** @var string|array */
    public $meta_title;
    /** @var string|array */
    public $meta_description;
    /** @var string|array */
    public $cover_alt;

    public static $definition = array(
        'table' => 'blogmeg_post',
        'primary' => 'id_blogmeg_post',
        'multilang' => true,
        'fields' => array(
            'id_category_default' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'id_author' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'active' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'featured' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'allow_comments' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'date_publish' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'cover' => array('type' => self::TYPE_STRING, 'validate' => 'isFileName', 'size' => 128),
            'date_add' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'date_upd' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'title' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'required' => true, 'size' => 255),
            'slug' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isString', 'size' => 128),
            'summary' => array('type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'),
            'content' => array('type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 3999999999999),
            'meta_title' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255),
            'meta_description' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 512),
            'cover_alt' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255),
        ),
    );

    public function __construct($id = null, $idLang = null, $idShop = null)
    {
        Shop::addTableAssociation('blogmeg_post', array('type' => 'shop'));
        parent::__construct($id, $idLang, $idShop);
    }

    public function add($autoDate = true, $nullValues = false)
    {
        if (!$this->date_publish || strpos((string) $this->date_publish, '0000') === 0) {
            $this->date_publish = date('Y-m-d H:i:s');
        }
        $this->prepareSlugs();

        return parent::add($autoDate, $nullValues);
    }

    public function update($nullValues = false)
    {
        if (!$this->date_publish || strpos((string) $this->date_publish, '0000') === 0) {
            $this->date_publish = date('Y-m-d H:i:s');
        }
        $this->prepareSlugs();

        return parent::update($nullValues);
    }

    public function delete()
    {
        $id = (int) $this->id;
        $cover = (string) $this->cover;
        if (!parent::delete()) {
            return false;
        }
        $db = Db::getInstance();
        foreach (array('blogmeg_post_category', 'blogmeg_post_tag', 'blogmeg_post_product') as $table) {
            $db->delete($table, 'id_blogmeg_post = ' . $id);
        }
        $db->delete('blogmeg_post_related', 'id_blogmeg_post = ' . $id . ' OR id_related = ' . $id);
        $db->delete('blogmeg_comment', 'id_blogmeg_post = ' . $id);
        if ($cover !== '') {
            BlogmegImage::deleteFiles($cover);
        }

        return true;
    }

    /**
     * Fills empty slugs from the title and makes each slug unique within its
     * language, so two posts never answer the same URL.
     *
     * A post exists in a language when it has a slug there. The default
     * language always gets one. Another language gets one only when the post
     * was written in it (summary or content filled) or a slug was typed:
     * PrestaShop copies the required title into every language, and that
     * copy alone must not publish an untranslated page.
     */
    public function prepareSlugs()
    {
        if (!is_array($this->title)) {
            // Object loaded in one language: its slug is kept as it is.
            return;
        }
        $default = (int) Configuration::get('PS_LANG_DEFAULT');
        $titles = is_array($this->title) ? $this->title : array();
        $slugs = is_array($this->slug) ? $this->slug : array();
        $summaries = is_array($this->summary) ? $this->summary : array();
        $contents = is_array($this->content) ? $this->content : array();
        $out = array();
        foreach (array_unique(array_merge(array_keys($titles), array_keys($slugs))) as $idLang) {
            $idLang = (int) $idLang;
            $typed = isset($slugs[$idLang]) ? BlogmegTools::slugify($slugs[$idLang]) : '';
            $title = isset($titles[$idLang]) ? trim((string) $titles[$idLang]) : '';
            $written = $idLang === $default
                || (isset($summaries[$idLang]) && trim(strip_tags((string) $summaries[$idLang])) !== '')
                || (isset($contents[$idLang]) && trim(strip_tags((string) $contents[$idLang], '<img><iframe><video>')) !== '');
            $slug = $typed;
            if ($slug === '' && $title !== '' && $written) {
                $slug = BlogmegTools::slugify($title);
            }
            if ($slug === '') {
                $out[$idLang] = '';
                continue;
            }
            if (in_array($slug, BlogmegTools::reservedSlugs(), true)) {
                $slug .= '-post';
            }
            $out[$idLang] = self::uniqueSlug($slug, $idLang, (int) $this->id);
        }
        $this->slug = $out;
    }

    /**
     * @param string $slug
     * @param int $idLang
     * @param int $excludeId
     *
     * @return string
     */
    public static function uniqueSlug($slug, $idLang, $excludeId)
    {
        $candidate = $slug;
        for ($n = 2; $n < 200; ++$n) {
            $taken = (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_post_lang` WHERE `id_lang` = ' . (int) $idLang
                . ' AND `slug` = \'' . pSQL($candidate) . '\' AND `id_blogmeg_post` != ' . (int) $excludeId
            );
            if (!$taken) {
                return $candidate;
            }
            $candidate = BlogmegTools::cut($slug, 120) . '-' . $n;
        }

        return $slug . '-' . BlogmegTools::randomHex(4);
    }

    /** @return int[] */
    public function getCategoryIds()
    {
        $ids = array();
        $rows = Db::getInstance()->executeS('SELECT `id_blogmeg_category` FROM `' . _DB_PREFIX_ . 'blogmeg_post_category` WHERE `id_blogmeg_post` = ' . (int) $this->id);
        foreach ((array) $rows as $row) {
            $ids[] = (int) $row['id_blogmeg_category'];
        }

        return $ids;
    }

    /**
     * @param int[] $ids
     */
    public function setCategoryIds(array $ids)
    {
        $db = Db::getInstance();
        $db->delete('blogmeg_post_category', 'id_blogmeg_post = ' . (int) $this->id);
        foreach (BlogmegTools::parseIds($ids) as $idCategory) {
            $db->insert('blogmeg_post_category', array('id_blogmeg_post' => (int) $this->id, 'id_blogmeg_category' => (int) $idCategory), false, true, Db::INSERT_IGNORE);
        }
    }

    /** @return int[] */
    public function getProductIds()
    {
        $ids = array();
        $rows = Db::getInstance()->executeS('SELECT `id_product` FROM `' . _DB_PREFIX_ . 'blogmeg_post_product` WHERE `id_blogmeg_post` = ' . (int) $this->id . ' ORDER BY `position` ASC');
        foreach ((array) $rows as $row) {
            $ids[] = (int) $row['id_product'];
        }

        return $ids;
    }

    /**
     * @param int[] $ids
     */
    public function setProductIds(array $ids)
    {
        $db = Db::getInstance();
        $db->delete('blogmeg_post_product', 'id_blogmeg_post = ' . (int) $this->id);
        $pos = 0;
        foreach (BlogmegTools::parseIds($ids) as $idProduct) {
            $db->insert('blogmeg_post_product', array('id_blogmeg_post' => (int) $this->id, 'id_product' => (int) $idProduct, 'position' => $pos++), false, true, Db::INSERT_IGNORE);
        }
    }

    /** @return int[] */
    public function getRelatedIds()
    {
        $ids = array();
        $rows = Db::getInstance()->executeS('SELECT `id_related` FROM `' . _DB_PREFIX_ . 'blogmeg_post_related` WHERE `id_blogmeg_post` = ' . (int) $this->id . ' ORDER BY `position` ASC');
        foreach ((array) $rows as $row) {
            $ids[] = (int) $row['id_related'];
        }

        return $ids;
    }

    /**
     * @param int[] $ids
     */
    public function setRelatedIds(array $ids)
    {
        $db = Db::getInstance();
        $db->delete('blogmeg_post_related', 'id_blogmeg_post = ' . (int) $this->id);
        $pos = 0;
        foreach (BlogmegTools::parseIds($ids) as $idRelated) {
            if ($idRelated === (int) $this->id) {
                continue;
            }
            $db->insert('blogmeg_post_related', array('id_blogmeg_post' => (int) $this->id, 'id_related' => (int) $idRelated, 'position' => $pos++), false, true, Db::INSERT_IGNORE);
        }
    }

    /**
     * Tag names of one language, comma separated, for the edit form.
     *
     * @param int $idLang
     *
     * @return string
     */
    public function getTagString($idLang)
    {
        $names = array();
        $rows = Db::getInstance()->executeS(
            'SELECT t.`name` FROM `' . _DB_PREFIX_ . 'blogmeg_post_tag` pt INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_tag` t ON t.`id_blogmeg_tag` = pt.`id_blogmeg_tag`'
            . ' WHERE pt.`id_blogmeg_post` = ' . (int) $this->id . ' AND t.`id_lang` = ' . (int) $idLang . ' ORDER BY t.`name` ASC'
        );
        foreach ((array) $rows as $row) {
            $names[] = $row['name'];
        }

        return implode(', ', $names);
    }

    /**
     * Replaces the tags of one language.
     *
     * @param int $idLang
     * @param string $value comma separated names
     */
    public function setTags($idLang, $value)
    {
        $db = Db::getInstance();
        $db->execute(
            'DELETE pt FROM `' . _DB_PREFIX_ . 'blogmeg_post_tag` pt INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_tag` t ON t.`id_blogmeg_tag` = pt.`id_blogmeg_tag`'
            . ' WHERE pt.`id_blogmeg_post` = ' . (int) $this->id . ' AND t.`id_lang` = ' . (int) $idLang
        );
        foreach (BlogmegTools::parseTags($value) as $name) {
            $idTag = BlogmegTag::getOrCreate($name, (int) $idLang);
            if ($idTag) {
                $db->insert('blogmeg_post_tag', array('id_blogmeg_post' => (int) $this->id, 'id_blogmeg_tag' => (int) $idTag), false, true, Db::INSERT_IGNORE);
            }
        }
        BlogmegTag::purgeUnused();
    }

    /** @return int[] */
    public function getShopIds()
    {
        $ids = array();
        $rows = Db::getInstance()->executeS('SELECT `id_shop` FROM `' . _DB_PREFIX_ . 'blogmeg_post_shop` WHERE `id_blogmeg_post` = ' . (int) $this->id);
        foreach ((array) $rows as $row) {
            $ids[] = (int) $row['id_shop'];
        }

        return $ids;
    }

    /**
     * Status for the back office: draft, scheduled or published.
     *
     * @param bool $active
     * @param string $datePublish
     *
     * @return string
     */
    public static function statusOf($active, $datePublish)
    {
        if (!(int) $active) {
            return 'draft';
        }

        return strtotime((string) $datePublish) > time() ? 'scheduled' : 'published';
    }
}
