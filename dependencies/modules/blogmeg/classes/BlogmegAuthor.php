<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BlogmegAuthor extends ObjectModel
{
    /** @var int optional link to a back-office employee */
    public $id_employee = 0;
    /** @var string */
    public $name;
    /** @var string */
    public $slug;
    /** @var string personal website or profile (used as author.url in structured data when set) */
    public $website = '';
    /** @var bool */
    public $active = 1;
    /** @var string */
    public $date_add;
    /** @var string */
    public $date_upd;

    /** @var string|array */
    public $job_title;
    /** @var string|array */
    public $bio;

    public static $definition = array(
        'table' => 'blogmeg_author',
        'primary' => 'id_blogmeg_author',
        'multilang' => true,
        'fields' => array(
            'id_employee' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'name' => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 128),
            'slug' => array('type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 128),
            'website' => array('type' => self::TYPE_STRING, 'validate' => 'isAbsoluteUrl', 'size' => 255),
            'active' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'date_add' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'date_upd' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'job_title' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isGenericName', 'size' => 128),
            'bio' => array('type' => self::TYPE_HTML, 'lang' => true, 'validate' => 'isCleanHtml'),
        ),
    );

    public function add($autoDate = true, $nullValues = false)
    {
        $this->prepareSlug();

        return parent::add($autoDate, $nullValues);
    }

    public function update($nullValues = false)
    {
        $this->prepareSlug();

        return parent::update($nullValues);
    }

    public function delete()
    {
        $id = (int) $this->id;
        if (!parent::delete()) {
            return false;
        }
        Db::getInstance()->update('blogmeg_post', array('id_author' => 0), 'id_author = ' . $id);

        return true;
    }

    public function prepareSlug()
    {
        $slug = BlogmegTools::slugify($this->slug !== null && $this->slug !== '' ? $this->slug : $this->name);
        if ($slug === '') {
            $slug = 'author';
        }
        $candidate = $slug;
        for ($n = 2; $n < 200; ++$n) {
            $taken = (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_author` WHERE `slug` = \'' . pSQL($candidate) . '\' AND `id_blogmeg_author` != ' . (int) $this->id
            );
            if (!$taken) {
                break;
            }
            $candidate = $slug . '-' . $n;
        }
        $this->slug = $candidate;
    }

    /**
     * @return array id => name, active authors first
     */
    public static function getOptions()
    {
        $out = array();
        $rows = Db::getInstance()->executeS('SELECT `id_blogmeg_author`, `name`, `active` FROM `' . _DB_PREFIX_ . 'blogmeg_author` ORDER BY `active` DESC, `name` ASC');
        foreach ((array) $rows as $row) {
            $out[(int) $row['id_blogmeg_author']] = (string) $row['name'];
        }

        return $out;
    }

    /**
     * Finds an author by name or creates one (CSV and SmartBlog imports).
     *
     * @param string $name
     *
     * @return int
     */
    public static function getOrCreate($name)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return 0;
        }
        $id = (int) Db::getInstance()->getValue('SELECT `id_blogmeg_author` FROM `' . _DB_PREFIX_ . 'blogmeg_author` WHERE `name` = \'' . pSQL($name) . '\'');
        if ($id) {
            return $id;
        }
        $author = new self();
        $author->name = BlogmegTools::cut($name, 128);
        $author->active = 1;

        return $author->add() ? (int) $author->id : 0;
    }
}
