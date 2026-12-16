<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 *
 * Command line cron:   php modules/pricealertmeg/cron.php [--limit=500] [--shop=1]
 * It refuses to run from a web server: use the cron URL of the configure page there.
 */
if (!defined('_PS_VERSION_') && PHP_SAPI !== 'cli') {
    header('HTTP/1.1 403 Forbidden');
    exit;
}

$limit = 0;
$shop = 0;
foreach ($argv as $arg) {
    if (preg_match('/^--limit=(\d+)$/', $arg, $m)) {
        $limit = (int) $m[1];
    }
    if (preg_match('/^--shop=(\d+)$/', $arg, $m)) {
        $shop = (int) $m[1];
    }
}

if (!defined('_PS_VERSION_')) {
    require_once dirname(__FILE__) . '/../../config/config.inc.php';
}
if (!defined('_PS_VERSION_') || PHP_SAPI !== 'cli') {
    exit;
}
if (!Module::isInstalled('pricealertmeg')) {
    fwrite(STDERR, "pricealertmeg is not installed\n");
    exit(1);
}
$module = Module::getInstanceByName('pricealertmeg');
if (!$module || !$module->active) {
    fwrite(STDERR, "pricealertmeg is disabled\n");
    exit(1);
}
if ($shop > 0) {
    Shop::setContext(Shop::CONTEXT_SHOP, $shop);
}
$runner = new PriceAlertMegRunner($module);
$result = $runner->run($limit > 0 ? $limit : (int) $module->getSetting('BATCH'), $shop > 0 ? $shop : null);
echo json_encode($result === null ? array('ok' => true, 'skipped' => 'another run is in progress') : array_merge(array('ok' => true), $result)) . "\n";