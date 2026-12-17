<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * What the setup wizard does in the shop: installing and switching the
 * theme's modules, and reading and writing the few settings it offers.
 *
 * Every setting of another module written here was read from that module's
 * own code, and is written the way the module itself writes it. Nothing in
 * this class makes a request outside the shop.
 */
class MtsSetup
{
    /** Home page blocks the merchant can switch on and off, in the order they lead the page. */
    const HOME_LEAD = 'flexslider,ps_customtext,ps_featuredproducts,ps_newproducts,ps_bestsellers,ps_specials';
    const HOME_OPTIONAL = 'ps_newproducts,ps_bestsellers,ps_specials';

    /** @var Module */
    private $module;

    /** @var Context */
    private $context;

    public function __construct(Module $module, Context $context)
    {
        $this->module = $module;
        $this->context = $context;
    }

    /* ------------------------------------------------------------------ */
    /* Modules                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * @return string[] technical names of the modules the active theme turns on; this module and
     *                  PrestaShop's own ps_ modules (menus, link lists) are left out
     */
    public function themeModules()
    {
        $names = [];
        $theme = isset($this->context->shop->theme) ? $this->context->shop->theme : null;
        if (is_object($theme) && method_exists($theme, 'get')) {
            $list = $theme->get('global_settings.modules.to_enable', []);
            if (is_array($list)) {
                foreach ($list as $name) {
                    if (is_string($name) && Validate::isModuleName($name) && $name !== $this->module->name && strpos($name, 'ps_') !== 0) {
                        $names[] = $name;
                    }
                }
            }
        }

        return array_values(array_unique($names));
    }

    public function onDisk($name)
    {
        return Validate::isModuleName($name) && is_file(_PS_MODULE_DIR_ . $name . '/' . $name . '.php');
    }

    public function isInstalled($name)
    {
        return $this->onDisk($name) && (bool) Module::isInstalled($name);
    }

    public function isOn($name)
    {
        return $this->isInstalled($name) && (bool) Module::isEnabled($name);
    }

    /**
     * @return array[] one row per theme module: name, title, on_disk, installed, enabled, config (URL or '')
     */
    public function moduleRows()
    {
        $rows = [];
        foreach ($this->themeModules() as $name) {
            $onDisk = $this->onDisk($name);
            $installed = $onDisk && $this->isInstalled($name);
            $title = $name;
            $configurable = false;
            if ($onDisk) {
                try {
                    $instance = Module::getInstanceByName($name);
                    if ($instance) {
                        $title = (string) $instance->displayName;
                        $configurable = method_exists($instance, 'getContent');
                    }
                } catch (Exception $e) {
                    $title = $name;
                }
            }
            $rows[] = [
                'name' => $name,
                'title' => $title,
                'on_disk' => $onDisk,
                'installed' => $installed,
                'enabled' => $installed && $this->isOn($name),
                'config' => $installed && $configurable ? $this->configUrl($name) : '',
            ];
        }

        return $rows;
    }

    public function configUrl($name)
    {
        return $this->context->link->getAdminLink('AdminModules', true) . '&configure=' . urlencode($name);
    }

    private function manager()
    {
        $builder = '\PrestaShop\PrestaShop\Core\Addon\Module\ModuleManagerBuilder';
        if (!class_exists($builder)) {
            return null;
        }

        return call_user_func([$builder, 'getInstance'])->build();
    }

    /**
     * Installs a module that is on disk, or switches an installed one on or
     * off. Only the theme's own modules and the optional home page blocks
     * are accepted.
     *
     * @param string $name
     * @param string $action install | enable | disable
     *
     * @return bool
     */
    public function switchModule($name, $action)
    {
        $allowed = array_merge($this->themeModules(), explode(',', self::HOME_OPTIONAL));
        if (!in_array($name, $allowed, true) || !$this->onDisk($name)) {
            return false;
        }
        try {
            $manager = $this->manager();
            if ($action === 'install') {
                if ($this->isInstalled($name)) {
                    return $this->isOn($name) ? true : $this->switchModule($name, 'enable');
                }
                if ($manager) {
                    return (bool) $manager->install($name);
                }
                $instance = Module::getInstanceByName($name);

                return $instance && $instance->install();
            }
            if (!$this->isInstalled($name)) {
                return false;
            }
            if ($action === 'enable') {
                if ($manager) {
                    return (bool) $manager->enable($name);
                }
                $instance = Module::getInstanceByName($name);

                return $instance && $instance->enable();
            }
            if ($action === 'disable') {
                if ($manager) {
                    return (bool) $manager->disable($name);
                }
                $instance = Module::getInstanceByName($name);
                if ($instance) {
                    $instance->disable();
                }

                return (bool) $instance;
            }
        } catch (Exception $e) {
            return false;
        } catch (Throwable $e) {
            return false;
        }

        return false;
    }

