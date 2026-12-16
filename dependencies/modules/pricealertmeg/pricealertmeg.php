<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/PriceAlertMegTools.php';
require_once dirname(__FILE__) . '/classes/PriceAlertMegTexts.php';
require_once dirname(__FILE__) . '/classes/PriceAlertMegStore.php';
require_once dirname(__FILE__) . '/classes/PriceAlertMegReport.php';
require_once dirname(__FILE__) . '/classes/PriceAlertMegPricing.php';
require_once dirname(__FILE__) . '/classes/PriceAlertMegMailer.php';
require_once dirname(__FILE__) . '/classes/PriceAlertMegRunner.php';

class Pricealertmeg extends Module
{
    const PREFIX = 'PAMEG_';

    /** Front texts the product page script needs. */
    protected static $frontKeys = array('f_title', 'f_intro', 'f_current', 'f_mode_drop', 'f_mode_target', 'f_target_label', 'f_email', 'f_consent',
        'f_privacy', 'f_submit', 'f_logged_as', 'f_exists', 'f_manage', 'f_loading', 'f_sending', 'e_generic', 'e_expired', 'e_required');

    protected $hooks = array('displayProductAdditionalInfo', 'displayFooterProduct', 'actionFrontControllerSetMedia', 'displayCustomerAccount',
        'actionDeleteGDPRCustomer', 'actionExportGDPRData', 'actionObjectCustomerDeleteAfter', 'actionProductDelete');

    /**
     * Hooks for this core. PrestaShop 1.7.0 themes print displayProductButtons, which became an alias of
     * displayProductAdditionalInfo only in 1.7.1.
     */
    public function installHooks()
    {
        $hooks = $this->hooks;
        if (version_compare(_PS_VERSION_, '1.7.1.0', '<')) {
            $hooks[] = 'displayProductButtons';
        }

        return $hooks;
    }

    public function __construct()
    {
        $this->name = 'pricealertmeg';
        $this->tab = 'pricing_promotion';
        $this->version = '1.0.3';
        $this->author = 'MEG Venture';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.0.0', 'max' => _PS_VERSION_);

        parent::__construct();

        $this->displayName = $this->l('Price Alert - Price Drop and Target Price Notifications');
        $this->description = $this->l('Visitors and customers ask to be e-mailed when a product or combination gets cheaper or reaches their target price. Double opt-in, cron check, e-mails in nine languages, account page, alert list with CSV export and GDPR support.');
        $this->confirmUninstall = $this->l('All price alerts and the send history will be deleted. Do you confirm?');
    }

    /** Default value of every setting (the name is without the prefix). */
    public static function defaults()
    {
        return array('PLACEMENT' => 'additional', 'MODES' => 'both', 'GUESTS' => '1', 'DOI' => '1', 'DOI_CUST' => '0', 'CONSENT' => '1',
            'MIN_DROP' => '0', 'IN_STOCK_ONLY' => '1', 'EXPIRE_DAYS' => '365', 'MAX_EMAIL' => '50', 'RATE' => '10', 'BATCH' => '500', 'LOG_DAYS' => '90');
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }
        if (!PriceAlertMegStore::install()) {
            $this->_errors[] = $this->l('The database tables could not be created.');

            return false;
        }
        foreach (self::defaults() as $k => $v) {
            Configuration::updateValue(self::PREFIX . $k, $v);
        }
        Configuration::updateGlobalValue(self::PREFIX . 'SECRET', PriceAlertMegTools::randomToken() . PriceAlertMegTools::randomToken());
        foreach ($this->installHooks() as $h) {
            if (!$this->registerHook($h)) {
                $this->_errors[] = sprintf($this->l('The hook %s could not be registered.'), $h);

                return false;
            }
        }

