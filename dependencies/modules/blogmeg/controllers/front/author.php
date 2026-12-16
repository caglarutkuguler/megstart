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

class BlogmegAuthorModuleFrontController extends BlogmegFrontController
{
    /** @var BlogmegAuthor */
    protected $author;
    /** @var array|false */
    protected $data;

    protected function preparePage()
    {
        $link = $this->context->link;
        $idLang = (int) $this->context->language->id;
        $slug = (string) Tools::getValue('slug');
        $id = $slug !== '' ? $this->repo->findAuthorBySlug($slug) : 0;
        if (!$id) {
            $this->notFound();

            return;
        }
        $this->author = new BlogmegAuthor($id, $idLang);
        $this->data = $this->loadListing(array('author' => $id), function ($page) use ($link, $slug) {
            return BlogmegUrl::author($link, $slug, null, null, $page);
        });
        if ($this->data === false) {
            $this->notFound();

            return;
        }
        $page = $this->data['page'];
        $name = (string) $this->author->name;
        $this->blogmegMeta = array(
            'title' => $name . ' - ' . $this->module->blogTitle($idLang) . $this->pageSuffix($page),
            'description' => BlogmegTools::excerpt($this->author->bio, 160),
            'robots' => $this->data['total'] ? 'index' : 'noindex',
        );
        $this->blogmegCanonical = BlogmegUrl::author($link, $slug, null, null, $page);
        $this->setAlternates(function ($l) use ($link, $slug, $page) {
            return BlogmegUrl::author($link, $slug, $l, null, $page);
        });
        $this->blogmegCrumbs = array($this->blogCrumb(), array('title' => $name, 'url' => BlogmegUrl::author($link, $slug)));
        $this->addBreadcrumbJsonLd();
        $person = array('@context' => 'https://schema.org', '@type' => 'ProfilePage', 'mainEntity' => array('@type' => 'Person', 'name' => $name, 'url' => $this->blogmegCanonical));
        if ((string) $this->author->job_title !== '') {
            $person['mainEntity']['jobTitle'] = (string) $this->author->job_title;
        }
        if ((string) $this->author->website !== '') {
            $person['mainEntity']['sameAs'] = array((string) $this->author->website);
        }
        $this->blogmegJsonLd[] = $person;
    }

    protected function renderPage()
    {
        $this->renderListing(array(
            'type' => 'author',
            'title' => (string) $this->author->name,
            'subtitle' => (string) $this->author->job_title,
            'description' => $this->data['page'] === 1 ? (string) $this->author->bio : '',
            'website' => (string) $this->author->website,
            'posts' => $this->data['posts'],
            'pagination' => $this->data['pagination'],
            'total' => $this->data['total'],
            'subcategories' => array(),
            'empty_text' => $this->module->l('This author has not published any posts yet.', 'author'),
        ));
    }
}
