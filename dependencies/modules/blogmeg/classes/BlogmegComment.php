<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class BlogmegComment extends ObjectModel
{
    const STATUS_PENDING = 0;
    const STATUS_APPROVED = 1;
    const STATUS_SPAM = 2;

    /** @var int */
    public $id_blogmeg_post;
    /** @var int */
    public $id_shop;
    /** @var int */
    public $id_lang;
    /** @var int */
    public $id_customer = 0;
    /** @var int reply to another comment (shown indented) */
    public $id_parent = 0;
    /** @var string */
    public $name;
    /** @var string */
    public $email;
    /** @var string */
    public $content;
    /** @var int */
    public $status = 0;
    /** @var bool the visitor ticked the consent box */
    public $consent = 0;
    /** @var string keyed hash of the address, never the address itself */
    public $ip_hash = '';
    /** @var string */
    public $date_add;
    /** @var string */
    public $date_upd;

    public static $definition = array(
        'table' => 'blogmeg_comment',
        'primary' => 'id_blogmeg_comment',
        'fields' => array(
            'id_blogmeg_post' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true),
            'id_shop' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'id_lang' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'id_customer' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'id_parent' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'name' => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 64),
            'email' => array('type' => self::TYPE_STRING, 'validate' => 'isEmail', 'size' => 255),
            'content' => array('type' => self::TYPE_STRING, 'validate' => 'isMessage', 'required' => true, 'size' => 5000),
            'status' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'consent' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'ip_hash' => array('type' => self::TYPE_STRING, 'validate' => 'isString', 'size' => 64),
            'date_add' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
            'date_upd' => array('type' => self::TYPE_DATE, 'validate' => 'isDate'),
        ),
    );

    public function delete()
    {
        $id = (int) $this->id;
        if (!parent::delete()) {
            return false;
        }
        Db::getInstance()->update('blogmeg_comment', array('id_parent' => 0), 'id_parent = ' . $id);

        return true;
    }

    /**
     * Approved comments of a post, oldest first, replies under their parent.
     *
     * @param int $idPost
     * @param int $idShop
     *
     * @return array
     */
    public static function getApproved($idPost, $idShop)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT `id_blogmeg_comment`, `id_parent`, `name`, `content`, `date_add`, `id_customer` FROM `' . _DB_PREFIX_ . 'blogmeg_comment`'
            . ' WHERE `id_blogmeg_post` = ' . (int) $idPost . ' AND `id_shop` = ' . (int) $idShop . ' AND `status` = ' . self::STATUS_APPROVED
            . ' ORDER BY `date_add` ASC, `id_blogmeg_comment` ASC'
        );
        $rows = is_array($rows) ? $rows : array();
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['id_blogmeg_comment'];
        }
        $top = array();
        $replies = array();
        foreach ($rows as $row) {
            $parent = (int) $row['id_parent'];
            if ($parent && in_array($parent, $ids, true)) {
                $replies[$parent][] = $row;
            } else {
                $top[] = $row;
            }
        }
        $out = array();
        foreach ($top as $row) {
            $row['depth'] = 0;
            $out[] = $row;
            if (isset($replies[(int) $row['id_blogmeg_comment']])) {
                foreach ($replies[(int) $row['id_blogmeg_comment']] as $reply) {
                    $reply['depth'] = 1;
                    $out[] = $reply;
                }
            }
        }

        return $out;
    }

    /**
     * @param int $idPost
     * @param int $idShop
     *
     * @return int
     */
    public static function countApproved($idPost, $idShop)
    {
        return (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_comment` WHERE `id_blogmeg_post` = ' . (int) $idPost
            . ' AND `id_shop` = ' . (int) $idShop . ' AND `status` = ' . self::STATUS_APPROVED
        );
    }

    /**
     * Seconds since the last comment from the same address hash, or null.
     *
     * @param string $ipHash
     *
     * @return int|null
     */
    public static function secondsSinceLast($ipHash)
    {
        $last = Db::getInstance()->getValue(
            'SELECT MAX(`date_add`) FROM `' . _DB_PREFIX_ . 'blogmeg_comment` WHERE `ip_hash` = \'' . pSQL($ipHash) . '\'',
            false
        );
        if (!$last) {
            return null;
        }

        return max(0, time() - (int) strtotime($last));
    }
}