    /* ------------------------------------------------------------------ */
    /* Module settings                                                     */
    /* ------------------------------------------------------------------ */

    /**
     * @return array current values of the settings step, keyed by form field; a module that is off has no keys
     */
    public function settingValues()
    {
        $v = [];
        if ($this->isOn('whatsappmeg')) {
            $v['wa_phone'] = (string) Configuration::get('WHATSAPPMEG_PHONE');
            $v['wa_float'] = $this->flag('WHATSAPPMEG_FLOAT_ON', 1);
            $v['wa_product'] = $this->flag('WHATSAPPMEG_PROD_ON', 1);
        }
        if ($this->isOn('priceandorder')) {
            $quote = $this->quoteSettings();
            if ($quote) {
                $v['po_mail'] = (string) $quote->recmail;
                $v['po_float'] = (int) (bool) $quote->show_floating_button;
            }
        }
        if ($this->isOn('megfaq')) {
            $count = (int) Configuration::get('MEGFAQ_HOME_COUNT');
            $v['faq_home'] = $this->flag('MEGFAQ_ON_HOME', 1);
            $v['faq_count'] = $count >= MtsWizard::FAQ_MIN && $count <= MtsWizard::FAQ_MAX ? $count : 6;
            $v['faq_ask'] = $this->flag('MEGFAQ_ASK', 1);
        }
        if ($this->isOn('backtotopmeg')) {
            $v['btt_top'] = $this->flag('BTTM_FRONT_ENABLE', 1);
            $v['btt_bottom'] = $this->flag('BTTM_FRONT_ENABLE_STB', 1);
        }
        if ($this->isOn('socialpower')) {
            $v['sp_product'] = $this->flag('SP_SHOW_PRODUCT', 1);
            $v['sp_float'] = $this->flag('SP_SHOW_FLOATING', 0);
        }
        if ($this->isOn('reportbrokenlink')) {
            $v['rbl_on'] = $this->flag('REPORTBROKENLINK_ENABLED', 1);
        }

        return $v;
    }

    private function flag($key, $default)
    {
        $value = Configuration::get($key);

        return $value === false || $value === null ? (int) $default : (int) (bool) $value;
    }

    /**
     * @return object|null the quote module's settings row of this shop
     */
    private function quoteSettings()
    {
        try {
            $instance = Module::getInstanceByName('priceandorder');
            if ($instance && method_exists($instance, 'getSettingsForShop')) {
                $row = $instance->getSettingsForShop((int) $this->context->shop->id);

                return is_object($row) ? $row : null;
            }
        } catch (Exception $e) {
            return null;
        }

        return null;
    }

