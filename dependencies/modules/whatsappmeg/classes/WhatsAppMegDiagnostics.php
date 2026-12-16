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
 * Health checks shown on the Diagnostics tab. Each row is array(level, html) with the level ok, info,
 * warning or error. Texts come from the module translations and are already escaped; every shop value is
 * escaped here.
 */
class WhatsAppMegDiagnostics
{
    /** @var Module */
    protected $module;

    /** @var array */
    protected $rows = array();

    /** @var array Modules that draw their own floating items, with the side they use */
    public static $floatingModules = array('backtotopmeg', 'popup', 'wecallyouback', 'socialpower', 'megsocialshare', 'notificationbar');

    /**
     * @param Module $module
     */
    public function __construct($module)
    {
        $this->module = $module;
    }

    /**
     * State of the cookie notice of the MEG Venture Cookie Consent module (eucookie): missing, disabled,
     * inactive (no notice or no text in this language) or live.
     *
     * @param int $idShop
     * @param int $idLang
     *
     * @return string
     */
    public static function noticeState($idShop, $idLang)
    {
        try {
            if (!Module::isInstalled('eucookie')) {
                return 'missing';
            }
            if (!Module::isEnabled('eucookie')) {
                return 'disabled';
            }
            if (!class_exists('EucookieClass', false)) {
                Module::getInstanceByName('eucookie');
            }
            if (!class_exists('EucookieClass', false)) {
                return 'missing';
            }
            $notice = EucookieClass::getByIdShop((int) $idShop);
            if (!$notice || !(int) $notice->active) {
                return 'inactive';
            }
            $content = is_array($notice->content)
                ? (isset($notice->content[(int) $idLang]) ? $notice->content[(int) $idLang] : '')
                : (string) $notice->content;

            return trim(strip_tags((string) $content)) === '' ? 'inactive' : 'live';
        } catch (Exception $e) {
            return 'missing';
        } catch (Throwable $e) {
            return 'missing';
        }
    }

    /**
     * Run every check for a shop.
     *
     * @param int $idShop
     *
     * @return array
     */
    public function run($idShop)
    {
        $this->rows = array();
        $idLang = (int) Configuration::get('PS_LANG_DEFAULT');
        $this->checkDestination($idShop, $idLang);
        $this->checkAgents($idShop, $idLang);
        $this->checkHours($idShop, $idLang);
        $this->checkAppearance($idShop, $idLang);
        $this->checkConsent($idShop, $idLang);
        $this->checkEnvironment($idShop);

        return $this->rows;
    }

    protected function add($level, $text)
    {
        $this->rows[] = array($level, $text);
    }

    protected function h($value)
    {
        return WhatsAppMegChat::h($value);
    }

    protected function checkDestination($idShop, $idLang)
    {
        $m = $this->module;
        if (!WhatsAppMegSettings::isEnabled($idShop)) {
            $this->add('warning', $m->l('The module is switched off in the settings, so nothing is shown to visitors.'));

            return;
        }
        $general = WhatsAppMegSettings::general($idLang, $idShop);
        if ($general['raw_phone'] !== '' && $general['default_phone'] === '') {
            $this->add('error', $m->l('The default WhatsApp number cannot be used. Write it in international form, for example +905321234567.'));
        }
        $chat = new WhatsAppMegChat(array(
            'id_shop' => $idShop, 'id_lang' => $idLang, 'shop_name' => '', 'avatar_base' => '',
            'labels' => array('on' => '', 'off' => '', 'chat' => '', 'close' => ''), 'consent_live' => false,
        ));
        if (!$chat->hasDestination()) {
            $this->add('error', $m->l('There is nobody to chat with in this shop: no enabled agent and no default number. Nothing is shown to visitors.'));
        } else {
            $this->add('ok', $m->l('There is somebody to chat with in this shop.'));
        }
        $floating = WhatsAppMegSettings::floating($idLang, $idShop);
        if ($floating['enabled'] && !$floating['pages']) {
            $this->add('warning', $m->l('The floating button is on, but no page type is selected for it.'));
        }
        $product = WhatsAppMegSettings::product($idLang, $idShop);
        if (!$floating['enabled'] && !$product['enabled']) {
            $this->add('info', $m->l('The floating button and the product page button are off. Only widgets are shown.'));
        }
    }

