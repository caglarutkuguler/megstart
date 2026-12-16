<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/BlogmegCsv.php';
require_once dirname(__FILE__) . '/BlogmegSmartblogImporter.php';

/**
 * Configuration page of the module: Settings, Import / Export, Diagnostics.
 */
class BlogmegAdmin
{
    /** @var Blogmeg */
    protected $module;
    /** @var Context */
    protected $context;

    public function __construct(Blogmeg $module)
    {
        $this->module = $module;
        $this->context = Context::getContext();
    }

    /** @return string */
    protected function configUrl($tab = '')
    {
        return $this->context->link->getAdminLink('AdminModules', true) . '&configure=' . $this->module->name . ($tab !== '' ? '&blogmeg_tab=' . $tab : '')
            . BlogmegCsrf::query();
    }

    /**
     * Flash messages survive the redirect after a POST in the employee cookie.
     *
     * @param string $type success|error|warning
     * @param string[] $messages
     */
    protected function flash($type, array $messages)
    {
        $this->context->cookie->blogmeg_flash = base64_encode(json_encode(array('type' => $type, 'messages' => array_values($messages))));
        $this->context->cookie->write();
    }

    /** @return string */
    protected function takeFlash()
    {
        if (empty($this->context->cookie->blogmeg_flash)) {
            return '';
        }
        $data = json_decode((string) base64_decode((string) $this->context->cookie->blogmeg_flash), true);
        unset($this->context->cookie->blogmeg_flash);
        $this->context->cookie->write();
        if (!is_array($data) || empty($data['messages'])) {
            return '';
        }
        $html = '<ul class="list-unstyled" style="margin:0">';
        foreach ($data['messages'] as $m) {
            $html .= '<li>' . htmlspecialchars((string) $m, ENT_QUOTES, 'UTF-8') . '</li>';
        }
        $html .= '</ul>';
        if ($data['type'] === 'error') {
            return $this->module->displayError($html);
        }
        if ($data['type'] === 'warning') {
            return method_exists($this->module, 'displayWarning') ? $this->module->displayWarning($html) : $this->module->displayError($html);
        }

        return $this->module->displayConfirmation($html);
    }

    /** @return string */
    public function render()
    {
        foreach (array('submitBlogmegSettings', 'submitBlogmegImportCsv', 'submitBlogmegSmartblog', 'submitBlogmegRegenerate') as $submit) {
            if (Tools::isSubmit($submit) && !BlogmegCsrf::check()) {
                // Missing or wrong module token: nothing is saved, imported or rewritten.
                $this->flash('error', array($this->module->csrfError()));
                Tools::redirectAdmin($this->context->link->getAdminLink('AdminModules', true) . '&configure=' . $this->module->name);
            }
        }
        if (Tools::isSubmit('submitBlogmegSettings')) {
            $messages = $this->saveSettings();
            $this->flash(count($messages['errors']) ? 'warning' : 'success', array_merge($messages['errors'], $messages['ok']));
            Tools::redirectAdmin($this->configUrl('settings'));
        }
        if (Tools::getValue('blogmeg_action') === 'export') {
            $this->exportCsv();
        }
        if (Tools::isSubmit('submitBlogmegImportCsv')) {
            $result = $this->importCsv();
            $this->flash($result['errors'] ? 'warning' : 'success', $result['messages']);
            Tools::redirectAdmin($this->configUrl('tools'));
        }
        if (Tools::isSubmit('submitBlogmegSmartblog')) {
            $importer = new BlogmegSmartblogImporter($this->module);
            $report = $importer->run((bool) Tools::getValue('smartblog_comments'), (bool) Tools::getValue('smartblog_images'));
            $this->flash($report['errors'] ? 'warning' : 'success', $report['messages']);
            Tools::redirectAdmin($this->configUrl('tools'));
        }
        if (Tools::isSubmit('submitBlogmegRegenerate')) {
            $count = $this->regenerateCovers();
            $this->flash('success', array(sprintf($this->module->l('Image sizes were written again for %d cover images.', 'blogmegadmin'), $count)));
            Tools::redirectAdmin($this->configUrl('diagnostics'));
        }

        $tab = (string) Tools::getValue('blogmeg_tab', 'settings');
        if (!in_array($tab, array('settings', 'tools', 'diagnostics'), true)) {
            $tab = 'settings';
        }
        $tabs = array(
            'settings' => $this->module->l('Settings', 'blogmegadmin'),
            'tools' => $this->module->l('Import / Export', 'blogmegadmin'),
            'diagnostics' => $this->module->l('Diagnostics', 'blogmegadmin'),
        );
        $links = array(
            array('label' => $this->module->l('Posts', 'blogmegadmin'), 'url' => $this->context->link->getAdminLink('AdminBlogmegPosts')),
            array('label' => $this->module->l('Categories', 'blogmegadmin'), 'url' => $this->context->link->getAdminLink('AdminBlogmegCategories')),
            array('label' => $this->module->l('Authors', 'blogmegadmin'), 'url' => $this->context->link->getAdminLink('AdminBlogmegAuthors')),
            array('label' => $this->module->l('Comments', 'blogmegadmin'), 'url' => $this->context->link->getAdminLink('AdminBlogmegComments')),
        );
        $nav = array();
        foreach ($tabs as $key => $label) {
            $nav[] = array('key' => $key, 'label' => $label, 'url' => $this->configUrl($key), 'active' => $key === $tab);
        }
        $this->context->smarty->assign(array(
            'blogmeg_nav' => $nav,
            'blogmeg_links' => $links,
            'blogmeg_blog_url' => BlogmegUrl::home($this->context->link),
            'blogmeg_l' => array(
                'blog_address' => $this->module->l('Your blog:', 'blogmegadmin'),
                'manage' => $this->module->l('Manage:', 'blogmegadmin'),
            ),
        ));
        $out = $this->takeFlash();
        $out .= $this->multishopNotice();
        $out .= $this->module->display($this->module->getLocalPath() . 'blogmeg.php', 'views/templates/admin/nav.tpl');
        if ($tab === 'settings') {
            $out .= $this->renderSettingsForm();
        } elseif ($tab === 'tools') {
            $out .= $this->renderTools();
        } else {
            $out .= $this->renderDiagnostics();
        }

        return $out . $this->module->renderMvuNotice() . $this->module->renderDirectSaleAds();
    }

