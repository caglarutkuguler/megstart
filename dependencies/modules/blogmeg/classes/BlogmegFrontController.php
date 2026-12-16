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
 * Shared behaviour of the blog pages. Each page fills canonical URL,
 * language alternates, meta tags, breadcrumb and structured data in
 * prepare(), which runs before PrestaShop assigns the page variables.
 * Nothing here writes to the visitor's cookie, so the pages can be kept by a
 * full-page cache.
 */
class BlogmegFrontController extends ModuleFrontController
{
    /** @var Blogmeg */
    public $module;

    /** @var BlogmegRepository */
    protected $repo;

    /** @var string */
    protected $blogmegCanonical = '';

    /** @var array hreflang code => URL */
    protected $blogmegAlternates = array();

    /** @var array */
    protected $blogmegMeta = array('title' => '', 'description' => '', 'robots' => 'index');

    /** @var array each: title, url */
    protected $blogmegCrumbs = array();

    /** @var array JSON-LD documents printed in the page head */
    protected $blogmegJsonLd = array();

    /** @var array extra <meta property> tags (og:image, article:*) */
    protected $blogmegOg = array();

    /** @var bool */
    protected $blogmegNotFound = false;

    public function init()
    {
        // Opened without friendly URLs (index.php?fc=module&...), a page whose
        // route needs a slug has none; PrestaShop 1.7 then throws (error 500)
        // while it builds the language links. An empty slug ends in a 404.
        if (!isset($_GET['slug']) && in_array((string) Tools::getValue('controller'), array('post', 'category', 'tag', 'author'), true)) {
            $_GET['slug'] = '';
        }
        parent::init();
        $this->repo = $this->module->repository($this->context);
    }

    /**
     * Loads the page data. Runs before PrestaShop assigns $page, $urls and
     * $breadcrumb, which read canonical, alternates, meta and breadcrumb.
     */
    protected function preparePage()
    {
    }

    /**
     * Template variables and template of the page.
     */
    protected function renderPage()
    {
    }

    public function initContent()
    {
        $this->preparePage();
        parent::initContent();
        $this->context->smarty->assign($this->commonVariables());
        if ($this->blogmegNotFound) {
            $this->setTemplate('module:blogmeg/views/templates/front/notfound.tpl');

            return;
        }
        $this->renderPage();
    }

    /**
     * Shows the blog's own "not found" page with a 404 status.
     */
    protected function notFound()
    {
        $this->blogmegNotFound = true;
        $this->blogmegMeta = array(
            'title' => $this->module->l('Page not found', 'blogmegfrontcontroller'),
            'description' => '',
            'robots' => 'noindex',
        );
        $this->blogmegCanonical = '';
        $this->blogmegAlternates = array();
        $this->blogmegJsonLd = array();
        header('HTTP/1.1 404 Not Found');
        header('Status: 404 Not Found');
    }

    /**
     * Permanent redirect to the right address of the same content.
     *
     * @param string $url
     */
    protected function redirectPermanent($url)
    {
        header('HTTP/1.1 301 Moved Permanently');
        header('Location: ' . $url);
        exit;
    }

    public function getCanonicalURL()
    {
        return $this->blogmegCanonical;
    }

    protected function getAlternativeLangsUrl()
    {
        return count($this->blogmegAlternates) > 1 ? $this->blogmegAlternates : array();
    }

    /**
     * @return array hreflang => URL, for the module's own <link> output on
     *               cores without $urls.alternative_langs (before 1.7.5)
     */
    public function blogmegAlternates()
    {
        return count($this->blogmegAlternates) > 1 ? $this->blogmegAlternates : array();
    }

    /** @return array */
    public function blogmegJsonLd()
    {
        return $this->blogmegJsonLd;
    }

    /** @return array */
    public function blogmegOgTags()
    {
        return $this->blogmegOg;
    }

    /** @return string */
    public function blogmegCanonical()
    {
        return $this->blogmegCanonical;
    }

    public function getTemplateVarPage()
    {
        $page = parent::getTemplateVarPage();
        if ($this->blogmegMeta['title'] !== '') {
            $page['meta']['title'] = $this->blogmegMeta['title'];
        }
        $page['meta']['description'] = $this->blogmegMeta['description'];
        $page['meta']['robots'] = $this->blogmegMeta['robots'];
        if (isset($page['body_classes']) && is_array($page['body_classes'])) {
            $page['body_classes']['blogmeg-page'] = true;
        }

        return $page;
    }