    protected function checkAgents($idShop, $idLang)
    {
        $m = $this->module;
        $rows = WhatsAppMegAgent::getForList($idShop, $idLang);
        $seen = array();
        $problems = 0;
        foreach ($rows as $row) {
            if (!(int) $row['active']) {
                continue;
            }
            $name = $this->h($row['name']);
            if (!WhatsAppMegPhone::isValid($row['phone'])) {
                $this->add('error', sprintf($m->l('The number of agent %1$s cannot be used, so this agent is not shown.'), $name));
                ++$problems;
            } elseif (isset($seen[$row['phone']])) {
                $this->add('warning', sprintf($m->l('Agents %1$s and %2$s have the same number.'), $name, $seen[$row['phone']]));
                ++$problems;
            } else {
                $seen[$row['phone']] = $name;
            }
            if ($row['hours_mode'] === 'custom') {
                $bad = WhatsAppMegHours::invalidDays(WhatsAppMegAgent::decodeDayTexts($row['hours']));
                if ($bad) {
                    $this->add('warning', sprintf($m->l('The working hours of agent %1$s cannot be read; those days count as closed.'), $name));
                    ++$problems;
                }
            }
        }
        if ($rows && !$problems) {
            $this->add('ok', sprintf($m->l('%1$d agents checked, no problem found.'), count($rows)));
        }
    }

    protected function checkHours($idShop, $idLang)
    {
        $m = $this->module;
        $hours = WhatsAppMegSettings::hours($idLang, $idShop);
        $bad = WhatsAppMegHours::invalidDays($hours['days']);
        if ($bad) {
            $this->add('warning', $m->l('The working hours of some days cannot be read; those days count as closed.'));
        }
        $stored = trim(WhatsAppMegSettings::value('TZ', null, $idShop));
        if ($stored !== '' && !in_array($stored, DateTimeZone::listIdentifiers(), true)) {
            $this->add('warning', sprintf($m->l('The time zone %1$s is not known; the time zone of the shop is used.'), $this->h($stored)));
        }
        if ($hours['mode'] === 'hide' && WhatsAppMegHours::isAlwaysClosed($hours['schedule'])) {
            $this->add('error', $m->l('The chat is hidden while nobody is available, and the store hours leave every day closed. Agents with their own hours can still be shown.'));
        }
        if ($hours['mode'] !== 'ignore') {
            $this->add('info', sprintf($m->l('Working hours are checked in the browser against the time zone %1$s.'), $this->h($hours['timezone'])));
        }
    }

    protected function checkAppearance($idShop, $idLang)
    {
        $m = $this->module;
        $floating = WhatsAppMegSettings::floating($idLang, $idShop);
        $ratio = WhatsAppMegSettings::contrast($floating['color'], $floating['text_color']);
        if ($ratio > 0 && $ratio < 4.5) {
            $this->add('warning', sprintf($m->l('The text and icon colour has a contrast of only %1$s to 1 on the background colour; 4.5 to 1 is recommended.'), number_format($ratio, 1)));
        } else {
            $this->add('ok', $m->l('The colours have enough contrast.'));
        }
        foreach (self::$floatingModules as $name) {
            if (Module::isInstalled($name) && Module::isEnabled($name)) {
                $this->add('info', sprintf($m->l('The module %1$s is active and may show its own floating item. If it covers the WhatsApp button, change the distance from the bottom or the side of the button.'), $this->h($name)));
            }
        }
        $this->add('info', sprintf($m->l('Theme: %1$s.'), $this->h($this->themeName())));
        $hook = $this->themeHasHook();
        if ($hook === false) {
            $this->add('warning', $m->l('The theme does not seem to print the displayBeforeBodyClosingTag hook, so the floating button cannot appear. Product page and widget buttons are not affected.'));
        }
    }

