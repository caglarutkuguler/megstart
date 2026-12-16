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
 * Lists, statistics, the send history and housekeeping.
 */
class PriceAlertMegReport
{
    protected static function t($n)
    {
        return PriceAlertMegStore::table($n);
    }

    protected static function shopClause($col, array $shopIds)
    {
        return count($shopIds) ? $col . ' IN (' . implode(',', array_map('intval', $shopIds)) . ')' : '1';
    }

    protected static function nameJoin($alias, $idLang)
    {
        return 'LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON (pl.`id_product` = ' . $alias . '.`id_product` AND pl.`id_lang` = ' . (int) $idLang
            . ' AND pl.`id_shop` = ' . $alias . '.`id_shop`)';
    }

    public static function listForCustomer($idCustomer, $idShop, $idLang)
    {
        $rows = Db::getInstance()->executeS('SELECT a.*, pl.`name` AS product_name FROM `' . self::t('alert') . '` a ' . self::nameJoin('a', $idLang)
            . ' WHERE a.`id_customer` = ' . (int) $idCustomer . ' AND a.`id_shop` = ' . (int) $idShop . ' ORDER BY a.`date_add` DESC');

        return is_array($rows) ? $rows : array();
    }

    public static function exportRows($email)
    {
        $rows = Db::getInstance()->executeS('SELECT `id_product`, `id_product_attribute`, `mode`, `target_price`, `base_price`, `status`, `date_add`, `last_notified` FROM `'
            . self::t('alert') . '` WHERE `email` = \'' . pSQL($email) . '\' ORDER BY `id_alert`');

        return is_array($rows) ? $rows : array();
    }

