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

class BlogmegCategoryModuleFrontController extends BlogmegFrontController
{
    /** @var BlogmegCategory */
    protected $category;
    /** @var array|false */
    protected $data;

    protected function preparePage()
    {
        $link = $this->context->link;
        $idLang = (int) $this->context->language->id;
        $slug = (string) Tools::getValue('slug');
        $id = $slug !== '' ? $this->repo->findCategoryBySlug($slug) : 0;
        if (!$id && $slug !== '') {
            // Slug of another language (language switcher): send to this language's address.
            $other = $this->repo->findCategoryBySlug($slug, 0);
            if ($other) {
                $slugs = $this->repo->categorySlugs($other);
                $this->redirectPermanent(isset($slugs[$idLang]) ? BlogmegUrl::category($link, $slugs[$idLang]) : BlogmegUrl::home($link));
            }
        }
        if (!$id) {
            $this->notFound();

            return;
        }
        $this->category = new BlogmegCategory($id, $idLang);
        $categorySlug = (string) $this->category->slug;
        $this->data = $this->loadListing(array('category' => $id), function ($page) use ($link, $categorySlug) {
            return BlogmegUrl::category($link, $categorySlug, null, null, $page);
        });
        if ($this->data === false) {
            $this->notFound();

            return;
        }
        $page = $this->data['page'];
        $name = (string) $this->category->name;
        $metaTitle = trim((string) $this->category->meta_title);
        $metaDesc = trim((string) $this->category->meta_description);
        if ($metaDesc === '') {
            $metaDesc = BlogmegTools::excerpt($this->category->description, 160);
        }
        $this->blogmegMeta = array(
            'title' => ($metaTitle !== '' ? $metaTitle : $name . ' - ' . $this->module->blogTitle($idLang)) . $this->pageSuffix($page),
            'description' => $metaDesc,
            'robots' => 'index',
        );
        $this->blogmegCanonical = BlogmegUrl::category($link, $categorySlug, null, null, $page);
        $slugs = $this->repo->categorySlugs($id);
        $this->setAlternates(function ($l) use ($link, $slugs, $page) {
            return BlogmegUrl::category($link, $slugs[$l], $l, null, $page);
        }, array_keys($slugs));
        $this->blogmegCrumbs = array($this->blogCrumb());
        foreach ($this->parents($this->category) as $parent) {
            $this->blogmegCrumbs[] = $parent;
        }
        $this->blogmegCrumbs[] = array('title' => $name, 'url' => BlogmegUrl::category($link, $categorySlug));
        $this->addBreadcrumbJsonLd();
        $this->addListingJsonLd($this->blogmegCanonical, $name, $metaDesc, $this->data['posts']);
    }

    /**
     * Visible parent categories, top first.
     *
     * @param BlogmegCategory $category
     *
     * @return array
     */
    protected function parents(BlogmegCategory $category)
    {
        $out = array();
        $idLang = (int) $this->context->language->id;
        $parentId = (int) $category->id_parent;
        $guard = 0;
        while ($parentId && $guard++ < 10) {
            $parent = new BlogmegCategory($parentId, $idLang);
            if (!Validate::isLoadedObject($parent) || !$this->repo->isCategoryVisible($parentId) || (string) $parent->slug === '') {
                break;
            }
            array_unshift($out, array('title' => (string) $parent->name, 'url' => BlogmegUrl::category($this->context->link, $parent->slug)));
            $parentId = (int) $parent->id_parent;
        }

        return $out;
    }

    protected function renderPage()
    {
        $this->renderListing(array(
            'type' => 'category',
            'title' => (string) $this->category->name,
            'description' => $this->data['page'] === 1 ? (string) $this->category->description : '',
            'posts' => $this->data['posts'],
            'pagination' => $this->data['pagination'],
            'total' => $this->data['total'],
            'subcategories' => $this->repo->subcategories((int) $this->category->id),
            'empty_text' => $this->module->l('There are no posts in this category yet.', 'category'),
        ));
    }
}
