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
 * Cron entry point. Call about once an hour with the token shown on the
 * configure page (Cron tab). Command line users can run cron.php in the
 * module folder instead.
 */
class PricealertmegCronModuleFrontController extends ModuleFrontController
{
    public function postProcess()
    {
        header('Content-Type: application/json; charset=utf-8');
        // Proxies such as Cloudflare must never answer a cron call from cache.
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Robots-Tag: noindex, nofollow');

        if (!$this->module->verify('cron', (string) Tools::getValue('token'))) {
            header('HTTP/1.1 403 Forbidden');
            echo json_encode(array('ok' => false, 'error' => 'invalid token'));
            exit;
        }
        @set_time_limit(300);
        $runner = new PriceAlertMegRunner($this->module);
        $result = $runner->run((int) $this->module->getSetting('BATCH'));
        echo json_encode($result === null ? array('ok' => true, 'skipped' => 'another run is in progress') : array_merge(array('ok' => true), $result));
        exit;
    }
}