    /** @return string */
    protected function multishopNotice()
    {
        if (!Shop::isFeatureActive() || Shop::getContext() == Shop::CONTEXT_SHOP) {
            return '';
        }
        $text = $this->module->l('You are editing the settings of all shops (or of a shop group). Values saved here apply to every shop that has no value of its own. Pick one shop in the shop selector to change a single shop.', 'blogmegadmin');

        return method_exists($this->module, 'displayWarning') ? $this->module->displayWarning($text) : $this->module->displayError($text);
    }

    /* ------------------------------------------------------------------ */
    /* Settings                                                            */
    /* ------------------------------------------------------------------ */

    /**
     * @return array key => [type, options]; type: bool, int:min:max, select, text, email, textarea
     */
    protected function schema()
    {
        return array(
            'PREFIX' => array('text'),
            'PER_PAGE' => array('int', 1, 60),
            'LIST_STYLE' => array('select', array('grid', 'list')),
            'LAYOUT' => array('select', array('theme', 'layout-full-width', 'layout-left-column', 'layout-right-column', 'layout-both-columns')),
            'SIDEBAR' => array('select', array('right', 'left', 'none')),
            'SIDEBAR_SEARCH' => array('bool'),
            'SIDEBAR_CATEGORIES' => array('bool'),
            'SIDEBAR_LATEST' => array('bool'),
            'SIDEBAR_TAGS' => array('bool'),
            'SHOW_AUTHOR' => array('bool'),
            'SHOW_DATE' => array('bool'),
            'SHOW_READING_TIME' => array('bool'),
            'RELATED_POSTS' => array('int', 0, 12),
            'RELATED_PRODUCTS' => array('bool'),
            'SCHEMA_TYPE' => array('select', array('BlogPosting', 'Article', 'NewsArticle')),
            'BREADCRUMB_JSONLD' => array('select', array('auto', 'on', 'off')),
            'INDEX_TAGS' => array('bool'),
            'RSS_ENABLED' => array('bool'),
            'RSS_COUNT' => array('int', 1, 100),
            'RSS_FULL' => array('bool'),
            'SITEMAP_ENABLED' => array('bool'),
            'GSITEMAP' => array('bool'),
            'IMAGE_WEBP' => array('bool'),
            'HOME_ENABLED' => array('bool'),
            'HOME_COUNT' => array('int', 1, 12),
            'PRODUCT_ENABLED' => array('bool'),
            'PRODUCT_COUNT' => array('int', 1, 12),
            'COLUMN_BLOCK' => array('select', array('none', 'latest', 'featured', 'categories', 'tags')),
            'COLUMN_COUNT' => array('int', 1, 12),
            'COMMENTS_ENABLED' => array('bool'),
            'COMMENTS_GUESTS' => array('bool'),
            'COMMENTS_AUTO_APPROVE' => array('select', array('none', 'customers')),
            'COMMENTS_NOTIFY' => array('bool'),
            'COMMENTS_NOTIFY_EMAIL' => array('email'),
            'COMMENTS_MAX_LINKS' => array('int', 0, 20),
            'COMMENTS_MIN_SECONDS' => array('int', 0, 120),
            'COMMENTS_BLOCKLIST' => array('textarea'),
            'COMMENTS_PRIVACY_CMS' => array('int', 0, 1000000),
        );
    }

