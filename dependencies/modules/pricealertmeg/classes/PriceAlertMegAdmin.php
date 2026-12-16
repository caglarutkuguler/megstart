<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/PriceAlertMegDiag.php';
require_once dirname(__FILE__) . '/PriceAlertMegTabs.php';

/**
 * The configure page: actions and the page frame. Each tab is built in PriceAlertMegTabs.
 */
class PriceAlertMegAdmin
{
    protected $m;
    protected $messages = array();
    protected $errors = array();

    public function __construct($module)
    {
        $this->m = $module;
    }

    public function ctx()
    {
        return Context::getContext();
    }

    public function shopIds()
    {
        return Shop::getContextListShopID();
    }

    public function baseUrl()
    {
        return $this->ctx()->link->getAdminLink('AdminModules', true) . '&configure=' . $this->m->name . '&module_name=' . $this->m->name;
    }

    public function filters()
    {
        $f = array();
        foreach (array('product', 'email', 'status', 'mode', 'from', 'to') as $k) {
            $f[$k] = trim((string) Tools::getValue('pameg_' . $k));
        }

        return $f;
    }

    public function filterQuery(array $f)
    {
        $q = '';
        foreach ($f as $k => $v) {
            if ($v !== '') {
                $q .= '&pameg_' . $k . '=' . urlencode($v);
            }
        }

        return $q;
    }

    public function render()
    {
        $t = PriceAlertMegTexts::all($this->ctx()->language->iso_code);
        $tabs = new PriceAlertMegTabs($this, $this->m);
        if (Tools::getValue('pameg_export')) {
            $tabs->exportCsv();
        }
        $refused = false;
        foreach (array('submitPamegSave', 'submitPamegRun', 'submitPamegTest', 'submitPamegDelete') as $submit) {
            if (Tools::isSubmit($submit) && !PriceAlertMegCsrf::check()) {
                // Missing or wrong module token: nothing is saved, sent or deleted.
                $refused = true;
                $this->errors[] = $t['b_csrf'];
                break;
            }
        }
        if ($refused) {
            // Request refused above.
        } elseif (Tools::isSubmit('submitPamegSave')) {
            $this->save($t);
        } elseif (Tools::isSubmit('submitPamegRun')) {
            $this->runNow($t);
        } elseif (Tools::isSubmit('submitPamegTest')) {
            $this->testMail($t);
        } elseif (Tools::isSubmit('submitPamegDelete')) {
            $this->messages[] = sprintf($t['b_deleted'], PriceAlertMegStore::deleteMany((array) Tools::getValue('pameg_ids')));
        }
        $tab = preg_replace('/[^a-z]/', '', (string) Tools::getValue('pameg_tab'));
        if (!in_array($tab, array('overview', 'alerts', 'settings', 'cron', 'diag', 'log'), true)) {
            $tab = 'overview';
        }
        $url = $this->baseUrl();
        $query = array();
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $hidden = array();
        foreach ($query as $k => $v) {
            if (is_string($v)) {
                $hidden[$k] = $v;
            }
        }
        if (method_exists($this->ctx()->controller, 'addCSS')) {
            $this->ctx()->controller->addCSS($this->m->getPathUri() . 'views/css/admin.css');
        }
        $vars = array_merge(array(
            'pam_t' => $t, 'pam_tab' => $tab, 'pam_url' => $url, 'pam_hidden' => $hidden,
            'pam_messages' => $this->messages, 'pam_errors' => $this->errors, 'pam_version' => $this->m->version,
            'pam_csrf' => PriceAlertMegCsrf::token(),
            'pam_tabs' => array('overview' => $t['b_tab_overview'], 'alerts' => $t['b_tab_alerts'], 'settings' => $t['b_tab_settings'],
                'cron' => $t['b_tab_cron'], 'diag' => $t['b_tab_diag'], 'log' => $t['b_tab_log']),
        ), $tabs->{'tab' . ucfirst($tab)}($t));
        $this->ctx()->smarty->assign($vars);
        $file = $this->m->getLocalPath() . $this->m->name . '.php';
        $this->ctx()->smarty->assign('pam_tab_html', $this->m->display($file, 'views/templates/admin/tab_' . $tab . '.tpl'));

        return $this->m->display($file, 'views/templates/admin/configure.tpl');
    }

