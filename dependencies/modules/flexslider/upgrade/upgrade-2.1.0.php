<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2019-2026 MEG Venture
 * @license   http://opensource.org/licenses/afl-3.0.php Academic Free License (AFL 3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 2.0.x -> 2.1.0: multistore support. Slides gain an id_shop column.
 *
 * Idempotent. The `id_shop_lang` index is written last and doubles as the
 * "migration finished" marker, so a run that stopped half way is completed by
 * the next one, and a finished migration is never repeated (which would clone
 * the slides twice). No row is deleted or re-keyed.
 *
 *  - existing slides go to the default shop;
 *  - when more than one shop exists, each slide is copied to every other shop,
 *    so every shop keeps showing exactly what it showed before. The copies
 *    share the image file of the original.
 *
 * @param Module $module
 *
 * @return bool
 */
function upgrade_module_2_1_0($module)
{
    require_once dirname(__FILE__) . '/../classes/FlexSliderSlide.php';

    $db = Db::getInstance();
    $table = _DB_PREFIX_ . 'flexslider_slide';

    if (!$db->executeS('SHOW TABLES LIKE \'' . pSQL($table) . '\'')) {
        // Nothing to migrate; installDb() of the new version creates the table.
        return true;
    }

    if (!$db->executeS('SHOW COLUMNS FROM `' . $table . '` LIKE \'id_shop\'')) {
        if (!$db->execute(
            'ALTER TABLE `' . $table . '` ADD `id_shop` INT UNSIGNED NOT NULL DEFAULT 1 AFTER `id_slide`'
        )) {
            return false;
        }
    }

    if ($db->executeS('SHOW INDEX FROM `' . $table . '` WHERE Key_name = \'id_shop_lang\'')) {
        return true;
    }

    $defaultShop = (int) Configuration::get('PS_SHOP_DEFAULT');
    if ($defaultShop <= 0) {
        $defaultShop = 1;
    }

    // Rows already spread over several shops mean a previous run copied them
    // and stopped before the index was written: do not touch the data again.
    $spread = (int) $db->getValue('SELECT COUNT(DISTINCT `id_shop`) FROM `' . $table . '`');
    if ($spread <= 1) {
        $allShopIds = array();
        foreach ((array) Shop::getShops(false, null, true) as $idShop) {
            $allShopIds[] = (int) $idShop;
        }

        $columns = '`image`, `id_lang`, `position`, `active`, `title`, `caption`, `url`, '
            . '`new_window`, `button_label`, `video_url`, `alt`';

        // One transaction: the move and the copies succeed or fail together.
        $db->execute('START TRANSACTION');
        $ok = (bool) $db->execute('UPDATE `' . $table . '` SET `id_shop` = ' . $defaultShop);
        foreach (FlexSliderSlide::cloneTargets($defaultShop, $allShopIds) as $idShop) {
            $ok = $ok && (bool) $db->execute(
                'INSERT INTO `' . $table . '` (`id_shop`, ' . $columns . ')
                 SELECT ' . (int) $idShop . ', ' . $columns . '
                 FROM `' . $table . '` WHERE `id_shop` = ' . $defaultShop . ' ORDER BY `id_slide` ASC'
            );
        }
        $db->execute($ok ? 'COMMIT' : 'ROLLBACK');
        if (!$ok) {
            return false;
        }
    }

    return (bool) $db->execute(
        'ALTER TABLE `' . $table . '` ADD KEY `id_shop_lang` (`id_shop`, `id_lang`, `active`, `position`)'
    );
}