    /**
     * Checks and saves the settings step. Nothing is written when one value
     * is wrong.
     *
     * @param array $in posted values, keyed like settingValues()
     *
     * @return string[] error codes: phone, mail, count, save; empty when saved
     */
    public function saveSettings(array $in)
    {
        $errors = [];
        $on = function ($key) use ($in) {
            return empty($in[$key]) ? 0 : 1;
        };
        $write = [];
        $quote = null;

        if ($this->isOn('whatsappmeg')) {
            $phone = isset($in['wa_phone']) && is_scalar($in['wa_phone']) ? trim((string) $in['wa_phone']) : '';
            if (strlen($phone) > 32 || ($phone !== '' && MtsWizard::phoneDigits($phone, (string) Configuration::get('WHATSAPPMEG_COUNTRY')) === '')) {
                $errors[] = 'phone';
            }
            $write['WHATSAPPMEG_PHONE'] = $phone;
            $write['WHATSAPPMEG_FLOAT_ON'] = (string) $on('wa_float');
            $write['WHATSAPPMEG_PROD_ON'] = (string) $on('wa_product');
        }
        if ($this->isOn('priceandorder')) {
            $mails = MtsWizard::emails(isset($in['po_mail']) ? $in['po_mail'] : '');
            $quote = $this->quoteSettings();
            if ($mails === null) {
                $errors[] = 'mail';
            } elseif (!$quote) {
                $errors[] = 'save';
            } else {
                foreach ($mails as $address) {
                    if (!Validate::isEmail($address)) {
                        $errors[] = 'mail';
                        break;
                    }
                }
                $quote->recmail = implode(',', $mails);
                $quote->show_floating_button = (bool) $on('po_float');
            }
        }
        if ($this->isOn('megfaq')) {
            $count = MtsWizard::wholeNumber(isset($in['faq_count']) ? $in['faq_count'] : '', MtsWizard::FAQ_MIN, MtsWizard::FAQ_MAX);
            if ($count === null) {
                $errors[] = 'count';
            }
            $write['MEGFAQ_ON_HOME'] = $on('faq_home');
            $write['MEGFAQ_HOME_COUNT'] = (int) $count;
            $write['MEGFAQ_ASK'] = $on('faq_ask');
        }
        if ($this->isOn('backtotopmeg')) {
            $write['BTTM_FRONT_ENABLE'] = $on('btt_top');
            $write['BTTM_FRONT_ENABLE_STB'] = $on('btt_bottom');
        }
        if ($this->isOn('socialpower')) {
            $write['SP_SHOW_PRODUCT'] = $on('sp_product');
            $write['SP_SHOW_FLOATING'] = $on('sp_float');
        }
        if ($this->isOn('reportbrokenlink')) {
            $write['REPORTBROKENLINK_ENABLED'] = $on('rbl_on');
        }

        if ($errors) {
            return array_values(array_unique($errors));
        }
        foreach ($write as $key => $value) {
            Configuration::updateValue($key, $value);
        }
        if ($quote) {
            try {
                if (!$quote->update()) {
                    return ['save'];
                }
            } catch (Exception $e) {
                return ['save'];
            }
        }
        Tools::clearCache();

        return [];
    }

    /* ------------------------------------------------------------------ */
    /* Home page                                                           */
    /* ------------------------------------------------------------------ */

    /**
     * @return int[] shop ids of the current back office context
     */
    private function shopIds()
    {
        return array_map('intval', Shop::getContextListShopID());
    }

    /**
     * @return string[] names of the modules on the home page hook of this shop, in page order
     */
    public function homeModules()
    {
        $idHook = (int) Hook::getIdByName('displayHome');
        if (!$idHook) {
            return [];
        }
        $rows = Db::getInstance()->executeS(
            'SELECT m.`name` FROM `' . _DB_PREFIX_ . 'hook_module` hm
            INNER JOIN `' . _DB_PREFIX_ . 'module` m ON m.`id_module` = hm.`id_module`
            WHERE hm.`id_hook` = ' . $idHook . ' AND hm.`id_shop` = ' . (int) $this->context->shop->id . '
            ORDER BY hm.`position` ASC'
        );
        $names = [];
        foreach ($rows ? $rows : [] as $row) {
            $names[] = (string) $row['name'];
        }

        return $names;
    }

    /**
     * @return array[] the optional home page blocks: name, available, on
     */
    public function homeBlocks()
    {
        $onHome = $this->homeModules();
        $rows = [];
        foreach (explode(',', self::HOME_OPTIONAL) as $name) {
            $rows[] = [
                'name' => $name,
                'available' => $this->onDisk($name),
                'on' => $this->isOn($name) && in_array($name, $onHome, true),
            ];
        }

        return $rows;
    }

    /**
     * @return CustomText|null the opening text object of this shop
     */
    private function openingObject()
    {
        if (!$this->isOn('ps_customtext')) {
            return null;
        }
        $file = _PS_MODULE_DIR_ . 'ps_customtext/classes/CustomText.php';
        if (!class_exists('CustomText', false) && is_file($file)) {
            require_once $file;
        }
        if (!class_exists('CustomText', false) || !method_exists('CustomText', 'getCustomTextIdByShop')) {
            return null;
        }
        $id = (int) CustomText::getCustomTextIdByShop((int) $this->context->shop->id);
        if (!$id) {
            return null;
        }
        $object = new CustomText($id);

        return Validate::isLoadedObject($object) ? $object : null;
    }

