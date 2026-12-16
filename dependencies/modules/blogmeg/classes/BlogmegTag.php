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
 * Tags belong to one language; a post has its own tag list per language.
 */
class BlogmegTag
{
    /**
     * @param string $name
     * @param int $idLang
     *
     * @return int
     */
    public static function getOrCreate($name, $idLang)
    {
        $name = trim((string) $name);
        if ($name === '' || !$idLang) {
            return 0;
        }
        $db = Db::getInstance();
        $id = (int) $db->getValue(
            'SELECT `id_blogmeg_tag` FROM `' . _DB_PREFIX_ . 'blogmeg_tag` WHERE `id_lang` = ' . (int) $idLang . ' AND `name` = \'' . pSQL($name) . '\''
        );
        if ($id) {
            return $id;
        }
        $slug = BlogmegTools::slugify($name);
        if ($slug === '') {
            $slug = 'tag';
        }
        $candidate = $slug;
        for ($n = 2; $n < 200; ++$n) {
            $taken = (int) $db->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_tag` WHERE `id_lang` = ' . (int) $idLang . ' AND `slug` = \'' . pSQL($candidate) . '\''
            );
            if (!$taken) {
                break;
            }
            $candidate = $slug . '-' . $n;
        }
        if (!$db->insert('blogmeg_tag', array('id_lang' => (int) $idLang, 'name' => pSQL($name), 'slug' => pSQL($candidate)))) {
            return 0;
        }

        return (int) $db->Insert_ID();
    }

    /**
     * Removes tags no post uses any more.
     */
    public static function purgeUnused()
    {
        Db::getInstance()->execute(
            'DELETE t FROM `' . _DB_PREFIX_ . 'blogmeg_tag` t LEFT JOIN `' . _DB_PREFIX_ . 'blogmeg_post_tag` pt ON pt.`id_blogmeg_tag` = t.`id_blogmeg_tag`'
            . ' WHERE pt.`id_blogmeg_tag` IS NULL'
        );
    }
}
