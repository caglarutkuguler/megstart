<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/MtsSchemes.php';
require_once dirname(__FILE__) . '/classes/MtsHttp.php';

/**
 * Settings for the MEG themes: the colour scheme, and an optional connection
 * to megventure.com for the reference page.
 *
 * Nothing is sent anywhere until the merchant clicks "Connect to
 * megventure.com" on the configuration page. Once connected, the shop reports
 * its active MEG theme at most once every seven days, from the back office
 * only. The storefront never makes a request.
 */
class Megthemesettings extends Module
{
    const VERSION = '1.0.1';
    const SERVER = 'https://megventure.com';
    const SERVER_MODULE = 'megventureupdateserver';
    const SERVER_LANGS = 'en,tr,fr,es,de,it,nl,pl,pt';
    const STATE_TTL = 900;
    const REPORT_EVERY = 604800;

    public function __construct()
    {
        $this->name = 'megthemesettings';
        $this->tab = 'front_office_features';
        $this->version = self::VERSION;
        $this->author = 'MEG Venture';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('MEG Theme Settings');
        $this->description = $this->l('Colour scheme for MEG themes, and an optional listing on the megventure.com reference page.');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayHeader')
            && $this->registerHook('displayBackOfficeHeader');
    }

    public function uninstall()
    {
        foreach (['MTS_SCHEME', 'MTS_TOKEN', 'MTS_ACCOUNT', 'MTS_STATE', 'MTS_LISTED', 'MTS_LAST_REPORT', 'MTS_LAST_ERROR'] as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    /* ------------------------------------------------------------------ */
    /* Theme                                                               */
    /* ------------------------------------------------------------------ */

    /**
     * @return string directory name of the shop's active theme
     */
    public function activeTheme()
    {
        $shop = $this->context->shop;
        if ($shop && isset($shop->theme) && is_object($shop->theme) && method_exists($shop->theme, 'getName')) {
            return (string) $shop->theme->getName();
        }

        return isset($shop->theme_name) ? (string) $shop->theme_name : '';
    }

    /**
     * @return string version from the active theme's config/theme.yml, '' when it cannot be read
     */
    public function activeThemeVersion()
    {
        $shop = $this->context->shop;
        if ($shop && isset($shop->theme) && is_object($shop->theme) && method_exists($shop->theme, 'get')) {
            $version = $shop->theme->get('version');

            return is_scalar($version) ? substr((string) $version, 0, 32) : '';
        }

        return '';
    }

    public function scheme()
    {
        return MtsSchemes::resolve($this->activeTheme(), (string) Configuration::get('MTS_SCHEME'));
    }

    /**
     * Storefront: one small inline rule with the scheme's colours. No file,
     * no script, no request.
     */
    public function hookDisplayHeader()
    {
        $css = MtsSchemes::css($this->activeTheme(), (string) Configuration::get('MTS_SCHEME'));

        return $css === '' ? '' : '<style id="meg-theme-scheme">' . $css . '</style>';
    }

    /* ------------------------------------------------------------------ */
    /* megventure.com connection                                           */
    /* ------------------------------------------------------------------ */

    public function serverIso()
    {
        $iso = isset($this->context->language->iso_code) ? strtolower((string) $this->context->language->iso_code) : 'en';

        return in_array($iso, explode(',', self::SERVER_LANGS), true) ? $iso : 'en';
    }

    public function serverUrl($controller, array $query = [])
    {
        $url = self::SERVER . '/' . $this->serverIso() . '/module/' . self::SERVER_MODULE . '/' . $controller;

        return $query ? $url . '?' . http_build_query($query, '', '&') : $url;
    }

    public function shopUrl()
    {
        $shop = $this->context->shop;
        if ($shop && method_exists($shop, 'getBaseURL')) {
            $url = (string) $shop->getBaseURL(true);
            if ($url !== '') {
                return rtrim($url, '/');
            }
        }

        return rtrim(Tools::getShopDomainSsl(true) . __PS_BASE_URI__, '/');
    }

    /**
     * The shop's own token, or the one MEG Venture Updates already holds when
     * that module connected this shop: one approval serves both.
     */
    public function token()
    {
        $own = (string) Configuration::getGlobalValue('MTS_TOKEN');
        if ($own !== '') {
            return $own;
        }

        return (string) Configuration::getGlobalValue('MVU_TOKEN');
    }

    public function isConnected()
    {
        return $this->token() !== '';
    }

    /**
     * @return string the megventure.com approval URL; nothing is sent until the browser goes there
     */
    public function startConnect()
    {
        $state = bin2hex(Tools::getBytes(24));
        Configuration::updateGlobalValue('MTS_STATE', $state . ':' . time());

        return $this->serverUrl('connect', [
            'shop' => $this->shopUrl(),
            'return' => $this->context->link->getModuleLink($this->name, 'callback', [], true),
            'state' => $state,
        ]);
    }

    /**
     * @return string error code, '' when the shop is now connected
     */
    public function finishConnect($code, $state)
    {
        $stored = explode(':', (string) Configuration::getGlobalValue('MTS_STATE'));
        Configuration::updateGlobalValue('MTS_STATE', '');
        if (count($stored) !== 2 || $stored[0] === '' || !is_string($state)
            || !hash_equals($stored[0], $state) || time() - (int) $stored[1] > self::STATE_TTL) {
            return 'bad_state';
        }
        $reply = MtsHttp::postJson($this->serverUrl('api'), [
            'action' => 'token',
            'protocol' => 1,
            'iso' => $this->serverIso(),
            'code' => (string) $code,
            'shop_url' => $this->shopUrl(),
            'ps_version' => _PS_VERSION_,
            'php_version' => PHP_VERSION,
        ], 15);
        if (!$reply || empty($reply['ok']) || empty($reply['token'])) {
            return $reply && !empty($reply['error']) ? (string) $reply['error'] : 'network';
        }
        Configuration::updateGlobalValue('MTS_TOKEN', (string) $reply['token']);
        Configuration::updateGlobalValue('MTS_ACCOUNT', isset($reply['account']) ? (string) $reply['account'] : '');
        Configuration::updateGlobalValue('MTS_LAST_REPORT', 0);

        return '';
    }

    /**
     * Forgets this module's own token. A connection made by MEG Venture
     * Updates belongs to that module and is left alone.
     */
    private function disconnect()
    {
        $own = (string) Configuration::getGlobalValue('MTS_TOKEN');
        if ($own !== '') {
            MtsHttp::postJson($this->serverUrl('api'), ['action' => 'disconnect', 'protocol' => 1, 'token' => $own], 10);
        }
        Configuration::updateGlobalValue('MTS_TOKEN', '');
        Configuration::updateGlobalValue('MTS_ACCOUNT', '');
        Configuration::updateGlobalValue('MTS_LISTED', 0);
    }

    /**
     * Tells megventure.com which MEG theme is active and whether the merchant
     * asked to be listed. Does nothing when the shop is not connected.
     *
     * @return string error code, '' on success, 'not_connected' when nothing was sent
     */
    public function report($timeout)
    {
        if (!$this->isConnected()) {
            return 'not_connected';
        }
        Configuration::updateGlobalValue('MTS_LAST_REPORT', time());
        $theme = $this->activeTheme();
        $isMeg = MtsSchemes::isMegTheme($theme);
        $reply = MtsHttp::postJson($this->serverUrl('api'), [
            'action' => 'theme_check',
            'protocol' => 1,
            'iso' => $this->serverIso(),
            'token' => $this->token(),
            'shop_url' => $this->shopUrl(),
            'ps_version' => _PS_VERSION_,
            'php_version' => PHP_VERSION,
            'theme' => $isMeg ? $theme : '',
            'theme_version' => $isMeg ? $this->activeThemeVersion() : '',
            'listed' => (int) Configuration::getGlobalValue('MTS_LISTED') === 1 ? 1 : 0,
        ], $timeout);
        $error = '';
        if (!$reply) {
            $error = 'network';
        } elseif (empty($reply['ok'])) {
            $error = isset($reply['error']) ? substr((string) $reply['error'], 0, 32) : 'network';
            if ($error === 'invalid_token' && (string) Configuration::getGlobalValue('MTS_TOKEN') !== '') {
                Configuration::updateGlobalValue('MTS_TOKEN', '');
                Configuration::updateGlobalValue('MTS_ACCOUNT', '');
            }
        }
        Configuration::updateGlobalValue('MTS_LAST_ERROR', $error);

        return $error;
    }

    /**
     * Back office only: a connected shop reports at most once in seven days.
     * The time is recorded before the call, so a failure is not retried on
     * the next page.
     */
    public function hookDisplayBackOfficeHeader()
    {
        if (!$this->isConnected()) {
            return '';
        }
        if (time() - (int) Configuration::getGlobalValue('MTS_LAST_REPORT') < self::REPORT_EVERY) {
            return '';
        }
        try {
            $this->report(4);
        } catch (Exception $e) {
            Configuration::updateGlobalValue('MTS_LAST_ERROR', 'network');
        }

        return '';
    }

    /* ------------------------------------------------------------------ */
    /* Configuration page                                                  */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        $notice = '';
        $theme = $this->activeTheme();

        if (Tools::isSubmit('submitMtsScheme')) {
            Configuration::updateValue('MTS_SCHEME', MtsSchemes::resolve($theme, (string) Tools::getValue('MTS_SCHEME')));
            $notice = $this->displayConfirmation($this->l('Colour scheme saved.'));
        } elseif (Tools::isSubmit('submitMtsConnect')) {
            Tools::redirect($this->startConnect());
        } elseif (Tools::isSubmit('submitMtsListed')) {
            Configuration::updateGlobalValue('MTS_LISTED', Tools::getValue('MTS_LISTED') ? 1 : 0);
            $error = $this->report(10);
            $notice = $error === ''
                ? $this->displayConfirmation($this->l('Saved and sent to megventure.com.'))
                : $this->displayWarning($this->l('Saved in this shop, but megventure.com could not be reached. It will be sent again within a week.'));
        } elseif (Tools::isSubmit('submitMtsDisconnect')) {
            $this->disconnect();
            $notice = $this->displayConfirmation($this->l('Disconnected. This module no longer sends anything to megventure.com.'));
        }

        $lastReport = (int) Configuration::getGlobalValue('MTS_LAST_REPORT');
        $this->context->smarty->assign([
            'mts_action' => $this->context->link->getAdminLink('AdminModules', true) . '&configure=' . $this->name,
            'mts_theme' => $theme,
            'mts_is_meg' => MtsSchemes::isMegTheme($theme),
            'mts_schemes' => MtsSchemes::names($theme),
            'mts_scheme' => $this->scheme(),
            'mts_connected' => $this->isConnected(),
            'mts_own_token' => (string) Configuration::getGlobalValue('MTS_TOKEN') !== '',
            'mts_account' => (string) Configuration::getGlobalValue('MTS_ACCOUNT'),
            'mts_listed' => (int) Configuration::getGlobalValue('MTS_LISTED') === 1,
            'mts_last_report' => $lastReport > 0 ? date('Y-m-d H:i', $lastReport) : '',
            'mts_last_error' => (string) Configuration::getGlobalValue('MTS_LAST_ERROR'),
            'mts_shop_url' => $this->shopUrl(),
        ]);

        return $notice . $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }
}
