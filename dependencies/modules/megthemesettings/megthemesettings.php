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
require_once dirname(__FILE__) . '/classes/MtsHtml.php';
require_once dirname(__FILE__) . '/classes/MtsWizard.php';
require_once dirname(__FILE__) . '/classes/MtsSetup.php';

/**
 * Settings for the MEG themes: a setup wizard for the colour scheme, the
 * theme's modules and the home page, and an optional connection to
 * megventure.com for the reference page.
 *
 * Nothing is sent anywhere until the merchant clicks "Connect to
 * megventure.com" on the configuration page. Once connected, the shop reports
 * its active MEG theme at most once every seven days, from the back office
 * only. The storefront never makes a request.
 */
class Megthemesettings extends Module
{
    const VERSION = '1.3.0';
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
        $this->description = $this->l('Setup wizard and colour scheme for MEG themes, and an optional listing on the megventure.com reference page.');
    }

    public function install()
    {
        return parent::install()
            && $this->registerHook('displayHeader')
            && $this->registerHook('displayBackOfficeHeader')
            && $this->registerHook('displayAdminAfterHeader')
            && $this->registerHook('dashboardZoneOne');
    }

    public function uninstall()
    {
        foreach (['MTS_SCHEME', 'MTS_TOKEN', 'MTS_ACCOUNT', 'MTS_STATE', 'MTS_LISTED', 'MTS_LAST_REPORT', 'MTS_LAST_ERROR', 'MTS_WIZARD_DONE', 'MTS_HERO_SEEDED'] as $key) {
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
    /**
     * Once per theme: when the theme brought Hero Slider and the shop has no
     * slide yet, the theme's own picture becomes the first slide, so the home
     * page opens with a hero instead of an empty space. Local files only.
     */
    private function seedHeroOnce()
    {
        try {
            $theme = $this->activeTheme();
            if (!MtsSchemes::isMegTheme($theme) || (string) Configuration::get('MTS_HERO_SEEDED') === $theme) {
                return;
            }
            $setup = new MtsSetup($this, $this->context);
            if (!$setup->isOn('flexslider')) {
                return;
            }
            $setup->seedHero($theme, [
                'title' => $this->l('Useful things for every day'),
                'caption' => $this->l('New pieces arrive every week. Orders leave within two working days.'),
                'button' => $this->l('See what is new'),
            ]);
            Configuration::updateValue('MTS_HERO_SEEDED', $theme);
        } catch (Exception $e) {
            return;
        }
    }

    public function hookDisplayBackOfficeHeader()
    {
        $this->seedHeroOnce();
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
    /* Setup wizard                                                        */
    /* ------------------------------------------------------------------ */

    public function configureUrl($step = '', $note = '')
    {
        $url = $this->context->link->getAdminLink('AdminModules', true) . '&configure=' . $this->name;
        if ($step !== '') {
            $url .= '&mts_step=' . urlencode($step);
        }

        return $note !== '' ? $url . '&mts_note=' . urlencode($note) : $url;
    }

    /**
     * @return bool whether the active MEG theme still waits for its setup
     */
    public function setupPending()
    {
        $theme = $this->activeTheme();

        return MtsSchemes::isMegTheme($theme) && (string) Configuration::get('MTS_WIZARD_DONE') !== $theme;
    }

    /**
     * Back office: one line on the dashboard, the theme page and the module
     * pages while the active MEG theme has not been set up. A plain link, no
     * script and no request.
     */
    public function hookDisplayAdminAfterHeader()
    {
        try {
            if (!$this->setupPending()) {
                return '';
            }
            $controller = isset($this->context->controller->controller_name) ? (string) $this->context->controller->controller_name : '';
            if (!in_array($controller, ['AdminDashboard', 'AdminThemes', 'AdminModulesManage', 'AdminModules', 'AdminModulesSf'], true)) {
                return '';
            }
            if ($controller === 'AdminModules' && Tools::getValue('configure') === $this->name) {
                return '';
            }

            return $this->renderReminder(false);
        } catch (Exception $e) {
            return '';
        }
    }

    /**
     * PrestaShop 9 draws the dashboard without the hook above, so the
     * reminder goes into the dashboard's first column there.
     */
    public function hookDashboardZoneOne()
    {
        try {
            if (version_compare(_PS_VERSION_, '9.0.0', '<') || !$this->setupPending()) {
                return '';
            }

            return $this->renderReminder(true);
        } catch (Exception $e) {
            return '';
        }
    }

    private function renderReminder($inColumn)
    {
        $this->context->smarty->assign([
            'mts_in_column' => (bool) $inColumn,
            'mts_wizard_url' => $this->configureUrl(),
            'mts_dismiss_url' => $this->configureUrl() . '&mts_dismiss=1',
        ]);

        return $this->display(__FILE__, 'views/templates/hook/notice.tpl');
    }

    private function stepLabels()
    {
        return [
            'scheme' => $this->l('Colours'),
            'modules' => $this->l('Modules'),
            'settings' => $this->l('Module settings'),
            'home' => $this->l('Home page'),
            'connect' => $this->l('megventure.com'),
            'summary' => $this->l('Summary'),
        ];
    }

    private function noteText($code)
    {
        $notes = [
            'scheme' => $this->l('Colour scheme saved.'),
            'module_ok' => $this->l('Module updated.'),
            'settings' => $this->l('Module settings saved.'),
            'home' => $this->l('Home page saved.'),
            'done' => $this->l('Setup finished. You can come back to any step at any time.'),
            'dismissed' => $this->l('The setup reminder is hidden. The wizard stays here whenever you need it.'),
        ];

        return isset($notes[$code]) ? $notes[$code] : '';
    }

    private function errorText($code)
    {
        $errors = [
            'module_fail' => $this->l('The module could not be changed. Try it on the Module Manager page to see the reason.'),
            'phone' => $this->l('The WhatsApp number cannot be used. Write it in international form, for example +905321234567.'),
            'mail' => $this->l('Enter at least one valid e-mail address for quote requests. Separate several addresses with commas.'),
            'count' => sprintf($this->l('The number of questions must be a whole number between %1$d and %2$d.'), MtsWizard::FAQ_MIN, MtsWizard::FAQ_MAX),
            'featured' => sprintf($this->l('The number of products must be a whole number between %1$d and %2$d.'), MtsWizard::FEATURED_MIN, MtsWizard::FEATURED_MAX),
            'long' => sprintf($this->l('The opening text is too long. A heading can hold %1$d characters and a text %2$d, HTML tags included.'), MtsHtml::HEADING_MAX, MtsHtml::TEXT_MAX),
            'text' => $this->l('The opening text could not be saved.'),
            'block' => $this->l('One of the home page blocks could not be added. Check it on the Module Manager page.'),
            'save' => $this->l('The quote settings could not be saved.'),
        ];

        return isset($errors[$code]) ? $errors[$code] : $this->l('Something could not be saved.');
    }

    /**
     * The settings step: per module, the few fields the wizard offers.
     *
     * @return array[]
     */
    private function settingSections(MtsSetup $setup, array $values)
    {
        $switch = function ($name, $label, $hint = '') use ($values) {
            return ['name' => $name, 'type' => 'switch', 'label' => $label, 'hint' => $hint, 'value' => isset($values[$name]) ? $values[$name] : 0];
        };
        $fields = [
            'whatsappmeg' => [
                ['name' => 'wa_phone', 'type' => 'text', 'label' => $this->l('WhatsApp number'), 'hint' => $this->l('International form, for example +905321234567.'), 'value' => isset($values['wa_phone']) ? $values['wa_phone'] : ''],
                $switch('wa_float', $this->l('Floating chat button')),
                $switch('wa_product', $this->l('Chat button on product pages')),
            ],
            'priceandorder' => [
                ['name' => 'po_mail', 'type' => 'text', 'label' => $this->l('Quote requests go to'), 'hint' => $this->l('One or more e-mail addresses, separated by commas.'), 'value' => isset($values['po_mail']) ? $values['po_mail'] : ''],
                $switch('po_float', $this->l('Floating quote button')),
            ],
            'megfaq' => [
                $switch('faq_home', $this->l('Questions on the home page')),
                ['name' => 'faq_count', 'type' => 'number', 'label' => $this->l('How many questions on the home page'), 'hint' => '', 'value' => isset($values['faq_count']) ? $values['faq_count'] : 6, 'min' => MtsWizard::FAQ_MIN, 'max' => MtsWizard::FAQ_MAX],
                $switch('faq_ask', $this->l('Shoppers can ask a question')),
            ],
            'backtotopmeg' => [
                $switch('btt_top', $this->l('Back to top button')),
                $switch('btt_bottom', $this->l('Scroll to bottom button')),
            ],
            'socialpower' => [
                $switch('sp_product', $this->l('Share buttons on product pages')),
                $switch('sp_float', $this->l('Floating share bar')),
            ],
            'reportbrokenlink' => [
                $switch('rbl_on', $this->l('Shoppers can report a broken link')),
            ],
        ];
        $sections = [];
        foreach ($setup->moduleRows() as $row) {
            $row['fields'] = $row['enabled'] && isset($fields[$row['name']]) ? $fields[$row['name']] : [];
            $sections[] = $row;
        }

        return $sections;
    }

    /**
     * New module files can arrive with a theme zip before the shop has run
     * the module upgrade. The wizard page makes sure its reminder hooks are there.
     */
    private function ensureHooks()
    {
        foreach (['displayAdminAfterHeader', 'dashboardZoneOne'] as $hook) {
            if (!$this->isRegisteredInHook($hook)) {
                $this->registerHook($hook);
            }
        }
    }

    public function getContent()
    {
        $this->ensureHooks();
        $theme = $this->activeTheme();
        $isMeg = MtsSchemes::isMegTheme($theme);
        $setup = new MtsSetup($this, $this->context);
        $step = $isMeg ? MtsWizard::step(Tools::getValue('mts_step')) : 'connect';
        $errors = [];
        $posted = [];
        $notice = '';

        if ($isMeg && Tools::getValue('mts_dismiss')) {
            Configuration::updateValue('MTS_WIZARD_DONE', $theme);
            Tools::redirectAdmin($this->configureUrl($step, 'dismissed'));
        }

        if ($isMeg && Tools::isSubmit('submitMtsScheme')) {
            Configuration::updateValue('MTS_SCHEME', MtsSchemes::resolve($theme, (string) Tools::getValue('MTS_SCHEME')));
            Tools::redirectAdmin($this->configureUrl(MtsWizard::next('scheme'), 'scheme'));
        } elseif ($isMeg && Tools::isSubmit('submitMtsModule')) {
            $parts = explode(':', (string) Tools::getValue('submitMtsModule'), 2);
            $done = count($parts) === 2 && in_array($parts[0], ['install', 'enable', 'disable'], true)
                && $setup->switchModule($parts[1], $parts[0]);
            if ($done) {
                Tools::redirectAdmin($this->configureUrl('modules', 'module_ok'));
            }
            $errors[] = 'module_fail';
            $step = 'modules';
        } elseif ($isMeg && Tools::isSubmit('submitMtsSettings')) {
            $posted = (array) Tools::getValue('mts', []);
            $errors = $setup->saveSettings($posted);
            if (!$errors) {
                Tools::redirectAdmin($this->configureUrl(MtsWizard::next('settings'), 'settings'));
            }
            $step = 'settings';
        } elseif ($isMeg && Tools::isSubmit('submitMtsHome')) {
            $posted = (array) Tools::getValue('mts', []);
            $errors = $setup->saveHome($posted);
            if (!$errors) {
                Tools::redirectAdmin($this->configureUrl(MtsWizard::next('home'), 'home'));
            }
            $step = 'home';
        } elseif ($isMeg && Tools::isSubmit('submitMtsFinish')) {
            Configuration::updateValue('MTS_WIZARD_DONE', $theme);
            Tools::redirectAdmin($this->configureUrl('summary', 'done'));
        } elseif (Tools::isSubmit('submitMtsConnect')) {
            Tools::redirect($this->startConnect());
        } elseif (Tools::isSubmit('submitMtsListed')) {
            Configuration::updateGlobalValue('MTS_LISTED', Tools::getValue('MTS_LISTED') ? 1 : 0);
            $error = $this->report(10);
            $notice = $error === ''
                ? $this->displayConfirmation($this->l('Saved and sent to megventure.com.'))
                : $this->displayWarning($this->l('Saved in this shop, but megventure.com could not be reached. It will be sent again within a week.'));
            $step = 'connect';
        } elseif (Tools::isSubmit('submitMtsDisconnect')) {
            $this->disconnect();
            $notice = $this->displayConfirmation($this->l('Disconnected. This module no longer sends anything to megventure.com.'));
            $step = 'connect';
        }

        $note = $this->noteText((string) Tools::getValue('mts_note'));
        if ($note !== '') {
            $notice .= $this->displayConfirmation($note);
        }
        foreach ($errors as $code) {
            $notice .= $this->displayError($this->errorText($code));
        }

        $steps = [];
        foreach ($this->stepLabels() as $name => $label) {
            $steps[] = ['name' => $name, 'label' => $label, 'url' => $this->configureUrl($name), 'current' => $name === $step];
        }
        $lastReport = (int) Configuration::getGlobalValue('MTS_LAST_REPORT');
        $vars = [
            'mts_action' => $this->configureUrl($step),
            'mts_step' => $step,
            'mts_steps' => $steps,
            'mts_next_url' => $this->configureUrl(MtsWizard::next($step)),
            'mts_theme' => $theme,
            'mts_is_meg' => $isMeg,
            'mts_pending' => $this->setupPending(),
            'mts_scheme' => $this->scheme(),
            'mts_connected' => $this->isConnected(),
            'mts_own_token' => (string) Configuration::getGlobalValue('MTS_TOKEN') !== '',
            'mts_account' => (string) Configuration::getGlobalValue('MTS_ACCOUNT'),
            'mts_listed' => (int) Configuration::getGlobalValue('MTS_LISTED') === 1,
            'mts_last_report' => $lastReport > 0 ? date('Y-m-d H:i', $lastReport) : '',
            'mts_last_error' => (string) Configuration::getGlobalValue('MTS_LAST_ERROR'),
            'mts_shop_url' => $this->shopUrl(),
        ];
        if ($step === 'scheme') {
            $vars['mts_colours'] = MtsSchemes::colours($theme);
        } elseif ($step === 'modules' || $step === 'summary') {
            $vars['mts_modules'] = $setup->moduleRows();
        }
        if ($step === 'settings') {
            $values = $setup->settingValues();
            foreach ($values as $key => $value) {
                if ($posted && $errors) {
                    $values[$key] = isset($posted[$key]) && is_scalar($posted[$key]) ? (string) $posted[$key] : (is_int($value) ? 0 : '');
                }
            }
            $vars['mts_sections'] = $this->settingSections($setup, $values);
        } elseif ($step === 'home') {
            $vars['mts_featured_on'] = $setup->isOn('ps_featuredproducts');
            $vars['mts_featured'] = $posted && isset($posted['featured']) && is_scalar($posted['featured'])
                ? (string) $posted['featured'] : (int) Configuration::get('HOME_FEATURED_NBR');
            $vars['mts_featured_min'] = MtsWizard::FEATURED_MIN;
            $vars['mts_featured_max'] = MtsWizard::FEATURED_MAX;
            $titles = [
                'ps_newproducts' => $this->l('New products'),
                'ps_bestsellers' => $this->l('Best sellers'),
                'ps_specials' => $this->l('Products on sale'),
            ];
            $blocks = $setup->homeBlocks();
            foreach ($blocks as $i => $block) {
                $blocks[$i]['title'] = isset($titles[$block['name']]) ? $titles[$block['name']] : $block['name'];
            }
            $vars['mts_blocks'] = $blocks;
            $opening = $setup->openingValues();
            if ($opening && $errors && $posted) {
                // What was typed stays in the form; the template escapes it.
                foreach ($opening as $idLang => $one) {
                    foreach (['title', 'text'] as $part) {
                        if (isset($posted[$part][$idLang]) && is_scalar($posted[$part][$idLang])) {
                            $opening[$idLang][$part] = (string) $posted[$part][$idLang];
                        }
                    }
                }
            }
            $vars['mts_opening'] = $opening;
            $vars['mts_tags_inline'] = str_replace(',', ', ', MtsHtml::INLINE);
            $vars['mts_tags_block'] = str_replace(',', ', ', MtsHtml::BLOCK);
            $vars['mts_title_max'] = MtsHtml::HEADING_MAX;
            $vars['mts_text_max'] = MtsHtml::TEXT_MAX;
            $vars['mts_colours'] = MtsSchemes::colours($theme);
        }
        $this->context->smarty->assign($vars);
        $this->context->controller->addCSS($this->_path . 'views/css/admin.css');

        return $notice . $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }
}