    protected function getBreadcrumbLinks()
    {
        $breadcrumb = parent::getBreadcrumbLinks();
        foreach ($this->blogmegCrumbs as $crumb) {
            $breadcrumb['links'][] = $crumb;
        }

        return $breadcrumb;
    }

    /**
     * The layout chosen in the module settings, when the theme has it.
     * "Content only" requests and other modules overriding the layout win.
     */
    public function getLayout()
    {
        $layout = parent::getLayout();
        $wanted = (string) $this->module->getSetting('LAYOUT');
        if ($wanted === '' || $wanted === 'theme' || strpos((string) $layout, 'content-only') !== false) {
            return $layout;
        }
        if (strpos((string) $layout, 'layouts/') !== 0) {
            // Another module returned a layout file of its own.
            return $layout;
        }
        $path = 'layouts/' . $wanted . '.tpl';
        if ($this->context->smarty->templateExists($path)) {
            return $path;
        }

        return $layout;
    }

    /**
     * Home link of the blog, first breadcrumb step after the shop.
     *
     * @return array
     */
    protected function blogCrumb()
    {
        return array('title' => $this->module->blogTitle((int) $this->context->language->id), 'url' => BlogmegUrl::home($this->context->link));
    }

    /**
     * Language alternates for a page that exists in every language with
     * the same parameters (blog home, search).
     *
     * @param callable $builder function (int $idLang): string
     * @param array|null $onlyLangs restrict to these id_lang (content translated there)
     */
    protected function setAlternates($builder, $onlyLangs = null)
    {
        $this->blogmegAlternates = array();
        foreach (Language::getLanguages(true, (int) $this->context->shop->id) as $lang) {
            $idLang = (int) $lang['id_lang'];
            if (is_array($onlyLangs) && !in_array($idLang, $onlyLangs, true)) {
                continue;
            }
            $code = isset($lang['language_code']) && $lang['language_code'] !== '' ? $lang['language_code'] : $lang['iso_code'];
            $this->blogmegAlternates[$code] = call_user_func($builder, $idLang);
        }
    }

    /**
     * Breadcrumb JSON-LD unless the theme prints one itself.
     */
    protected function addBreadcrumbJsonLd()
    {
        if (!$this->module->shouldPrintBreadcrumbJsonLd()) {
            return;
        }
        $links = array(array('title' => $this->module->l('Home', 'blogmegfrontcontroller'), 'url' => $this->context->link->getPageLink('index', true)));
        foreach ($this->blogmegCrumbs as $crumb) {
            $links[] = $crumb;
        }
        $this->blogmegJsonLd[] = BlogmegSeo::breadcrumbJsonLd($links);
    }

    /**
     * Variables every blog template uses.
     *
     * @return array
     */
    protected function commonVariables()
    {
        $m = $this->module;
        $sidebar = (string) $m->getSetting('SIDEBAR');
        $searchUrl = BlogmegUrl::search($this->context->link);
        // Without friendly URLs the search address carries its parameters in the
        // query string, which a GET form replaces: they go into hidden fields.
        $hidden = array();
        $query = (string) parse_url($searchUrl, PHP_URL_QUERY);
        if ($query !== '') {
            parse_str($query, $hidden);
            $searchUrl = substr($searchUrl, 0, strpos($searchUrl, '?'));
        }

        return array(
            'blogmeg' => array(
                'home_url' => BlogmegUrl::home($this->context->link),
                'search_url' => $searchUrl,
                'search_hidden' => $hidden,
                'rss_url' => (int) $m->getSetting('RSS_ENABLED') ? BlogmegUrl::rss($this->context->link) : '',
                'title' => $m->blogTitle((int) $this->context->language->id),
                'sidebar' => in_array($sidebar, array('left', 'right'), true) ? $sidebar : '',
                'sidebar_blocks' => $sidebar === 'none' ? array() : $this->sidebarBlocks(),
                'show_author' => (bool) $m->getSetting('SHOW_AUTHOR'),
                'show_date' => (bool) $m->getSetting('SHOW_DATE'),
                'list_style' => $m->getSetting('LIST_STYLE') === 'list' ? 'list' : 'grid',
            ),
        );
    }

