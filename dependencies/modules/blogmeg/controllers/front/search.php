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

class BlogmegSearchModuleFrontController extends BlogmegFrontController
{
    /** @var string */
    protected $query = '';
    /** @var array|false */
    protected $data;

    protected function preparePage()
    {
        $link = $this->context->link;
        $idLang = (int) $this->context->language->id;
        $this->query = BlogmegTools::cut(trim((string) Tools::getValue('q')), 100);
        $words = BlogmegTools::searchWords($this->query);
        $query = $this->query;
        if (count($words)) {
            $this->data = $this->loadListing(array('search' => $words), function ($page) use ($link, $query) {
                return BlogmegUrl::search($link, $query, null, null, $page);
            });
            if ($this->data === false) {
                $this->notFound();

                return;
            }
        } else {
            $this->data = array('posts' => array(), 'total' => 0, 'page' => 1, 'pagination' => $this->pagination(0, 1, 1, function () {
                return '';
            }));
        }
        // Search result pages are never indexed and carry no visitor text in the title.
        $this->blogmegMeta = array(
            'title' => $this->module->l('Search the blog', 'search') . ' - ' . $this->module->blogTitle($idLang),
            'description' => '',
            'robots' => 'noindex',
        );
        $this->blogmegCanonical = BlogmegUrl::search($link);
        $this->blogmegCrumbs = array($this->blogCrumb(), array('title' => $this->module->l('Search the blog', 'search'), 'url' => BlogmegUrl::search($link)));
    }

    protected function renderPage()
    {
        $title = $this->query !== '' ? sprintf($this->module->l('Search results for "%s"', 'search'), $this->query) : $this->module->l('Search the blog', 'search');
        $this->renderListing(array(
            'type' => 'search',
            'title' => $title,
            'description' => '',
            'query' => $this->query,
            'posts' => $this->data['posts'],
            'pagination' => $this->data['pagination'],
            'total' => $this->data['total'],
            'subcategories' => array(),
            'empty_text' => $this->query !== '' ? $this->module->l('No post matches your search.', 'search') : $this->module->l('Type at least two characters to search the blog.', 'search'),
        ));
    }
}