        return true;
    }

    public function uninstall()
    {
        foreach (array_keys(self::defaults()) as $k) {
            Configuration::deleteByName(self::PREFIX . $k);
        }
        Configuration::deleteByName(self::PREFIX . 'SECRET');
        Configuration::deleteByName(self::PREFIX . 'LAST_RUN');

        return PriceAlertMegStore::uninstall() && parent::uninstall();
    }

    /** Setting value, or its default when never saved. */
    public function getSetting($name, $idShop = null)
    {
        $v = Configuration::get(self::PREFIX . $name, null, null, $idShop ? (int) $idShop : null);
        if ($v === false || $v === null) {
            $d = self::defaults();

            return isset($d[$name]) ? $d[$name] : '';
        }

        return $v;
    }

    public function secret()
    {
        return (string) Configuration::get(self::PREFIX . 'SECRET') . (defined('_COOKIE_KEY_') ? _COOKIE_KEY_ : '');
    }

    public function sign($data)
    {
        return PriceAlertMegTools::sign($data, $this->secret());
    }

    public function verify($data, $token)
    {
        return PriceAlertMegTools::verify($data, $token, $this->secret());
    }

    public function idShop()
    {
        return isset($this->context->shop) && $this->context->shop->id ? (int) $this->context->shop->id : (int) Configuration::get('PS_SHOP_DEFAULT');
    }

    public function getCronUrl()
    {
        return $this->context->link->getModuleLink($this->name, 'cron', array('token' => $this->sign('cron')), true);
    }

    /** Language code of the current context, as far as the module has texts for it. */
    public function iso()
    {
        return PriceAlertMegTexts::resolveIso(isset($this->context->language) ? $this->context->language->iso_code : 'en');
    }

    protected function isProductPage()
    {
        $c = $this->context->controller;

        return is_object($c) && isset($c->php_self) && $c->php_self === 'product' && Tools::getValue('action') !== 'quickview';
    }

    public function hookActionFrontControllerSetMedia($params)
    {
        if (!$this->isProductPage()) {
            return;
        }
        $c = $this->context->controller;
        $c->registerStylesheet('pricealertmeg-front', 'modules/' . $this->name . '/views/css/front.css', array('media' => 'all', 'priority' => 150, 'version' => $this->version));
        $c->registerJavascript('pricealertmeg-formcheck', 'modules/' . $this->name . '/views/js/formcheck.js', array('position' => 'bottom', 'priority' => 149, 'version' => $this->version));
        $c->registerJavascript('pricealertmeg-front', 'modules/' . $this->name . '/views/js/front.js', array('position' => 'bottom', 'priority' => 150, 'version' => $this->version));
    }

    public function hookDisplayProductAdditionalInfo($params)
    {
        return $this->getSetting('PLACEMENT') === 'additional' ? $this->renderForm($params) : '';
    }

    /** PrestaShop 1.7.0: the additional information block of the product page. */
    public function hookDisplayProductButtons($params)
    {
        return $this->hookDisplayProductAdditionalInfo($params);
    }

    public function hookDisplayFooterProduct($params)
    {
        return $this->getSetting('PLACEMENT') === 'footer' ? $this->renderForm($params) : '';
    }

    /**
     * The same markup for every visitor: all dynamic data (price, e-mail, token)
     * is fetched by the script, so full-page caches may keep the product page.
     */
    protected function renderForm($params)
    {
        if (!$this->isProductPage()) {
            return '';
        }
        $idProduct = 0;
        if (isset($params['product'])) {
            $p = $params['product'];
            if (is_object($p) && !($p instanceof ArrayAccess) && isset($p->id)) {
                $idProduct = (int) $p->id;
            } elseif (is_array($p) || $p instanceof ArrayAccess) {
                $idProduct = isset($p['id_product']) ? (int) $p['id_product'] : 0;
            }
        }
        if (!$idProduct) {
            $idProduct = (int) Tools::getValue('id_product');
        }
        if (!$idProduct) {
            return '';
        }
        $iso = $this->iso();
        $all = PriceAlertMegTexts::all($iso);
        $en = PriceAlertMegTexts::all('en');
        $texts = array();
        foreach (self::$frontKeys as $k) {
            $texts[$k] = isset($all[$k]) ? $all[$k] : $en[$k];
        }
        foreach (array('r_active', 'r_pending', 'e_email', 'e_target', 'e_consent', 'e_rate', 'e_limit', 'e_product', 'e_login') as $k) {
            $texts[$k] = isset($all[$k]) ? $all[$k] : $en[$k];
        }
        $this->context->smarty->assign(array(
            'pam_ajax' => $this->context->link->getModuleLink($this->name, 'ajax', array(), true),
            'pam_id_product' => $idProduct,
            'pam_texts' => json_encode($texts),
            'pam_label' => $all['f_toggle'],
        ));

        return $this->display(__FILE__, 'views/templates/hook/form.tpl');
    }

    public function hookDisplayCustomerAccount($params)
    {
        $this->context->smarty->assign(array(
            'pam_account_url' => $this->context->link->getModuleLink($this->name, 'account', array(), true),
            'pam_account_label' => PriceAlertMegTexts::get($this->iso(), 'a_title'),
        ));

        return $this->display(__FILE__, 'views/templates/hook/account_link.tpl');
    }

    /** Pulls the e-mail and customer id out of what the GDPR module passes. */
    protected function person($customer)
    {
        if (is_string($customer)) {
            $decoded = json_decode($customer, true);
            $customer = is_array($decoded) ? $decoded : array();
        }
        if (is_object($customer)) {
            $customer = (array) $customer;
        }
        $email = is_array($customer) && isset($customer['email']) ? PriceAlertMegTools::normalizeEmail($customer['email']) : '';
        $id = 0;
        if (is_array($customer)) {
            $id = isset($customer['id']) ? (int) $customer['id'] : (isset($customer['id_customer']) ? (int) $customer['id_customer'] : 0);
        }

        return array($email, $id);
    }

    public function hookActionDeleteGDPRCustomer($customer)
    {
        list($email, $id) = $this->person($customer);
        PriceAlertMegStore::erasePerson($email, $id);

        return json_encode(true);
    }

    public function hookActionExportGDPRData($customer)
    {
        list($email, $id) = $this->person($customer);

        return json_encode($email !== '' ? PriceAlertMegReport::exportRows($email) : array());
    }

    public function hookActionObjectCustomerDeleteAfter($params)
    {
        if (isset($params['object']) && is_object($params['object'])) {
            PriceAlertMegStore::erasePerson(PriceAlertMegTools::normalizeEmail($params['object']->email), (int) $params['object']->id);
        }
    }

    public function hookActionProductDelete($params)
    {
        if (isset($params['id_product'])) {
            PriceAlertMegStore::deleteByProduct((int) $params['id_product']);
        }
    }

    public function getContent()
    {
        require_once dirname(__FILE__) . '/classes/PriceAlertMegAdmin.php';
        require_once dirname(__FILE__) . '/classes/PriceAlertMegCsrf.php';
        $admin = new PriceAlertMegAdmin($this);

        return $admin->render();
    }
}