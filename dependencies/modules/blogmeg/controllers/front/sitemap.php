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
 * XML sitemap of the blog: every language of the shop in one file, with
 * hreflang alternates between the translations of a page.
 */
class BlogmegSitemapModuleFrontController extends ModuleFrontController
{
    /** @var Blogmeg */
    public $module;

    public function initContent()
    {
        if (!(int) $this->module->getSetting('SITEMAP_ENABLED')) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: text/plain; charset=utf-8');
            exit('Not found');
        }
        $xml = BlogmegSeo::sitemap($this->module->sitemapUrls((int) $this->context->shop->id, $this->context->link));
        header('Content-Type: application/xml; charset=utf-8');
        echo $xml;
        exit;
    }
}