    /**
     * @return array ok => string[], errors => string[]
     */
    protected function saveSettings()
    {
        $errors = array();
        $p = Blogmeg::PREFIX;
        foreach ($this->schema() as $key => $def) {
            $raw = Tools::getValue($p . $key);
            if ($raw === false && $def[0] !== 'bool') {
                continue;
            }
            switch ($def[0]) {
                case 'bool':
                    $value = (int) (bool) $raw;
                    break;
                case 'int':
                    $value = max($def[1], min($def[2], (int) $raw));
                    break;
                case 'select':
                    $value = in_array((string) $raw, $def[1], true) ? (string) $raw : (string) $def[1][0];
                    break;
                case 'email':
                    $value = trim((string) $raw);
                    if ($value !== '' && !Validate::isEmail($value)) {
                        $errors[] = $this->module->l('The notification e-mail address is not valid; the shop e-mail address is used instead.', 'blogmegadmin');
                        $value = '';
                    }
                    break;
                case 'textarea':
                    $value = BlogmegTools::cut(strip_tags((string) $raw), 5000);
                    break;
                default:
                    $value = trim(strip_tags((string) $raw));
            }
            if ($key === 'PREFIX') {
                $normalized = BlogmegTools::normalizePrefix($value);
                $conflict = $normalized !== '' ? $this->prefixConflict($normalized) : '';
                if ($normalized === '') {
                    $errors[] = $this->module->l('The blog address may only contain letters, digits, dashes and slashes. It was not changed.', 'blogmegadmin');
                    continue;
                }
                if ($conflict !== '') {
                    $errors[] = sprintf($this->module->l('The blog address "%s" is already used by a page of the shop (%s). It was not changed.', 'blogmegadmin'), $normalized, $conflict);
                    continue;
                }
                $value = $normalized;
                $previous = $this->module->getSetting('PREFIX');
                if ($previous !== $normalized) {
                    $old = json_decode((string) $this->module->getSetting('OLD_PREFIXES'), true);
                    $old = is_array($old) ? $old : array();
                    array_unshift($old, $previous);
                    $old = array_slice(array_values(array_diff(array_unique($old), array($normalized))), 0, 5);
                    Configuration::updateValue($p . 'OLD_PREFIXES', json_encode($old));
                }
            }
            Configuration::updateValue($p . $key, $value);
        }
        foreach (array_keys($this->module->defaultLangSettings()) as $key) {
            $values = array();
            $html = $key === 'INTRO';
            foreach (Language::getLanguages(false) as $lang) {
                $v = Tools::getValue($p . $key . '_' . (int) $lang['id_lang']);
                if ($v === false) {
                    continue;
                }
                $v = (string) $v;
                $values[(int) $lang['id_lang']] = $html ? $v : trim(strip_tags($v));
            }
            if (count($values)) {
                Configuration::updateValue($p . $key, $values, $html);
            }
        }

        return array('ok' => array($this->module->l('Settings saved.', 'blogmegadmin')), 'errors' => $errors);
    }

    /**
     * A shop page (Meta url_rewrite) that answers the same address.
     *
     * @param string $prefix
     *
     * @return string page name or ''
     */
    public function prefixConflict($prefix)
    {
        $first = explode('/', $prefix);
        $row = Db::getInstance()->getRow(
            'SELECT m.`page` FROM `' . _DB_PREFIX_ . 'meta_lang` ml INNER JOIN `' . _DB_PREFIX_ . 'meta` m ON m.`id_meta` = ml.`id_meta`'
            . ' WHERE ml.`url_rewrite` = \'' . pSQL($prefix) . '\' OR ml.`url_rewrite` = \'' . pSQL($first[0]) . '\'',
            false
        );
        if ($row && strpos((string) $row['page'], 'module-blogmeg-') !== 0) {
            return (string) $row['page'];
        }
        if (in_array($first[0], array('module', 'content', 'index.php', 'img', 'modules', 'themes', 'js', 'api', 'upload', 'download'), true)) {
            return $first[0];
        }

        return '';
    }

