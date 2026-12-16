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
 * A person visitors can chat with: name, number, photo, role and message per language, working hours.
 */
class WhatsAppMegAgent extends ObjectModel
{
    const MEDIA_FOLDER = 'whatsappmeg';

    /** @var int 0 = every shop */
    public $id_shop = 0;
    public $name;
    /** @var string digits only, country code first */
    public $phone;
    public $avatar = '';
    public $active = 1;
    public $position = 10;
    /** @var string global, custom or always */
    public $hours_mode = 'global';
    /** @var string JSON of the seven day texts */
    public $hours = '';
    public $role;
    public $message;

    public static $definition = array(
        'table' => 'whatsappmeg_agent',
        'primary' => 'id_agent',
        'multilang' => true,
        'fields' => array(
            'id_shop' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'name' => array('type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'required' => true, 'size' => 100),
            'phone' => array('type' => self::TYPE_STRING, 'validate' => 'isCleanHtml', 'required' => true, 'size' => 20),
            'avatar' => array('type' => self::TYPE_STRING, 'validate' => 'isCleanHtml', 'size' => 100),
            'active' => array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'position' => array('type' => self::TYPE_INT, 'validate' => 'isUnsignedInt'),
            'hours_mode' => array('type' => self::TYPE_STRING, 'validate' => 'isCleanHtml', 'size' => 10),
            'hours' => array('type' => self::TYPE_STRING, 'validate' => 'isCleanHtml', 'size' => 2000),
            'role' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 100),
            'message' => array('type' => self::TYPE_STRING, 'lang' => true, 'validate' => 'isCleanHtml', 'size' => 1000),
        ),
    );

    /**
     * Day texts of the agent, keyed mon to sun.
     *
     * @return array
     */
    public function getDayTexts()
    {
        return self::decodeDayTexts($this->hours);
    }

    /**
     * @param array $texts
     */
    public function setDayTexts(array $texts)
    {
        $this->hours = json_encode($texts);
    }

    /**
     * @param string $json
     *
     * @return array
     */
    public static function decodeDayTexts($json)
    {
        $decoded = (string) $json !== '' ? json_decode($json, true) : array();
        $out = array();
        foreach (array_keys(WhatsAppMegHours::$days) as $key) {
            $out[$key] = is_array($decoded) && isset($decoded[$key]) ? (string) $decoded[$key] : '';
        }

        return $out;
    }

    /**
     * Active agents of a shop, in order, with the role and message of one language.
     *
     * @param int $idShop
     * @param int $idLang
     *
     * @return array
     */
    public static function getForFront($idShop, $idLang)
    {
        $rows = Db::getInstance()->executeS(
            'SELECT a.*, l.`role`, l.`message` FROM `' . _DB_PREFIX_ . 'whatsappmeg_agent` a
            LEFT JOIN `' . _DB_PREFIX_ . 'whatsappmeg_agent_lang` l
                ON (l.`id_agent` = a.`id_agent` AND l.`id_lang` = ' . (int) $idLang . ')
            WHERE a.`active` = 1 AND a.`id_shop` IN (0, ' . (int) $idShop . ')
            ORDER BY a.`position` ASC, a.`id_agent` ASC'
        );
        $out = array();
        foreach ($rows ? $rows : array() as $row) {
            $out[] = array(
                'id' => (int) $row['id_agent'],
                'name' => (string) $row['name'],
                'phone' => (string) $row['phone'],
                'avatar' => (string) $row['avatar'],
                'role' => (string) $row['role'],
                'message' => (string) $row['message'],
                'hours_mode' => (string) $row['hours_mode'],
                'day_texts' => self::decodeDayTexts($row['hours']),
            );
        }

        return $out;
    }

    /**
     * All agents for the back office list (every shop when $idShop is 0).
     *
     * @param int $idShop
     * @param int $idLang
     *
     * @return array
     */
    public static function getForList($idShop, $idLang)
    {
        $where = (int) $idShop > 0 ? 'WHERE a.`id_shop` IN (0, ' . (int) $idShop . ')' : '';
        $rows = Db::getInstance()->executeS(
            'SELECT a.*, l.`role` FROM `' . _DB_PREFIX_ . 'whatsappmeg_agent` a
            LEFT JOIN `' . _DB_PREFIX_ . 'whatsappmeg_agent_lang` l
                ON (l.`id_agent` = a.`id_agent` AND l.`id_lang` = ' . (int) $idLang . ')
            ' . $where . ' ORDER BY a.`position` ASC, a.`id_agent` ASC'
        );

        return $rows ? $rows : array();
    }

    /**
     * Rules for the photo folder: only images are served, no script runs (Apache and LiteSpeed).
     *
     * @return string
     */
    public static function htaccess()
    {
        return "# whatsappmeg: only images are served from this folder\n"
            . "<FilesMatch \"(?i)\\.(php[0-9]?|phtml|phar|pht|pl|py|cgi|sh|shtml|htaccess)$\">\n"
            . "  <IfModule mod_authz_core.c>\n    Require all denied\n  </IfModule>\n"
            . "  <IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n  </IfModule>\n"
            . "</FilesMatch>\n"
            . "<FilesMatch \"^index\\.php$\">\n"
            . "  <IfModule mod_authz_core.c>\n    Require all granted\n  </IfModule>\n"
            . "  <IfModule !mod_authz_core.c>\n    Order deny,allow\n    Allow from all\n  </IfModule>\n"
            . "</FilesMatch>\n";
    }

    /**
     * Folder that holds the photos.
     *
     * @return string
     */
    public static function mediaDir()
    {
        return _PS_IMG_DIR_ . self::MEDIA_FOLDER . '/';
    }
}
