<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/../../classes/BlogmegFrontController.php';

class BlogmegTagModuleFrontController extends BlogmegFrontController
{
    /** @var array */
    protected $tag;
    /** @var array|false */
    protected $data;

    protected function preparePage()
    {
        $link = $this->context->link;
        $slug = (string) Tools::getValue('slug');
        $this->tag = $slug !== '' ? $this->repo->findTagBySlug($slug) : false;
        if (!$this->tag) {
            // Tags belong to one language: a tag of another language leads to the blog home.
            $elsewhere = $slug !== '' && (int) Db::getInstance()->getValue(
                'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_tag` WHERE `slug` = \'' . pSQL($slug) . '\''
            );
            if ($elsewhere) {
                $this->redirectPermanent(BlogmegUrl::home($link));
            }
            $this->notFound();

            return;
        }
        $this->data = $this->loadListing(array('tag' => $this->tag['id']), function ($page) use ($link, $slug) {
            return BlogmegUrl::tag($link, $slug, null, null, $page);
        });
        if ($this->data === false || !$this->data['total']) {
            $this->notFound();

            return;
        }
        $idLang = (int) $this->context->language->id;
        $page = $this->data['page'];
        $title = sprintf($this->module->l('Posts tagged "%s"', 'tag'), $this->tag['name']);
        $this->blogmegMeta = array(
            'title' => $title . ' - ' . $this->module->blogTitle($idLang) . $this->pageSuffix($page),
            'description' => '',
            // Tag pages repeat posts that are listed elsewhere: followed, not indexed (setting).
            'robots' => (int) $this->module->getSetting('INDEX_TAGS') ? 'index' : 'noindex',
        );
        $this->blogmegCanonical = BlogmegUrl::tag($link, $slug, null, null, $page);
        $this->blogmegCrumbs = array($this->blogCrumb(), array('title' => $this->tag['name'], 'url' => BlogmegUrl::tag($link, $slug)));
        $this->addBreadcrumbJsonLd();
    }

    protected function renderPage()
    {
        $this->renderListing(array(
            'type' => 'tag',
            'title' => sprintf($this->module->l('Posts tagged "%s"', 'tag'), $this->tag['name']),
            'description' => '',
            'posts' => $this->data['posts'],
            'pagination' => $this->data['pagination'],
            'total' => $this->data['total'],
            'subcategories' => array(),
            'empty_text' => '',
        ));
    }
}
