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
 * Diagnostics tab: what a support request would ask for, in one list.
 */
class PriceAlertMegDiag
{
    /**
     * @param Module $module
     * @param array  $t      texts of the employee language
     *
     * @return array list of array(label, level ok|warn|fail, detail)
     */
    public static function checks($module, array $t)
    {
        $rows = array();
        $php = PHP_VERSION;
        $rows[] = array($t['b_d_php'], version_compare($php, '5.6', '>=') ? 'ok' : 'fail', $php);
        $rows[] = array($t['b_d_ps'], 'ok', _PS_VERSION_ . ' / ' . $module->version);

        $missing = PriceAlertMegStore::missingTables();
        $rows[] = array($t['b_d_tables'], count($missing) ? 'fail' : 'ok', count($missing) ? implode(', ', $missing) : PriceAlertMegStore::table('alert') . ', ' . PriceAlertMegStore::table('log'));

        $hooks = array('displayProductAdditionalInfo', 'displayFooterProduct', 'actionFrontControllerSetMedia', 'displayCustomerAccount', 'actionDeleteGDPRCustomer', 'actionExportGDPRData');
        if (version_compare(_PS_VERSION_, '1.7.1.0', '<')) {
            $hooks[] = 'displayProductButtons';
        }
        $lost = array();
        foreach ($hooks as $h) {
            $idHook = (int) Hook::getIdByName($h);
            if (!$idHook || !$module->isRegisteredInHook($h)) {
                $lost[] = $h;
            }
        }
        $rows[] = array($t['b_d_hooks'], count($lost) ? 'fail' : 'ok', count($lost) ? sprintf($t['b_d_hooks_miss'], implode(', ', $lost)) : count($hooks) . ' / ' . count($hooks));

        $mailOff = (int) Configuration::get('PS_MAIL_METHOD') === 3;
        $rows[] = array($t['b_d_mail'], $mailOff ? 'fail' : 'ok', $mailOff ? $t['b_d_mail_off'] : 'PS_MAIL_METHOD = ' . (int) Configuration::get('PS_MAIL_METHOD'));

        $lacking = array();
        foreach (PriceAlertMegTools::supportedIsos() as $iso) {
            foreach (array('html', 'txt') as $ext) {
                if (!is_file(_PS_MODULE_DIR_ . $module->name . '/mails/' . $iso . '/pricealertmeg.' . $ext)) {
                    $lacking[] = $iso . '.' . $ext;
                }
            }
        }
        $rows[] = array($t['b_d_templates'], count($lacking) ? 'fail' : 'ok', count($lacking) ? implode(', ', $lacking) : '9 x 2');

        $unsupported = array();
        foreach (Language::getLanguages(false) as $l) {
            if (!in_array($l['iso_code'], PriceAlertMegTools::supportedIsos(), true)) {
                $unsupported[] = $l['iso_code'];
            }
        }
        $rows[] = array($t['b_d_langs'], count($unsupported) ? 'warn' : 'ok', count($unsupported) ? implode(', ', $unsupported) : '-');

        $last = json_decode((string) Configuration::get('PAMEG_LAST_RUN'), true);
        if (!is_array($last) || empty($last['at'])) {
            $rows[] = array($t['b_d_cron'], 'warn', $t['b_d_cron_never']);
        } else {
            $late = time() - (int) $last['at'] > 172800;
            $rows[] = array($t['b_d_cron'], $late ? 'warn' : 'ok', date('Y-m-d H:i:s', (int) $last['at']) . ' - ' . sprintf($t['b_c_result'], $last['checked'], $last['notified'], $last['failed'], $last['skipped'])
                . ($late ? ' - ' . $t['b_d_cron_late'] : ''));
        }
        $rows[] = array($t['b_d_due'], 'ok', (string) PriceAlertMegReport::countActive());

        $gdpr = Module::isInstalled('psgdpr');
        $rows[] = array($t['b_d_gdpr'], $gdpr ? 'ok' : 'warn', $gdpr ? 'psgdpr' : $t['b_d_gdpr_no']);

        $overrides = array();
        foreach (array('classes', 'controllers') as $dir) {
            $path = _PS_MODULE_DIR_ . $module->name . '/override/' . $dir;
            if (is_dir($path)) {
                $overrides[] = $dir;
            }
        }
        $rows[] = array($t['b_d_override'], count($overrides) ? 'fail' : 'ok', count($overrides) ? implode(', ', $overrides) : $t['b_d_override_none']);

        return $rows;
    }

    /**
     * Price the module would compare for one product, for the shop's default
     * currency and country as a guest.
     *
     * @return string
     */
    public static function priceProbe($idProduct, $idPa, $idShop, $idLang)
    {
        $state = PriceAlertMegPricing::productState($idProduct, $idPa, $idShop, $idLang);
        if ($state['gone']) {
            return $state['reason'];
        }
        $idCurrency = (int) Configuration::get('PS_CURRENCY_DEFAULT');
        $price = PriceAlertMegPricing::price($idProduct, $idPa, $idShop, $idCurrency, 0, 0, $idLang);
        $out = $state['name'] . ': ' . ($price === null ? 'n/a' : PriceAlertMegPricing::format($price, $idCurrency, $idLang) . ' (' . $price . ')');
        $out .= ' | active=' . ($state['ok'] ? 'yes' : 'no (' . $state['reason'] . ')') . ' | in stock=' . ($state['stock'] ? 'yes' : 'no');

        return $out;
    }
}