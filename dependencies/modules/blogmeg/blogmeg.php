<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/BlogmegTools.php';
require_once dirname(__FILE__) . '/classes/BlogmegSeo.php';
require_once dirname(__FILE__) . '/classes/BlogmegUrl.php';
require_once dirname(__FILE__) . '/classes/BlogmegImage.php';
require_once dirname(__FILE__) . '/classes/BlogmegPost.php';
require_once dirname(__FILE__) . '/classes/BlogmegCategory.php';
require_once dirname(__FILE__) . '/classes/BlogmegAuthor.php';
require_once dirname(__FILE__) . '/classes/BlogmegTag.php';
require_once dirname(__FILE__) . '/classes/BlogmegComment.php';
require_once dirname(__FILE__) . '/classes/BlogmegRepository.php';
require_once dirname(__FILE__) . '/classes/BlogmegCsrf.php';

if (!interface_exists('WidgetInterface', false)
    && interface_exists('PrestaShop\\PrestaShop\\Core\\Module\\WidgetInterface')
) {
    class_alias('PrestaShop\\PrestaShop\\Core\\Module\\WidgetInterface', 'WidgetInterface');
}

class Blogmeg extends Module implements WidgetInterface
{
    const PREFIX = 'BLOGMEG_';

    /** Back-office tabs: class name => [English name, icon]. The first one is the menu parent. */
    const PARENT_TAB = 'AdminBlogmeg';

    /** @var array hooks registered on install */
    public static $hooks = array(
        'moduleRoutes',
        'actionFrontControllerSetMedia',
        'displayHeader',
        'displayHome',
        'displayFooterProduct',
        'displayLeftColumn',
        'displayRightColumn',
        'gSitemapAppendUrls',
        'actionObjectProductDeleteAfter',
        'actionAdminControllerSetMedia',
    );

    /** @var array optional hooks of the official GDPR module */
    public static $gdprHooks = array('registerGDPRConsent', 'actionDeleteGDPRCustomer', 'actionExportGDPRData');

    /** @var array|null */
    protected static $breadcrumbJsonLd;

    public function __construct()
    {
        $this->name = 'blogmeg';
        $this->tab = 'content_management';
        $this->version = '1.0.3';
        $this->author = 'MEG Venture';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.0.0', 'max' => _PS_VERSION_);

        parent::__construct();

        $this->displayName = $this->l('Blog - Posts, Categories, Tags, Authors and Comments');
        $this->description = $this->l('A complete blog for your shop: posts with cover images and scheduled publishing, categories, tags and authors, friendly URLs, structured data, RSS and sitemap, moderated comments, related products and blog blocks for the home and product pages.');
        $this->confirmUninstall = $this->l('All posts, categories, tags, authors, comments and cover images of the blog will be deleted. Do you confirm?');

        Shop::addTableAssociation('blogmeg_post', array('type' => 'shop'));
        Shop::addTableAssociation('blogmeg_category', array('type' => 'shop'));
    }

    /**
     * Module::l() returns HTML-escaped text. The module works with plain
     * text everywhere (templates escape on output, meta tags are escaped by
     * the theme), so the escaping is undone here once.
     */
    public function l($string, $specific = false, $locale = null)
    {
        return html_entity_decode((string) parent::l($string, $specific, $locale), ENT_QUOTES, 'UTF-8');
    }

    /* ------------------------------------------------------------------ */
    /* Installation                                                        */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        if (!parent::install()) {
            if (!count($this->_errors)) {
                $this->_errors[] = $this->l('PrestaShop could not create the module entry. Check that the module and hook tables of the shop database still have AUTO_INCREMENT, then try again.');
            }

            return false;
        }
        if (!$this->installTables()) {
            $this->_errors[] = $this->l('The blog tables could not be created.');
            $this->uninstall();

            return false;
        }
        foreach ($this->defaultSettings() as $key => $value) {
            if (Configuration::get(self::PREFIX . $key) === false) {
                Configuration::updateValue(self::PREFIX . $key, $value);
            }
        }
        foreach ($this->defaultLangSettings() as $key => $value) {
            if (!Configuration::getIdByName(self::PREFIX . $key)) {
                $values = array();
                foreach (Language::getIDs(false) as $idLang) {
                    $values[(int) $idLang] = $value;
                }
                Configuration::updateValue(self::PREFIX . $key, $values, true);
            }
        }
        if ((string) Configuration::getGlobalValue(self::PREFIX . 'SECRET') === '') {
            Configuration::updateGlobalValue(self::PREFIX . 'SECRET', BlogmegTools::randomHex(32));
        }
        BlogmegImage::ensureDir();

        foreach (self::$hooks as $hookName) {
            if (!$this->registerHookWithFeedback($hookName)) {
                $this->uninstall();

                return false;
            }
        }
        foreach (self::$gdprHooks as $hookName) {
            try {
                $this->registerHook($hookName);
            } catch (Exception $e) {
                PrestaShopLogger::addLog('blogmeg: optional hook ' . $hookName . ': ' . $e->getMessage(), 2);
            }
        }
        if (!$this->installTabs()) {
            $this->_errors[] = $this->l('The back-office menu entries of the blog could not be created.');
            $this->uninstall();

            return false;
        }
        $this->createStarterCategory();

