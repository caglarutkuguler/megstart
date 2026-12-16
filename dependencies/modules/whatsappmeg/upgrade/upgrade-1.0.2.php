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
 * 1.0.2: the photo folder gets an .htaccess that refuses to run scripts.
 *
 * @param Whatsappmeg $module
 *
 * @return bool
 */
function upgrade_module_1_0_2($module)
{
    $dir = WhatsAppMegAgent::mediaDir();
    if (is_dir($dir) && !is_file($dir . '.htaccess')) {
        @file_put_contents($dir . '.htaccess', WhatsAppMegAgent::htaccess());
    }

    return true;
}
