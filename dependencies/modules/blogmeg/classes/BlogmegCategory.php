<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BlogmegCategory extends ObjectModel
{
    /** @var int 0 = top level */
    public $id_parent = 0;
    /** @var int */
    public $position = 0;
    /** @var bool */
    public $active = 1;
    /** @var string */
    public $date_add;
    /** @var string */
    public $date_upd;

    /** @var string|array */
    public $name;
    /** @var string|array */
    public $slug;
    /** @var string|array */
    public $description;
    /** @var string|array */
    public $meta_title;
    /** @var string|array */
    public $meta_description;

    public static $definition = array(
        'table' => 'blogmeg_category',
        'primary' => 'id_blogmeg_category',
        'multilang' => true,
        'fields' => array(
            'id_parent' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'position' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'active' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'date_add' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'date_upd' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'name' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'required' => true, 'size' => 128),
            'slug' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isString', 'size' => 128),
            'description' => array('type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'),
            'meta_title' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 255),
            'meta_description' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 512),
        ),
    );

    public function __construct($id = null, $idLang = null, $idShop = null)
    {
        Shop::addTableAssociation('blogmeg_category', array('type' => 'shop'));
        parent::__construct($id, $idLang, $idShop);
    }

    public function add($autoDate = true, $nullValues = false)
    {
        $this->prepareSlugs();

        return parent::add($autoDate, $nullValues);
    }

    public function update($nullValues = false)
    {
        if ((int) $this->id_parent === (int) $this->id || in_array((int) $this->id_parent, self::descendantIds((int) $this->id), true)) {
            $this->id_parent = 0;
        }
        $this->prepareSlugs();

        return parent::update($nullValues);
    }

    public function delete()
    {
        $id = (int) $this->id;
        $parent = (int) $this->id_parent;
        if (!parent::delete()) {
            return false;
        }
        $db = Db::getInstance();
        $db->delete('blogmeg_post_category', 'id_blogmeg_category = ' . $id);
        $db->update('blogmeg_category', array('id_parent' => $parent), 'id_parent = ' . $id);
        $db->update('blogmeg_post', array('id_category_default' => 0), 'id_category_default = ' . $id);

        return true;
    }

    public function prepareSlugs()
    {
        if (!is_array($this->name)) {
            // Object loaded in one language: its slug is kept as it is.
            return;
        }
        if (!is_array($this->slug)) {
            $this->slug = array();
        }
        $default = (int) Configuration::get('PS_LANG_DEFAULT');
        foreach ($this->name as $idLang => $name) {
            // PrestaShop stores the default-language name where a translation is missing; the slug follows it.
            if (trim((string) $name) === '' && isset($this->name[$default])) {
                $name = $this->name[$default];
            }
            $slug = isset($this->slug[$idLang]) ? BlogmegTools::slugify($this->slug[$idLang]) : '';
            if ($slug === '' && trim((string) $name) !== '') {
                $slug = BlogmegTools::slugify($name);
            }
            if ($slug === '') {
                $this->slug[$idLang] = '';
                continue;
            }
            $candidate = $slug;
            for ($n = 2; $n < 200; ++$n) {
                $taken = (int) Db::getInstance()->getValue(
                    'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_category_lang` WHERE `id_lang` = ' . (int) $idLang
                    . ' AND `slug` = \'' . pSQL($candidate) . '\' AND `id_blogmeg_category` != ' . (int) $this->id
                );
                if (!$taken) {
                    break;
                }
                $candidate = $slug . '-' . $n;
            }
            $this->slug[$idLang] = $candidate;
        }
    }

    /**
     * Ids of all categories below one category.
     *
     * @param int $id
     *
     * @return int[]
     */
    public static function descendantIds($id)
    {
        $all = array();
        $rows = Db::getInstance()->executeS('SELECT `id_blogmeg_category`, `id_parent` FROM `' . _DB_PREFIX_ . 'blogmeg_category`');
        $children = array();
        foreach ((array) $rows as $row) {
            $children[(int) $row['id_parent']][] = (int) $row['id_blogmeg_category'];
        }
        $queue = array((int) $id);
        while (count($queue)) {
            $current = array_shift($queue);
            if (!isset($children[$current])) {
                continue;
            }
            foreach ($children[$current] as $child) {
                if (!in_array($child, $all, true) && $child !== (int) $id) {
                    $all[] = $child;
                    $queue[] = $child;
                }
            }
        }

        return $all;
    }

    /**
     * Flat list for select boxes, children indented under their parent.
     *
     * @param int $idLang
     * @param int $excludeId category (and its descendants) left out
     *
     * @return array each: id, name, depth
     */
    public static function getOptions($idLang, $excludeId = 0)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT c.`id_blogmeg_category` AS id, c.`id_parent`, cl.`name` FROM `' . _DB_PREFIX_ . 'blogmeg_category` c'
            . ' LEFT JOIN `' . _DB_PREFIX_ . 'blogmeg_category_lang` cl ON cl.`id_blogmeg_category` = c.`id_blogmeg_category` AND cl.`id_lang` = ' . (int) $idLang
            . ' ORDER BY c.`position` ASC, cl.`name` ASC'
        );
        $exclude = $excludeId ? array_merge(array((int) $excludeId), self::descendantIds($excludeId)) : array();
        $byParent = array();
        foreach ((array) $rows as $row) {
            if (in_array((int) $row['id'], $exclude, true)) {
                continue;
            }
            $byParent[(int) $row['id_parent']][] = $row;
        }
        $out = array();
        self::walk($byParent, 0, 0, $out);
        // Orphans (parent removed or excluded) at the end, top level.
        $seen = array();
        foreach ($out as $o) {
            $seen[] = $o['id'];
        }
        foreach ((array) $rows as $row) {
            if (!in_array((int) $row['id'], $seen, true) && !in_array((int) $row['id'], $exclude, true)) {
                $out[] = array('id' => (int) $row['id'], 'name' => (string) $row['name'], 'depth' => 0);
            }
        }

        return $out;
    }

    protected static function walk(array $byParent, $parent, $depth, array &$out)
    {
        if (!isset($byParent[$parent]) || $depth > 20) {
            return;
        }
        foreach ($byParent[$parent] as $row) {
            $out[] = array('id' => (int) $row['id'], 'name' => (string) $row['name'], 'depth' => $depth);
            self::walk($byParent, (int) $row['id'], $depth + 1, $out);
        }
    }
}
