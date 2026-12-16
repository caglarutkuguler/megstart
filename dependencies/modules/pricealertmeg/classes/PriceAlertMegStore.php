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
 * Alert table: schema and single-row operations. Every value is cast or
 * escaped here. Lists, statistics and the send history are in PriceAlertMegReport.
 */
class PriceAlertMegStore
{
    public static function table($name)
    {
        return _DB_PREFIX_ . 'pricealertmeg_' . $name;
    }

    public static function install()
    {
        $engine = defined('_MYSQL_ENGINE_') ? _MYSQL_ENGINE_ : 'InnoDB';
        $db = Db::getInstance();
        $ok = $db->execute('CREATE TABLE IF NOT EXISTS `' . self::table('alert') . '` (
            `id_alert` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_shop` INT(10) UNSIGNED NOT NULL DEFAULT 1,
            `id_product` INT(10) UNSIGNED NOT NULL,
            `id_product_attribute` INT(10) UNSIGNED NOT NULL DEFAULT 0,
            `id_customer` INT(10) UNSIGNED NOT NULL DEFAULT 0,
            `email` VARCHAR(254) NOT NULL,
            `id_lang` INT(10) UNSIGNED NOT NULL DEFAULT 1,
            `id_currency` INT(10) UNSIGNED NOT NULL DEFAULT 1,
            `id_country` INT(10) UNSIGNED NOT NULL DEFAULT 0,
            `mode` TINYINT(3) UNSIGNED NOT NULL DEFAULT 1,
            `target_price` DECIMAL(20,6) NOT NULL DEFAULT 0,
            `base_price` DECIMAL(20,6) NOT NULL DEFAULT 0,
            `last_price` DECIMAL(20,6) NOT NULL DEFAULT 0,
            `status` TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
            `token` CHAR(32) NOT NULL,
            `ip_hash` CHAR(16) NOT NULL DEFAULT \'\',
            `notified_count` INT(10) UNSIGNED NOT NULL DEFAULT 0,
            `last_check` DATETIME DEFAULT NULL,
            `last_notified` DATETIME DEFAULT NULL,
            `confirmed_at` DATETIME DEFAULT NULL,
            `date_add` DATETIME NOT NULL,
            `date_upd` DATETIME NOT NULL,
            PRIMARY KEY (`id_alert`),
            UNIQUE KEY `uniq_alert` (`id_shop`, `id_product`, `id_product_attribute`, `email`(150)),
            UNIQUE KEY `uniq_token` (`token`),
            KEY `idx_status_check` (`status`, `last_check`),
            KEY `idx_product` (`id_product`),
            KEY `idx_customer` (`id_customer`),
            KEY `idx_email` (`email`(100)),
            KEY `idx_ip` (`ip_hash`, `date_upd`)
        ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8');
        $ok = $ok && $db->execute('CREATE TABLE IF NOT EXISTS `' . self::table('log') . '` (
            `id_log` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_alert` INT(10) UNSIGNED NOT NULL DEFAULT 0,
            `id_shop` INT(10) UNSIGNED NOT NULL DEFAULT 1,
            `id_product` INT(10) UNSIGNED NOT NULL DEFAULT 0,
            `id_product_attribute` INT(10) UNSIGNED NOT NULL DEFAULT 0,
            `email` VARCHAR(254) NOT NULL,
            `kind` VARCHAR(16) NOT NULL,
            `old_price` DECIMAL(20,6) NOT NULL DEFAULT 0,
            `new_price` DECIMAL(20,6) NOT NULL DEFAULT 0,
            `result` VARCHAR(8) NOT NULL,
            `error` VARCHAR(255) NOT NULL DEFAULT \'\',
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_log`),
            KEY `idx_email` (`email`(100), `kind`, `date_add`),
            KEY `idx_date` (`date_add`)
        ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8');

        return (bool) $ok;
    }

    public static function uninstall()
    {
        $db = Db::getInstance();

        return $db->execute('DROP TABLE IF EXISTS `' . self::table('alert') . '`')
            && $db->execute('DROP TABLE IF EXISTS `' . self::table('log') . '`');
    }

    /** @return array names of the module tables that do not exist */
    public static function missingTables()
    {
        $missing = array();
        foreach (array('alert', 'log') as $t) {
            $row = Db::getInstance()->executeS('SHOW TABLES LIKE \'' . pSQL(self::table($t)) . '\'');
            if (!is_array($row) || !count($row)) {
                $missing[] = self::table($t);
            }
        }

        return $missing;
    }

    public static function find($idAlert)
    {
        $row = Db::getInstance()->getRow('SELECT * FROM `' . self::table('alert') . '` WHERE `id_alert` = ' . (int) $idAlert);

        return is_array($row) && count($row) ? $row : null;
    }

    /** Alert by id and secret token (confirm and unsubscribe links). */
    public static function findByToken($idAlert, $token)
    {
        $row = self::find($idAlert);
        if (!$row || !is_string($token) || strlen($token) !== 32 || !hash_equals((string) $row['token'], $token)) {
            return null;
        }

        return $row;
    }

    public static function findExisting($idShop, $idProduct, $idPa, $email)
    {
        $row = Db::getInstance()->getRow('SELECT * FROM `' . self::table('alert') . '` WHERE `id_shop` = ' . (int) $idShop
            . ' AND `id_product` = ' . (int) $idProduct . ' AND `id_product_attribute` = ' . (int) $idPa
            . ' AND `email` = \'' . pSQL($email) . '\'');

        return is_array($row) && count($row) ? $row : null;
    }

    public static function countByEmail($idShop, $email)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . self::table('alert') . '` WHERE `id_shop` = ' . (int) $idShop
            . ' AND `email` = \'' . pSQL($email) . '\'');
    }

