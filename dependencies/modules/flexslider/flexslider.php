<?php
/**
 * 2019-2026 MEG Venture
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 *
 *  @author    MEG Venture
 *  @copyright 2019-2026 MEG Venture
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/*
 * WidgetInterface lived in the global namespace on PrestaShop 1.7.x
 * (classes/module/WidgetInterface.php) and moved to
 * PrestaShop\PrestaShop\Core\Module\WidgetInterface on newer core versions,
 * with no global-namespace alias shipped. Resolve whichever one this shop
 * actually has to the global name before the class declaration below needs it.
 */
if (!interface_exists('WidgetInterface', false)
    && interface_exists('PrestaShop\\PrestaShop\\Core\\Module\\WidgetInterface')
) {
    class_alias('PrestaShop\\PrestaShop\\Core\\Module\\WidgetInterface', 'WidgetInterface');
}

require_once __DIR__ . '/classes/FlexSliderImage.php';
require_once __DIR__ . '/classes/FlexSliderSlide.php';
require_once __DIR__ . '/classes/MegVentureAdsWidget.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class FlexSlider extends Module implements WidgetInterface
{
    /** @var string 'fade' or 'slide' transition between slides. */
    const K_ANIMATION = 'FLEXSLIDER_ANIMATION';
    /** @var string Advance the slides automatically (bool). */
    const K_AUTOPLAY = 'FLEXSLIDER_AUTOPLAY';
    /** @var string Time each slide is shown, in milliseconds. */
    const K_SPEED = 'FLEXSLIDER_SPEED';
    /** @var string Jump back to the first slide after the last one (bool). */
    const K_LOOP = 'FLEXSLIDER_LOOP';
    /** @var string Show previous / next arrows (bool). */
    const K_ARROWS = 'FLEXSLIDER_ARROWS';
    /** @var string Show the row of navigation dots (bool). */
    const K_DOTS = 'FLEXSLIDER_DOTS';
    /** @var string Pause autoplay while the pointer is over the slider (bool). */
    const K_PAUSE = 'FLEXSLIDER_PAUSE_HOVER';
    /** @var string Slow "Ken Burns" zoom on the active image (bool). */
    const K_KENBURNS = 'FLEXSLIDER_KENBURNS';
    /** @var string Break the slider out to the full browser width (bool). */
    const K_FULLWIDTH = 'FLEXSLIDER_FULLWIDTH';
    /** @var string Fixed slider height in pixels, or 0 to follow the image. */
    const K_HEIGHT = 'FLEXSLIDER_HEIGHT';
    /** @var string Caption box alignment: left | center | right. */
    const K_CAPTION_POS = 'FLEXSLIDER_CAPTION_POS';
    /** @var string Pull the slider up to sit flush under the header (bool). */
    const K_FLUSH = 'FLEXSLIDER_FLUSH_TOP';

    const MIN_SPEED = 1000;
    const MAX_SPEED = 30000;
    const MAX_HEIGHT = 1200;

    /**
     * @var string[] Front positions the merchant can toggle on the config page.
     *               Whether the module is registered to the hook IS the setting,
     *               so the page and Design > Positions can never disagree.
     */
    const POSITION_HOOKS = array('displayHome', 'displayTop', 'displayFooter');

    /** @var string Accumulates admin notices (errors / confirmations). */
    private $html = '';

    /** @var array|null Per-request cache of the active slides for this visitor. */
    private $activeSlides;

    public function __construct()
    {
        $this->name = 'flexslider';
        $this->tab = 'front_office_features';
        $this->version = '2.1.0';
        $this->author = 'MEG Venture';
        $this->need_instance = 0;
        $this->module_key = 'bc029cc09c530906b250f47e8aff2d9d';
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.0.0', 'max' => _PS_VERSION_);

        parent::__construct();

        // No "&" in the display name: PrestaShop escapes it again when it prints
        // the configure header, so an ampersand shows up as a literal "&amp;".
        $this->displayName = $this->l('Hero Slider - Full-Width Homepage Banner and Video');
        $this->description = $this->l('A modern, responsive full-width slideshow for your home page. Show banners, promotions and videos with headlines and call-to-action buttons. Fade or slide, autoplay, Ken Burns zoom, per-language slides — no jQuery, works with any theme.');
        $this->confirmUninstall = $this->l('This removes the module, its slides and its settings. Do you want to continue?');
    }

    /* -------------------------------------------------------------------------
     *  Install / uninstall
     * ---------------------------------------------------------------------- */

    public function install()
    {
        if (!parent::install() || !$this->installDb()) {
            return false;
        }

        Configuration::updateValue(self::K_ANIMATION, 'fade');
        Configuration::updateValue(self::K_AUTOPLAY, 1);
        Configuration::updateValue(self::K_SPEED, 5000);
        Configuration::updateValue(self::K_LOOP, 1);
        Configuration::updateValue(self::K_ARROWS, 1);
        Configuration::updateValue(self::K_DOTS, 1);
        Configuration::updateValue(self::K_PAUSE, 1);
        Configuration::updateValue(self::K_KENBURNS, 0);
        Configuration::updateValue(self::K_FULLWIDTH, 0);
        Configuration::updateValue(self::K_HEIGHT, 0);
        Configuration::updateValue(self::K_CAPTION_POS, 'left');
        Configuration::updateValue(self::K_FLUSH, 1);

        return $this->registerHook('displayHome')
            && $this->registerHook('actionFrontControllerSetMedia')
            && $this->registerHook('actionAdminControllerSetMedia');
    }

    public function uninstall()
    {
        // Remove every stored image before dropping the table.
        $rows = Db::getInstance()->executeS(
            'SELECT image FROM `' . _DB_PREFIX_ . 'flexslider_slide`'
        );
        if (is_array($rows)) {
            foreach ($rows as $row) {
                FlexSliderImage::delete($row['image']);
            }
        }

        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'flexslider_slide`');

        foreach ($this->settingKeys() as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    private function installDb()
    {
        return (bool) Db::getInstance()->execute(
            'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'flexslider_slide` (
                `id_slide` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
                `image` VARCHAR(128) NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL DEFAULT 0,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `title` VARCHAR(255) DEFAULT NULL,
                `caption` VARCHAR(500) DEFAULT NULL,
                `url` VARCHAR(255) DEFAULT NULL,
                `new_window` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `button_label` VARCHAR(64) DEFAULT NULL,
                `video_url` VARCHAR(255) DEFAULT NULL,
                `alt` VARCHAR(128) DEFAULT NULL,
                PRIMARY KEY (`id_slide`),
                KEY `id_lang` (`id_lang`, `active`, `position`),
                KEY `id_shop_lang` (`id_shop`, `id_lang`, `active`, `position`)
            ) ENGINE = ' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;'
        );
    }

    /**
     * @return string[]
     */
    private function settingKeys()
    {
        return array(
            self::K_ANIMATION, self::K_AUTOPLAY, self::K_SPEED, self::K_LOOP,
            self::K_ARROWS, self::K_DOTS, self::K_PAUSE, self::K_KENBURNS,
            self::K_FULLWIDTH, self::K_HEIGHT, self::K_CAPTION_POS, self::K_FLUSH,
        );
    }

    /* -------------------------------------------------------------------------
     *  Video helpers (YouTube / Vimeo)
     * ---------------------------------------------------------------------- */

    /**
     * Parses a YouTube or Vimeo link into the pieces the storefront needs to
     * open it in the lightbox. Returns false for anything else, so a slide with
     * an unrecognised video link simply behaves as a plain image.
     *
     * @param string $url
     *
     * @return array|false ['provider','id','embed'] or false
     */
    public static function parseVideo($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return false;
        }

        if (preg_match(
            '%(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})%i',
            $url,
            $m
        )) {
            return array(
                'provider' => 'youtube',
                'id' => $m[1],
                'embed' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0',
            );
        }

        if (preg_match('%vimeo\.com/(?:video/|channels/[\w]+/|groups/[^/]+/videos/)?(\d{6,})%i', $url, $m)) {
            return array(
                'provider' => 'vimeo',
                'id' => $m[1],
                'embed' => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1',
            );
        }

        return false;
    }

    /* -------------------------------------------------------------------------
     *  Configuration page
     * ---------------------------------------------------------------------- */

    /**
     * One line pointing to the free MEG Venture Updates module, shown on the
     * configuration page until that module is installed. A static link only:
     * nothing is requested from megventure.com.
     */
    private function renderMvuNotice()
    {
        if (Module::isInstalled('megventureupdates')) {
            return '';
        }
        $iso = Tools::strtolower((string) $this->context->language->iso_code);
        if (!in_array($iso, array('en', 'tr', 'fr', 'es', 'de', 'it', 'nl', 'pl', 'pt'), true)) {
            $iso = 'en';
        }
        $this->context->smarty->assign(array(
            'mvu_notice_text' => $this->l('Get updates for this module in one click: install the free MEG Venture Updates module.'),
            'mvu_notice_link' => $this->l('How it works'),
            'mvu_notice_url' => 'https://megventure.com/' . $iso . '/content/17-module-updates',
        ));

        return $this->display(__FILE__, 'views/templates/admin/mvu_notice.tpl');
    }

    public function getContent()
    {

        $this->html = '';

        // State-changing configure actions must be POST (CWE-352). Tools::isSubmit
        // matches GET; a forged AdminModules link could delete slides or rewrite
        // hero options while an employee is logged in.
        $isPost = isset($_SERVER['REQUEST_METHOD'])
            && strtoupper((string) $_SERVER['REQUEST_METHOD']) === 'POST';

        if ($isPost && Tools::isSubmit('submitFsPositions')) {
            $this->savePositions();
        } elseif ($isPost && Tools::isSubmit('submitFsOptions')) {
            $this->saveOptions();
        } elseif ($isPost && $this->isSlideAction() && !$this->canWriteSlides()) {
            // Slides belong to one shop each; never write them into whichever
            // shop happens to be the default while "All shops" is selected.
            $this->html .= $this->displayError($this->l('Slides cannot be changed while All shops or a shop group is selected. Choose a single shop in the shop selector first.'));
        } elseif ($isPost && Tools::isSubmit('submitFsAdd')) {
            $this->addSlide();
        } elseif ($isPost && Tools::isSubmit('submitFsEdit')) {
            $this->editSlide();
        } elseif ($isPost && Tools::isSubmit('submitFsDelete')) {
            $this->deleteSlide();
        } elseif ($isPost && Tools::isSubmit('submitFsToggle')) {
            $this->toggleSlide();
        } elseif ($isPost && Tools::isSubmit('submitFsMove')) {
            $this->moveSlide();
        }

        $this->addFlashMessage();

        $this->html .= $this->renderShopContextNotice();
        $this->html .= $this->renderConfig();
        $this->html .= $this->renderMvuNotice() . MegVentureAdsWidgetV2::render('https://megventure.com/en/module/virtualproductcombination/adswidget');

        return $this->html;
    }

    /**
     * Turns the fs_conf parameter left by a post/redirect/get cycle into a
     * confirmation banner, so refreshing the page never repeats an action.
     */
    private function addFlashMessage()
    {
        $messages = array(
            1 => $this->l('Positions updated.'),
            2 => $this->l('Settings saved.'),
            3 => $this->l('Slide added.'),
            4 => $this->l('Slide saved.'),
            5 => $this->l('Slide deleted.'),
            6 => $this->l('Visibility updated.'),
            7 => $this->l('Order updated.'),
        );
        $conf = (int) Tools::getValue('fs_conf');
        if (isset($messages[$conf])) {
            $this->html .= $this->displayConfirmation($messages[$conf]);
        }
    }

    private function getConfigureUrl($params = '')
    {
        return $this->context->link->getAdminLink('AdminModules', true)
            . '&configure=' . $this->name . $params;
    }

    /**
     * Warning shown when multistore is on and the back office is in the
     * "All shops" or shop-group context. Empty otherwise, so a single-shop
     * install sees no change.
     *
     * @return string
     */
    private function renderShopContextNotice()
    {
        if ($this->canWriteSlides()) {
            return '';
        }

        return '<div class="alert alert-warning">'
            // l() output is already HTML-escaped by the core.
            . $this->l('You are managing All shops or a shop group. Display settings saved here become the default for every shop that has no value of its own. Slides belong to one shop each, so choose a single shop in the shop selector at the top of the page to see, add, edit or reorder its slides.')
            . '</div>';
    }

    /**
     * Slide rows may be written with multistore off, or in one shop's context.
     *
     * @return bool
     */
    private function canWriteSlides()
    {
        return FlexSliderSlide::canWriteRows(
            (bool) Shop::isFeatureActive(),
            (int) Shop::getContext(),
            (int) Shop::CONTEXT_SHOP
        );
    }

    /**
     * @return bool True when the request is one of the slide-row actions.
     */
    private function isSlideAction()
    {
        foreach (array('submitFsAdd', 'submitFsEdit', 'submitFsDelete', 'submitFsToggle', 'submitFsMove') as $name) {
            if (Tools::isSubmit($name)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Registers or unregisters the display hooks to match the submitted
     * switches. Only hooks whose state changed are touched, so a merchant's
     * manual ordering in Design > Positions survives a save.
     */
    private function savePositions()
    {
        $ok = true;

        foreach (self::POSITION_HOOKS as $hook) {
            $wanted = (bool) Tools::getValue('hook_' . $hook);
            $registered = (bool) $this->isRegisteredInHook($hook);

            if ($wanted && !$registered) {
                $ok = $this->registerHook($hook) && $ok;
            } elseif (!$wanted && $registered) {
                $ok = $this->unregisterHook($hook) && $ok;
            }
        }

        if (!$ok) {
            $this->html .= $this->displayError($this->l('The positions could not be updated.'));

            return;
        }

        Tools::redirectAdmin($this->getConfigureUrl('&fs_conf=1'));
    }

    private function saveOptions()
    {
        $animation = Tools::getValue('animation') === 'slide' ? 'slide' : 'fade';
        $speed = (int) Tools::getValue('speed');
        $height = (int) Tools::getValue('height');
        $captionPos = Tools::getValue('caption_pos');

        if ($speed < self::MIN_SPEED || $speed > self::MAX_SPEED) {
            $this->html .= $this->displayError(sprintf(
                $this->l('Slide duration must be between %1$d and %2$d milliseconds.'),
                self::MIN_SPEED,
                self::MAX_SPEED
            ));

            return;
        }
        if ($height < 0 || $height > self::MAX_HEIGHT) {
            $this->html .= $this->displayError(sprintf(
                $this->l('Slider height must be between 0 (automatic) and %d pixels.'),
                self::MAX_HEIGHT
            ));

            return;
        }
        if (!in_array($captionPos, array('left', 'center', 'right'), true)) {
            $captionPos = 'left';
        }

        Configuration::updateValue(self::K_ANIMATION, $animation);
        Configuration::updateValue(self::K_AUTOPLAY, (int) (bool) Tools::getValue('autoplay'));
        Configuration::updateValue(self::K_SPEED, $speed);
        Configuration::updateValue(self::K_LOOP, (int) (bool) Tools::getValue('loop'));
        Configuration::updateValue(self::K_ARROWS, (int) (bool) Tools::getValue('arrows'));
        Configuration::updateValue(self::K_DOTS, (int) (bool) Tools::getValue('dots'));
        Configuration::updateValue(self::K_PAUSE, (int) (bool) Tools::getValue('pause_hover'));
        Configuration::updateValue(self::K_KENBURNS, (int) (bool) Tools::getValue('kenburns'));
        Configuration::updateValue(self::K_FULLWIDTH, (int) (bool) Tools::getValue('fullwidth'));
        Configuration::updateValue(self::K_HEIGHT, $height);
        Configuration::updateValue(self::K_CAPTION_POS, $captionPos);
        Configuration::updateValue(self::K_FLUSH, (int) (bool) Tools::getValue('flush_top'));

        Tools::redirectAdmin($this->getConfigureUrl('&fs_conf=2'));
    }

    private function addSlide()
    {
        $idLang = $this->resolveLang(Tools::getValue('id_lang'));

        if (empty($_FILES['image']['name'])) {
            $this->html .= $this->displayError($this->l('Please choose an image for the slide.'));

            return;
        }

        if (($error = $this->validateVideoUrl(Tools::getValue('video_url'))) !== '') {
            $this->html .= $this->displayError($error);

            return;
        }

        $image = FlexSliderImage::upload($_FILES['image']);
        if (!$image) {
            $this->html .= $this->displayError($this->l('Upload failed:') . ' ' . FlexSliderImage::getError());

            return;
        }

        $idShop = FlexSliderSlide::resolveShop();
        $slide = new FlexSliderSlide();
        $slide->id_shop = $idShop;
        $slide->image = $image;
        $slide->id_lang = $idLang;
        $slide->position = FlexSliderSlide::getNextPosition($idLang, $idShop);
        $slide->active = true;
        $this->fillSlideFromPost($slide);
        if ($this->slideUrlWasRejected()) {
            FlexSliderImage::delete($image);
            $this->html .= $this->displayError($this->l('The link must be an http(s) URL or a path starting with /.'));

            return;
        }

        if (!$slide->validateFields(false) || !$slide->add()) {
            FlexSliderImage::delete($image);
            $this->html .= $this->displayError($this->l('The slide could not be saved.'));

            return;
        }

        Tools::redirectAdmin($this->getConfigureUrl('&fs_conf=3'));
    }

    private function editSlide()
    {
        $slide = $this->loadSlide();
        if (!$slide) {
            $this->html .= $this->displayError($this->l('This slide no longer exists.'));

            return;
        }

        if (($error = $this->validateVideoUrl(Tools::getValue('video_url'))) !== '') {
            $this->html .= $this->displayError($error);

            return;
        }

        if (!empty($_FILES['image']['name'])) {
            $image = FlexSliderImage::upload($_FILES['image']);
            if (!$image) {
                $this->html .= $this->displayError($this->l('Upload failed:') . ' ' . FlexSliderImage::getError());

                return;
            }
            $old = $slide->image;
            $slide->image = $image;
        }

        $slide->active = (bool) Tools::getValue('active');
        $this->fillSlideFromPost($slide);
        if ($this->slideUrlWasRejected()) {
            if (isset($image)) {
                FlexSliderImage::delete($image);
            }
            $this->html .= $this->displayError($this->l('The link must be an http(s) URL or a path starting with /.'));

            return;
        }

        if (!$slide->validateFields(false) || !$slide->update()) {
            if (isset($image)) {
                FlexSliderImage::delete($image);
            }
            $this->html .= $this->displayError($this->l('The slide could not be saved.'));

            return;
        }

        if (isset($old)) {
            // The file may still be used by the same slide cloned to another shop.
            FlexSliderSlide::deleteImageIfUnused($old);
        }

        Tools::redirectAdmin($this->getConfigureUrl('&fs_conf=4'));
    }

    private function deleteSlide()
    {
        $slide = $this->loadSlide();
        if (!$slide) {
            $this->html .= $this->displayError($this->l('This slide no longer exists.'));

            return;
        }

        $idLang = (int) $slide->id_lang;
        $position = (int) $slide->position;

        if (!$slide->delete()) {
            $this->html .= $this->displayError($this->l('The slide could not be deleted.'));

            return;
        }

        FlexSliderSlide::reorderAfterDelete($idLang, $position, (int) $slide->id_shop);

        Tools::redirectAdmin($this->getConfigureUrl('&fs_conf=5'));
    }

    private function toggleSlide()
    {
        $slide = $this->loadSlide();
        if (!$slide) {
            $this->html .= $this->displayError($this->l('This slide no longer exists.'));

            return;
        }

        $slide->active = !$slide->active;
        $slide->update();

        Tools::redirectAdmin($this->getConfigureUrl('&fs_conf=6'));
    }

    private function moveSlide()
    {
        $slide = $this->loadSlide();
        if (!$slide) {
            $this->html .= $this->displayError($this->l('This slide no longer exists.'));

            return;
        }

        $direction = Tools::getValue('direction') === 'up' ? -1 : 1;
        $target = (int) $slide->position + $direction;

        $neighbour = FlexSliderSlide::getAtPosition((int) $slide->id_shop, (int) $slide->id_lang, $target);
        if (!$neighbour) {
            Tools::redirectAdmin($this->getConfigureUrl());
        }

        $other = new FlexSliderSlide((int) $neighbour['id_slide']);
        $other->position = (int) $slide->position;
        $slide->position = $target;
        $other->update();
        $slide->update();

        Tools::redirectAdmin($this->getConfigureUrl('&fs_conf=7'));
    }

    /**
     * @param mixed $url
     *
     * @return string Empty when acceptable, otherwise an error message.
     */
    private function validateVideoUrl($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }
        if (!self::parseVideo($url)) {
            return $this->l('The video link is not a recognised YouTube or Vimeo address. Leave it empty for an image-only slide.');
        }

        return '';
    }

    /**
     * Copies the editable, non-image fields from the request onto a slide.
     * Validation and escaping happen in ObjectModel, not here.
     *
     * @param FlexSliderSlide $slide
     *
     * @return void
     */
    private function fillSlideFromPost(FlexSliderSlide $slide)
    {
        $url = trim((string) Tools::getValue('url'));
        $video = trim((string) Tools::getValue('video_url'));

        $slide->title = Tools::getValue('title');
        $slide->caption = Tools::getValue('caption');
        // ObjectModel isUrlOrEmpty accepts a broad charset that still allows
        // javascript:/data: hrefs; FO templates escape HTML but not the
        // URL scheme, so store only http(s) or same-origin absolute paths.
        $slide->url = $this->sanitizeSlideUrl($url);
        $slide->new_window = (bool) Tools::getValue('new_window');
        $slide->button_label = Tools::getValue('button_label');
        $slide->video_url = self::parseVideo($video) ? $video : '';
        $slide->alt = Tools::getValue('alt');
    }

    /**
     * @param string $url
     *
     * @return string Empty when the URL is blank, "#", or an unsafe scheme
     */
    private function sanitizeSlideUrl($url)
    {
        $url = trim((string) $url);
        if ($url === '' || $url === '#') {
            return '';
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        if (isset($url[0]) && $url[0] === '/' && (strlen($url) === 1 || $url[1] !== '/')) {
            return $url;
        }

        return '';
    }

    /**
     * True when the submitted url was non-empty but sanitizeSlideUrl rejected it.
     *
     * @return bool
     */
    private function slideUrlWasRejected()
    {
        $raw = trim((string) Tools::getValue('url'));

        return $raw !== '' && $raw !== '#' && $this->sanitizeSlideUrl($raw) === '';
    }

    /**
     * @return FlexSliderSlide|null
     */
    private function loadSlide()
    {
        $id = (int) Tools::getValue('id_slide');
        if ($id <= 0) {
            return null;
        }

        $slide = new FlexSliderSlide($id);
        if (!Validate::isLoadedObject($slide)) {
            return null;
        }

        // A slide of another shop is treated as missing: an id posted from one
        // shop's page must never edit, toggle, move or delete another shop's slide.
        if (!FlexSliderSlide::belongsToShop($slide->id_shop, FlexSliderSlide::resolveShop())) {
            return null;
        }

        return $slide;
    }

    /**
     * Normalises a submitted language id to 0 (all languages) or a real,
     * installed language id.
     *
     * @param mixed $value
     *
     * @return int
     */
    private function resolveLang($value)
    {
        $id = (int) $value;
        if ($id === 0) {
            return 0;
        }

        return Language::getLanguage($id) ? $id : (int) Configuration::get('PS_LANG_DEFAULT');
    }

    private function renderConfig()
    {
        $languages = Language::getLanguages(true);

        // Tabs: "All languages" (id_lang 0) first, then one per active language.
        $tabs = array(array('id_lang' => 0, 'name' => $this->l('All languages')));
        foreach ($languages as $language) {
            $tabs[] = array(
                'id_lang' => (int) $language['id_lang'],
                'name' => $language['name'],
            );
        }

        $slidesByLang = array();
        foreach ($tabs as $tab) {
            // In the All shops / group context there is no single shop whose
            // slides could be listed; the notice above asks for a shop.
            $rows = $this->canWriteSlides() ? FlexSliderSlide::getForAdmin((int) $tab['id_lang']) : array();
            foreach ($rows as &$row) {
                $row['thumb'] = FlexSliderImage::exists($row['image'], 'admin_')
                    ? $this->_path . 'uploads/thumbs/admin_' . $row['image']
                    : '';
                $row['is_video'] = (bool) self::parseVideo($row['video_url']);
            }
            unset($row);
            $slidesByLang[(int) $tab['id_lang']] = $rows;
        }

        $this->context->smarty->assign(array(
            'fs_action' => $this->getConfigureUrl(),
            'fs_tabs' => $tabs,
            'fs_slides' => $slidesByLang,
            'fs_options' => $this->getOptions(),
            'fs_positions' => $this->getPositions(),
            'fs_health' => $this->getHealthChecks(),
        ));

        return $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }

    /**
     * The togglable positions, with their on/off state read from the hook
     * registry rather than from a stored copy.
     *
     * @return array
     */
    private function getPositions()
    {
        $labels = array(
            'displayHome' => array(
                $this->l('Home page'),
                $this->l('The main content area of the home page. Recommended.'),
            ),
            'displayTop' => array(
                $this->l('Top of every page'),
                $this->l('Below the header, on every page. Best with a short slider height.'),
            ),
            'displayFooter' => array(
                $this->l('Footer'),
                $this->l('In the footer of every page.'),
            ),
        );

        $positions = array();
        foreach (self::POSITION_HOOKS as $hook) {
            $positions[] = array(
                'hook' => $hook,
                'label' => $labels[$hook][0],
                'desc' => $labels[$hook][1],
                'enabled' => (bool) $this->isRegisteredInHook($hook),
            );
        }

        return $positions;
    }

    /**
     * @return array
     */
    private function getOptions()
    {
        return array(
            'animation' => Configuration::get(self::K_ANIMATION) === 'slide' ? 'slide' : 'fade',
            'autoplay' => (bool) Configuration::get(self::K_AUTOPLAY),
            'speed' => (int) Configuration::get(self::K_SPEED),
            'loop' => (bool) Configuration::get(self::K_LOOP),
            'arrows' => (bool) Configuration::get(self::K_ARROWS),
            'dots' => (bool) Configuration::get(self::K_DOTS),
            'pause_hover' => (bool) Configuration::get(self::K_PAUSE),
            'kenburns' => (bool) Configuration::get(self::K_KENBURNS),
            'fullwidth' => (bool) Configuration::get(self::K_FULLWIDTH),
            'height' => (int) Configuration::get(self::K_HEIGHT),
            'caption_pos' => in_array(Configuration::get(self::K_CAPTION_POS), array('left', 'center', 'right'), true)
                ? Configuration::get(self::K_CAPTION_POS)
                : 'left',
            'flush_top' => (bool) Configuration::get(self::K_FLUSH),
        );
    }

    /**
     * Practical readiness checks shown at the top of the config page, replacing
     * 1.x's wall of "if you get a 403 set your folder to 755" instructions.
     *
     * @return array
     */
    private function getHealthChecks()
    {
        $checks = array();
        $idLang = (int) Configuration::get('PS_LANG_DEFAULT');

        // 1. Image processing available.
        if (!function_exists('imagecreatetruecolor')) {
            $checks[] = array('type' => 'danger', 'text' => $this->l('PHP\'s GD image library is not available, so uploaded images cannot be resized. Ask your host to enable GD.'));
        }

        // 2. Uploads folder writable.
        $dir = FlexSliderImage::getThumbDir();
        if (is_dir($dir) && !is_writable($dir)) {
            $checks[] = array('type' => 'danger', 'text' => $this->l('The uploads folder is not writable. Set modules/flexslider/uploads (and its thumbs sub-folder) to 755.'));
        }

        // 3. At least one visible slide for the default language.
        if ($this->canWriteSlides() && FlexSliderSlide::countActiveForLang($idLang) === 0) {
            $checks[] = array('type' => 'warning', 'text' => $this->l('No visible slide yet for your default language. Add a slide below so the slider appears in your shop.'));
        }

        // 4. Registered somewhere, or reachable via the widget tag.
        $registered = false;
        foreach (self::POSITION_HOOKS as $hook) {
            if ($this->isRegisteredInHook($hook)) {
                $registered = true;
                break;
            }
        }
        if (!$registered) {
            $checks[] = array('type' => 'warning', 'text' => $this->l('The slider is not attached to any position. Turn on a position below, or place it in your theme with the widget tag.'));
        }

        // 5. A second home-page slider is a common "why are there two?" surprise.
        if ($this->isRegisteredInHook('displayHome')
            && Module::isInstalled('ps_imageslider')
            && Module::isEnabled('ps_imageslider')) {
            $checks[] = array('type' => 'info', 'text' => $this->l('PrestaShop\'s built-in "Image slider" (ps_imageslider) is also active on the home page. You will see two sliders unless you disable one of them.'));
        }

        if (!$checks) {
            $checks[] = array('type' => 'success', 'text' => $this->l('Everything looks good. Your slider is ready.'));
        }

        return $checks;
    }

    /* -------------------------------------------------------------------------
     *  Storefront
     * ---------------------------------------------------------------------- */

    /**
     * Active slides for this visitor (their language + the "all languages"
     * ones), decorated with their public image URL and video embed data.
     *
     * @return array
     */
    private function getActiveSlides()
    {
        if ($this->activeSlides !== null) {
            return $this->activeSlides;
        }

        $idLang = (int) $this->context->language->id;
        $slides = array();

        foreach (FlexSliderSlide::getForFront($idLang) as $row) {
            if (!FlexSliderImage::exists($row['image'], 'front_')) {
                continue;
            }

            $video = self::parseVideo($row['video_url']);
            $url = trim((string) $row['url']);

            $slides[] = array(
                'image' => $this->_path . 'uploads/thumbs/front_' . $row['image'],
                'title' => $row['title'],
                'caption' => $row['caption'],
                'url' => ($url === '#') ? '' : $url,
                'new_window' => (bool) $row['new_window'],
                'button_label' => trim((string) $row['button_label']),
                'video_embed' => $video ? $video['embed'] : '',
                'alt' => ($row['alt'] !== '' && $row['alt'] !== null) ? $row['alt'] : $row['title'],
            );
        }

        $this->activeSlides = $slides;

        return $this->activeSlides;
    }

    public function hookActionFrontControllerSetMedia()
    {
        if (!$this->getActiveSlides()) {
            return;
        }

        $this->context->controller->registerStylesheet(
            'modules-flexslider',
            'modules/' . $this->name . '/views/css/front.css',
            array('media' => 'all', 'priority' => 150)
        );
        $this->context->controller->registerJavascript(
            'modules-flexslider',
            'modules/' . $this->name . '/views/js/front.js',
            array('position' => 'bottom', 'priority' => 150)
        );
    }

    public function hookActionAdminControllerSetMedia()
    {
        if (Tools::getValue('configure') === $this->name) {
            $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
            $this->context->controller->addJS($this->_path . 'views/js/admin.js');
        }
    }

    public function hookDisplayHome($params)
    {
        return $this->renderWidget('displayHome', $params);
    }

    public function hookDisplayTop($params)
    {
        return $this->renderWidget('displayTop', $params);
    }

    public function hookDisplayFooter($params)
    {
        return $this->renderWidget('displayFooter', $params);
    }

    /**
     * @param string $hookName
     * @param array $configuration
     *
     * @return string
     */
    public function renderWidget($hookName, array $configuration)
    {
        if (!$this->getActiveSlides()) {
            return '';
        }

        $this->smarty->assign($this->getWidgetVariables($hookName, $configuration));

        return $this->fetch('module:flexslider/views/templates/front/slider.tpl');
    }

    /**
     * @param string $hookName
     * @param array $configuration
     *
     * @return array
     */
    public function getWidgetVariables($hookName, array $configuration)
    {
        $options = $this->getOptions();

        return array(
            'fs_slides' => $this->getActiveSlides(),
            'fs_animation' => $options['animation'],
            'fs_autoplay' => (int) $options['autoplay'],
            'fs_speed' => min(max($options['speed'], self::MIN_SPEED), self::MAX_SPEED),
            'fs_loop' => (int) $options['loop'],
            'fs_arrows' => (int) $options['arrows'],
            'fs_dots' => (int) $options['dots'],
            'fs_pause_hover' => (int) $options['pause_hover'],
            'fs_kenburns' => (int) $options['kenburns'],
            'fs_fullwidth' => (int) $options['fullwidth'],
            'fs_flush' => (int) $options['flush_top'],
            'fs_height' => (int) $options['height'],
            'fs_caption_pos' => $options['caption_pos'],
            'fs_close_label' => $this->l('Close'),
        );
    }
}