    protected function checkConsent($idShop, $idLang)
    {
        $m = $this->module;
        $state = self::noticeState($idShop, $idLang);
        $privacy = WhatsAppMegSettings::privacy($idShop);
        if ($privacy['require_consent']) {
            if ($state === 'live') {
                $this->add('ok', $m->l('The chat waits for the visitor to accept the cookie notice of the MEG Venture Cookie Consent module.'));
            } else {
                $this->add('warning', $m->l('The chat is set to wait for consent, but the Cookie Consent module (eucookie) is missing, switched off or has no notice in this language. The chat is shown at once.'));
            }
        } elseif ($state === 'live') {
            $this->add('info', $m->l('The chat sets no cookie and loads nothing from WhatsApp, so it does not wait for consent. Turn on Show the chat only after consent if your policy needs it.'));
        }
    }

    protected function checkEnvironment($idShop)
    {
        $m = $this->module;
        foreach (Whatsappmeg::installHooks() as $hook) {
            if (!$this->isRegistered($hook, $idShop)) {
                $this->add('error', sprintf($m->l('The module is not attached to the hook %1$s. Reset the module or attach it under Design, Positions.'), $this->h($hook)));
            }
        }
        $dir = WhatsAppMegAgent::mediaDir();
        if (is_dir($dir) ? !is_writable($dir) : !is_writable(_PS_IMG_DIR_)) {
            $this->add('warning', $m->l('The photo folder is not writable, so photos of agents cannot be uploaded.'));
        }
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            $this->add('warning', $m->l('The PHP image extension (GD) is missing, so photos of agents cannot be uploaded.'));
        }
        if (Configuration::get('PS_SMARTY_CACHE') || Configuration::get('PS_CSS_THEME_CACHE') || Configuration::get('PS_JS_THEME_CACHE')) {
            $this->add('info', $m->l('Smarty or CSS and JavaScript caching is on. After a change to the module files, clear the cache under Advanced Parameters, Performance.'));
        }
        $this->add('info', sprintf($m->l('Module %1$s, PrestaShop %2$s, PHP %3$s.'), $this->h($m->version), $this->h(_PS_VERSION_), $this->h(PHP_VERSION)));
    }

    protected function isRegistered($hook, $idShop)
    {
        try {
            return (bool) Hook::isModuleRegisteredOnHook($this->module, $hook, (int) $idShop);
        } catch (Exception $e) {
            return true;
        }
    }

    protected function themeName()
    {
        $shop = Context::getContext()->shop;
        if (isset($shop->theme) && is_object($shop->theme) && method_exists($shop->theme, 'getName')) {
            return (string) $shop->theme->getName();
        }

        return isset($shop->theme_name) ? (string) $shop->theme_name : '';
    }

    /**
     * Whether a template of the theme (or its parent) mentions the hook; null when the theme cannot be read.
     *
     * @return bool|null
     */
    protected function themeHasHook()
    {
        $dirs = array();
        foreach (array('_PS_THEME_DIR_', '_PS_PARENT_THEME_DIR_') as $constant) {
            if (defined($constant) && is_dir(constant($constant) . 'templates')) {
                $dirs[] = constant($constant) . 'templates';
            }
        }
        if (!$dirs) {
            return null;
        }
        $checked = 0;
        foreach ($dirs as $dir) {
            try {
                $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
                foreach ($iterator as $file) {
                    if (substr($file->getFilename(), -4) !== '.tpl') {
                        continue;
                    }
                    if (++$checked > 600) {
                        return null;
                    }
                    if (strpos((string) file_get_contents($file->getPathname()), 'displayBeforeBodyClosingTag') !== false) {
                        return true;
                    }
                }
            } catch (Exception $e) {
                return null;
            }
        }

        return false;
    }
}