    /**
     * @return array
     */
    protected function sidebarBlocks()
    {
        $m = $this->module;
        $blocks = array();
        if ((int) $m->getSetting('SIDEBAR_SEARCH')) {
            $blocks['search'] = true;
        }
        if ((int) $m->getSetting('SIDEBAR_CATEGORIES')) {
            $tree = $this->repo->categoryTree(true);
            if (count($tree)) {
                $blocks['categories'] = $tree;
            }
        }
        if ((int) $m->getSetting('SIDEBAR_LATEST')) {
            $latest = $this->repo->presentCards($this->repo->getPosts(array(), 5));
            if (count($latest)) {
                $blocks['latest'] = $latest;
            }
        }
        if ((int) $m->getSetting('SIDEBAR_TAGS')) {
            $tags = $this->repo->tagCloud(25);
            if (count($tags)) {
                $blocks['tags'] = $tags;
            }
        }

        return $blocks;
    }

    /**
     * Requested page number (1-based).
     *
     * @return int
     */
    protected function requestedPage()
    {
        return max(1, (int) Tools::getValue('page', 1));
    }

    /**
     * Pagination links.
     *
     * @param int $total
     * @param int $perPage
     * @param int $current
     * @param callable $urlFor function (int $page): string
     *
     * @return array
     */
    protected function pagination($total, $perPage, $current, $urlFor)
    {
        $pages = (int) max(1, ceil($total / max(1, $perPage)));
        $out = array('pages_count' => $pages, 'current' => $current, 'items' => array(), 'prev' => '', 'next' => '');
        if ($pages <= 1) {
            return $out;
        }
        if ($current > 1) {
            $out['prev'] = call_user_func($urlFor, $current - 1);
        }
        if ($current < $pages) {
            $out['next'] = call_user_func($urlFor, $current + 1);
        }
        $last = 0;
        for ($p = 1; $p <= $pages; ++$p) {
            if ($p === 1 || $p === $pages || abs($p - $current) <= 2) {
                if ($last && $p - $last > 1) {
                    $out['items'][] = array('type' => 'spacer');
                }
                $out['items'][] = array('type' => 'page', 'page' => $p, 'url' => call_user_func($urlFor, $p), 'current' => $p === $current);
                $last = $p;
            }
        }

        return $out;
    }

    /**
     * Shared rendering of the listing pages (home, category, tag, author, search).
     *
     * @param array $listing title, description, filters, page_url (callable), empty_text, extra
     */
    protected function renderListing(array $listing)
    {
        $this->context->smarty->assign(array('blogmeg_listing' => $listing));
        $this->setTemplate('module:blogmeg/views/templates/front/list.tpl');
    }

    /**
     * Posts of a listing page and its pagination; 404 for a page past the end.
     *
     * @param array $filters
     * @param callable $urlFor
     *
     * @return array|false posts, pagination, total
     */
    protected function loadListing(array $filters, $urlFor)
    {
        $perPage = max(1, (int) $this->module->getSetting('PER_PAGE'));
        $page = $this->requestedPage();
        $total = $this->repo->countPosts($filters);
        if ($page > 1 && ($page - 1) * $perPage >= $total) {
            return false;
        }
        $rows = $this->repo->getPosts($filters, $perPage, ($page - 1) * $perPage);

        return array(
            'posts' => $this->repo->presentCards($rows),
            'rows' => $rows,
            'total' => $total,
            'pagination' => $this->pagination($total, $perPage, $page, $urlFor),
            'page' => $page,
        );
    }

    /**
     * Blog JSON-LD for a listing page.
     *
     * @param string $url
     * @param string $name
     * @param string $description
     * @param array $cards
     */
    protected function addListingJsonLd($url, $name, $description, array $cards)
    {
        $posts = array();
        foreach ($cards as $card) {
            $posts[] = array('headline' => $card['title'], 'url' => $card['url'], 'date_published' => $card['date_iso']);
        }
        $this->blogmegJsonLd[] = BlogmegSeo::blogJsonLd($url, $name, $description, $posts);
    }

    /**
     * " – page N" suffix for page titles beyond the first page.
     *
     * @param int $page
     *
     * @return string
     */
    protected function pageSuffix($page)
    {
        return $page > 1 ? ' - ' . sprintf($this->module->l('Page %d', 'blogmegfrontcontroller'), (int) $page) : '';
    }
}
