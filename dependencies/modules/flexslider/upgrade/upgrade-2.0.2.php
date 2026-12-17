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
 * 2.0.1 -> 2.0.2: configure CSRF POST gate + slide URL scheme allowlist.
 * No schema changes.
 *
 * @param Module $module
 *
 * @return bool
 */
function upgrade_module_2_0_2($module)
{
    return true;
}
