<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.4.0: the shared questions can be shown on the home page.
 *
 * Registers displayHome and writes the two new settings. On a shop that already
 * runs the module the home block starts switched OFF: an update must not put a
 * new block on a home page somebody has laid out. A fresh install starts with
 * it on. A value the merchant already saved is left alone.
 *
 * @param Module $module
 *
 * @return bool
 */
function upgrade_module_1_4_0($module)
{
    if (!$module->isRegisteredInHook('displayHome') && !$module->registerHook('displayHome')) {
        PrestaShopLogger::addLog('megfaq 1.4.0 upgrade: the hook displayHome could not be registered.', 3);

        return false;
    }

    if (Configuration::get('MEGFAQ_ON_HOME') === false) {
        Configuration::updateValue('MEGFAQ_ON_HOME', 0);
    }
    if (Configuration::get('MEGFAQ_HOME_COUNT') === false) {
        Configuration::updateValue('MEGFAQ_HOME_COUNT', 6);
    }

    try {
        if (method_exists('Tools', 'clearSmartyCache')) {
            Tools::clearSmartyCache();
        }
        if (method_exists('Media', 'clearCache')) {
            Media::clearCache();
        }
    } catch (Exception $e) {
        PrestaShopLogger::addLog('megfaq 1.4.0 upgrade: cache clear failed - ' . $e->getMessage(), 2);
    }

    return true;
}
