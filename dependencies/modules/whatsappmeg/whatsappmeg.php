<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

// WidgetInterface moved to a namespace on newer cores; the global name is kept for 1.7.0 to 1.7.5.
if (!interface_exists('WidgetInterface', false)
    && interface_exists('PrestaShop\\PrestaShop\\Core\\Module\\WidgetInterface')
) {
    class_alias('PrestaShop\\PrestaShop\\Core\\Module\\WidgetInterface', 'WidgetInterface');
}

require_once dirname(__FILE__) . '/classes/WhatsAppMegPhone.php';
require_once dirname(__FILE__) . '/classes/WhatsAppMegHours.php';
require_once dirname(__FILE__) . '/classes/WhatsAppMegSettings.php';
require_once dirname(__FILE__) . '/classes/WhatsAppMegAgent.php';
require_once dirname(__FILE__) . '/classes/WhatsAppMegChat.php';
require_once dirname(__FILE__) . '/classes/WhatsAppMegDiagnostics.php';
require_once dirname(__FILE__) . '/classes/WhatsAppMegTransfer.php';
require_once dirname(__FILE__) . '/classes/WhatsAppMegAdmin.php';
require_once dirname(__FILE__) . '/classes/WhatsAppMegCsrf.php';

class Whatsappmeg extends Module implements WidgetInterface
{
    /** Hooks registered on install. */
    public static $hooks = array(
        'actionFrontControllerSetMedia',
        'displayBeforeBodyClosingTag',
        'displayProductAdditionalInfo',
        'displayProductActions',
    );

    /**
     * Hooks to register on this core. PrestaShop 1.7.0 themes print displayProductButtons, which became an
     * alias of displayProductAdditionalInfo only in 1.7.1.
     *
     * @return array
     */
    public static function installHooks()
    {
        $hooks = self::$hooks;
        if (version_compare(_PS_VERSION_, '1.7.1.0', '<')) {
            $hooks[] = 'displayProductButtons';
        }

        return $hooks;
    }

    /** @var bool True once the stylesheet and script were registered for this page */
    protected static $assetsRegistered = false;

    /** @var bool True once the fallback tags were printed */
    protected static $fallbackPrinted = false;

    /** @var bool */
    protected static $floatingRendered = false;

    /** @var array|null */
    protected $noticeState = null;

    public function __construct()
    {
        $this->name = 'whatsappmeg';
        $this->tab = 'front_office_features';
        $this->version = '1.0.2';
        $this->author = 'MEG Venture';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.0.0', 'max' => _PS_VERSION_);

        parent::__construct();

        $this->displayName = $this->l('WhatsApp Chat - Floating Button, Agents and Ask on WhatsApp');
        $this->description = $this->l('A WhatsApp chat button for your shop: a floating button, an Ask on WhatsApp button on product pages, several agents with working hours and a widget for CMS pages. Plain wa.me links, no cookie and no external script. Free.');
        $this->confirmUninstall = $this->l('The agents and the settings of this module will be deleted. Do you confirm?');
    }

    /* ------------------------------------------------------------------ */
    /* Installation                                                        */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        if (!parent::install()) {
            return false;
        }
        if (!$this->installTables()) {
            $this->_errors[] = $this->l('The module tables could not be created.');
            parent::uninstall();

            return false;
        }
        foreach (WhatsAppMegSettings::defaults() as $key => $value) {
            if (in_array($key, WhatsAppMegSettings::$langKeys, true)) {
                continue;
            }
            if (Configuration::getGlobalValue(WhatsAppMegSettings::PREFIX . $key) === false) {
                Configuration::updateGlobalValue(WhatsAppMegSettings::PREFIX . $key, $value);
            }
        }
        $zone = (string) Configuration::get('PS_TIMEZONE');
        if ($zone !== '') {
            Configuration::updateGlobalValue(WhatsAppMegSettings::PREFIX . 'TZ', $zone);
        }
        foreach (self::installHooks() as $hook) {
            if (!$this->registerHook($hook)) {
                $this->_errors[] = sprintf($this->l('The hook %1$s could not be registered.'), $hook);
                $this->uninstall();

                return false;
            }
        }