    /** @return string */
    protected function renderSettingsForm()
    {
        $m = $this->module;
        $p = Blogmeg::PREFIX;
        $bool = function ($key, $label, $desc = '', $tab = 'general') use ($m, $p) {
            return array(
                'type' => 'switch', 'name' => $p . $key, 'label' => $label, 'desc' => $desc, 'tab' => $tab, 'is_bool' => true,
                'values' => array(
                    array('id' => $key . '_on', 'value' => 1, 'label' => $m->l('Yes', 'blogmegadmin')),
                    array('id' => $key . '_off', 'value' => 0, 'label' => $m->l('No', 'blogmegadmin')),
                ),
            );
        };
        $select = function ($key, $label, array $options, $desc = '', $tab = 'general') use ($p) {
            $query = array();
            foreach ($options as $id => $name) {
                $query[] = array('id' => $id, 'name' => $name);
            }

            return array('type' => 'select', 'name' => $p . $key, 'label' => $label, 'desc' => $desc, 'tab' => $tab, 'options' => array('query' => $query, 'id' => 'id', 'name' => 'name'));
        };
        $int = function ($key, $label, $desc = '', $tab = 'general') use ($p) {
            return array('type' => 'text', 'name' => $p . $key, 'label' => $label, 'desc' => $desc, 'tab' => $tab, 'class' => 'fixed-width-sm');
        };
        $cmsOptions = array(0 => $m->l('-- None --', 'blogmegadmin'));
        foreach ((array) CMS::getCMSPages((int) $this->context->language->id, null, true, (int) $this->context->shop->id) as $cms) {
            $cmsOptions[(int) $cms['id_cms']] = $cms['meta_title'];
        }
        $blogUrl = BlogmegUrl::home($this->context->link);

        $inputs = array(
            array('type' => 'text', 'lang' => true, 'name' => $p . 'TITLE', 'label' => $m->l('Blog title', 'blogmegadmin'), 'desc' => $m->l('Heading of the blog home and first breadcrumb step. Empty: "Blog" in each language.', 'blogmegadmin'), 'tab' => 'general'),
            array('type' => 'textarea', 'lang' => true, 'autoload_rte' => true, 'name' => $p . 'INTRO', 'label' => $m->l('Introduction', 'blogmegadmin'), 'desc' => $m->l('Optional text under the heading of the blog home.', 'blogmegadmin'), 'tab' => 'general'),
            array('type' => 'text', 'name' => $p . 'PREFIX', 'label' => $m->l('Blog address', 'blogmegadmin'), 'prefix' => '/', 'class' => 'fixed-width-xl', 'desc' => sprintf($m->l('The part of the address after the language, e.g. "blog" or "news". Current address: %s', 'blogmegadmin'), $blogUrl), 'tab' => 'general'),
            $int('PER_PAGE', $m->l('Posts per page', 'blogmegadmin')),
            $select('LIST_STYLE', $m->l('Post list style', 'blogmegadmin'), array('grid' => $m->l('Grid of cards', 'blogmegadmin'), 'list' => $m->l('List with image on the side', 'blogmegadmin'))),
            $select('LAYOUT', $m->l('Page layout', 'blogmegadmin'), array(
                'theme' => $m->l('Theme default', 'blogmegadmin'),
                'layout-full-width' => $m->l('Full width', 'blogmegadmin'),
                'layout-left-column' => $m->l('Theme left column', 'blogmegadmin'),
                'layout-right-column' => $m->l('Theme right column', 'blogmegadmin'),
                'layout-both-columns' => $m->l('Theme both columns', 'blogmegadmin'),
            ), $m->l('Layout of the theme used around the blog pages. The blog has its own sidebar (below); full width avoids showing the shop sidebar next to it.', 'blogmegadmin')),
            $select('SIDEBAR', $m->l('Blog sidebar', 'blogmegadmin'), array('right' => $m->l('Right', 'blogmegadmin'), 'left' => $m->l('Left', 'blogmegadmin'), 'none' => $m->l('No sidebar', 'blogmegadmin'))),
            $bool('SIDEBAR_SEARCH', $m->l('Sidebar: search box', 'blogmegadmin')),
            $bool('SIDEBAR_CATEGORIES', $m->l('Sidebar: categories', 'blogmegadmin')),
            $bool('SIDEBAR_LATEST', $m->l('Sidebar: latest posts', 'blogmegadmin')),
            $bool('SIDEBAR_TAGS', $m->l('Sidebar: tags', 'blogmegadmin')),
            $bool('SHOW_AUTHOR', $m->l('Show the author', 'blogmegadmin')),
            $bool('SHOW_DATE', $m->l('Show the date', 'blogmegadmin')),
            $bool('SHOW_READING_TIME', $m->l('Show the reading time', 'blogmegadmin')),
            $int('RELATED_POSTS', $m->l('Related posts under a post', 'blogmegadmin'), $m->l('0 hides the block. Posts chosen on the post come first, then posts sharing tags, then the same category.', 'blogmegadmin')),
            $bool('RELATED_PRODUCTS', $m->l('Show the products linked to a post', 'blogmegadmin')),

            array('type' => 'text', 'lang' => true, 'name' => $p . 'META_TITLE', 'label' => $m->l('Meta title of the blog home', 'blogmegadmin'), 'tab' => 'seo'),
            array('type' => 'textarea', 'lang' => true, 'name' => $p . 'META_DESCRIPTION', 'label' => $m->l('Meta description of the blog home', 'blogmegadmin'), 'tab' => 'seo'),
            $select('SCHEMA_TYPE', $m->l('Structured data type of posts', 'blogmegadmin'), array('BlogPosting' => 'BlogPosting', 'Article' => 'Article', 'NewsArticle' => 'NewsArticle'), '', 'seo'),
            $select('BREADCRUMB_JSONLD', $m->l('Breadcrumb structured data', 'blogmegadmin'), array(
                'auto' => $m->l('Automatic (only when the theme does not print it)', 'blogmegadmin'),
                'on' => $m->l('Always', 'blogmegadmin'),
                'off' => $m->l('Never', 'blogmegadmin'),
            ), '', 'seo'),
            $bool('INDEX_TAGS', $m->l('Let search engines index tag pages', 'blogmegadmin'), $m->l('Off: tag pages carry "noindex" because they repeat posts listed elsewhere.', 'blogmegadmin'), 'seo'),
            $bool('RSS_ENABLED', $m->l('RSS feed', 'blogmegadmin'), BlogmegUrl::rss($this->context->link), 'seo'),
            $int('RSS_COUNT', $m->l('Posts in the RSS feed', 'blogmegadmin'), '', 'seo'),
            $bool('RSS_FULL', $m->l('Full text in the RSS feed', 'blogmegadmin'), $m->l('Off: summaries only.', 'blogmegadmin'), 'seo'),
            $bool('SITEMAP_ENABLED', $m->l('Blog XML sitemap', 'blogmegadmin'), BlogmegUrl::sitemap($this->context->link), 'seo'),
            $bool('GSITEMAP', $m->l('Add the blog to the Google sitemap module', 'blogmegadmin'), $m->l('Used when the PrestaShop module "Google sitemap" (gsitemap) is installed: its next generation includes the blog pages.', 'blogmegadmin'), 'seo'),
            $bool('IMAGE_WEBP', $m->l('WebP copies of cover images', 'blogmegadmin'), BlogmegImage::canWebp() ? '' : $m->l('This server cannot write WebP images; the setting has no effect.', 'blogmegadmin'), 'seo'),

            $bool('HOME_ENABLED', $m->l('Latest posts on the home page', 'blogmegadmin'), '', 'widgets'),
            $int('HOME_COUNT', $m->l('Posts on the home page', 'blogmegadmin'), '', 'widgets'),
            array('type' => 'text', 'lang' => true, 'name' => $p . 'HOME_TITLE', 'label' => $m->l('Heading of the home page block', 'blogmegadmin'), 'desc' => $m->l('Empty: "From our blog".', 'blogmegadmin'), 'tab' => 'widgets'),
            $bool('PRODUCT_ENABLED', $m->l('Related posts on product pages', 'blogmegadmin'), $m->l('Shows the posts to which a product is linked, under the product.', 'blogmegadmin'), 'widgets'),
            $int('PRODUCT_COUNT', $m->l('Posts on a product page', 'blogmegadmin'), '', 'widgets'),
            $select('COLUMN_BLOCK', $m->l('Block in the shop columns', 'blogmegadmin'), array(
                'none' => $m->l('Nothing', 'blogmegadmin'),
                'latest' => $m->l('Latest posts', 'blogmegadmin'),
                'featured' => $m->l('Featured posts', 'blogmegadmin'),
                'categories' => $m->l('Blog categories', 'blogmegadmin'),
                'tags' => $m->l('Blog tags', 'blogmegadmin'),
            ), $m->l('Shown in the left and right columns of shop pages that have them. In a theme template you can also place {widget name="blogmeg" type="latest" limit="3"}.', 'blogmegadmin'), 'widgets'),
            $int('COLUMN_COUNT', $m->l('Posts in the column block', 'blogmegadmin'), '', 'widgets'),

            $bool('COMMENTS_ENABLED', $m->l('Comments', 'blogmegadmin'), $m->l('Can also be switched off for a single post.', 'blogmegadmin'), 'comments'),
            $bool('COMMENTS_GUESTS', $m->l('Visitors without an account may comment', 'blogmegadmin'), '', 'comments'),
            $select('COMMENTS_AUTO_APPROVE', $m->l('Publishing', 'blogmegadmin'), array(
                'none' => $m->l('Every comment waits for approval', 'blogmegadmin'),
                'customers' => $m->l('Comments of signed-in customers are published at once', 'blogmegadmin'),
            ), '', 'comments'),
            $bool('COMMENTS_NOTIFY', $m->l('E-mail me about new comments', 'blogmegadmin'), '', 'comments'),
            array('type' => 'text', 'name' => $p . 'COMMENTS_NOTIFY_EMAIL', 'label' => $m->l('Notification address', 'blogmegadmin'), 'desc' => $m->l('Empty: the shop e-mail address.', 'blogmegadmin'), 'tab' => 'comments', 'class' => 'fixed-width-xxl'),
            $int('COMMENTS_MAX_LINKS', $m->l('Links allowed in a comment', 'blogmegadmin'), $m->l('A comment with more links goes to Spam.', 'blogmegadmin'), 'comments'),
            $int('COMMENTS_MIN_SECONDS', $m->l('Minimum seconds before sending', 'blogmegadmin'), $m->l('Robots send forms instantly. Counted from the moment the visitor starts typing.', 'blogmegadmin'), 'comments'),
            array('type' => 'textarea', 'name' => $p . 'COMMENTS_BLOCKLIST', 'label' => $m->l('Blocked words', 'blogmegadmin'), 'desc' => $m->l('One per line. A comment containing one goes to Spam.', 'blogmegadmin'), 'tab' => 'comments'),
            array('type' => 'textarea', 'lang' => true, 'name' => $p . 'COMMENTS_CONSENT', 'label' => $m->l('Consent text', 'blogmegadmin'), 'desc' => $m->l('Label of the checkbox the visitor must tick. Empty: built-in text.', 'blogmegadmin'), 'tab' => 'comments'),
            $select('COMMENTS_PRIVACY_CMS', $m->l('Privacy policy page', 'blogmegadmin'), $cmsOptions, $m->l('Linked next to the consent checkbox.', 'blogmegadmin'), 'comments'),
        );

        $form = array(
            'form' => array(
                'legend' => array('title' => $m->l('Settings', 'blogmegadmin'), 'icon' => 'icon-cogs'),
                'tabs' => array(
                    'general' => $m->l('Blog pages', 'blogmegadmin'),
                    'seo' => $m->l('SEO, RSS and sitemap', 'blogmegadmin'),
                    'widgets' => $m->l('Blocks', 'blogmegadmin'),
                    'comments' => $m->l('Comments', 'blogmegadmin'),
                ),
                'input' => $inputs,
                'submit' => array('title' => $m->l('Save', 'blogmegadmin'), 'name' => 'submitBlogmegSettings'),
            ),
        );

        $helper = new HelperForm();
        $helper->module = $m;
        $helper->name_controller = $m->name;
        $helper->identifier = 'id_configuration';
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->currentIndex = AdminController::$currentIndex . '&configure=' . $m->name . '&blogmeg_tab=settings' . BlogmegCsrf::query();
        $helper->default_form_language = (int) $this->context->language->id;
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->submit_action = 'submitBlogmegSettings';
        $helper->show_toolbar = false;
        $values = array();
        foreach (array_keys($this->schema()) as $key) {
            $values[$p . $key] = $m->getSetting($key);
        }
        foreach (array_keys($m->defaultLangSettings()) as $key) {
            foreach (Language::getLanguages(false) as $lang) {
                $values[$p . $key][(int) $lang['id_lang']] = $m->getLangSetting($key, (int) $lang['id_lang']);
            }
        }
        $helper->tpl_vars = array('fields_value' => $values, 'languages' => $helper->languages, 'id_language' => (int) $this->context->language->id);

        return $helper->generateForm(array($form));
    }

