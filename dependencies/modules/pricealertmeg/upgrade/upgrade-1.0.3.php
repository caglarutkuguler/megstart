<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.0.3: storefront form redesign (theme classes, field-level messages).
 * Only clears the compiled templates and the combined CSS/JS cache, so the new
 * markup, script and stylesheet are served right after the update. No data change.
 *
 * @param Module $module
 *
 * @return bool
 */
function upgrade_module_1_0_3($module)
{
    try {
        if (method_exists('Tools', 'clearSmartyCache')) {
            Tools::clearSmartyCache();
        }
        if (method_exists('Media', 'clearCache')) {
            Media::clearCache();
        }
    } catch (Exception $e) {
        PrestaShopLogger::addLog('pricealertmeg 1.0.3 upgrade: cache clear failed - ' . $e->getMessage(), 2);
    }

    return true;
}
