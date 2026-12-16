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
 * Answers the addresses of a previous blog prefix with a permanent redirect
 * to the same page under the current prefix, so links and search results
 * keep working after the blog address was changed.
 */
class BlogmegRedirectModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        $link = $this->context->link;
        $path = trim((string) Tools::getValue('path'), '/');
        $parts = $path === '' ? array() : explode('/', $path);
        $page = max(1, (int) Tools::getValue('page', 1));
        if (!count($parts)) {
            $url = BlogmegUrl::home($link, null, null, $page);
        } elseif (count($parts) === 2 && in_array($parts[0], array('category', 'tag', 'author'), true) && BlogmegTools::isValidSlug($parts[1])) {
            $url = call_user_func(array('BlogmegUrl', $parts[0]), $link, $parts[1], null, null, $page);
        } elseif (count($parts) === 1 && $parts[0] === 'rss') {
            $url = BlogmegUrl::rss($link);
        } elseif (count($parts) === 1 && $parts[0] === 'sitemap.xml') {
            $url = BlogmegUrl::sitemap($link);
        } elseif (count($parts) === 1 && $parts[0] === 'search') {
            $url = BlogmegUrl::search($link, (string) Tools::getValue('q'), null, null, $page);
        } elseif (count($parts) === 1 && BlogmegTools::isValidSlug($parts[0])) {
            $url = BlogmegUrl::post($link, $parts[0]);
        } else {
            $url = BlogmegUrl::home($link);
        }
        header('HTTP/1.1 301 Moved Permanently');
        header('Location: ' . $url);
        exit;
    }
}