        return true;
    }

    public function uninstall()
    {
        $this->uninstallTabs();
        foreach (array_keys($this->defaultSettings()) as $key) {
            Configuration::deleteByName(self::PREFIX . $key);
        }
        foreach (array_keys($this->defaultLangSettings()) as $key) {
            Configuration::deleteByName(self::PREFIX . $key);
        }
        Configuration::deleteByName(self::PREFIX . 'SECRET');
        foreach ($this->tableNames() as $table) {
            Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . $table . '`');
        }
        $dir = BlogmegImage::dir();
        if (is_dir($dir)) {
            foreach ((array) scandir($dir) as $name) {
                if ($name !== '.' && $name !== '..' && is_file($dir . $name)) {
                    @unlink($dir . $name);
                }
            }
            @rmdir($dir);
        }

        return parent::uninstall();
    }

    /** @return string[] */
    public function tableNames()
    {
        return array(
            'blogmeg_post', 'blogmeg_post_lang', 'blogmeg_post_shop', 'blogmeg_post_category', 'blogmeg_post_tag',
            'blogmeg_post_product', 'blogmeg_post_related', 'blogmeg_category', 'blogmeg_category_lang',
            'blogmeg_category_shop', 'blogmeg_tag', 'blogmeg_author', 'blogmeg_author_lang', 'blogmeg_comment',
            'blogmeg_import_map',
        );
    }

    protected function installTables()
    {
        $engine = _MYSQL_ENGINE_;
        $charset = version_compare(_PS_VERSION_, '1.7.7.0', '>=') ? 'utf8mb4' : 'utf8';
        $p = _DB_PREFIX_;
        $tail = ' ENGINE=' . $engine . ' DEFAULT CHARSET=' . $charset;
        $sql = array(
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_post` (
                `id_blogmeg_post` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_category_default` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_author` INT UNSIGNED NOT NULL DEFAULT 0,
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `featured` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `allow_comments` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `date_publish` DATETIME NOT NULL,
                `cover` VARCHAR(128) NOT NULL DEFAULT '',
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_blogmeg_post`),
                KEY `visible` (`active`, `date_publish`),
                KEY `id_author` (`id_author`),
                KEY `id_category_default` (`id_category_default`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_post_lang` (
                `id_blogmeg_post` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `title` VARCHAR(255) NOT NULL DEFAULT '',
                `slug` VARCHAR(128) NOT NULL DEFAULT '',
                `summary` TEXT NULL,
                `content` MEDIUMTEXT NULL,
                `meta_title` VARCHAR(255) NOT NULL DEFAULT '',
                `meta_description` VARCHAR(512) NOT NULL DEFAULT '',
                `cover_alt` VARCHAR(255) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_blogmeg_post`, `id_lang`),
                KEY `slug` (`id_lang`, `slug`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_post_shop` (
                `id_blogmeg_post` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_blogmeg_post`, `id_shop`),
                KEY `id_shop` (`id_shop`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_post_category` (
                `id_blogmeg_post` INT UNSIGNED NOT NULL,
                `id_blogmeg_category` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_blogmeg_post`, `id_blogmeg_category`),
                KEY `id_blogmeg_category` (`id_blogmeg_category`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_post_tag` (
                `id_blogmeg_post` INT UNSIGNED NOT NULL,
                `id_blogmeg_tag` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_blogmeg_post`, `id_blogmeg_tag`),
                KEY `id_blogmeg_tag` (`id_blogmeg_tag`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_post_product` (
                `id_blogmeg_post` INT UNSIGNED NOT NULL,
                `id_product` INT UNSIGNED NOT NULL,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id_blogmeg_post`, `id_product`),
                KEY `id_product` (`id_product`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_post_related` (
                `id_blogmeg_post` INT UNSIGNED NOT NULL,
                `id_related` INT UNSIGNED NOT NULL,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id_blogmeg_post`, `id_related`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_category` (
                `id_blogmeg_category` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_parent` INT UNSIGNED NOT NULL DEFAULT 0,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_blogmeg_category`),
                KEY `id_parent` (`id_parent`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_category_lang` (
                `id_blogmeg_category` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `name` VARCHAR(128) NOT NULL DEFAULT '',
                `slug` VARCHAR(128) NOT NULL DEFAULT '',
                `description` TEXT NULL,
                `meta_title` VARCHAR(255) NOT NULL DEFAULT '',
                `meta_description` VARCHAR(512) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_blogmeg_category`, `id_lang`),
                KEY `slug` (`id_lang`, `slug`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_category_shop` (
                `id_blogmeg_category` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_blogmeg_category`, `id_shop`),
                KEY `id_shop` (`id_shop`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_tag` (
                `id_blogmeg_tag` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_lang` INT UNSIGNED NOT NULL,
                `name` VARCHAR(64) NOT NULL,
                `slug` VARCHAR(128) NOT NULL,
                PRIMARY KEY (`id_blogmeg_tag`),
                UNIQUE KEY `lang_slug` (`id_lang`, `slug`),
                KEY `lang_name` (`id_lang`, `name`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_author` (
                `id_blogmeg_author` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_employee` INT UNSIGNED NOT NULL DEFAULT 0,
                `name` VARCHAR(128) NOT NULL,
                `slug` VARCHAR(128) NOT NULL DEFAULT '',
                `website` VARCHAR(255) NOT NULL DEFAULT '',
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_blogmeg_author`),
                KEY `slug` (`slug`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_author_lang` (
                `id_blogmeg_author` INT UNSIGNED NOT NULL,
                `id_lang` INT UNSIGNED NOT NULL,
                `job_title` VARCHAR(128) NOT NULL DEFAULT '',
                `bio` TEXT NULL,
                PRIMARY KEY (`id_blogmeg_author`, `id_lang`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_comment` (
                `id_blogmeg_comment` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_blogmeg_post` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
                `id_lang` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_customer` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_parent` INT UNSIGNED NOT NULL DEFAULT 0,
                `name` VARCHAR(64) NOT NULL,
                `email` VARCHAR(255) NOT NULL DEFAULT '',
                `content` TEXT NOT NULL,
                `status` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `consent` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `ip_hash` VARCHAR(64) NOT NULL DEFAULT '',
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_blogmeg_comment`),
                KEY `post_status` (`id_blogmeg_post`, `status`),
                KEY `email` (`email`(64)),
                KEY `ip_hash` (`ip_hash`)
            )" . $tail,
            "CREATE TABLE IF NOT EXISTS `{$p}blogmeg_import_map` (
                `source` VARCHAR(32) NOT NULL,
                `entity` VARCHAR(16) NOT NULL,
                `source_id` INT UNSIGNED NOT NULL,
                `target_id` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`source`, `entity`, `source_id`)
            )" . $tail,
        );
        foreach ($sql as $query) {
            if (!Db::getInstance()->execute($query)) {
                return false;
            }
        }

        return true;
    }

    protected function registerHookWithFeedback($hookName)
    {
        $ok = false;
        try {
            $ok = (bool) $this->registerHook($hookName);
        } catch (Exception $e) {
            $this->_errors[] = sprintf($this->l('The %1$s hook could not be registered: %2$s'), $hookName, $e->getMessage());

            return false;
        }
        if (!$ok) {
            $this->_errors[] = sprintf($this->l('The %s hook could not be registered. The shop database refused to create the hook entry, which usually means the hook table lost its AUTO_INCREMENT.'), $hookName);
        }

        return $ok;
    }

    /**
     * Menu names of the back-office tabs in the nine languages of the module.
     *
     * @return array class => [iso => name]
     */
    protected function tabNames()
    {
        return array(
            'AdminBlogmeg' => array('en' => 'Blog', 'tr' => 'Blog', 'fr' => 'Blog', 'de' => 'Blog', 'es' => 'Blog', 'it' => 'Blog', 'nl' => 'Blog', 'pl' => 'Blog', 'pt' => 'Blog'),
            'AdminBlogmegPosts' => array('en' => 'Posts', 'tr' => 'Yazılar', 'fr' => 'Articles', 'de' => 'Beiträge', 'es' => 'Entradas', 'it' => 'Articoli', 'nl' => 'Berichten', 'pl' => 'Wpisy', 'pt' => 'Artigos'),
            'AdminBlogmegCategories' => array('en' => 'Categories', 'tr' => 'Kategoriler', 'fr' => 'Catégories', 'de' => 'Kategorien', 'es' => 'Categorías', 'it' => 'Categorie', 'nl' => 'Categorieën', 'pl' => 'Kategorie', 'pt' => 'Categorias'),
            'AdminBlogmegAuthors' => array('en' => 'Authors', 'tr' => 'Yazarlar', 'fr' => 'Auteurs', 'de' => 'Autoren', 'es' => 'Autores', 'it' => 'Autori', 'nl' => 'Auteurs', 'pl' => 'Autorzy', 'pt' => 'Autores'),
            'AdminBlogmegComments' => array('en' => 'Comments', 'tr' => 'Yorumlar', 'fr' => 'Commentaires', 'de' => 'Kommentare', 'es' => 'Comentarios', 'it' => 'Commenti', 'nl' => 'Reacties', 'pl' => 'Komentarze', 'pt' => 'Comentários'),
            'AdminBlogmegSettings' => array('en' => 'Settings', 'tr' => 'Ayarlar', 'fr' => 'Paramètres', 'de' => 'Einstellungen', 'es' => 'Ajustes', 'it' => 'Impostazioni', 'nl' => 'Instellingen', 'pl' => 'Ustawienia', 'pt' => 'Definições'),
        );
    }

    public function installTabs()
    {
        $parentOfParent = (int) Tab::getIdFromClassName('SELL');
        $idParent = 0;
        $position = 0;
        foreach ($this->tabNames() as $class => $names) {
            if (Tab::getIdFromClassName($class)) {
                if ($class === self::PARENT_TAB) {
                    $idParent = (int) Tab::getIdFromClassName($class);
                }
                continue;
            }
            $tab = new Tab();
            $tab->class_name = $class;
            $tab->module = $this->name;
            $tab->active = 1;
            $tab->id_parent = $class === self::PARENT_TAB ? $parentOfParent : $idParent;
            if ($class === self::PARENT_TAB && property_exists($tab, 'icon')) {
                $tab->icon = 'article';
            }
            $tab->name = array();
            foreach (Language::getLanguages(false) as $lang) {
                $iso = Tools::strtolower($lang['iso_code']);
                $tab->name[(int) $lang['id_lang']] = isset($names[$iso]) ? $names[$iso] : $names['en'];
            }
            if (!$tab->add()) {
                return false;
            }
            if ($class === self::PARENT_TAB) {
                $idParent = (int) $tab->id;
            }
            ++$position;
        }

        return true;
    }

    public function uninstallTabs()
    {
        foreach (array_reverse(array_keys($this->tabNames())) as $class) {
            $id = (int) Tab::getIdFromClassName($class);
            if ($id) {
                $tab = new Tab($id);
                $tab->delete();
            }
        }

        return true;
    }

    /**
     * One category so that the first post can be filed somewhere.
     */
    protected function createStarterCategory()
    {
        if ((int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_category`')) {
            return;
        }
        $names = array('en' => 'News', 'tr' => 'Haberler', 'fr' => 'Actualités', 'de' => 'Neuigkeiten', 'es' => 'Noticias', 'it' => 'Notizie', 'nl' => 'Nieuws', 'pl' => 'Aktualności', 'pt' => 'Novidades');
        $category = new BlogmegCategory();
        $category->active = 1;
        $category->id_parent = 0;
        $category->name = array();
        foreach (Language::getLanguages(false) as $lang) {
            $iso = Tools::strtolower($lang['iso_code']);
            $category->name[(int) $lang['id_lang']] = isset($names[$iso]) ? $names[$iso] : $names['en'];
        }
        $category->id_shop_list = Shop::getShops(false, null, true);
        $category->add();
    }

    /* ------------------------------------------------------------------ */
    /* Settings                                                            */
    /* ------------------------------------------------------------------ */

    /** @return array key => default value */
    public function defaultSettings()
    {
        return array(
            'PREFIX' => 'blog',
            'PER_PAGE' => '9',
            'LIST_STYLE' => 'grid',
            'LAYOUT' => 'layout-full-width',
            'SIDEBAR' => 'right',
            'SIDEBAR_SEARCH' => '1',
            'SIDEBAR_CATEGORIES' => '1',
            'SIDEBAR_LATEST' => '1',
            'SIDEBAR_TAGS' => '1',
            'SHOW_AUTHOR' => '1',
            'SHOW_DATE' => '1',
            'SHOW_READING_TIME' => '1',
            'RELATED_POSTS' => '3',
            'RELATED_PRODUCTS' => '1',
            'SCHEMA_TYPE' => 'BlogPosting',
            'BREADCRUMB_JSONLD' => 'auto',
            'INDEX_TAGS' => '0',
            'RSS_ENABLED' => '1',
            'RSS_COUNT' => '20',
            'RSS_FULL' => '0',
            'SITEMAP_ENABLED' => '1',
            'GSITEMAP' => '1',
            'IMAGE_WEBP' => '1',
            'HOME_ENABLED' => '1',
            'HOME_COUNT' => '3',
            'PRODUCT_ENABLED' => '1',
            'PRODUCT_COUNT' => '3',
            'COLUMN_BLOCK' => 'none',
            'COLUMN_COUNT' => '5',
            'COMMENTS_ENABLED' => '1',
            'COMMENTS_GUESTS' => '1',
            'COMMENTS_AUTO_APPROVE' => 'none',
            'COMMENTS_NOTIFY' => '1',
            'COMMENTS_NOTIFY_EMAIL' => '',
            'COMMENTS_MAX_LINKS' => '2',
            'COMMENTS_MIN_SECONDS' => '4',
            'COMMENTS_BLOCKLIST' => '',
            'COMMENTS_PRIVACY_CMS' => '0',
            'OLD_PREFIXES' => '[]',
        );
    }

    /** @return array key => default value in every language ('' = built-in translated text) */
    public function defaultLangSettings()
    {
        return array(
            'TITLE' => '',
            'INTRO' => '',
            'META_TITLE' => '',
            'META_DESCRIPTION' => '',
            'HOME_TITLE' => '',
            'COMMENTS_CONSENT' => '',
        );
    }

    /**
     * @param string $key without prefix
     * @param int|null $idShop
     *
     * @return string
     */
    public function getSetting($key, $idShop = null)
    {
        $value = $idShop ? Configuration::get(self::PREFIX . $key, null, null, (int) $idShop) : Configuration::get(self::PREFIX . $key);
        if ($value === false || $value === null) {
            $defaults = $this->defaultSettings();
            $value = isset($defaults[$key]) ? $defaults[$key] : '';
        }

        return (string) $value;
    }

    /**
     * @param string $key without prefix
     * @param int $idLang
     *
     * @return string
     */
    public function getLangSetting($key, $idLang)
    {
        $value = Configuration::get(self::PREFIX . $key, (int) $idLang);

        return $value === false || $value === null ? '' : (string) $value;
    }

    /**
     * Title of the blog in a language (setting, else the translated default).
     *
     * @param int $idLang
     *
     * @return string
     */
    public function blogTitle($idLang)
    {
        $title = trim($this->getLangSetting('TITLE', $idLang));

        return $title !== '' ? $title : $this->l('Blog');
    }

    /** @return string */
    public function secret()
    {
        $secret = (string) Configuration::getGlobalValue(self::PREFIX . 'SECRET');
        if ($secret === '') {
            $secret = BlogmegTools::randomHex(32);
            Configuration::updateGlobalValue(self::PREFIX . 'SECRET', $secret);
        }

        return $secret;
    }

    /**
     * Key of the comment form tokens. It includes the signed-in customer, so a
     * token obtained in one visitor's session cannot be posted from another
     * visitor's browser (a cross-site comment in a customer's name).
     *
     * @param int $idCustomer 0 for guests
     *
     * @return string
     */
    public function commentSecret($idCustomer)
    {
        return $this->secret() . '|comment|' . (int) $idCustomer;
    }

    /**
     * @param int $idPost
     *
     * @return string
     */
    public function previewToken($idPost)
    {
        return substr(hash_hmac('sha256', 'preview-' . (int) $idPost, $this->secret()), 0, 24);
    }

    /**
     * @param int $idPost
     * @param string $token
     *
     * @return bool
     */
    public function checkPreviewToken($idPost, $token)
    {
        return (string) $token !== '' && BlogmegTools::equals($this->previewToken($idPost), (string) $token);
    }

    /**
     * Address that shows a post before it is published (back-office "Preview").
     *
     * @param int $idPost
     * @param int $idLang
     * @param int $idShop
     *
     * @return string
     */
    public function previewUrl($idPost, $idLang, $idShop)
    {
        $link = $this->context->link ? $this->context->link : new Link();

        return BlogmegUrl::build($link, 'post', array('slug' => 'preview', 'preview_id' => (int) $idPost, 'preview' => $this->previewToken($idPost)), $idLang, $idShop);
    }

    /**
     * @param Context $context
     *
     * @return BlogmegRepository
     */
    public function repository($context)
    {
        $format = isset($context->language->date_format_lite) && $context->language->date_format_lite ? $context->language->date_format_lite : 'Y-m-d';

        return new BlogmegRepository((int) $context->language->id, (int) $context->shop->id, $context->link, $format);
    }

    /** @return string absolute URL of the shop logo, for the publisher of structured data */
    public function publisherLogoUrl()
    {
        $logo = (string) Configuration::get('PS_LOGO');
        if ($logo === '' || !is_file(_PS_IMG_DIR_ . $logo)) {
            return '';
        }

        return $this->context->link->getMediaLink(_PS_IMG_ . $logo);
    }

    /**
     * Whether the module prints a BreadcrumbList itself. "auto": only when the
     * active theme does not (themes of PrestaShop 8.1+ print one from the
     * page breadcrumb in _partials/microdata/head-jsonld.tpl).
     *
     * @return bool
     */
    public function shouldPrintBreadcrumbJsonLd()
    {
        $mode = $this->getSetting('BREADCRUMB_JSONLD');
        if ($mode === 'on') {
            return true;
        }
        if ($mode === 'off') {
            return false;
        }
        if (self::$breadcrumbJsonLd === null) {
            self::$breadcrumbJsonLd = !$this->themePrintsBreadcrumbJsonLd();
        }

        return self::$breadcrumbJsonLd;
    }

    /** @return bool */
    public function themePrintsBreadcrumbJsonLd()
    {
        $dirs = array();
        if (defined('_PS_THEME_DIR_')) {
            $dirs[] = _PS_THEME_DIR_;
        }
        if (defined('_PS_PARENT_THEME_DIR_') && _PS_PARENT_THEME_DIR_) {
            $dirs[] = _PS_PARENT_THEME_DIR_;
        }
        foreach ($dirs as $dir) {
            $file = rtrim($dir, '/\\') . '/templates/_partials/microdata/head-jsonld.tpl';
            if (is_file($file) && strpos((string) @file_get_contents($file), 'BreadcrumbList') !== false) {
                return true;
            }
        }

        return false;
    }

    /* ------------------------------------------------------------------ */
    /* Products                                                            */
    /* ------------------------------------------------------------------ */

    /**
     * Products presented the way the theme's product miniature expects them.
     * Inactive, unavailable or invisible products are skipped.
     *
     * @param int[] $ids
     * @param Context $context
     *
     * @return array
     */
    public function presentProducts(array $ids, $context)
    {
        $ids = BlogmegTools::parseIds($ids);
        if (!count($ids)) {
            return array();
        }
        $rows = Db::getInstance()->executeS(
            'SELECT p.`id_product` FROM `' . _DB_PREFIX_ . 'product` p ' . Shop::addSqlAssociation('product', 'p')
            . ' WHERE p.`id_product` IN (' . implode(',', array_map('intval', $ids)) . ') AND product_shop.`active` = 1'
            . ' AND product_shop.`visibility` IN (\'both\', \'catalog\')'
        );
        $valid = array();
        foreach ((array) $rows as $row) {
            $valid[] = (int) $row['id_product'];
        }
        $out = array();
        try {
            $presenter = $this->productPresenter($context);
            if (!$presenter) {
                return array();
            }
            $assembler = new ProductAssembler($context);
            $factory = new ProductPresenterFactory($context);
            $settings = $factory->getPresentationSettings();
            foreach ($ids as $id) {
                if (!in_array($id, $valid, true)) {
                    continue;
                }
                $out[] = $presenter->present($settings, $assembler->assembleProduct(array('id_product' => $id)), $context->language);
            }
        } catch (Exception $e) {
            PrestaShopLogger::addLog('blogmeg: product presentation failed: ' . $e->getMessage(), 2);

            return array();
        }

        return $out;
    }

    /**
     * @param Context $context
     *
     * @return object|null
     */
    protected function productPresenter($context)
    {
        $imageRetriever = 'PrestaShop\\PrestaShop\\Adapter\\Image\\ImageRetriever';
        $priceFormatter = 'PrestaShop\\PrestaShop\\Adapter\\Product\\PriceFormatter';
        $colors = 'PrestaShop\\PrestaShop\\Adapter\\Product\\ProductColorsRetriever';
        $presenterClass = 'PrestaShop\\PrestaShop\\Adapter\\Presenter\\Product\\ProductListingPresenter';
        if (!class_exists($presenterClass)) {
            // PrestaShop 1.7.0 - 1.7.4
            $presenterClass = 'PrestaShop\\PrestaShop\\Core\\Product\\ProductListingPresenter';
        }
        if (!class_exists($presenterClass) || !class_exists($imageRetriever)) {
            return null;
        }

        return new $presenterClass(new $imageRetriever($context->link), $context->link, new $priceFormatter(), new $colors(), $context->getTranslator());
    }

    /**
     * Theme template for a row of products: the theme's product list when it
     * has one (1.7.7+ themes, Hummingbird), else the module's loop over the
     * theme's product miniature.
     *
     * @param Context $context
     *
     * @return string
     */
    public function productListTemplate($context)
    {
        if ($context->smarty->templateExists('catalog/_partials/productlist.tpl')) {
            return 'catalog/_partials/productlist.tpl';
        }

        return '';
    }

    /* ------------------------------------------------------------------ */
    /* Comments                                                            */
    /* ------------------------------------------------------------------ */

    /**
     * Data of the comment form. Nothing visitor-specific is printed in the
     * page; the script asks the comment endpoint for a token and, for a
     * signed-in customer, the name and e-mail.
     *
     * @param int $idPost
     * @param Context $context
     *
     * @return array
     */
    public function commentFormConfig($idPost, $context)
    {
        $idLang = (int) $context->language->id;
        $consent = trim($this->getLangSetting('COMMENTS_CONSENT', $idLang));
        if ($consent === '') {
            $consent = $this->l('I agree that my name and comment are published on this page and that my e-mail address is stored to manage the comment. It is never shown.');
        }
        $privacy = '';
        $idCms = (int) $this->getSetting('COMMENTS_PRIVACY_CMS');
        if ($idCms) {
            $cms = new CMS($idCms, $idLang);
            if (Validate::isLoadedObject($cms)) {
                $privacy = $context->link->getCMSLink($cms, null, null, $idLang);
            }
        }

        return array(
            'id_post' => (int) $idPost,
            'action' => BlogmegUrl::comment($context->link),
            'guests' => (bool) (int) $this->getSetting('COMMENTS_GUESTS'),
            'login_url' => $context->link->getPageLink('authentication', true, null, array('back' => BlogmegUrl::home($context->link))),
            'consent_text' => $consent,
            'privacy_url' => $privacy,
            'max_length' => 3000,
        );
    }

    /**
     * Checks and stores a comment.
     *
     * @param int $idPost
     * @param array $data name, email, content, id_parent, consent, token, trap, ip
     * @param Context $context
     *
     * @return array ok, message, approved, errors (field => message)
     */
    public function submitComment($idPost, array $data, $context)
    {
        $idShop = (int) $context->shop->id;
        $idLang = (int) $context->language->id;
        $generic = $this->l('Your comment could not be sent. Please reload the page and try again.');
        $repo = $this->repository($context);
        $visible = (int) $idPost > 0 && (bool) $repo->getPosts(array('ids' => array((int) $idPost)), 1);
        $post = $visible ? new BlogmegPost((int) $idPost) : null;
        if (!$post || !Validate::isLoadedObject($post) || !(int) $post->allow_comments) {
            return array('ok' => false, 'message' => $this->l('Comments are closed for this post.'));
        }
        // Robots fill every field; people never see this one.
        if (trim((string) $data['trap']) !== '') {
            return array('ok' => true, 'approved' => false, 'message' => $this->l('Thank you. Your comment will appear after it has been approved.'));
        }
        $customer = $context->customer;
        $logged = $customer && $customer->isLogged();
        $tokenError = BlogmegTools::checkToken($this->commentSecret($logged ? (int) $customer->id : 0), $data['token'], (int) $idPost, max(0, (int) $this->getSetting('COMMENTS_MIN_SECONDS')), 7200);
        if ($tokenError === 'too_fast') {
            return array('ok' => false, 'message' => $this->l('That was very fast. Please wait a few seconds and send the comment again.'));
        }
        if ($tokenError !== '') {
            return array('ok' => false, 'message' => $generic, 'retry' => true);
        }
        if (!$logged && !(int) $this->getSetting('COMMENTS_GUESTS')) {
            return array('ok' => false, 'message' => $this->l('Please sign in to comment.'));
        }
        $errors = array();
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $data['name'])));
        $email = trim((string) $data['email']);
        if ($logged) {
            $email = (string) $customer->email;
            if ($name === '') {
                $name = trim($customer->firstname . ' ' . $customer->lastname);
            }
        }
        $content = trim(str_replace(array("\r\n", "\r"), "\n", strip_tags((string) $data['content'])));
        $content = preg_replace("/\n{3,}/", "\n\n", $content);
        if ($name === '' || BlogmegTools::length($name) > 64 || !Validate::isGenericName($name)) {
            $errors['name'] = $this->l('Please enter your name (64 characters at most, no special characters).');
        }
        if ($email === '' || !Validate::isEmail($email)) {
            $errors['email'] = $this->l('Please enter a valid e-mail address.');
        }
        if (BlogmegTools::length($content) < 3 || BlogmegTools::length($content) > 3000) {
            $errors['content'] = $this->l('Your comment must be between 3 and 3000 characters long.');
        } elseif (!Validate::isMessage($content)) {
            $errors['content'] = $this->l('Please remove the characters < > { } from your comment.');
        }
        if (empty($data['consent'])) {
            $errors['consent'] = $this->l('Please accept the conditions to send your comment.');
        }
        if (count($errors)) {
            return array('ok' => false, 'message' => $this->l('Please check the highlighted fields.'), 'errors' => $errors);
        }
        $ipHash = BlogmegTools::ipHash((string) $data['ip'], $this->secret());
        $since = BlogmegComment::secondsSinceLast($ipHash);
        if ($since !== null && $since < 30) {
            return array('ok' => false, 'message' => $this->l('Please wait a moment before sending another comment.'));
        }
        $status = BlogmegComment::STATUS_PENDING;
        if (BlogmegTools::countLinks($content) > (int) $this->getSetting('COMMENTS_MAX_LINKS')
            || BlogmegTools::containsBlockedWord($name . ' ' . $email . ' ' . $content, $this->getSetting('COMMENTS_BLOCKLIST'))
        ) {
            $status = BlogmegComment::STATUS_SPAM;
        } elseif ($logged && $this->getSetting('COMMENTS_AUTO_APPROVE') === 'customers') {
            $status = BlogmegComment::STATUS_APPROVED;
        }
        $idParent = (int) $data['id_parent'];
        if ($idParent) {
            $parentOk = (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_comment` WHERE `id_blogmeg_comment` = ' . $idParent
                . ' AND `id_blogmeg_post` = ' . (int) $idPost . ' AND `status` = ' . BlogmegComment::STATUS_APPROVED . ' AND `id_parent` = 0'
            );
            if (!$parentOk) {
                $idParent = 0;
            }
        }
        $comment = new BlogmegComment();
        $comment->id_blogmeg_post = (int) $idPost;
        $comment->id_shop = $idShop;
        $comment->id_lang = $idLang;
        $comment->id_customer = $logged ? (int) $customer->id : 0;
        $comment->id_parent = $idParent;
        $comment->name = $name;
        $comment->email = $email;
        $comment->content = $content;
        $comment->status = $status;
        $comment->consent = 1;
        $comment->ip_hash = $ipHash;
        if (!$comment->add()) {
            return array('ok' => false, 'message' => $generic);
        }
        if ($status !== BlogmegComment::STATUS_SPAM && (int) $this->getSetting('COMMENTS_NOTIFY')) {
            $this->notifyNewComment($comment, $post, $context);
        }
        if ($status === BlogmegComment::STATUS_APPROVED) {
            return array('ok' => true, 'approved' => true, 'message' => $this->l('Thank you. Your comment is published; it will appear in the list when the page is reloaded.'));
        }

        return array('ok' => true, 'approved' => false, 'message' => $this->l('Thank you. Your comment will appear after it has been approved.'));
    }

    /**
     * E-mail to the shop about a new comment, in the shop default language.
     *
     * @param BlogmegComment $comment
     * @param BlogmegPost $post
     * @param Context $context
     */
    protected function notifyNewComment(BlogmegComment $comment, BlogmegPost $post, $context)
    {
        try {
            $idLang = (int) Configuration::get('PS_LANG_DEFAULT');
            $iso = Language::getIsoById($idLang);
            if (!is_file(dirname(__FILE__) . '/mails/' . $iso . '/blogmeg_comment.html')) {
                $idLang = (int) Language::getIdByIso('en');
                if (!$idLang) {
                    return;
                }
            }
            $to = trim($this->getSetting('COMMENTS_NOTIFY_EMAIL'));
            if ($to === '' || !Validate::isEmail($to)) {
                $to = (string) Configuration::get('PS_SHOP_EMAIL');
            }
            if (!Validate::isEmail($to)) {
                return;
            }
            $title = is_array($post->title) ? (isset($post->title[(int) $comment->id_lang]) ? $post->title[(int) $comment->id_lang] : reset($post->title)) : (string) $post->title;
            $vars = array(
                '{post_title}' => (string) $title,
                '{comment_name}' => (string) $comment->name,
                '{comment_email}' => (string) $comment->email,
                '{comment_text}' => (string) $comment->content,
                '{comment_html}' => nl2br(htmlspecialchars((string) $comment->content, ENT_QUOTES, 'UTF-8')),
            );
            Mail::Send(
                $idLang,
                'blogmeg_comment',
                $this->l('New comment on your blog'),
                $vars,
                $to,
                null,
                null,
                null,
                null,
                null,
                dirname(__FILE__) . '/mails/',
                false,
                (int) $context->shop->id
            );
        } catch (Exception $e) {
            PrestaShopLogger::addLog('blogmeg: comment notification failed: ' . $e->getMessage(), 2);
        }
    }

    /* ------------------------------------------------------------------ */
    /* Sitemap                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * Every public URL of the blog in a shop, all languages, with alternates.
     *
     * @param int $idShop
     * @param Link $link
     * @param int|null $onlyLang one language only (gsitemap)
     *
     * @return array loc, lastmod, alternates, images
     */
    public function sitemapUrls($idShop, $link, $onlyLang = null)
    {
        $langs = array();
        foreach (Language::getLanguages(true, (int) $idShop) as $lang) {
            $langs[(int) $lang['id_lang']] = isset($lang['language_code']) && $lang['language_code'] ? $lang['language_code'] : $lang['iso_code'];
        }
        $urls = array();
        $now = pSQL(BlogmegTools::now());
        $db = Db::getInstance();

        // Blog home in each language.
        $homeAlt = array();
        foreach ($langs as $idLang => $code) {
            $homeAlt[$code] = BlogmegUrl::home($link, $idLang, $idShop);
        }
        $last = $db->getValue(
            'SELECT MAX(p.`date_upd`) FROM `' . _DB_PREFIX_ . 'blogmeg_post` p INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post_shop` ps ON ps.`id_blogmeg_post` = p.`id_blogmeg_post`'
            . ' AND ps.`id_shop` = ' . (int) $idShop . ' WHERE p.`active` = 1 AND p.`date_publish` <= \'' . $now . '\'',
            false
        );
        foreach ($langs as $idLang => $code) {
            if ($onlyLang && $onlyLang !== $idLang) {
                continue;
            }
            $urls[] = array('loc' => $homeAlt[$code], 'lastmod' => $last ? $last : '', 'alternates' => $homeAlt, 'images' => array());
        }

        // Posts.
        $rows = $db->executeS(
            'SELECT p.`id_blogmeg_post`, p.`date_upd`, p.`date_publish`, p.`cover`, pl.`id_lang`, pl.`slug` FROM `' . _DB_PREFIX_ . 'blogmeg_post` p'
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post_shop` ps ON ps.`id_blogmeg_post` = p.`id_blogmeg_post` AND ps.`id_shop` = ' . (int) $idShop
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_post_lang` pl ON pl.`id_blogmeg_post` = p.`id_blogmeg_post` AND pl.`title` <> \'\' AND pl.`slug` <> \'\''
            . ' WHERE p.`active` = 1 AND p.`date_publish` <= \'' . $now . '\' ORDER BY p.`date_publish` DESC LIMIT 50000',
            true,
            false
        );
        $posts = array();
        foreach ((array) $rows as $row) {
            if (!isset($langs[(int) $row['id_lang']])) {
                continue;
            }
            $id = (int) $row['id_blogmeg_post'];
            if (!isset($posts[$id])) {
                $posts[$id] = array('lastmod' => strtotime($row['date_upd']) > strtotime($row['date_publish']) ? $row['date_upd'] : $row['date_publish'], 'cover' => $row['cover'], 'urls' => array());
            }
            $posts[$id]['urls'][(int) $row['id_lang']] = BlogmegUrl::post($link, $row['slug'], (int) $row['id_lang'], $idShop);
        }
        foreach ($posts as $post) {
            $alternates = array();
            foreach ($post['urls'] as $idLang => $url) {
                $alternates[$langs[$idLang]] = $url;
            }
            $images = array();
            if ($post['cover'] && is_file(BlogmegImage::dir() . $post['cover'])) {
                $images[] = $link->getMediaLink(BlogmegImage::relativeDir() . $post['cover']);
            }
            foreach ($post['urls'] as $idLang => $url) {
                if ($onlyLang && $onlyLang !== $idLang) {
                    continue;
                }
                $urls[] = array('loc' => $url, 'lastmod' => $post['lastmod'], 'alternates' => $alternates, 'images' => $images);
            }
        }

        // Categories with at least one visible post.
        $cats = $db->executeS(
            'SELECT c.`id_blogmeg_category`, c.`date_upd`, cl.`id_lang`, cl.`slug` FROM `' . _DB_PREFIX_ . 'blogmeg_category` c'
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_category_shop` cs ON cs.`id_blogmeg_category` = c.`id_blogmeg_category` AND cs.`id_shop` = ' . (int) $idShop
            . ' INNER JOIN `' . _DB_PREFIX_ . 'blogmeg_category_lang` cl ON cl.`id_blogmeg_category` = c.`id_blogmeg_category` AND cl.`slug` <> \'\''
            . ' WHERE c.`active` = 1',
            true,
            false
        );
        $byCat = array();
        foreach ((array) $cats as $row) {
            if (!isset($langs[(int) $row['id_lang']])) {
                continue;
            }
            $byCat[(int) $row['id_blogmeg_category']][(int) $row['id_lang']] = $row['slug'];
        }
        foreach ($byCat as $idCategory => $slugs) {
            $alternates = array();
            $catUrls = array();
            foreach ($slugs as $idLang => $slug) {
                $repo = new BlogmegRepository($idLang, $idShop, $link);
                if (!$repo->countPosts(array('category' => $idCategory))) {
                    continue;
                }
                $catUrls[$idLang] = BlogmegUrl::category($link, $slug, $idLang, $idShop);
                $alternates[$langs[$idLang]] = $catUrls[$idLang];
            }
            foreach ($catUrls as $idLang => $url) {
                if ($onlyLang && $onlyLang !== $idLang) {
                    continue;
                }
                $urls[] = array('loc' => $url, 'lastmod' => '', 'alternates' => $alternates, 'images' => array());
            }
        }

        return $urls;
    }

    /* ------------------------------------------------------------------ */
    /* Hooks                                                               */
    /* ------------------------------------------------------------------ */

    public function hookModuleRoutes($params)
    {
        $idShop = isset($params['id_shop']) && $params['id_shop'] ? (int) $params['id_shop'] : null;

        $old = json_decode((string) $this->getSetting('OLD_PREFIXES', $idShop), true);

        return BlogmegUrl::routes($this->getSetting('PREFIX', $idShop), is_array($old) ? $old : array());
    }

    public function hookActionFrontControllerSetMedia($params)
    {
        $controller = $this->context->controller;
        if (!is_object($controller) || !method_exists($controller, 'registerStylesheet')) {
            return;
        }
        $controller->registerStylesheet('blogmeg-front', 'modules/' . $this->name . '/views/css/front.css', array('media' => 'all', 'priority' => 150, 'version' => $this->version));
    }

    /**
     * Head of the blog pages: structured data, Open Graph additions, RSS
     * discovery and, on cores whose themes cannot print them, hreflang links.
     */
    public function hookDisplayHeader($params)
    {
        $controller = $this->context->controller;
        if (!($controller instanceof BlogmegFrontController)) {
            return '';
        }
        $out = '';
        foreach ($controller->blogmegJsonLd() as $doc) {
            $out .= '<script type="application/ld+json">' . BlogmegSeo::encode($doc) . "</script>\n";
        }
        foreach ($controller->blogmegOgTags() as $property => $content) {
            if ((string) $content !== '') {
                $out .= '<meta property="' . htmlspecialchars($property, ENT_QUOTES, 'UTF-8') . '" content="' . htmlspecialchars((string) $content, ENT_QUOTES, 'UTF-8') . '">' . "\n";
            }
        }
        if ((int) $this->getSetting('RSS_ENABLED')) {
            $out .= '<link rel="alternate" type="application/rss+xml" title="' . htmlspecialchars($this->blogTitle((int) $this->context->language->id), ENT_QUOTES, 'UTF-8')
                . '" href="' . htmlspecialchars(BlogmegUrl::rss($this->context->link), ENT_QUOTES, 'UTF-8') . '">' . "\n";
        }
        if (!method_exists('FrontController', 'getAlternativeLangsUrl')) {
            foreach ($controller->blogmegAlternates() as $code => $url) {
                $out .= '<link rel="alternate" hreflang="' . htmlspecialchars($code, ENT_QUOTES, 'UTF-8') . '" href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '">' . "\n";
            }
            if ($controller->blogmegCanonical() !== '' && version_compare(_PS_VERSION_, '1.7.0.0', '<')) {
                $out .= '<link rel="canonical" href="' . htmlspecialchars($controller->blogmegCanonical(), ENT_QUOTES, 'UTF-8') . '">' . "\n";
            }
        }

        return $out;
    }

    public function hookGSitemapAppendUrls($params)
    {
        if (!(int) $this->getSetting('GSITEMAP')) {
            return array();
        }
        $idLang = isset($params['lang']['id_lang']) ? (int) $params['lang']['id_lang'] : (int) $this->context->language->id;
        $out = array();
        foreach ($this->sitemapUrls((int) $this->context->shop->id, $this->context->link, $idLang) as $url) {
            $entry = array('page' => 'blogmeg', 'link' => $url['loc'], 'lastmod' => $url['lastmod']);
            if (count($url['images'])) {
                $entry['image'] = array('link' => $url['images'][0]);
            }
            $out[] = $entry;
        }

        return $out;
    }

    public function hookActionObjectProductDeleteAfter($params)
    {
        if (isset($params['object']) && is_object($params['object']) && (int) $params['object']->id) {
            Db::getInstance()->delete('blogmeg_post_product', 'id_product = ' . (int) $params['object']->id);
        }
    }

    /**
     * Back-office assets of the blog pages (post form helpers).
     */
    public function hookActionAdminControllerSetMedia($params)
    {
        $controller = $this->context->controller;
        $name = is_object($controller) && isset($controller->controller_name) ? (string) $controller->controller_name : '';
        $ours = strpos($name, 'AdminBlogmeg') === 0 || ($name === 'AdminModules' && Tools::getValue('configure') === $this->name);
        if (!$ours || !method_exists($controller, 'addJS') || !method_exists($controller, 'addCSS')) {
            return;
        }
        if (method_exists($controller, 'addJquery')) {
            $controller->addJquery();
        }
        $base = (string) $this->getPathUri();
        if ($base === '') {
            $base = __PS_BASE_URI__ . 'modules/' . $this->name . '/';
        }
        // No ?v= on purpose: some cores drop an admin asset whose path carries a query string.
        $controller->addCSS($base . 'views/css/admin.css');
        $controller->addJS($base . 'views/js/admin.js');
    }

    public function hookRegisterGDPRConsent($params)
    {
        return true;
    }

    public function hookActionDeleteGDPRCustomer($customer)
    {
        if (empty($customer['email']) || !Validate::isEmail($customer['email'])) {
            return json_encode(true);
        }
        Db::getInstance()->delete('blogmeg_comment', 'email = \'' . pSQL($customer['email']) . '\'');

        return json_encode(true);
    }

    public function hookActionExportGDPRData($customer)
    {
        if (empty($customer['email']) || !Validate::isEmail($customer['email'])) {
            return json_encode(array());
        }
        $rows = Db::getInstance()->executeS(
            'SELECT c.`name`, c.`email`, c.`content`, c.`date_add`, pl.`title` FROM `' . _DB_PREFIX_ . 'blogmeg_comment` c'
            . ' LEFT JOIN `' . _DB_PREFIX_ . 'blogmeg_post_lang` pl ON pl.`id_blogmeg_post` = c.`id_blogmeg_post` AND pl.`id_lang` = c.`id_lang`'
            . ' WHERE c.`email` = \'' . pSQL($customer['email']) . '\''
        );
        $out = array();
        foreach ((array) $rows as $row) {
            $out[] = array(
                $this->l('Post') => $row['title'],
                $this->l('Name') => $row['name'],
                $this->l('E-mail') => $row['email'],
                $this->l('Comment') => $row['content'],
                $this->l('Date') => $row['date_add'],
            );
        }

        return json_encode(count($out) ? $out : array());
    }

    /* ------------------------------------------------------------------ */
    /* Widgets                                                             */
    /* ------------------------------------------------------------------ */

    /**
     * Blocks for the hooks the module is attached to, and for
     * {widget name='blogmeg' ...} in a theme: type = latest (default),
     * featured, categories or tags; limit = number of posts.
     */
    public function renderWidget($hookName, array $configuration)
    {
        $vars = $this->getWidgetVariables($hookName, $configuration);
        if (empty($vars) || empty($vars['blogmeg_widget'])) {
            return '';
        }
        $this->context->smarty->assign($vars);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/widget.tpl');
    }

    /**
     * Desktop column count of the card grid of a block, so the cards fill
     * the row: 2 posts = 2 columns, 3 = 3, 4 or more = 4, except counts that
     * only divide by 3 (6, 9, ...) = 3. A single card keeps a third of the row.
     * Tablets show 2 columns and phones 1 whatever the count (front.css).
     *
     * @param int $count
     *
     * @return int 2, 3 or 4
     */
    public static function widgetColumns($count)
    {
        $count = (int) $count;
        if ($count === 2) {
            return 2;
        }
        if ($count >= 4 && ($count % 4 === 0 || $count % 3 !== 0)) {
            return 4;
        }

        return 3;
    }

    public function getWidgetVariables($hookName, array $configuration)
    {
        $hook = Tools::strtolower((string) $hookName);
        $repo = $this->repository($this->context);
        $idLang = (int) $this->context->language->id;
        $type = isset($configuration['type']) ? (string) $configuration['type'] : 'latest';
        $limit = isset($configuration['limit']) ? (int) $configuration['limit'] : 3;
        $title = isset($configuration['title']) ? (string) $configuration['title'] : '';
        $placement = 'custom';

        if ($hook === 'displayhome') {
            if (!(int) $this->getSetting('HOME_ENABLED')) {
                return array();
            }
            $type = 'latest';
            $limit = (int) $this->getSetting('HOME_COUNT');
            $title = trim($this->getLangSetting('HOME_TITLE', $idLang));
            if ($title === '') {
                $title = $this->l('From our blog');
            }
            $placement = 'home';
        } elseif ($hook === 'displayfooterproduct') {
            if (!(int) $this->getSetting('PRODUCT_ENABLED')) {
                return array();
            }
            $idProduct = 0;
            if (isset($configuration['product'])) {
                $p = $configuration['product'];
                if (is_object($p) && isset($p->id)) {
                    $idProduct = (int) $p->id;
                } elseif ((is_array($p) || $p instanceof ArrayAccess) && isset($p['id_product'])) {
                    $idProduct = (int) $p['id_product'];
                }
            }
            if (!$idProduct) {
                $idProduct = (int) Tools::getValue('id_product');
            }
            $posts = $repo->postsForProduct($idProduct, (int) $this->getSetting('PRODUCT_COUNT'));
            if (!count($posts)) {
                return array();
            }

            return array('blogmeg_widget' => array(
                'type' => 'posts',
                'placement' => 'product',
                'title' => $this->l('Read more on our blog'),
                'posts' => $posts,
                'cols' => self::widgetColumns(count($posts)),
                'blog_url' => BlogmegUrl::home($this->context->link),
            ));
        } elseif ($hook === 'displayleftcolumn' || $hook === 'displayrightcolumn') {
            $type = $this->getSetting('COLUMN_BLOCK');
            if ($type === 'none' || $type === '') {
                return array();
            }
            $limit = (int) $this->getSetting('COLUMN_COUNT');
            $placement = 'column';
        }
        $limit = max(1, min(24, $limit));

        if ($type === 'categories') {
            $tree = $repo->categoryTree(true);
            if (!count($tree)) {
                return array();
            }

            return array('blogmeg_widget' => array('type' => 'categories', 'placement' => $placement, 'title' => $title !== '' ? $title : $this->l('Blog categories'), 'categories' => $tree, 'blog_url' => BlogmegUrl::home($this->context->link)));
        }
        if ($type === 'tags') {
            $tags = $repo->tagCloud(max(5, $limit * 4));
            if (!count($tags)) {
                return array();
            }

            return array('blogmeg_widget' => array('type' => 'tags', 'placement' => $placement, 'title' => $title !== '' ? $title : $this->l('Blog tags'), 'tags' => $tags, 'blog_url' => BlogmegUrl::home($this->context->link)));
        }
        $filters = $type === 'featured' ? array('featured' => true) : array();
        $posts = $repo->presentCards($repo->getPosts($filters, $limit), 140);
        if (!count($posts)) {
            return array();
        }

        return array('blogmeg_widget' => array(
            'type' => 'posts',
            'placement' => $placement,
            'title' => $title !== '' ? $title : ($type === 'featured' ? $this->l('Featured posts') : $this->l('Latest posts')),
            'posts' => $posts,
            'cols' => self::widgetColumns(count($posts)),
            'blog_url' => BlogmegUrl::home($this->context->link),
        ));
    }

    /* ------------------------------------------------------------------ */
    /* Configuration page                                                  */
    /* ------------------------------------------------------------------ */

    public function getContent()
    {
        require_once dirname(__FILE__) . '/classes/BlogmegAdmin.php';
        $admin = new BlogmegAdmin($this);

        return $admin->render();
    }

    /**
     * One line pointing to the free MEG Venture Updates module, shown on the
     * configuration page until that module is installed. A static link only:
     * nothing is requested from megventure.com.
     */
    /**
     * Message shown when a back-office request has no valid module token.
     *
     * @return string
     */
    public function csrfError()
    {
        return $this->l('The page expired. Reload it and try again.');
    }

    public function renderMvuNotice()
    {
        if (Module::isInstalled('megventureupdates')) {
            return '';
        }
        $iso = Tools::strtolower((string) $this->context->language->iso_code);
        if (!in_array($iso, array('en', 'tr', 'fr', 'es', 'de', 'it', 'nl', 'pl', 'pt'), true)) {
            $iso = 'en';
        }
        if (!is_file(dirname(__FILE__) . '/views/templates/admin/mvu_notice.tpl')) {
            return '';
        }
        $this->context->smarty->assign(array(
            'mvu_notice_text' => htmlspecialchars($this->l('Get updates for this module in one click: install the free MEG Venture Updates module.'), ENT_QUOTES, 'UTF-8'),
            'mvu_notice_link' => htmlspecialchars($this->l('How it works'), ENT_QUOTES, 'UTF-8'),
            'mvu_notice_url' => 'https://megventure.com/' . $iso . '/content/17-module-updates',
        ));

        return $this->display(__FILE__, 'views/templates/admin/mvu_notice.tpl');
    }

    /**
     * "You might also like" widget of MEG Venture, loaded only when its class
     * file is part of the package.
     */
    public function renderDirectSaleAds()
    {
        $file = dirname(__FILE__) . '/classes/MegVentureAdsWidget.php';
        if (!is_file($file)) {
            return '';
        }
        require_once $file;
        if (!class_exists('MegVentureAdsWidget')) {
            return '';
        }

        return MegVentureAdsWidget::render('https://megventure.com/en/module/virtualproductcombination/adswidget');
    }
}