    public static function countRecentMails($email, $kind, $seconds)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . self::t('log') . '` WHERE `email` = \'' . pSQL($email)
            . '\' AND `kind` = \'' . pSQL($kind) . '\' AND `date_add` > DATE_SUB(NOW(), INTERVAL ' . (int) $seconds . ' SECOND)');
    }

    protected static function where(array $f, array $shopIds)
    {
        $w = array(self::shopClause('a.`id_shop`', $shopIds));
        if (!empty($f['product'])) {
            $p = trim((string) $f['product']);
            $w[] = ctype_digit($p) ? 'a.`id_product` = ' . (int) $p : 'pl.`name` LIKE \'%' . pSQL($p, true) . '%\'';
        }
        if (!empty($f['email'])) {
            $w[] = 'a.`email` LIKE \'%' . pSQL(trim((string) $f['email']), true) . '%\'';
        }
        if (isset($f['status']) && $f['status'] !== '') {
            $w[] = 'a.`status` = ' . (int) $f['status'];
        }
        if (isset($f['mode']) && $f['mode'] !== '') {
            $w[] = 'a.`mode` = ' . (int) $f['mode'];
        }
        if (!empty($f['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['from'])) {
            $w[] = 'a.`date_add` >= \'' . pSQL($f['from']) . ' 00:00:00\'';
        }
        if (!empty($f['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['to'])) {
            $w[] = 'a.`date_add` <= \'' . pSQL($f['to']) . ' 23:59:59\'';
        }

        return implode(' AND ', $w);
    }

    public static function search(array $f, array $shopIds, $idLang, $offset, $limit)
    {
        $rows = Db::getInstance()->executeS('SELECT a.*, pl.`name` AS product_name FROM `' . self::t('alert') . '` a ' . self::nameJoin('a', $idLang)
            . ' WHERE ' . self::where($f, $shopIds) . ' ORDER BY a.`id_alert` DESC LIMIT ' . (int) $offset . ', ' . (int) $limit);

        return is_array($rows) ? $rows : array();
    }

    public static function countSearch(array $f, array $shopIds, $idLang)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . self::t('alert') . '` a ' . self::nameJoin('a', $idLang)
            . ' WHERE ' . self::where($f, $shopIds));
    }

    public static function statusCounts(array $shopIds)
    {
        $rows = Db::getInstance()->executeS('SELECT `status`, COUNT(*) AS n FROM `' . self::t('alert') . '` WHERE '
            . self::shopClause('`id_shop`', $shopIds) . ' GROUP BY `status`');
        $out = array(0 => 0, 1 => 0, 2 => 0);
        if (is_array($rows)) {
            foreach ($rows as $r) {
                $out[(int) $r['status']] = (int) $r['n'];
            }
        }

        return $out;
    }

    public static function sentLast30(array $shopIds)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . self::t('log') . '` WHERE `result` = \'sent\' AND `kind` <> \'confirm\' AND `date_add` > DATE_SUB(NOW(), INTERVAL 30 DAY) AND '
            . self::shopClause('`id_shop`', $shopIds));
    }

    public static function watchedProducts(array $shopIds)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(DISTINCT `id_product`) FROM `' . self::t('alert') . '` WHERE `status` = 1 AND '
            . self::shopClause('`id_shop`', $shopIds));
    }

    public static function topProducts(array $shopIds, $idLang, $limit)
    {
        $rows = Db::getInstance()->executeS('SELECT a.`id_product`, pl.`name` AS product_name, COUNT(*) AS n FROM `' . self::t('alert') . '` a ' . self::nameJoin('a', $idLang)
            . ' WHERE a.`status` = 1 AND ' . self::shopClause('a.`id_shop`', $shopIds)
            . ' GROUP BY a.`id_product`, pl.`name` ORDER BY n DESC LIMIT ' . (int) $limit);

        return is_array($rows) ? $rows : array();
    }

    public static function log(array $alert, $kind, $oldPrice, $newPrice, $ok, $error)
    {
        return Db::getInstance()->execute('INSERT INTO `' . self::t('log') . '` (`id_alert`, `id_shop`, `id_product`, `id_product_attribute`, `email`, `kind`, `old_price`, `new_price`, `result`, `error`, `date_add`) VALUES ('
            . (int) $alert['id_alert'] . ', ' . (int) $alert['id_shop'] . ', ' . (int) $alert['id_product'] . ', ' . (int) $alert['id_product_attribute']
            . ', \'' . pSQL($alert['email']) . '\', \'' . pSQL($kind) . '\', ' . (float) $oldPrice . ', ' . (float) $newPrice
            . ', \'' . ($ok ? 'sent' : 'failed') . '\', \'' . pSQL(PriceAlertMegTools::cut($error, 250)) . '\', NOW())');
    }

    public static function recentLog(array $shopIds, $idLang, $limit)
    {
        $rows = Db::getInstance()->executeS('SELECT l.*, pl.`name` AS product_name FROM `' . self::t('log') . '` l ' . self::nameJoin('l', $idLang)
            . ' WHERE ' . self::shopClause('l.`id_shop`', $shopIds) . ' ORDER BY l.`id_log` DESC LIMIT ' . (int) $limit);

        return is_array($rows) ? $rows : array();
    }

    /** Alerts the cron must look at, least recently checked first. */
    public static function dueAlerts($limit, $idShop)
    {
        $rows = Db::getInstance()->executeS('SELECT * FROM `' . self::t('alert') . '` WHERE `status` = 1'
            . ($idShop ? ' AND `id_shop` = ' . (int) $idShop : '')
            . ' ORDER BY (`last_check` IS NULL) DESC, `last_check` ASC LIMIT ' . (int) $limit);

        return is_array($rows) ? $rows : array();
    }

    public static function countActive()
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . self::t('alert') . '` WHERE `status` = 1');
    }

    /** Housekeeping: expired alerts, unconfirmed ones after 7 days, old history. */
    public static function purge($expireDays, $logDays)
    {
        $db = Db::getInstance();
        $n = 0;
        if ((int) $expireDays > 0) {
            $db->execute('DELETE FROM `' . self::t('alert') . '` WHERE `date_add` < DATE_SUB(NOW(), INTERVAL ' . (int) $expireDays . ' DAY)');
            $n += (int) $db->Affected_Rows();
        }
        $db->execute('DELETE FROM `' . self::t('alert') . '` WHERE `status` = 0 AND `date_add` < DATE_SUB(NOW(), INTERVAL 7 DAY)');
        $n += (int) $db->Affected_Rows();
        if ((int) $logDays > 0) {
            $db->execute('DELETE FROM `' . self::t('log') . '` WHERE `date_add` < DATE_SUB(NOW(), INTERVAL ' . (int) $logDays . ' DAY)');
        }

        return $n;
    }
}