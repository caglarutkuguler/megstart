<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/../../blogmeg.php';
require_once dirname(__FILE__) . '/../../classes/BlogmegCsrfGuard.php';

class AdminBlogmegPostsController extends ModuleAdminController
{
    use BlogmegCsrfGuard;

    /** @var Blogmeg */
    public $module;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'blogmeg_post';
        $this->className = 'BlogmegPost';
        $this->identifier = 'id_blogmeg_post';
        $this->lang = true;
        $this->_defaultOrderBy = 'date_publish';
        $this->_defaultOrderWay = 'DESC';
        $this->list_no_link = false;
        Shop::addTableAssociation('blogmeg_post', array('type' => 'shop'));

        parent::__construct();

        $idLang = (int) $this->context->language->id;
        $this->_select = 'cl.`name` AS `category_name`, au.`name` AS `author_name`, a.`cover` AS `cover_thumb`, a.`active` AS `post_status`';
        $this->_join = ' LEFT JOIN `' . _DB_PREFIX_ . 'blogmeg_category_lang` cl ON (cl.`id_blogmeg_category` = a.`id_category_default` AND cl.`id_lang` = ' . $idLang . ')'
            . ' LEFT JOIN `' . _DB_PREFIX_ . 'blogmeg_author` au ON (au.`id_blogmeg_author` = a.`id_author`)';