    /* ------------------------------------------------------------------ */
    /* Import / export                                                     */
    /* ------------------------------------------------------------------ */

    protected function exportCsv()
    {
        $csv = new BlogmegCsv($this->module);
        $data = $csv->export((int) $this->context->shop->id);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="blogmeg-posts-' . date('Y-m-d') . '.csv"');
        header('Cache-Control: no-store');
        echo $data;
        exit;
    }

    /**
     * @return array messages, errors (bool)
     */
    protected function importCsv()
    {
        if (empty($_FILES['blogmeg_csv']['tmp_name']) || !is_uploaded_file($_FILES['blogmeg_csv']['tmp_name'])) {
            return array('errors' => true, 'messages' => array($this->module->l('Choose a CSV file to import.', 'blogmegadmin')));
        }
        if ((int) $_FILES['blogmeg_csv']['size'] > 20 * 1024 * 1024) {
            return array('errors' => true, 'messages' => array($this->module->l('The file is larger than 20 MB.', 'blogmegadmin')));
        }
        $csv = new BlogmegCsv($this->module);
        $shops = Shop::getContextListShopID();

        return $csv->import((string) file_get_contents($_FILES['blogmeg_csv']['tmp_name']), Tools::getValue('blogmeg_csv_mode') === 'update', $shops);
    }

