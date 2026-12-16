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
 * 1.0.1: on PrestaShop 1.7.0 the product page prints displayProductButtons, so the module attaches to it too;
 * the front files changed, so the combined CSS/JS cache is cleared.
 *
 * @param Whatsappmeg $module
 *
 * @return bool
 */
function upgrade_module_1_0_1($module)
{
    if (version_compare(_PS_VERSION_, '1.7.1.0', '<')) {
        $module->registerHook('displayProductButtons');
    }
    // The front stylesheet and script changed: drop the combined CSS/JS cache so shops see the new files.
    if (method_exists('Media', 'clearCache')) {
        Media::clearCache();
    }

    return true;
}
