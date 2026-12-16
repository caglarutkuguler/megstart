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

class AdminBlogmegCategoriesController extends ModuleAdminController
{
    use BlogmegCsrfGuard;

    /** @var Blogmeg */
    public $module;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'blogmeg_category';
        $this->className = 'BlogmegCategory';
        $this->identifier = 'id_blogmeg_category';
        $this->lang = true;
        $this->_defaultOrderBy = 'position';
        $this->_defaultOrderWay = 'ASC';
        Shop::addTableAssociation('blogmeg_category', array('type' => 'shop'));

        parent::__construct();

        $idLang = (int) $this->context->language->id;
        $this->_select = 'pcl.`name` AS `parent_name`, (SELECT COUNT(DISTINCT x.`id_blogmeg_post`) FROM `' . _DB_PREFIX_ . 'blogmeg_post_category` x WHERE x.`id_blogmeg_category` = a.`id_blogmeg_category`)'
            . ' + (SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_post` y WHERE y.`id_category_default` = a.`id_blogmeg_category` AND NOT EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'blogmeg_post_category` z'
            . ' WHERE z.`id_blogmeg_post` = y.`id_blogmeg_post` AND z.`id_blogmeg_category` = a.`id_blogmeg_category`)) AS `posts`';
        $this->_join = ' LEFT JOIN `' . _DB_PREFIX_ . 'blogmeg_category_lang` pcl ON (pcl.`id_blogmeg_category` = a.`id_parent` AND pcl.`id_lang` = ' . $idLang . ')';
        $m = $this->module;
        $this->fields_list = array(
            'id_blogmeg_category' => array('title' => $m->l('ID', 'adminblogmegcategories'), 'align' => 'center', 'class' => 'fixed-width-xs'),
            'name' => array('title' => $m->l('Name', 'adminblogmegcategories'), 'filter_key' => 'b!name'),
            'slug' => array('title' => $m->l('Address (slug)', 'adminblogmegcategories'), 'filter_key' => 'b!slug'),
            'parent_name' => array('title' => $m->l('Parent', 'adminblogmegcategories'), 'filter_key' => 'pcl!name'),
            'posts' => array('title' => $m->l('Posts', 'adminblogmegcategories'), 'align' => 'center', 'search' => false, 'havingFilter' => true),
            'position' => array('title' => $m->l('Position', 'adminblogmegcategories'), 'align' => 'center', 'class' => 'fixed-width-sm', 'filter_key' => 'a!position'),
            'active' => array('title' => $m->l('Enabled', 'adminblogmegcategories'), 'active' => 'status', 'type' => 'bool', 'align' => 'center', 'class' => 'fixed-width-sm', 'filter_key' => 'a!active'),
        );
        $this->bulk_actions = array(
            'delete' => array('text' => $m->l('Delete selected', 'adminblogmegcategories'), 'icon' => 'icon-trash', 'confirm' => $m->l('Delete the selected categories? Their posts are kept.', 'adminblogmegcategories')),
        );
    }

    public function renderList()
    {
        $this->addRowAction('edit');
        $this->addRowAction('delete');

        return parent::renderList();
    }

    public function initPageHeaderToolbar()
    {
        if (empty($this->display)) {
            $this->page_header_toolbar_btn['new_category'] = array(
                'href' => self::$currentIndex . '&add' . $this->table . '&token=' . $this->token,
                'desc' => $this->module->l('Add a new category', 'adminblogmegcategories'),
                'icon' => 'process-icon-new',
            );
        }
        parent::initPageHeaderToolbar();
    }

    public function renderForm()
    {
        $category = $this->loadObject(true);
        if (!$category) {
            return '';
        }
        $m = $this->module;
        $options = array(array('id' => 0, 'name' => $m->l('-- Top level --', 'adminblogmegcategories')));
        foreach (BlogmegCategory::getOptions((int) $this->context->language->id, (int) $category->id) as $c) {
            $options[] = array('id' => $c['id'], 'name' => str_repeat('— ', $c['depth']) . $c['name']);
        }
        $inputs = array(
            array('type' => 'text', 'label' => $m->l('Name', 'adminblogmegcategories'), 'name' => 'name', 'lang' => true, 'required' => true),
            array('type' => 'text', 'label' => $m->l('Address (slug)', 'adminblogmegcategories'), 'name' => 'slug', 'lang' => true, 'desc' => $m->l('Leave empty to build it from the name.', 'adminblogmegcategories')),
            array('type' => 'select', 'label' => $m->l('Parent category', 'adminblogmegcategories'), 'name' => 'id_parent', 'options' => array('query' => $options, 'id' => 'id', 'name' => 'name')),
            array('type' => 'textarea', 'label' => $m->l('Description', 'adminblogmegcategories'), 'name' => 'description', 'lang' => true, 'autoload_rte' => true),
            array('type' => 'text', 'label' => $m->l('Meta title', 'adminblogmegcategories'), 'name' => 'meta_title', 'lang' => true),
            array('type' => 'textarea', 'label' => $m->l('Meta description', 'adminblogmegcategories'), 'name' => 'meta_description', 'lang' => true),
            array('type' => 'text', 'label' => $m->l('Position', 'adminblogmegcategories'), 'name' => 'position', 'class' => 'fixed-width-sm'),
            array('type' => 'switch', 'label' => $m->l('Enabled', 'adminblogmegcategories'), 'name' => 'active', 'is_bool' => true, 'values' => array(
                array('id' => 'active_on', 'value' => 1, 'label' => $m->l('Yes', 'adminblogmegcategories')),
                array('id' => 'active_off', 'value' => 0, 'label' => $m->l('No', 'adminblogmegcategories')),
            )),
        );
        if (Shop::isFeatureActive()) {
            $inputs[] = array('type' => 'shop', 'label' => $m->l('Shop association', 'adminblogmegcategories'), 'name' => 'checkBoxShopAsso');
        }
        $this->fields_form = array(
            'legend' => array('title' => $m->l('Blog category', 'adminblogmegcategories'), 'icon' => 'icon-folder'),
            'input' => $inputs,
            'submit' => array('title' => $m->l('Save', 'adminblogmegcategories')),
        );
        $this->fields_value = array('active' => $category->id ? (int) $category->active : 1);

        return parent::renderForm();
    }
}