    protected function save(array $t)
    {
        $bool = function ($n) {
            return Tools::getValue($n) ? '1' : '0';
        };
        $opt = function ($n, array $allowed, $default) {
            $v = (string) Tools::getValue($n);

            return in_array($v, $allowed, true) ? $v : $default;
        };
        $p = Pricealertmeg::PREFIX;
        Configuration::updateValue($p . 'PLACEMENT', $opt('pameg_placement', array('additional', 'footer', 'off'), 'additional'));
        Configuration::updateValue($p . 'MODES', $opt('pameg_modes', array('both', 'drop', 'target'), 'both'));
        foreach (array('GUESTS', 'DOI', 'DOI_CUST', 'CONSENT', 'IN_STOCK_ONLY') as $k) {
            Configuration::updateValue($p . $k, $bool('pameg_' . strtolower($k)));
        }
        Configuration::updateValue($p . 'MIN_DROP', (string) max(0, min(99, (float) str_replace(',', '.', (string) Tools::getValue('pameg_min_drop')))));
        Configuration::updateValue($p . 'EXPIRE_DAYS', (string) PriceAlertMegTools::clamp(Tools::getValue('pameg_expire_days'), 0, 3650));
        Configuration::updateValue($p . 'MAX_EMAIL', (string) PriceAlertMegTools::clamp(Tools::getValue('pameg_max_email'), 1, 1000));
        Configuration::updateValue($p . 'RATE', (string) PriceAlertMegTools::clamp(Tools::getValue('pameg_rate'), 1, 1000));
        Configuration::updateValue($p . 'BATCH', (string) PriceAlertMegTools::clamp(Tools::getValue('pameg_batch'), 10, 5000));
        Configuration::updateValue($p . 'LOG_DAYS', (string) PriceAlertMegTools::clamp(Tools::getValue('pameg_log_days'), 0, 3650));
        $this->messages[] = $t['b_saved'];
    }

    protected function runNow(array $t)
    {
        @set_time_limit(300);
        $runner = new PriceAlertMegRunner($this->m);
        $r = $runner->run((int) $this->m->getSetting('BATCH'));
        if ($r === null) {
            $this->errors[] = $t['b_c_busy'];

            return;
        }
        $this->messages[] = sprintf($t['b_c_result'], $r['checked'], $r['notified'], $r['failed'], $r['skipped']);
    }

    protected function testMail(array $t)
    {
        $ctx = $this->ctx();
        $email = isset($ctx->employee) && $ctx->employee->email ? $ctx->employee->email : '';
        $idShop = (int) $ctx->shop->id;
        $idProduct = (int) Db::getInstance()->getValue('SELECT `id_product` FROM `' . _DB_PREFIX_ . 'product` WHERE `active` = 1 ORDER BY `id_product`');
        if ($email === '' || !$idProduct) {
            $this->errors[] = $t['b_test_fail'];

            return;
        }
        $idLang = (int) $ctx->language->id;
        $idCurrency = (int) Configuration::get('PS_CURRENCY_DEFAULT');
        $price = PriceAlertMegPricing::price($idProduct, 0, $idShop, $idCurrency, 0, 0, $idLang);
        $price = $price === null ? 10.0 : $price;
        $alert = array('id_alert' => 0, 'id_shop' => $idShop, 'id_product' => $idProduct, 'id_product_attribute' => 0, 'id_customer' => 0, 'email' => $email,
            'id_lang' => $idLang, 'id_currency' => $idCurrency, 'mode' => 1, 'target_price' => 0, 'token' => str_repeat('0', 32));
        $mailer = new PriceAlertMegMailer($this->m);
        $r = $mailer->send($alert, 'drop', round($price * 1.25, 2), $price, $email);
        if ($r['ok']) {
            $this->messages[] = sprintf($t['b_test_sent'], $email);
        } else {
            $this->errors[] = $t['b_test_fail'] . ' ' . $r['error'];
        }
    }
}