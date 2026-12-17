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
 * 1.1.0 adds the setup wizard. A shop that already runs a MEG theme has made
 * its choices, so it is not asked to set the theme up again.
 */
function upgrade_module_1_1_0($module)
{
    $theme = $module->activeTheme();
    if (MtsSchemes::isMegTheme($theme)) {
        Configuration::updateValue('MTS_WIZARD_DONE', $theme);
    }

    return $module->registerHook('displayAdminAfterHeader') && $module->registerHook('dashboardZoneOne');
}