    /** @return string */
    protected function renderTools()
    {
        $importer = new BlogmegSmartblogImporter($this->module);
        $smartblog = $importer->detect();
        $this->context->smarty->assign(array(
            'blogmeg_tools' => array(
                'smartblog_unknown' => implode(', ', $smartblog['unknown']),
                'export_url' => $this->configUrl('tools') . '&blogmeg_action=export',
                'form_url' => $this->configUrl('tools'),
                'columns' => implode(', ', BlogmegCsv::columns()),
                'smartblog' => $smartblog,
                'post_count' => (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_post`'),
            ),
            'blogmeg_tl' => array(
                'export_title' => $this->module->l('Export posts', 'blogmegadmin'),
                'export_text' => $this->module->l('One row per post and language, UTF-8, comma separated. Cover images are not part of the file.', 'blogmegadmin'),
                'export_button' => $this->module->l('Download CSV', 'blogmegadmin'),
                'import_title' => $this->module->l('Import posts from CSV', 'blogmegadmin'),
                'import_text' => $this->module->l('Use the columns of the export. Categories are matched by their address (slug) and must exist; authors are created when missing. Posts are associated with the shops of the current shop context.', 'blogmegadmin'),
                'columns' => $this->module->l('Columns:', 'blogmegadmin'),
                'mode_create' => $this->module->l('Create every post as new', 'blogmegadmin'),
                'mode_update' => $this->module->l('Update the post with the same post_id when it exists, create the others', 'blogmegadmin'),
                'import_button' => $this->module->l('Import', 'blogmegadmin'),
                'sb_title' => $this->module->l('Import from SmartBlog', 'blogmegadmin'),
                'sb_none' => $this->module->l('No SmartBlog tables were found in this shop database.', 'blogmegadmin'),
                'sb_found' => $this->module->l('SmartBlog tables found. The import only reads them: SmartBlog and its data stay as they are. Posts imported before are skipped, so the import can be run again.', 'blogmegadmin'),
                'sb_posts' => $this->module->l('Posts', 'blogmegadmin'),
                'sb_categories' => $this->module->l('Categories', 'blogmegadmin'),
                'sb_tags' => $this->module->l('Tags', 'blogmegadmin'),
                'sb_comments' => $this->module->l('Comments', 'blogmegadmin'),
                'sb_imported' => $this->module->l('Already imported', 'blogmegadmin'),
                'sb_unknown' => $this->module->l('Columns not recognised (ignored):', 'blogmegadmin'),
                'sb_with_comments' => $this->module->l('Import comments too', 'blogmegadmin'),
                'sb_with_images' => $this->module->l('Copy cover images found in the SmartBlog folder', 'blogmegadmin'),
                'sb_button' => $this->module->l('Import from SmartBlog', 'blogmegadmin'),
            ),
        ));

        return $this->module->display($this->module->getLocalPath() . 'blogmeg.php', 'views/templates/admin/tools.tpl');
    }

    /** @return int */
    protected function regenerateCovers()
    {
        $count = 0;
        $rows = Db::getInstance()->executeS('SELECT `cover` FROM `' . _DB_PREFIX_ . 'blogmeg_post` WHERE `cover` <> \'\'');
        foreach ((array) $rows as $row) {
            if (BlogmegImage::generateSizes($row['cover'], (bool) (int) $this->module->getSetting('IMAGE_WEBP'))) {
                ++$count;
            }
        }

        return $count;
    }

    /* ------------------------------------------------------------------ */
    /* Diagnostics                                                         */
    /* ------------------------------------------------------------------ */

    /**
     * @return array each: label, status (ok|warning|error|info), detail
     */
    public function diagnostics()
    {
        $m = $this->module;
        $db = Db::getInstance();
        $p = _DB_PREFIX_;
        $checks = array();
        $add = function ($label, $status, $detail) use (&$checks) {
            $checks[] = array('label' => $label, 'status' => $status, 'detail' => $detail);
        };

        $add($m->l('Module version', 'blogmegadmin'), 'info', $m->version . ' / PrestaShop ' . _PS_VERSION_ . ' / PHP ' . PHP_VERSION);

        $missing = array();
        foreach ($m->tableNames() as $table) {
            if (!$db->executeS('SHOW TABLES LIKE \'' . pSQL($p . $table) . '\'')) {
                $missing[] = $table;
            }
        }
        $add($m->l('Database tables', 'blogmegadmin'), count($missing) ? 'error' : 'ok', count($missing) ? implode(', ', $missing) : $m->l('All present.', 'blogmegadmin'));

        $rewrite = (int) Configuration::get('PS_REWRITING_SETTINGS');
        $add($m->l('Friendly URLs', 'blogmegadmin'), $rewrite ? 'ok' : 'warning', $rewrite ? BlogmegUrl::home($this->context->link) : $m->l('Off (Shop Parameters > Traffic & SEO). The blog works, but with technical addresses that search engines value less.', 'blogmegadmin'));

        $prefix = $m->getSetting('PREFIX');
        $conflict = $this->prefixConflict($prefix);
        $add($m->l('Blog address', 'blogmegadmin'), $conflict !== '' ? 'error' : 'ok', $conflict !== '' ? sprintf($m->l('"%s" is also the address of the shop page %s.', 'blogmegadmin'), $prefix, $conflict) : '/' . $prefix);

        $dir = BlogmegImage::dir();
        $writable = BlogmegImage::ensureDir();
        $add($m->l('Image folder', 'blogmegadmin'), $writable ? 'ok' : 'error', $dir . ($writable ? '' : ' - ' . $m->l('not writable', 'blogmegadmin')));
        $gd = function_exists('imagecreatetruecolor');
        $add($m->l('Image resizing (GD)', 'blogmegadmin'), $gd ? 'ok' : 'error', $gd ? ($m->l('Available', 'blogmegadmin') . ' - WebP: ' . (BlogmegImage::canWebp() ? $m->l('yes', 'blogmegadmin') : $m->l('no', 'blogmegadmin'))) : $m->l('The PHP GD extension is missing: covers are shown at their original size.', 'blogmegadmin'));

        $notHooked = array();
        foreach (Blogmeg::$hooks as $hook) {
            if (!$m->isRegisteredInHook($hook)) {
                $notHooked[] = $hook;
            }
        }
        $add($m->l('Hooks', 'blogmegadmin'), count($notHooked) ? 'warning' : 'ok', count($notHooked) ? implode(', ', $notHooked) : $m->l('All registered.', 'blogmegadmin'));

        $tabsOk = (bool) Tab::getIdFromClassName('AdminBlogmegPosts');
        $add($m->l('Back-office menu', 'blogmegadmin'), $tabsOk ? 'ok' : 'error', $tabsOk ? $m->l('Present.', 'blogmegadmin') : $m->l('Missing: reset the module.', 'blogmegadmin'));

        $theme = isset($this->context->shop->theme_name) ? (string) $this->context->shop->theme_name : '';
        $add($m->l('Theme', 'blogmegadmin'), 'info', $theme . ' - ' . ($m->themePrintsBreadcrumbJsonLd() ? $m->l('the theme prints breadcrumb structured data', 'blogmegadmin') : $m->l('the module prints breadcrumb structured data', 'blogmegadmin')));

        $gsitemap = Module::isInstalled('gsitemap') && Module::isEnabled('gsitemap');
        $add($m->l('Google sitemap module', 'blogmegadmin'), $gsitemap ? ((int) $m->getSetting('GSITEMAP') ? 'ok' : 'info') : 'info', $gsitemap
            ? ((int) $m->getSetting('GSITEMAP') ? $m->l('Installed: the blog pages are added to its sitemap at its next generation.', 'blogmegadmin') : $m->l('Installed, but adding the blog is switched off in the settings.', 'blogmegadmin'))
            : $m->l('Not installed. Submit the blog sitemap to search engines yourself:', 'blogmegadmin') . ' ' . BlogmegUrl::sitemap($this->context->link));
        $add($m->l('Blog sitemap', 'blogmegadmin'), (int) $m->getSetting('SITEMAP_ENABLED') ? 'ok' : 'info', (int) $m->getSetting('SITEMAP_ENABLED') ? BlogmegUrl::sitemap($this->context->link) : $m->l('Off', 'blogmegadmin'));
        $add($m->l('RSS feed', 'blogmegadmin'), (int) $m->getSetting('RSS_ENABLED') ? 'ok' : 'info', (int) $m->getSetting('RSS_ENABLED') ? BlogmegUrl::rss($this->context->link) : $m->l('Off', 'blogmegadmin'));

        $psgdpr = Module::isInstalled('psgdpr');
        $add($m->l('GDPR module', 'blogmegadmin'), 'info', $psgdpr ? $m->l('Installed: comments are deleted and exported with the customer data requests it handles.', 'blogmegadmin') : $m->l('Not installed. Comments still require the consent checkbox.', 'blogmegadmin'));

        $idShop = (int) $this->context->shop->id;
        $now = pSQL(BlogmegTools::now());
        $shopJoin = ' INNER JOIN `' . $p . 'blogmeg_post_shop` ps ON ps.`id_blogmeg_post` = p.`id_blogmeg_post` AND ps.`id_shop` = ' . $idShop;
        $published = (int) $db->getValue('SELECT COUNT(*) FROM `' . $p . 'blogmeg_post` p' . $shopJoin . ' WHERE p.`active` = 1 AND p.`date_publish` <= \'' . $now . '\'', false);
        $scheduled = (int) $db->getValue('SELECT COUNT(*) FROM `' . $p . 'blogmeg_post` p' . $shopJoin . ' WHERE p.`active` = 1 AND p.`date_publish` > \'' . $now . '\'', false);
        $drafts = (int) $db->getValue('SELECT COUNT(*) FROM `' . $p . 'blogmeg_post` p' . $shopJoin . ' WHERE p.`active` = 0', false);
        $next = $db->getValue('SELECT MIN(p.`date_publish`) FROM `' . $p . 'blogmeg_post` p' . $shopJoin . ' WHERE p.`active` = 1 AND p.`date_publish` > \'' . $now . '\'', false);
        $add($m->l('Posts in this shop', 'blogmegadmin'), 'info', sprintf($m->l('%1$d published, %2$d scheduled, %3$d drafts', 'blogmegadmin'), $published, $scheduled, $drafts) . ($next ? ' - ' . sprintf($m->l('next publication: %s', 'blogmegadmin'), $next) : ''));
        $pending = (int) $db->getValue('SELECT COUNT(*) FROM `' . $p . 'blogmeg_comment` WHERE `status` = 0 AND `id_shop` = ' . $idShop, false);
        $add($m->l('Comments waiting for approval', 'blogmegadmin'), $pending ? 'warning' : 'ok', (string) $pending);

        $caches = array();
        foreach (array('pagecache', 'jprestaspeedpack', 'lscache', 'litespeedcache', 'ets_superspeed', 'ps_cache') as $cacheModule) {
            if (Module::isInstalled($cacheModule)) {
                $caches[] = $cacheModule;
            }
        }
        $add($m->l('Page cache', 'blogmegadmin'), 'info', count($caches)
            ? sprintf($m->l('%s found. Blog pages print nothing personal and can be cached. A scheduled post appears on cached pages when their cache expires.', 'blogmegadmin'), implode(', ', $caches))
            : $m->l('No page cache module found. Blog pages print nothing personal and can be cached.', 'blogmegadmin'));

        $importer = new BlogmegSmartblogImporter($m);
        $sb = $importer->detect();
        $add('SmartBlog', 'info', $sb['found'] ? sprintf($m->l('Tables found (%d posts). See Import / Export.', 'blogmegadmin'), $sb['counts']['posts']) : $m->l('No SmartBlog tables.', 'blogmegadmin'));

        return $checks;
    }

    /** @return string */
    protected function renderDiagnostics()
    {
        $this->context->smarty->assign(array(
            'blogmeg_checks' => $this->diagnostics(),
            'blogmeg_dl' => array(
                'title' => $this->module->l('Diagnostics', 'blogmegadmin'),
                'check' => $this->module->l('Check', 'blogmegadmin'),
                'result' => $this->module->l('Result', 'blogmegadmin'),
                'regenerate_title' => $this->module->l('Cover image sizes', 'blogmegadmin'),
                'regenerate_text' => $this->module->l('Writes the resized copies of every cover again, for example after switching WebP on.', 'blogmegadmin'),
                'regenerate_button' => $this->module->l('Regenerate', 'blogmegadmin'),
            ),
            'blogmeg_form_url' => $this->configUrl('diagnostics'),
        ));

        return $this->module->display($this->module->getLocalPath() . 'blogmeg.php', 'views/templates/admin/diagnostics.tpl');
    }
}
