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
 * Friendly URLs of the blog. Every page has its own route (PrestaShop builds
 * module links from the route named module-<module>-<controller>), all under
 * one configurable prefix per shop.
 */
class BlogmegUrl
{
    const SLUG_REGEXP = '[_a-zA-Z0-9\pL\pS-]+';

    /**
     * Route definitions for the moduleRoutes hook. The specific routes come
     * before the post route, which takes any slug under the prefix.
     *
     * @param string $prefix normalised prefix, e.g. "blog"
     *
     * @return array
     */
    public static function routes($prefix, array $oldPrefixes = array())
    {
        $prefix = BlogmegTools::normalizePrefix($prefix);
        if ($prefix === '') {
            $prefix = 'blog';
        }
        $params = array('fc' => 'module', 'module' => 'blogmeg');
        $slug = array('slug' => array('regexp' => self::SLUG_REGEXP, 'param' => 'slug'));

        $routes = array();
        $n = 0;
        foreach ($oldPrefixes as $old) {
            $old = BlogmegTools::normalizePrefix($old);
            if ($old === '' || $old === $prefix || $n >= 5) {
                continue;
            }
            // Addresses under a previous prefix answer with a permanent redirect.
            $routes['module-blogmeg-old' . $n] = array('controller' => 'redirect', 'rule' => $old, 'keywords' => array(), 'params' => $params);
            $routes['module-blogmeg-oldpath' . $n] = array(
                'controller' => 'redirect',
                'rule' => $old . '/{path}',
                'keywords' => array('path' => array('regexp' => '[_a-zA-Z0-9\pL\pS./-]+', 'param' => 'path')),
                'params' => $params,
            );
            ++$n;
        }

        // Current routes first: an old prefix may be the start of the new one.
        return array(
            'module-blogmeg-home' => array('controller' => 'home', 'rule' => $prefix, 'keywords' => array(), 'params' => $params),
            'module-blogmeg-category' => array('controller' => 'category', 'rule' => $prefix . '/category/{slug}', 'keywords' => $slug, 'params' => $params),
            'module-blogmeg-tag' => array('controller' => 'tag', 'rule' => $prefix . '/tag/{slug}', 'keywords' => $slug, 'params' => $params),
            'module-blogmeg-author' => array('controller' => 'author', 'rule' => $prefix . '/author/{slug}', 'keywords' => $slug, 'params' => $params),
            'module-blogmeg-search' => array('controller' => 'search', 'rule' => $prefix . '/search', 'keywords' => array(), 'params' => $params),
            'module-blogmeg-rss' => array('controller' => 'rss', 'rule' => $prefix . '/rss', 'keywords' => array(), 'params' => $params),
            'module-blogmeg-sitemap' => array('controller' => 'sitemap', 'rule' => $prefix . '/sitemap.xml', 'keywords' => array(), 'params' => $params),
            'module-blogmeg-comment' => array('controller' => 'comment', 'rule' => $prefix . '/comment', 'keywords' => array(), 'params' => $params),
            'module-blogmeg-post' => array('controller' => 'post', 'rule' => $prefix . '/{slug}', 'keywords' => $slug, 'params' => $params),
        ) + $routes;
    }

    /**
     * @param Link $link
     * @param string $controller
     * @param array $params
     * @param int|null $idLang
     * @param int|null $idShop
     *
     * @return string
     */
    public static function build($link, $controller, array $params = array(), $idLang = null, $idShop = null)
    {
        if (isset($params['page']) && (int) $params['page'] <= 1) {
            unset($params['page']);
        }

        return $link->getModuleLink('blogmeg', $controller, $params, null, $idLang ? (int) $idLang : null, $idShop ? (int) $idShop : null);
    }

    public static function home($link, $idLang = null, $idShop = null, $page = 1)
    {
        return self::build($link, 'home', array('page' => (int) $page), $idLang, $idShop);
    }

    public static function post($link, $slug, $idLang = null, $idShop = null)
    {
        return self::build($link, 'post', array('slug' => (string) $slug), $idLang, $idShop);
    }

    public static function category($link, $slug, $idLang = null, $idShop = null, $page = 1)
    {
        return self::build($link, 'category', array('slug' => (string) $slug, 'page' => (int) $page), $idLang, $idShop);
    }

    public static function tag($link, $slug, $idLang = null, $idShop = null, $page = 1)
    {
        return self::build($link, 'tag', array('slug' => (string) $slug, 'page' => (int) $page), $idLang, $idShop);
    }

    public static function author($link, $slug, $idLang = null, $idShop = null, $page = 1)
    {
        return self::build($link, 'author', array('slug' => (string) $slug, 'page' => (int) $page), $idLang, $idShop);
    }

    public static function search($link, $query = '', $idLang = null, $idShop = null, $page = 1)
    {
        $params = array('page' => (int) $page);
        if ((string) $query !== '') {
            $params['q'] = (string) $query;
        }

        return self::build($link, 'search', $params, $idLang, $idShop);
    }

    public static function rss($link, $idLang = null, $idShop = null)
    {
        return self::build($link, 'rss', array(), $idLang, $idShop);
    }

    public static function sitemap($link, $idLang = null, $idShop = null)
    {
        return self::build($link, 'sitemap', array(), $idLang, $idShop);
    }

    public static function comment($link, $idLang = null, $idShop = null)
    {
        return self::build($link, 'comment', array(), $idLang, $idShop);
    }
}
