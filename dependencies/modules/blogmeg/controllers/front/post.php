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

class BlogmegPostModuleFrontController extends BlogmegFrontController
{
    /** @var BlogmegPost */
    protected $post;
    /** @var bool an employee previews a draft or a scheduled post */
    protected $preview = false;
    /** @var array|null */
    protected $cover;

    protected function preparePage()
    {
        $link = $this->context->link;
        $idLang = (int) $this->context->language->id;
        $idShop = (int) $this->context->shop->id;
        $slug = (string) Tools::getValue('slug');
        $id = $slug !== '' ? $this->repo->findPostBySlug($slug) : false;

        $previewId = (int) Tools::getValue('preview_id');
        if (!$id && $previewId && $this->module->checkPreviewToken($previewId, (string) Tools::getValue('preview'))) {
            $id = $previewId;
            $this->preview = true;
        }
        if (!$id && $slug !== '') {
            // The language switcher keeps the slug of the language left behind.
            $other = $this->repo->findPostIdBySlugAnyLanguage($slug);
            if ($other) {
                $slugs = $this->repo->postSlugs($other);
                $this->redirectPermanent(isset($slugs[$idLang]) ? BlogmegUrl::post($link, $slugs[$idLang]) : BlogmegUrl::home($link));
            }
        }
        if (!$id) {
            $this->notFound();

            return;
        }
        $this->post = new BlogmegPost((int) $id, $idLang);
        if (!Validate::isLoadedObject($this->post) || ($this->preview && !in_array($idShop, $this->post->getShopIds(), true))) {
            $this->notFound();

            return;
        }
        $post = $this->post;
        $url = BlogmegUrl::post($link, $post->slug);
        $this->cover = $post->cover ? BlogmegImage::describe($post->cover, $link) : null;

        $metaTitle = trim((string) $post->meta_title);
        $metaDesc = trim((string) $post->meta_description);
        if ($metaDesc === '') {
            $metaDesc = BlogmegTools::excerpt((string) $post->summary !== '' ? $post->summary : $post->content, 160);
        }
        $this->blogmegMeta = array(
            'title' => $metaTitle !== '' ? $metaTitle : (string) $post->title,
            'description' => $metaDesc,
            'robots' => $this->preview ? 'noindex' : 'index',
        );
        if ($this->preview) {
            return;
        }
        $this->blogmegCanonical = $url;
        $slugs = $this->repo->postSlugs((int) $post->id);
        $this->setAlternates(function ($l) use ($link, $slugs) {
            return BlogmegUrl::post($link, $slugs[$l], $l);
        }, array_keys($slugs));

        $this->blogmegCrumbs = array($this->blogCrumb());
        $category = $this->defaultCategory();
        if ($category) {
            $this->blogmegCrumbs[] = $category;
        }
        $this->blogmegCrumbs[] = array('title' => (string) $post->title, 'url' => $url);
        $this->addBreadcrumbJsonLd();

        $author = $this->authorData();
        $images = array();
        if ($this->cover) {
            $images[] = $this->cover['original'];
        }
        $this->blogmegJsonLd[] = BlogmegSeo::postingJsonLd(array(
            'type' => (string) $this->module->getSetting('SCHEMA_TYPE'),
            'url' => $url,
            'headline' => (string) $post->title,
            'description' => $metaDesc,
            'images' => $images,
            'date_published' => BlogmegTools::isoDate($post->date_publish),
            'date_modified' => BlogmegTools::isoDate(strtotime($post->date_upd) > strtotime($post->date_publish) ? $post->date_upd : $post->date_publish),
            'author_name' => $author ? $author['name'] : '',
            'author_url' => $author ? $author['url'] : '',
            'publisher_name' => (string) Configuration::get('PS_SHOP_NAME'),
            'publisher_url' => $link->getPageLink('index', true),
            'publisher_logo' => $this->module->publisherLogoUrl(),
            'language' => isset($this->context->language->language_code) ? (string) $this->context->language->language_code : (string) $this->context->language->iso_code,
            'section' => $category ? $category['title'] : '',
            'keywords' => $this->tagNames(),
            'word_count' => count(preg_split('/\s+/u', BlogmegTools::plainText($post->content), -1, PREG_SPLIT_NO_EMPTY)),
        ));
        if ($this->cover) {
            $this->blogmegOg['og:image'] = $this->cover['original'];
            if ($this->cover['width']) {
                $this->blogmegOg['og:image:width'] = (string) $this->cover['width'];
                $this->blogmegOg['og:image:height'] = (string) $this->cover['height'];
            }
        }
        $this->blogmegOg['article:published_time'] = BlogmegTools::isoDate($post->date_publish);
        $this->blogmegOg['article:modified_time'] = BlogmegTools::isoDate($post->date_upd);
    }

    /**
     * @return array|null title, url, id
     */
    protected function defaultCategory()
    {
        $idCategory = (int) $this->post->id_category_default;
        if (!$idCategory || !$this->repo->isCategoryVisible($idCategory)) {
            return null;
        }
        $category = new BlogmegCategory($idCategory, (int) $this->context->language->id);
        if (!Validate::isLoadedObject($category) || (string) $category->slug === '' || (string) $category->name === '') {
            return null;
        }

        return array('id' => $idCategory, 'title' => (string) $category->name, 'url' => BlogmegUrl::category($this->context->link, $category->slug));
    }