        return true;
    }

    public function uninstall()
    {
        foreach (array_keys(WhatsAppMegSettings::defaults()) as $key) {
            Configuration::deleteByName(WhatsAppMegSettings::PREFIX . $key);
        }
        $db = Db::getInstance();
        $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'whatsappmeg_agent_lang`');
        $db->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'whatsappmeg_agent`');
        $this->removePhotos();

        return parent::uninstall();
    }

    protected function installTables()
    {
        $db = Db::getInstance();
        $engine = _MYSQL_ENGINE_;
        foreach (array('utf8mb4', 'utf8') as $charset) {
            $ok = $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'whatsappmeg_agent` (
                    `id_agent` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `id_shop` INT UNSIGNED NOT NULL DEFAULT 0,
                    `name` VARCHAR(100) NOT NULL,
                    `phone` VARCHAR(20) NOT NULL,
                    `avatar` VARCHAR(100) NOT NULL DEFAULT \'\',
                    `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                    `position` INT UNSIGNED NOT NULL DEFAULT 10,
                    `hours_mode` VARCHAR(10) NOT NULL DEFAULT \'global\',
                    `hours` TEXT NULL,
                    PRIMARY KEY (`id_agent`),
                    KEY `shop_active` (`id_shop`, `active`)
                ) ENGINE=' . $engine . ' DEFAULT CHARSET=' . $charset)
                && $db->execute('CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'whatsappmeg_agent_lang` (
                    `id_agent` INT UNSIGNED NOT NULL,
                    `id_lang` INT UNSIGNED NOT NULL,
                    `role` VARCHAR(100) NOT NULL DEFAULT \'\',
                    `message` VARCHAR(1000) NOT NULL DEFAULT \'\',
                    PRIMARY KEY (`id_agent`, `id_lang`)
                ) ENGINE=' . $engine . ' DEFAULT CHARSET=' . $charset);
            if ($ok) {
                return true;
            }
        }

        return false;
    }

    protected function removePhotos()
    {
        $dir = WhatsAppMegAgent::mediaDir();
        if (!is_dir($dir)) {
            return;
        }
        foreach (glob($dir . 'agent-*.jpg') ? glob($dir . 'agent-*.jpg') : array() as $file) {
            @unlink($file);
        }
        @unlink($dir . 'index.php');
        @unlink($dir . '.htaccess');
        @rmdir($dir);
    }

    /* ------------------------------------------------------------------ */
    /* Configuration page                                                  */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        $admin = new WhatsAppMegAdmin($this);

        return $admin->run() . $this->renderMvuNotice();
    }

    /**
     * Message shown when a back-office request has no valid module token.
     *
     * @return string
     */
    public function csrfError()
    {
        return $this->l('The page expired. Reload it and try again.');
    }

    protected function renderMvuNotice()
    {
        if (Module::isInstalled('megventureupdates')) {
            return '';
        }
        $iso = isset($this->context->language->iso_code) ? $this->context->language->iso_code : 'en';
        $this->context->smarty->assign(array(
            'mvu_notice_text' => $this->l('Get updates for this module in one click: install the free MEG Venture Updates module.'),
            'mvu_notice_link' => $this->l('How it works'),
            'mvu_notice_url' => 'https://megventure.com/' . preg_replace('/[^a-z]/', '', strtolower($iso)) . '/content/17-module-updates',
        ));

        return $this->display(__FILE__, 'views/templates/admin/mvu_notice.tpl');
    }

    /* ------------------------------------------------------------------ */
    /* Storefront                                                          */
    /* ------------------------------------------------------------------ */

    /**
     * Texts of the chat in the language of the visitor, as plain text (Module::l() returns escaped text).
     *
     * @return array
     */
    protected function labels()
    {
        $labels = array(
            'on' => $this->l('Online'),
            'off' => $this->l('Offline'),
            'chat' => $this->l('Chat on WhatsApp'),
            'close' => $this->l('Close'),
            'product_label' => $this->l('Ask on WhatsApp'),
            'product_message' => $this->l('Hello, I have a question about {product_name} (reference: {reference}). {page_url}'),
        );
        foreach ($labels as $key => $value) {
            $labels[$key] = html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
        }

        return $labels;
    }

    /**
     * @return WhatsAppMegChat
     */
    protected function chat()
    {
        $idShop = (int) $this->context->shop->id;
        $idLang = (int) $this->context->language->id;
        if ($this->noticeState === null) {
            $this->noticeState = array();
        }
        if (!isset($this->noticeState[$idLang])) {
            $this->noticeState[$idLang] = WhatsAppMegDiagnostics::noticeState($idShop, $idLang);
        }

        return new WhatsAppMegChat(array(
            'id_shop' => $idShop,
            'id_lang' => $idLang,
            'shop_name' => (string) $this->context->shop->name,
            'avatar_base' => $this->context->link->getBaseLink($idShop) . 'img/' . WhatsAppMegAgent::MEDIA_FOLDER . '/',
            'labels' => $this->labels(),
            'consent_live' => $this->noticeState[$idLang] === 'live',
        ));
    }

    /**
     * Page type of the settings for the page being built.
     *
     * @return string
     */
    protected function currentPage()
    {
        $controller = $this->context->controller;
        $name = '';
        if (is_object($controller) && !empty($controller->php_self)) {
            $name = (string) $controller->php_self;
        } else {
            $name = (string) Dispatcher::getInstance()->getController();
        }

        return WhatsAppMegChat::pageType($name);
    }

    public function hookActionFrontControllerSetMedia($params)
    {
        try {
            $idShop = (int) $this->context->shop->id;
            $idLang = (int) $this->context->language->id;
            if (!WhatsAppMegSettings::isEnabled($idShop)) {
                return;
            }
            $page = $this->currentPage();
            $floating = WhatsAppMegSettings::floating($idLang, $idShop);
            $product = WhatsAppMegSettings::product($idLang, $idShop);
            $needed = ($floating['enabled'] && in_array($page, $floating['pages'], true))
                || ($page === 'product' && $product['enabled']);
            if (!$needed || !$this->chat()->hasDestination()) {
                return;
            }
            $this->context->controller->registerStylesheet(
                'modules-whatsappmeg',
                'modules/' . $this->name . '/views/css/front.css',
                array('media' => 'all', 'priority' => 150, 'version' => $this->version)
            );
            $this->context->controller->registerJavascript(
                'modules-whatsappmeg',
                'modules/' . $this->name . '/views/js/front.js',
                array('position' => 'bottom', 'priority' => 150, 'version' => $this->version)
            );
            self::$assetsRegistered = true;
        } catch (Exception $e) {
            $this->logError('setMedia', $e);
        } catch (Throwable $e) {
            $this->logError('setMedia', $e);
        }
    }

    /**
     * Stylesheet and script tags for a page that did not register them (widget in a CMS page, quick view).
     *
     * @return string
     */
    protected function assetsFallback()
    {
        if (self::$assetsRegistered || self::$fallbackPrinted) {
            return '';
        }
        self::$fallbackPrinted = true;
        $base = (string) $this->getPathUri();
        if ($base === '') {
            $base = __PS_BASE_URI__ . 'modules/' . $this->name . '/';
        }
        $version = rawurlencode($this->version);

        return '<link rel="stylesheet" href="' . WhatsAppMegChat::h($base . 'views/css/front.css?v=' . $version) . '">'
            . '<script src="' . WhatsAppMegChat::h($base . 'views/js/front.js?v=' . $version) . '" defer></script>';
    }

    public function hookDisplayBeforeBodyClosingTag($params)
    {
        try {
            $idShop = (int) $this->context->shop->id;
            $idLang = (int) $this->context->language->id;
            if (self::$floatingRendered || !WhatsAppMegSettings::isEnabled($idShop)) {
                return '';
            }
            if ((int) Tools::getValue('content_only') || Tools::getValue('ajax')) {
                return '';
            }
            $floating = WhatsAppMegSettings::floating($idLang, $idShop);
            $page = $this->currentPage();
            if (!$floating['enabled'] || !in_array($page, $floating['pages'], true)) {
                return '';
            }
            $options = array();
            $productSettings = WhatsAppMegSettings::product($idLang, $idShop);
            if ($page === 'product' && $productSettings['enabled']) {
                $options = $this->productOptions($this->currentProduct(), $productSettings, false);
            }
            $chat = $this->chat();
            $model = $chat->build(WhatsAppMegChat::MODE_FLOATING, $options);
            if (!$model) {
                return '';
            }
            self::$floatingRendered = true;

            return $this->assetsFallback() . $chat->render($model);
        } catch (Exception $e) {
            $this->logError('displayBeforeBodyClosingTag', $e);
        } catch (Throwable $e) {
            $this->logError('displayBeforeBodyClosingTag', $e);
        }

        return '';
    }

    public function hookDisplayProductAdditionalInfo($params)
    {
        return $this->renderProductButton($params, 'info');
    }

    public function hookDisplayProductActions($params)
    {
        return $this->renderProductButton($params, 'actions');
    }

    /** PrestaShop 1.7.0: the additional information block of the product page. */
    public function hookDisplayProductButtons($params)
    {
        return $this->renderProductButton($params, 'info');
    }

    protected function renderProductButton($params, $position)
    {
        try {
            $idShop = (int) $this->context->shop->id;
            $idLang = (int) $this->context->language->id;
            if (!WhatsAppMegSettings::isEnabled($idShop)) {
                return '';
            }
            $settings = WhatsAppMegSettings::product($idLang, $idShop);
            $wanted = $settings['position'];
            if ($wanted === 'actions' && version_compare(_PS_VERSION_, '1.7.6.0', '<')) {
                // Themes before 1.7.6 have no displayProductActions: use the additional information block.
                $wanted = 'info';
            }
            if (!$settings['enabled'] || $wanted !== $position) {
                return '';
            }
            $product = isset($params['product']) ? $params['product'] : null;
            $chat = $this->chat();
            $model = $chat->build(WhatsAppMegChat::MODE_INLINE, $this->productOptions($product, $settings, true));
            if (!$model) {
                return '';
            }

            return $this->assetsFallback() . $chat->render($model);
        } catch (Exception $e) {
            $this->logError('product button', $e);
        } catch (Throwable $e) {
            $this->logError('product button', $e);
        }

        return '';
    }

    /**
     * Options of a chat for a product: the button text and message, the product name and reference.
     *
     * @param mixed $product
     * @param array $settings
     * @param bool $inline
     *
     * @return array
     */
    protected function productOptions($product, array $settings, $inline)
    {
        $labels = $this->labels();
        $options = array(
            'message' => $settings['message'] !== '' ? $settings['message'] : $labels['product_message'],
            'product_name' => $this->productValue($product, 'name'),
            'reference' => $this->productValue($product, 'reference'),
        );
        if ($inline) {
            $options['label'] = $settings['label'] !== '' ? $settings['label'] : $labels['product_label'];
            $options['agent_mode'] = $settings['agent_mode'];
        }

        return $options;
    }

    /**
     * The product of the product page, or null.
     *
     * @return mixed
     */
    protected function currentProduct()
    {
        $controller = $this->context->controller;
        if (is_object($controller) && method_exists($controller, 'getProduct')) {
            return $controller->getProduct();
        }

        return null;
    }

    /**
     * @param mixed $product Array, ProductLazyArray or Product
     * @param string $key
     *
     * @return string
     */
    protected function productValue($product, $key)
    {
        $value = '';
        if (is_array($product) || $product instanceof ArrayAccess) {
            $value = isset($product[$key]) ? $product[$key] : '';
        } elseif (is_object($product) && isset($product->$key)) {
            $value = $product->$key;
        }
        if (is_array($value)) {
            $value = reset($value);
        }

        return trim(strip_tags((string) $value));
    }

    /* ------------------------------------------------------------------ */
    /* Widget: {widget name='whatsappmeg' label='...' message='...' agent='choose'}                      */
    /* ------------------------------------------------------------------ */

    public function renderWidget($hookName = null, array $configuration = array())
    {
        try {
            $idShop = (int) $this->context->shop->id;
            if (!WhatsAppMegSettings::isEnabled($idShop)) {
                return '';
            }
            $options = array();
            if (!empty($configuration['label'])) {
                $options['label'] = trim(strip_tags((string) $configuration['label']));
            } else {
                $labels = $this->labels();
                $options['label'] = $labels['product_label'];
            }
            if (!empty($configuration['message'])) {
                $options['message'] = trim(strip_tags((string) $configuration['message']));
            }
            if (!empty($configuration['agent']) && in_array($configuration['agent'], WhatsAppMegSettings::$agentModes, true)) {
                $options['agent_mode'] = (string) $configuration['agent'];
            }
            $chat = $this->chat();
            $model = $chat->build(WhatsAppMegChat::MODE_INLINE, $options);
            if (!$model) {
                return '';
            }

            return $this->assetsFallback() . $chat->render($model);
        } catch (Exception $e) {
            $this->logError('widget', $e);
        } catch (Throwable $e) {
            $this->logError('widget', $e);
        }

        return '';
    }

    public function getWidgetVariables($hookName = null, array $configuration = array())
    {
        return array();
    }

    /**
     * @param string $where
     * @param Exception|Throwable $e
     */
    protected function logError($where, $e)
    {
        try {
            PrestaShopLogger::addLog('whatsappmeg ' . $where . ': ' . $e->getMessage(), 2, null, 'Module', (int) $this->id, true);
        } catch (Exception $ignored) {
            // Logging must never break a page.
        }
    }
}
