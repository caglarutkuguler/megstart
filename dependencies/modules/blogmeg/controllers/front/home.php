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

class BlogmegHomeModuleFrontController extends BlogmegFrontController
{
    /** @var array|false */
    protected $data;

    protected function preparePage()
    {
        $link = $this->context->link;
        $this->data = $this->loadListing(array(), function ($page) use ($link) {
            return BlogmegUrl::home($link, null, null, $page);
        });
        if ($this->data === false) {
            $this->notFound();

            return;
        }
        $idLang = (int) $this->context->language->id;
        $page = $this->data['page'];
        $title = $this->module->blogTitle($idLang);
        $metaTitle = (string) $this->module->getLangSetting('META_TITLE', $idLang);
        $this->blogmegMeta = array(
            'title' => ($metaTitle !== '' ? $metaTitle : $title) . $this->pageSuffix($page),
            'description' => (string) $this->module->getLangSetting('META_DESCRIPTION', $idLang),
            'robots' => 'index',
        );
        $this->blogmegCanonical = BlogmegUrl::home($link, null, null, $page);
        $this->setAlternates(function ($idLang) use ($link, $page) {
            return BlogmegUrl::home($link, $idLang, null, $page);
        });
        $this->blogmegCrumbs = array(array('title' => $title, 'url' => BlogmegUrl::home($link)));
        $this->addBreadcrumbJsonLd();
        $this->addListingJsonLd($this->blogmegCanonical, $title, $this->blogmegMeta['description'], $this->data['posts']);
    }

    protected function renderPage()
    {
        $idLang = (int) $this->context->language->id;
        $this->renderListing(array(
            'type' => 'home',
            'title' => $this->module->blogTitle($idLang),
            'description' => (string) $this->module->getLangSetting('INTRO', $idLang),
            'posts' => $this->data['posts'],
            'pagination' => $this->data['pagination'],
            'total' => $this->data['total'],
            'subcategories' => array(),
            'empty_text' => $this->module->l('No posts have been published yet.', 'home'),
        ));
    }
}