    /**
     * @return array|null name, url, job_title, bio, website
     */
    protected function authorData()
    {
        if (!(int) $this->post->id_author) {
            return null;
        }
        $author = new BlogmegAuthor((int) $this->post->id_author, (int) $this->context->language->id);
        if (!Validate::isLoadedObject($author)) {
            return null;
        }

        return array(
            'name' => (string) $author->name,
            'url' => $author->active ? BlogmegUrl::author($this->context->link, $author->slug) : '',
            'job_title' => (string) $author->job_title,
            'bio' => (string) $author->bio,
            'website' => (string) $author->website,
        );
    }

    /** @return string[] */
    protected function tagNames()
    {
        $out = array();
        foreach ($this->repo->postTags((int) $this->post->id) as $tag) {
            $out[] = $tag['name'];
        }

        return $out;
    }

    /**
     * Categories of the post that are visible in this shop.
     *
     * @return array name, url
     */
    protected function categories()
    {
        $out = array();
        $ids = $this->post->getCategoryIds();
        if ((int) $this->post->id_category_default && !in_array((int) $this->post->id_category_default, $ids, true)) {
            array_unshift($ids, (int) $this->post->id_category_default);
        }
        foreach ($ids as $idCategory) {
            if (!$this->repo->isCategoryVisible($idCategory)) {
                continue;
            }
            $c = new BlogmegCategory($idCategory, (int) $this->context->language->id);
            if ((string) $c->slug !== '' && (string) $c->name !== '') {
                $out[] = array('name' => (string) $c->name, 'url' => BlogmegUrl::category($this->context->link, $c->slug));
            }
        }

        return $out;
    }

    protected function renderPage()
    {
        $post = $this->post;
        $m = $this->module;
        $idShop = (int) $this->context->shop->id;
        $commentsOn = (int) $m->getSetting('COMMENTS_ENABLED') && (int) $post->allow_comments && !$this->preview;
        $comments = $commentsOn ? BlogmegComment::getApproved((int) $post->id, $idShop) : array();
        foreach ($comments as &$c) {
            $c['date'] = $this->repo->formatDate($c['date_add']);
            $c['date_iso'] = BlogmegTools::isoDate($c['date_add']);
            // Escaped here: on PrestaShop's front office |escape:'html' is a no-op next to nofilter.
            $c['content_html'] = nl2br(htmlspecialchars((string) $c['content'], ENT_QUOTES, 'UTF-8'));
        }
        unset($c);
        $products = array();
        if ((int) $m->getSetting('RELATED_PRODUCTS')) {
            $products = $m->presentProducts($post->getProductIds(), $this->context);
        }

        $this->context->smarty->assign(array(
            'blogmeg_post' => array(
                'id' => (int) $post->id,
                'title' => (string) $post->title,
                'content' => (string) $post->content,
                'summary' => (string) $post->summary,
                'url' => $this->preview ? '' : BlogmegUrl::post($this->context->link, $post->slug),
                'date' => $this->repo->formatDate($post->date_publish),
                'date_iso' => BlogmegTools::isoDate($post->date_publish),
                'updated' => strtotime($post->date_upd) > strtotime($post->date_publish) + 86400 ? $this->repo->formatDate($post->date_upd) : '',
                'reading_minutes' => (int) $m->getSetting('SHOW_READING_TIME') ? BlogmegTools::readingMinutes($post->content) : 0,
                'cover' => $this->cover,
                'cover_alt' => (string) $post->cover_alt !== '' ? (string) $post->cover_alt : (string) $post->title,
                'author' => $this->authorData(),
                'categories' => $this->categories(),
                'tags' => $this->repo->postTags((int) $post->id),
                'preview' => $this->preview,
                'status' => BlogmegPost::statusOf($post->active, $post->date_publish),
            ),
            'blogmeg_related_posts' => $this->preview ? array() : $this->repo->relatedPosts((int) $post->id, (int) $post->id_category_default, (int) $m->getSetting('RELATED_POSTS')),
            'blogmeg_products' => $products,
            'blogmeg_products_html' => $this->productListHtml($products),
            'blogmeg_comments' => array(
                'enabled' => (bool) $commentsOn,
                'list' => $comments,
                'count' => count($comments),
                'form' => $commentsOn ? $m->commentFormConfig((int) $post->id, $this->context) : null,
            ),
        ));
        $this->setTemplate('module:blogmeg/views/templates/front/post.tpl');
    }

    /**
     * The theme's own product list (1.7.7+ themes, Hummingbird), rendered
     * here: older Smarty versions (PrestaShop 1.7.0 - 1.7.4) refuse a template
     * name held in a variable inside a {block}. Empty when the theme has no
     * product list; the template then loops over the product miniature.
     *
     * @param array $products
     *
     * @return string
     */
    protected function productListHtml(array $products)
    {
        $tpl = $products ? $this->module->productListTemplate($this->context) : '';
        if ($tpl === '') {
            return '';
        }
        $smarty = $this->context->smarty;
        $template = $smarty->createTemplate($tpl, null, null, $smarty);
        $template->assign(array('products' => $products, 'cssClass' => 'row'));

        return (string) $template->fetch();
    }

    public function setMedia()
    {
        parent::setMedia();
        if ((int) $this->module->getSetting('COMMENTS_ENABLED')) {
            $this->registerJavascript('blogmeg-formcheck', 'modules/blogmeg/views/js/formcheck.js', array('position' => 'bottom', 'priority' => 199, 'version' => $this->module->version));
            $this->registerJavascript('blogmeg-comments', 'modules/blogmeg/views/js/front.js', array('position' => 'bottom', 'priority' => 200, 'version' => $this->module->version));
        }
    }
}
