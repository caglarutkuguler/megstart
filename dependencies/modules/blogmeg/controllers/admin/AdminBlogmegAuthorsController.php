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

class AdminBlogmegAuthorsController extends ModuleAdminController
{
    use BlogmegCsrfGuard;

    /** @var Blogmeg */
    public $module;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'blogmeg_author';
        $this->className = 'BlogmegAuthor';
        $this->identifier = 'id_blogmeg_author';
        $this->lang = true;
        $this->_defaultOrderBy = 'name';
        $this->_defaultOrderWay = 'ASC';

        parent::__construct();

        $this->_select = 'CONCAT(e.`firstname`, \' \', e.`lastname`) AS `employee`, (SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'blogmeg_post` x WHERE x.`id_author` = a.`id_blogmeg_author`) AS `posts`';
        $this->_join = ' LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON (e.`id_employee` = a.`id_employee`)';
        $m = $this->module;
        $this->fields_list = array(
            'id_blogmeg_author' => array('title' => $m->l('ID', 'adminblogmegauthors'), 'align' => 'center', 'class' => 'fixed-width-xs'),
            'name' => array('title' => $m->l('Name', 'adminblogmegauthors'), 'filter_key' => 'a!name'),
            'slug' => array('title' => $m->l('Address (slug)', 'adminblogmegauthors'), 'filter_key' => 'a!slug'),
            'employee' => array('title' => $m->l('Employee', 'adminblogmegauthors'), 'search' => false),
            'posts' => array('title' => $m->l('Posts', 'adminblogmegauthors'), 'align' => 'center', 'search' => false),
            'active' => array('title' => $m->l('Enabled', 'adminblogmegauthors'), 'active' => 'status', 'type' => 'bool', 'align' => 'center', 'class' => 'fixed-width-sm', 'filter_key' => 'a!active'),
        );
        $this->bulk_actions = array(
            'delete' => array('text' => $m->l('Delete selected', 'adminblogmegauthors'), 'icon' => 'icon-trash', 'confirm' => $m->l('Delete the selected authors? Their posts are kept without an author.', 'adminblogmegauthors')),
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
            $this->page_header_toolbar_btn['new_author'] = array(
                'href' => self::$currentIndex . '&add' . $this->table . '&token=' . $this->token,
                'desc' => $this->module->l('Add a new author', 'adminblogmegauthors'),
                'icon' => 'process-icon-new',
            );
        }
        parent::initPageHeaderToolbar();
    }

    public function renderForm()
    {
        $author = $this->loadObject(true);
        if (!$author) {
            return '';
        }
        $m = $this->module;
        $employees = array(array('id' => 0, 'name' => $m->l('-- None --', 'adminblogmegauthors')));
        foreach ((array) Employee::getEmployees() as $e) {
            $employees[] = array('id' => (int) $e['id_employee'], 'name' => trim($e['firstname'] . ' ' . $e['lastname']));
        }
        $this->fields_form = array(
            'legend' => array('title' => $m->l('Author', 'adminblogmegauthors'), 'icon' => 'icon-user'),
            'input' => array(
                array('type' => 'text', 'label' => $m->l('Name', 'adminblogmegauthors'), 'name' => 'name', 'required' => true),
                array('type' => 'text', 'label' => $m->l('Address (slug)', 'adminblogmegauthors'), 'name' => 'slug', 'desc' => $m->l('Leave empty to build it from the name.', 'adminblogmegauthors')),
                array('type' => 'text', 'label' => $m->l('Job title', 'adminblogmegauthors'), 'name' => 'job_title', 'lang' => true),
                array('type' => 'textarea', 'label' => $m->l('Biography', 'adminblogmegauthors'), 'name' => 'bio', 'lang' => true, 'autoload_rte' => true),
                array('type' => 'text', 'label' => $m->l('Website or profile', 'adminblogmegauthors'), 'name' => 'website', 'desc' => $m->l('Full address starting with https://. Used in the structured data of the author.', 'adminblogmegauthors')),
                array('type' => 'select', 'label' => $m->l('Employee', 'adminblogmegauthors'), 'name' => 'id_employee', 'options' => array('query' => $employees, 'id' => 'id', 'name' => 'name'), 'desc' => $m->l('Optional link to a back-office account.', 'adminblogmegauthors')),
                array('type' => 'switch', 'label' => $m->l('Enabled', 'adminblogmegauthors'), 'name' => 'active', 'is_bool' => true, 'desc' => $m->l('Off: the author page is not shown; posts keep the name.', 'adminblogmegauthors'), 'values' => array(
                    array('id' => 'active_on', 'value' => 1, 'label' => $m->l('Yes', 'adminblogmegauthors')),
                    array('id' => 'active_off', 'value' => 0, 'label' => $m->l('No', 'adminblogmegauthors')),
                )),
            ),
            'submit' => array('title' => $m->l('Save', 'adminblogmegauthors')),
        );
        $this->fields_value = array('active' => $author->id ? (int) $author->active : 1);

        return parent::renderForm();
    }
}