    /**
     * @return array|null per language id: ['title', 'text', 'foreign']; foreign marks a text written
     *                    elsewhere, which the wizard shows no fields for. null when the shop has no opening text block.
     */
    public function openingValues()
    {
        $object = $this->openingObject();
        if (!$object) {
            return null;
        }
        $out = [];
        foreach (Language::getLanguages(false) as $lang) {
            $idLang = (int) $lang['id_lang'];
            $html = is_array($object->text) && isset($object->text[$idLang]) ? (string) $object->text[$idLang] : '';
            $parts = MtsWizard::openingParts($html);
            $out[$idLang] = [
                'iso' => (string) $lang['iso_code'],
                'title' => $parts ? $parts['title'] : '',
                'text' => $parts ? $parts['text'] : '',
                'foreign' => $parts === null,
            ];
        }

        return $out;
    }

    /**
     * Checks and saves the home page step.
     *
     * @param array $in featured (number), blocks (names switched on), title and text (per language id),
     *                  replace (language ids whose text written elsewhere may be replaced)
     *
     * @return string[] error codes: featured, long, text, block; empty when saved
     */
    public function saveHome(array $in)
    {
        $errors = [];
        $featured = null;
        if ($this->isOn('ps_featuredproducts')) {
            $featured = MtsWizard::wholeNumber(isset($in['featured']) ? $in['featured'] : '', MtsWizard::FEATURED_MIN, MtsWizard::FEATURED_MAX);
            if ($featured === null) {
                return ['featured'];
            }
        }

        $object = $this->openingObject();
        $changedText = false;
        if ($object) {
            $titles = isset($in['title']) && is_array($in['title']) ? $in['title'] : [];
            $texts = isset($in['text']) && is_array($in['text']) ? $in['text'] : [];
            $replace = isset($in['replace']) && is_array($in['replace']) ? array_map('intval', $in['replace']) : [];
            $current = $this->openingValues();
            foreach ($current as $idLang => $now) {
                if ($now['foreign'] && !in_array((int) $idLang, $replace, true)) {
                    continue;
                }
                $html = MtsWizard::openingHtml(
                    isset($titles[$idLang]) ? $titles[$idLang] : '',
                    isset($texts[$idLang]) ? $texts[$idLang] : ''
                );
                if ($html === null) {
                    return ['long'];
                }
                // An empty pair leaves the text as it is: the block needs a text in the default language.
                if ($html === '' || (!$now['foreign'] && $html === MtsWizard::openingHtml($now['title'], $now['text']))) {
                    continue;
                }
                $object->text[$idLang] = $html;
                $changedText = true;
            }
        }

        if ($featured !== null) {
            Configuration::updateValue('HOME_FEATURED_NBR', $featured);
        }
        if ($changedText) {
            try {
                if (!$object->save()) {
                    $errors[] = 'text';
                }
            } catch (Exception $e) {
                $errors[] = 'text';
            }
        }

        $wanted = isset($in['blocks']) && is_array($in['blocks']) ? $in['blocks'] : [];
        $added = false;
        foreach ($this->homeBlocks() as $block) {
            $name = $block['name'];
            $want = in_array($name, $wanted, true);
            if (!$block['available'] || $want === $block['on']) {
                continue;
            }
            if ($want) {
                if (!$this->switchModule($name, 'install')) {
                    $errors[] = 'block';
                    continue;
                }
                $instance = Module::getInstanceByName($name);
                if (!$instance || !$instance->registerHook('displayHome')) {
                    $errors[] = 'block';
                    continue;
                }
                $added = true;
            } else {
                $instance = Module::getInstanceByName($name);
                if ($instance) {
                    $instance->unregisterHook((int) Hook::getIdByName('displayHome'));
                }
            }
        }
        if ($added) {
            $this->orderHome();
        }
        Tools::clearCache();

        return array_values(array_unique($errors));
    }