    public static function countRecentByIp($ipHash, $seconds)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . self::table('alert') . '` WHERE `ip_hash` = \'' . pSQL($ipHash)
            . '\' AND `date_upd` > DATE_SUB(NOW(), INTERVAL ' . (int) $seconds . ' SECOND)');
    }

    /**
     * Inserts a new alert or updates the one with the same shop, product,
     * combination and e-mail address.
     *
     * @param array $d id_shop id_product id_product_attribute id_customer email id_lang id_currency
     *                 id_country mode target_price base_price status ip_hash
     *
     * @return int id_alert, 0 on failure
     */
    public static function save(array $d)
    {
        $db = Db::getInstance();
        $active = (int) $d['status'] === PriceAlertMegTools::STATUS_ACTIVE;
        $existing = self::findExisting($d['id_shop'], $d['id_product'], $d['id_product_attribute'], $d['email']);
        if ($existing) {
            $ok = $db->execute('UPDATE `' . self::table('alert') . '` SET `id_customer` = ' . (int) $d['id_customer']
                . ', `id_lang` = ' . (int) $d['id_lang'] . ', `id_currency` = ' . (int) $d['id_currency']
                . ', `id_country` = ' . (int) $d['id_country'] . ', `mode` = ' . (int) $d['mode']
                . ', `target_price` = ' . (float) $d['target_price'] . ', `base_price` = ' . (float) $d['base_price']
                . ', `last_price` = ' . (float) $d['base_price'] . ', `status` = ' . (int) $d['status']
                . ', `ip_hash` = \'' . pSQL($d['ip_hash']) . '\', `last_check` = NULL, `date_upd` = NOW()'
                . ($active && !$existing['confirmed_at'] ? ', `confirmed_at` = NOW()' : '')
                . ' WHERE `id_alert` = ' . (int) $existing['id_alert']);

            return $ok ? (int) $existing['id_alert'] : 0;
        }
        $ok = $db->execute('INSERT INTO `' . self::table('alert') . '` (`id_shop`, `id_product`, `id_product_attribute`, `id_customer`, `email`, `id_lang`, `id_currency`, `id_country`, `mode`, `target_price`, `base_price`, `last_price`, `status`, `token`, `ip_hash`, `confirmed_at`, `date_add`, `date_upd`) VALUES ('
            . (int) $d['id_shop'] . ', ' . (int) $d['id_product'] . ', ' . (int) $d['id_product_attribute'] . ', ' . (int) $d['id_customer']
            . ', \'' . pSQL($d['email']) . '\', ' . (int) $d['id_lang'] . ', ' . (int) $d['id_currency'] . ', ' . (int) $d['id_country']
            . ', ' . (int) $d['mode'] . ', ' . (float) $d['target_price'] . ', ' . (float) $d['base_price'] . ', ' . (float) $d['base_price']
            . ', ' . (int) $d['status'] . ', \'' . pSQL(PriceAlertMegTools::randomToken()) . '\', \'' . pSQL($d['ip_hash']) . '\', '
            . ($active ? 'NOW()' : 'NULL') . ', NOW(), NOW())');

        return $ok ? (int) $db->Insert_ID() : 0;
    }

    public static function setStatus($idAlert, $status, $basePrice = null)
    {
        return Db::getInstance()->execute('UPDATE `' . self::table('alert') . '` SET `status` = ' . (int) $status
            . ($basePrice !== null ? ', `base_price` = ' . (float) $basePrice . ', `last_price` = ' . (float) $basePrice : '')
            . ((int) $status === PriceAlertMegTools::STATUS_ACTIVE ? ', `last_check` = NULL, `confirmed_at` = IFNULL(`confirmed_at`, NOW())' : '')
            . ', `date_upd` = NOW() WHERE `id_alert` = ' . (int) $idAlert);
    }

    public static function markChecked($idAlert, $price)
    {
        return Db::getInstance()->execute('UPDATE `' . self::table('alert') . '` SET `last_check` = NOW(), `last_price` = ' . (float) $price
            . ' WHERE `id_alert` = ' . (int) $idAlert);
    }

    public static function markNotified($idAlert, $price)
    {
        return Db::getInstance()->execute('UPDATE `' . self::table('alert') . '` SET `status` = ' . PriceAlertMegTools::STATUS_NOTIFIED
            . ', `base_price` = ' . (float) $price . ', `last_price` = ' . (float) $price
            . ', `last_check` = NOW(), `last_notified` = NOW(), `notified_count` = `notified_count` + 1, `date_upd` = NOW() WHERE `id_alert` = ' . (int) $idAlert);
    }

    public static function delete($idAlert)
    {
        return Db::getInstance()->execute('DELETE FROM `' . self::table('alert') . '` WHERE `id_alert` = ' . (int) $idAlert);
    }

    public static function deleteMany(array $ids)
    {
        $ids = array_filter(array_map('intval', $ids));
        if (!count($ids)) {
            return 0;
        }
        Db::getInstance()->execute('DELETE FROM `' . self::table('alert') . '` WHERE `id_alert` IN (' . implode(',', $ids) . ')');

        return (int) Db::getInstance()->Affected_Rows();
    }

    public static function deleteByEmail($email, $idShop = null)
    {
        Db::getInstance()->execute('DELETE FROM `' . self::table('alert') . '` WHERE `email` = \'' . pSQL($email) . '\''
            . ($idShop !== null ? ' AND `id_shop` = ' . (int) $idShop : ''));

        return (int) Db::getInstance()->Affected_Rows();
    }

    /** Everything about one person: alerts by customer id or e-mail, and the send history. */
    public static function erasePerson($email, $idCustomer)
    {
        $db = Db::getInstance();
        $where = array();
        if ($email !== '') {
            $where[] = '`email` = \'' . pSQL($email) . '\'';
        }
        if ((int) $idCustomer > 0) {
            $where[] = '`id_customer` = ' . (int) $idCustomer;
        }
        if (!count($where)) {
            return;
        }
        $db->execute('DELETE FROM `' . self::table('alert') . '` WHERE ' . implode(' OR ', $where));
        if ($email !== '') {
            $db->execute('DELETE FROM `' . self::table('log') . '` WHERE `email` = \'' . pSQL($email) . '\'');
        }
    }

    public static function deleteByProduct($idProduct)
    {
        Db::getInstance()->execute('DELETE FROM `' . self::table('alert') . '` WHERE `id_product` = ' . (int) $idProduct);
    }
}