        $m = $this->module;
        $this->fields_list = array(
            'id_blogmeg_post' => array('title' => $m->l('ID', 'adminblogmegposts'), 'align' => 'center', 'class' => 'fixed-width-xs'),
            'cover_thumb' => array('title' => $m->l('Cover', 'adminblogmegposts'), 'align' => 'center', 'callback' => 'renderThumb', 'orderby' => false, 'search' => false),
            'title' => array('title' => $m->l('Title', 'adminblogmegposts'), 'filter_key' => 'b!title'),
            'category_name' => array('title' => $m->l('Category', 'adminblogmegposts'), 'filter_key' => 'cl!name'),
            'author_name' => array('title' => $m->l('Author', 'adminblogmegposts'), 'filter_key' => 'au!name'),
            'date_publish' => array('title' => $m->l('Publication', 'adminblogmegposts'), 'type' => 'datetime', 'filter_key' => 'a!date_publish'),
            'post_status' => array('title' => $m->l('Status', 'adminblogmegposts'), 'callback' => 'renderStatus', 'orderby' => false, 'search' => false, 'align' => 'center'),
            'featured' => array('title' => $m->l('Featured', 'adminblogmegposts'), 'type' => 'bool', 'align' => 'center', 'callback' => 'renderFeatured', 'filter_key' => 'a!featured'),
            'active' => array('title' => $m->l('Enabled', 'adminblogmegposts'), 'active' => 'status', 'type' => 'bool', 'align' => 'center', 'class' => 'fixed-width-sm', 'filter_key' => 'a!active'),
        );
        $this->bulk_actions = array(
            'enableSelection' => array('text' => $m->l('Enable selection', 'adminblogmegposts'), 'icon' => 'icon-power-off text-success'),
            'disableSelection' => array('text' => $m->l('Disable selection', 'adminblogmegposts'), 'icon' => 'icon-power-off text-danger'),
            'delete' => array('text' => $m->l('Delete selected', 'adminblogmegposts'), 'icon' => 'icon-trash', 'confirm' => $m->l('Delete the selected posts?', 'adminblogmegposts')),
        );
    }

    public function initPageHeaderToolbar()
    {
        if (empty($this->display)) {
            $this->page_header_toolbar_btn['new_post'] = array(
                'href' => self::$currentIndex . '&add' . $this->table . '&token=' . $this->token,
                'desc' => $this->module->l('Add a new post', 'adminblogmegposts'),
                'icon' => 'process-icon-new',
            );
            $this->page_header_toolbar_btn['blog_settings'] = array(
                'href' => $this->context->link->getAdminLink('AdminModules', true) . '&configure=blogmeg',
                'desc' => $this->module->l('Settings', 'adminblogmegposts'),
                'icon' => 'process-icon-cogs',
            );
        }
        parent::initPageHeaderToolbar();
    }

    public function renderList()
    {
        $this->addRowAction('edit');
        $this->addRowAction('preview');
        $this->addRowAction('delete');

        return parent::renderList();
    }

    /**
     * "View" row action: opens the post on the shop (a preview link for drafts and scheduled posts).
     */
    public function displayPreviewLink($token, $id, $name = null)
    {
        $url = $this->module->previewUrl((int) $id, (int) $this->context->language->id, (int) $this->context->shop->id);

        return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener" title="' . htmlspecialchars($this->module->l('Preview', 'adminblogmegposts'), ENT_QUOTES, 'UTF-8') . '">'
            . '<i class="icon-eye"></i> ' . htmlspecialchars($this->module->l('Preview', 'adminblogmegposts'), ENT_QUOTES, 'UTF-8') . '</a>';
    }

    public function renderThumb($value, $row)
    {
        $info = $value ? BlogmegImage::describe($value, $this->context->link) : null;
        if (!$info) {
            return '--';
        }

        return '<img src="' . htmlspecialchars($info['src'], ENT_QUOTES, 'UTF-8') . '" alt="" style="width:64px;height:40px;object-fit:cover;border-radius:3px">';
    }

    public function renderStatus($value, $row)
    {
        $status = BlogmegPost::statusOf($row['active'], $row['date_publish']);
        $labels = array(
            'draft' => array($this->module->l('Draft', 'adminblogmegposts'), 'label-default'),
            'scheduled' => array($this->module->l('Scheduled', 'adminblogmegposts'), 'label-info'),
            'published' => array($this->module->l('Published', 'adminblogmegposts'), 'label-success'),
        );

        return '<span class="label ' . $labels[$status][1] . ' blogmeg-status blogmeg-status--' . $status . '">' . htmlspecialchars($labels[$status][0], ENT_QUOTES, 'UTF-8') . '</span>';
    }

    public function renderFeatured($value, $row)
    {
        return (int) $value ? '<i class="icon-star" style="color:#f5a623"></i>' : '';
    }

    public function renderForm()
    {
        /** @var BlogmegPost $post */
        $post = $this->loadObject(true);
        if (!$post) {
            return '';
        }
        $m = $this->module;
        $idLang = (int) $this->context->language->id;
        $categoryOptions = array(array('id' => 0, 'name' => $m->l('-- None --', 'adminblogmegposts')));
        $multiOptions = array();
        foreach (BlogmegCategory::getOptions($idLang) as $c) {
            $label = str_repeat('— ', $c['depth']) . $c['name'];
            $categoryOptions[] = array('id' => $c['id'], 'name' => $label);
            $multiOptions[] = array('id' => $c['id'], 'name' => $label);
        }
        $authorOptions = array(array('id' => 0, 'name' => $m->l('-- None --', 'adminblogmegposts')));
        foreach (BlogmegAuthor::getOptions() as $id => $name) {
            $authorOptions[] = array('id' => $id, 'name' => $name);
        }
        $coverHtml = '';
        if ((int) $post->id && $post->cover) {
            $info = BlogmegImage::describe($post->cover, $this->context->link);
            if ($info) {
                $coverHtml = '<img src="' . htmlspecialchars($info['src'], ENT_QUOTES, 'UTF-8') . '" alt="" class="img-thumbnail" style="max-width:320px">';
            }
        }
        $yesNo = function ($name) use ($m) {
            return array(
                array('id' => $name . '_on', 'value' => 1, 'label' => $m->l('Yes', 'adminblogmegposts')),
                array('id' => $name . '_off', 'value' => 0, 'label' => $m->l('No', 'adminblogmegposts')),
            );
        };
        $inputs = array(
            array('type' => 'text', 'label' => $m->l('Title', 'adminblogmegposts'), 'name' => 'title', 'lang' => true, 'required' => true, 'class' => 'blogmeg-title'),
            array('type' => 'text', 'label' => $m->l('Address (slug)', 'adminblogmegposts'), 'name' => 'slug', 'lang' => true, 'desc' => $m->l('Leave empty to build it from the title. A post is published in a language when it has an address there: the default language always, other languages once a summary or content is written in them.', 'adminblogmegposts')),
            array('type' => 'textarea', 'label' => $m->l('Summary', 'adminblogmegposts'), 'name' => 'summary', 'lang' => true, 'autoload_rte' => true, 'desc' => $m->l('Shown in post lists. Empty: the beginning of the content.', 'adminblogmegposts')),
            array('type' => 'textarea', 'label' => $m->l('Content', 'adminblogmegposts'), 'name' => 'content', 'lang' => true, 'autoload_rte' => true),
            array('type' => 'file', 'label' => $m->l('Cover image', 'adminblogmegposts'), 'name' => 'cover_file', 'desc' => $m->l('JPEG, PNG, GIF or WebP, up to 12 MB. Resized copies for phones and large screens are made automatically.', 'adminblogmegposts')),
            array('type' => 'html', 'name' => 'cover_preview', 'html_content' => $coverHtml),
            array('type' => 'switch', 'label' => $m->l('Remove the cover image', 'adminblogmegposts'), 'name' => 'delete_cover', 'is_bool' => true, 'values' => $yesNo('delete_cover')),
            array('type' => 'text', 'label' => $m->l('Cover image description (alt)', 'adminblogmegposts'), 'name' => 'cover_alt', 'lang' => true),
            array('type' => 'select', 'label' => $m->l('Main category', 'adminblogmegposts'), 'name' => 'id_category_default', 'options' => array('query' => $categoryOptions, 'id' => 'id', 'name' => 'name'), 'desc' => $m->l('Used in the breadcrumb and the structured data.', 'adminblogmegposts')),
            array('type' => 'select', 'label' => $m->l('Other categories', 'adminblogmegposts'), 'name' => 'categories[]', 'multiple' => true, 'class' => 'blogmeg-multi', 'options' => array('query' => $multiOptions, 'id' => 'id', 'name' => 'name'), 'desc' => $m->l('Hold Ctrl (Cmd on a Mac) to choose several.', 'adminblogmegposts')),
            array('type' => 'text', 'label' => $m->l('Tags', 'adminblogmegposts'), 'name' => 'tags', 'lang' => true, 'desc' => $m->l('Separated by commas.', 'adminblogmegposts')),
            array('type' => 'select', 'label' => $m->l('Author', 'adminblogmegposts'), 'name' => 'id_author', 'options' => array('query' => $authorOptions, 'id' => 'id', 'name' => 'name')),
            array('type' => 'datetime', 'label' => $m->l('Publication date', 'adminblogmegposts'), 'name' => 'date_publish', 'desc' => $m->l('A date in the future schedules the post: it appears on the shop at that time by itself. Empty: now.', 'adminblogmegposts')),
            array('type' => 'switch', 'label' => $m->l('Enabled', 'adminblogmegposts'), 'name' => 'active', 'is_bool' => true, 'values' => $yesNo('active'), 'desc' => $m->l('Off: draft, never shown on the shop.', 'adminblogmegposts')),
            array('type' => 'switch', 'label' => $m->l('Featured', 'adminblogmegposts'), 'name' => 'featured', 'is_bool' => true, 'values' => $yesNo('featured')),
            array('type' => 'switch', 'label' => $m->l('Allow comments', 'adminblogmegposts'), 'name' => 'allow_comments', 'is_bool' => true, 'values' => $yesNo('allow_comments')),
            array('type' => 'text', 'label' => $m->l('Related products', 'adminblogmegposts'), 'name' => 'product_ids', 'class' => 'blogmeg-picker', 'desc' => $m->l('Product IDs separated by commas, or search by name or reference below. They are shown under the post, and the post is shown on their product pages.', 'adminblogmegposts')),
            array('type' => 'html', 'name' => 'product_picker', 'html_content' => $this->pickerHtml('products', $post->id ? $post->getProductIds() : array())),
            array('type' => 'text', 'label' => $m->l('Related posts', 'adminblogmegposts'), 'name' => 'related_ids', 'class' => 'blogmeg-picker', 'desc' => $m->l('Post IDs separated by commas, or search below. Empty: chosen automatically from tags and category.', 'adminblogmegposts')),
            array('type' => 'html', 'name' => 'post_picker', 'html_content' => $this->pickerHtml('posts', $post->id ? $post->getRelatedIds() : array())),
            array('type' => 'text', 'label' => $m->l('Meta title', 'adminblogmegposts'), 'name' => 'meta_title', 'lang' => true, 'desc' => $m->l('Empty: the title.', 'adminblogmegposts')),
            array('type' => 'textarea', 'label' => $m->l('Meta description', 'adminblogmegposts'), 'name' => 'meta_description', 'lang' => true, 'desc' => $m->l('Empty: the beginning of the summary or content.', 'adminblogmegposts')),
        );
        if (Shop::isFeatureActive()) {
            $inputs[] = array('type' => 'shop', 'label' => $m->l('Shop association', 'adminblogmegposts'), 'name' => 'checkBoxShopAsso');
        }
        $this->fields_form = array(
            'legend' => array('title' => $post->id ? $m->l('Edit post', 'adminblogmegposts') : $m->l('New post', 'adminblogmegposts'), 'icon' => 'icon-pencil'),
            'input' => $inputs,
            'submit' => array('title' => $m->l('Save', 'adminblogmegposts')),
            'buttons' => array(
                'save-and-stay' => array('title' => $m->l('Save and stay', 'adminblogmegposts'), 'name' => 'submitAdd' . $this->table . 'AndStay', 'type' => 'submit', 'class' => 'btn btn-default pull-right', 'icon' => 'process-icon-save'),
            ),
        );
        // After a refused save the form shows what was posted, not the stored values.
        $posted = Tools::isSubmit('submitAdd' . $this->table) || Tools::isSubmit('submitAdd' . $this->table . 'AndStay');
        $tags = array();
        foreach (Language::getLanguages(false) as $lang) {
            $idL = (int) $lang['id_lang'];
            $tags[$idL] = $posted ? (string) Tools::getValue('tags_' . $idL) : ($post->id ? $post->getTagString($idL) : '');
        }
        $postedCategories = Tools::getValue('categories');
        $this->fields_value = array(
            'categories[]' => $posted ? BlogmegTools::parseIds(is_array($postedCategories) ? $postedCategories : array()) : ($post->id ? $post->getCategoryIds() : array()),
            'tags' => $tags,
            'product_ids' => $posted ? implode(', ', BlogmegTools::parseIds(Tools::getValue('product_ids'))) : ($post->id ? implode(', ', $post->getProductIds()) : ''),
            'related_ids' => $posted ? implode(', ', BlogmegTools::parseIds(Tools::getValue('related_ids'))) : ($post->id ? implode(', ', $post->getRelatedIds()) : ''),
            'delete_cover' => 0,
            'date_publish' => $posted && Tools::getValue('date_publish') ? (string) Tools::getValue('date_publish') : ($post->id ? $post->date_publish : date('Y-m-d H:i:s')),
            'active' => $post->id ? (int) $post->active : 1,
            'allow_comments' => $post->id ? (int) $post->allow_comments : 1,
        );
        $this->multiple_fieldsets = false;
        $this->tpl_form_vars['blogmeg_picker'] = 1;
        Media::addJsDef(array('blogmegAdmin' => array(
            'searchUrl' => self::$currentIndex . '&token=' . $this->token . '&ajax=1',
            'noResult' => $m->l('Nothing found', 'adminblogmegposts'),
            'remove' => $m->l('Remove', 'adminblogmegposts'),
        )));
        if ((int) $post->id) {
            $this->displayInformation($this->linkToPost($post));
        }

        return parent::renderForm();
    }

    /**
     * @param BlogmegPost $post
     *
     * @return string
     */
    protected function linkToPost(BlogmegPost $post)
    {
        $status = BlogmegPost::statusOf($post->active, $post->date_publish);
        if ($status === 'published') {
            $slug = isset($post->slug[(int) $this->context->language->id]) ? $post->slug[(int) $this->context->language->id] : '';
            if ($slug !== '') {
                $shops = $post->getShopIds();
                $idShop = in_array((int) $this->context->shop->id, $shops, true) || !count($shops) ? (int) $this->context->shop->id : (int) $shops[0];

                return $this->module->l('Published at:', 'adminblogmegposts') . ' ' . BlogmegUrl::post($this->context->link, $slug, (int) $this->context->language->id, $idShop);
            }
        }
        if ($status === 'scheduled') {
            return sprintf($this->module->l('Scheduled: appears on the shop on %s.', 'adminblogmegposts'), $post->date_publish);
        }

        return $this->module->l('Draft: not visible on the shop. Use Preview in the list to see it.', 'adminblogmegposts');
    }

    /**
     * Search box and chips for the related products / posts fields.
     *
     * @param string $type products|posts
     * @param int[] $ids
     *
     * @return string
     */
    protected function pickerHtml($type, array $ids)
    {
        $items = array();
        $idLang = (int) $this->context->language->id;
        foreach ($ids as $id) {
            if ($type === 'products') {
                $name = Product::getProductName((int) $id, null, $idLang);
            } else {
                $name = Db::getInstance()->getValue('SELECT `title` FROM `' . _DB_PREFIX_ . 'blogmeg_post_lang` WHERE `id_blogmeg_post` = ' . (int) $id . ' AND `id_lang` = ' . $idLang);
            }
            $items[] = array('id' => (int) $id, 'name' => $name ? (string) $name : '#' . (int) $id);
        }

        return '<div class="blogmeg-picker-box" data-type="' . $type . '" data-target="' . ($type === 'products' ? 'product_ids' : 'related_ids') . '"'
            . ' data-items="' . htmlspecialchars(json_encode($items), ENT_QUOTES, 'UTF-8') . '">'
            . '<input type="text" class="form-control blogmeg-picker-search" autocomplete="off" placeholder="' . htmlspecialchars($type === 'products' ? $this->module->l('Search a product', 'adminblogmegposts') : $this->module->l('Search a post', 'adminblogmegposts'), ENT_QUOTES, 'UTF-8') . '">'
            . '<ul class="blogmeg-picker-results list-unstyled"></ul><div class="blogmeg-picker-chips"></div></div>';
    }

    public function ajaxProcessSearch()
    {
        $q = trim((string) Tools::getValue('q'));
        $type = (string) Tools::getValue('type');
        $idLang = (int) $this->context->language->id;
        $out = array();
        if (BlogmegTools::length($q) >= 2) {
            $like = '\'%' . pSQL(BlogmegTools::likeEscape($q)) . '%\'';
            if ($type === 'products') {
                $rows = Db::getInstance()->executeS(
                    'SELECT p.`id_product` AS id, pl.`name`, p.`reference` FROM `' . _DB_PREFIX_ . 'product` p'
                    . ' INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . $idLang . ' AND pl.`id_shop` = ' . (int) $this->context->shop->id
                    . ' WHERE pl.`name` LIKE ' . $like . ' OR p.`reference` LIKE ' . $like . ' OR p.`id_product` = ' . (int) $q
                    . ' ORDER BY pl.`name` ASC LIMIT 15'
                );
            } else {
                $rows = Db::getInstance()->executeS(
                    'SELECT `id_blogmeg_post` AS id, `title` AS name, \'\' AS reference FROM `' . _DB_PREFIX_ . 'blogmeg_post_lang`'
                    . ' WHERE `id_lang` = ' . $idLang . ' AND (`title` LIKE ' . $like . ' OR `id_blogmeg_post` = ' . (int) $q . ') ORDER BY `title` ASC LIMIT 15'
                );
            }
            foreach ((array) $rows as $row) {
                $out[] = array('id' => (int) $row['id'], 'name' => (string) $row['name'] . ($row['reference'] !== '' && $row['reference'] !== null ? ' (' . $row['reference'] . ')' : ''));
            }
        }
        header('Content-Type: application/json');
        echo json_encode($out);
        exit;
    }

    public function processSave()
    {
        $_POST['date_publish'] = BlogmegTools::normalizeDateTime(Tools::getValue('date_publish'));
        if ($_POST['date_publish'] === '') {
            $_POST['date_publish'] = date('Y-m-d H:i:s');
        }

        return parent::processSave();
    }

    protected function afterAdd($object)
    {
        $this->saveRelations($object);

        return true;
    }

    protected function afterUpdate($object)
    {
        $this->saveRelations($object);

        return true;
    }

    /**
     * Categories, tags, linked products and posts, and the cover image.
     *
     * @param BlogmegPost $post
     */
    protected function saveRelations($post)
    {
        $categories = Tools::getValue('categories');
        $post->setCategoryIds(is_array($categories) ? $categories : array());
        foreach (Language::getLanguages(false) as $lang) {
            $value = Tools::getValue('tags_' . (int) $lang['id_lang']);
            if ($value !== false) {
                $post->setTags((int) $lang['id_lang'], (string) $value);
            }
        }
        $post->setProductIds(BlogmegTools::parseIds(Tools::getValue('product_ids')));
        $post->setRelatedIds(BlogmegTools::parseIds(Tools::getValue('related_ids')));

        $current = (string) Db::getInstance()->getValue('SELECT `cover` FROM `' . _DB_PREFIX_ . 'blogmeg_post` WHERE `id_blogmeg_post` = ' . (int) $post->id);
        if ((int) Tools::getValue('delete_cover') && $current !== '') {
            BlogmegImage::deleteFiles($current);
            Db::getInstance()->update('blogmeg_post', array('cover' => ''), 'id_blogmeg_post = ' . (int) $post->id);
            $current = '';
        }
        if (!empty($_FILES['cover_file']['tmp_name']) && (int) $_FILES['cover_file']['error'] === UPLOAD_ERR_OK) {
            $error = '';
            $stored = BlogmegImage::storeUpload($_FILES['cover_file'], (int) $post->id, (bool) (int) $this->module->getSetting('IMAGE_WEBP'), $error);
            if ($stored) {
                if ($current !== '') {
                    BlogmegImage::deleteFiles($current);
                }
                Db::getInstance()->update('blogmeg_post', array('cover' => pSQL($stored)), 'id_blogmeg_post = ' . (int) $post->id);
                if ($error === 'gd') {
                    $this->warnings[] = $this->module->l('The image was saved but could not be resized; it is shown at its original size.', 'adminblogmegposts');
                }
            } else {
                $this->errors[] = $error === 'type'
                    ? $this->module->l('The cover must be a JPEG, PNG, GIF or WebP image.', 'adminblogmegposts')
                    : ($error === 'size' ? $this->module->l('The cover image is empty or larger than 12 MB.', 'adminblogmegposts') : $this->module->l('The cover image could not be saved. Check that the folder img/blogmeg is writable.', 'adminblogmegposts'));
            }
        } elseif (!empty($_FILES['cover_file']['name']) && (int) $_FILES['cover_file']['error'] !== UPLOAD_ERR_OK && (int) $_FILES['cover_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $this->errors[] = $this->module->l('The cover image could not be uploaded (too large for the server settings?).', 'adminblogmegposts');
        }
    }
}