    /**
     * Makes the theme's own picture the first Hero Slider slide of this shop.
     * Does nothing when the shop already has a slide, or the theme ships no
     * picture. Only files inside the shop are read and written.
     *
     * @param string $theme theme folder name
     * @param array $texts title, caption, button
     *
     * @return bool whether a slide was added
     */
    public function seedHero($theme, array $texts)
    {
        if (!$this->isOn('flexslider') || !Validate::isDirName($theme)) {
            return false;
        }
        foreach (['FlexSliderImage', 'FlexSliderSlide'] as $class) {
            $file = _PS_MODULE_DIR_ . 'flexslider/classes/' . $class . '.php';
            if (!class_exists($class, false) && is_file($file)) {
                require_once $file;
            }
        }
        if (!class_exists('FlexSliderImage', false) || !class_exists('FlexSliderSlide', false)
            || !method_exists('FlexSliderImage', 'getBaseDir') || !method_exists('FlexSliderImage', 'isSafeName')) {
            return false;
        }
        $idShop = (int) $this->context->shop->id;
        $has = (int) Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'flexslider_slide` WHERE `id_shop` = ' . $idShop
        );
        $source = _PS_ALL_THEMES_DIR_ . $theme . '/assets/img/hero.jpg';
        if ($has > 0 || !is_file($source)) {
            return false;
        }
        $base = FlexSliderImage::getBaseDir();
        $thumbs = FlexSliderImage::getThumbDir();
        if ((!is_dir($thumbs) && !@mkdir($thumbs, 0755, true)) || !is_writable($base) || !is_writable($thumbs)) {
            return false;
        }
        $name = 'slide_megtheme_' . time() . '.jpg';
        if (!FlexSliderImage::isSafeName($name)) {
            return false;
        }
        $ok = ImageManager::resize($source, $thumbs . 'front_' . $name, 1920, null, 'jpg')
            && ImageManager::resize($source, $thumbs . 'admin_' . $name, 400, null, 'jpg')
            && @copy($source, $base . $name);
        if (!$ok) {
            foreach ([$thumbs . 'front_' . $name, $thumbs . 'admin_' . $name, $base . $name] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }

            return false;
        }
        $clean = function ($key, $max) use ($texts) {
            $value = isset($texts[$key]) && is_scalar($texts[$key]) ? trim(strip_tags((string) $texts[$key])) : '';

            return Tools::substr($value, 0, $max);
        };
        $slide = new FlexSliderSlide();
        $slide->id_shop = $idShop;
        $slide->image = $name;
        $slide->id_lang = 0;
        $slide->position = (int) FlexSliderSlide::getNextPosition(0, $idShop);
        $slide->active = true;
        $slide->title = $clean('title', 120);
        $slide->caption = $clean('caption', 300);
        $slide->button_label = $clean('button', 60);
        $slide->url = $this->context->link->getPageLink('new-products');
        $slide->new_window = false;
        $slide->video_url = '';
        $slide->alt = $clean('title', 120);
        if (!$slide->add()) {
            return false;
        }
        Configuration::updateValue('FLEXSLIDER_FULLWIDTH', 1);
        Tools::clearCache();

        return true;
    }

    /**
     * Puts the leading home page blocks in their order, and the rest behind
     * them as they stood. Only called after the merchant added a block.
     */
    private function orderHome()
    {
        $idHook = (int) Hook::getIdByName('displayHome');
        if (!$idHook) {
            return;
        }
        $lead = explode(',', self::HOME_LEAD);
        foreach ($this->shopIds() as $idShop) {
            $rows = Db::getInstance()->executeS(
                'SELECT hm.`id_module`, m.`name` FROM `' . _DB_PREFIX_ . 'hook_module` hm
                INNER JOIN `' . _DB_PREFIX_ . 'module` m ON m.`id_module` = hm.`id_module`
                WHERE hm.`id_hook` = ' . $idHook . ' AND hm.`id_shop` = ' . (int) $idShop . '
                ORDER BY hm.`position` ASC'
            );
            $ids = [];
            foreach ($rows ? $rows : [] as $row) {
                $ids[(string) $row['name']] = (int) $row['id_module'];
            }
            $position = 1;
            foreach (MtsWizard::homeOrder(array_keys($ids), $lead) as $name) {
                Db::getInstance()->update(
                    'hook_module',
                    ['position' => $position],
                    '`id_hook` = ' . $idHook . ' AND `id_shop` = ' . (int) $idShop . ' AND `id_module` = ' . (int) $ids[$name]
                );
                ++$position;
            }
        }
    }
}
