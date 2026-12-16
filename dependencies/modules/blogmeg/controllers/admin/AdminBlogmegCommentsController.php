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

class AdminBlogmegCommentsController extends ModuleAdminController
{
    use BlogmegCsrfGuard;

    /** @var Blogmeg */
    public $module;

    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'blogmeg_comment';
        $this->className = 'BlogmegComment';
        $this->identifier = 'id_blogmeg_comment';
        $this->lang = false;
        $this->_defaultOrderBy = 'date_add';
        $this->_defaultOrderWay = 'DESC';
        $this->allow_export = true;

        parent::__construct();

        $idLang = (int) $this->context->language->id;
        $this->_select = 'pl.`title` AS `post_title`, a.`content` AS `excerpt`';
        $this->_join = ' LEFT JOIN `' . _DB_PREFIX_ . 'blogmeg_post_lang` pl ON (pl.`id_blogmeg_post` = a.`id_blogmeg_post` AND pl.`id_lang` = ' . $idLang . ')';
        if (Shop::isFeatureActive() && Shop::getContext() != Shop::CONTEXT_ALL) {
            $this->_where = ' AND a.`id_shop` IN (' . implode(',', array_map('intval', Shop::getContextListShopID())) . ')';
        }
        $m = $this->module;
        $this->statuses = array(
            BlogmegComment::STATUS_PENDING => $m->l('Waiting', 'adminblogmegcomments'),
            BlogmegComment::STATUS_APPROVED => $m->l('Published', 'adminblogmegcomments'),
            BlogmegComment::STATUS_SPAM => $m->l('Spam', 'adminblogmegcomments'),
        );
        $this->fields_list = array(
            'id_blogmeg_comment' => array('title' => $m->l('ID', 'adminblogmegcomments'), 'align' => 'center', 'class' => 'fixed-width-xs'),
            'post_title' => array('title' => $m->l('Post', 'adminblogmegcomments'), 'filter_key' => 'pl!title'),
            'name' => array('title' => $m->l('Name', 'adminblogmegcomments'), 'filter_key' => 'a!name'),
            'email' => array('title' => $m->l('E-mail', 'adminblogmegcomments'), 'filter_key' => 'a!email'),
            'excerpt' => array('title' => $m->l('Comment', 'adminblogmegcomments'), 'callback' => 'renderExcerpt', 'filter_key' => 'a!content'),
            'status' => array('title' => $m->l('Status', 'adminblogmegcomments'), 'type' => 'select', 'list' => $this->statuses, 'filter_key' => 'a!status', 'callback' => 'renderStatus', 'align' => 'center'),
            'date_add' => array('title' => $m->l('Date', 'adminblogmegcomments'), 'type' => 'datetime', 'filter_key' => 'a!date_add'),
        );
        $this->bulk_actions = array(
            'approve' => array('text' => $m->l('Publish selected', 'adminblogmegcomments'), 'icon' => 'icon-check'),
            'spam' => array('text' => $m->l('Mark selected as spam', 'adminblogmegcomments'), 'icon' => 'icon-ban'),
            'delete' => array('text' => $m->l('Delete selected', 'adminblogmegcomments'), 'icon' => 'icon-trash', 'confirm' => $m->l('Delete the selected comments?', 'adminblogmegcomments')),
        );
    }

    /** @var array */
    protected $statuses = array();

    public function initToolbar()
    {
        parent::initToolbar();
        unset($this->toolbar_btn['new']);
    }

    public function initPageHeaderToolbar()
    {
        parent::initPageHeaderToolbar();
        unset($this->page_header_toolbar_btn['new_' . $this->table]);
    }

    public function renderList()
    {
        $this->addRowAction('edit');
        $this->addRowAction('approve');
        $this->addRowAction('spam');
        $this->addRowAction('delete');

        return parent::renderList();
    }

    public function renderExcerpt($value, $row)
    {
        return htmlspecialchars(BlogmegTools::excerpt((string) $value, 120), ENT_QUOTES, 'UTF-8');
    }

    public function renderStatus($value, $row)
    {
        $classes = array(0 => 'label-warning', 1 => 'label-success', 2 => 'label-danger');
        $v = (int) $value;

        return '<span class="label ' . (isset($classes[$v]) ? $classes[$v] : 'label-default') . '">' . htmlspecialchars(isset($this->statuses[$v]) ? $this->statuses[$v] : '?', ENT_QUOTES, 'UTF-8') . '</span>';
    }

    protected function actionLink($action, $id, $label, $icon)
    {
        $url = self::$currentIndex . '&' . $this->identifier . '=' . (int) $id . '&blogmeg_set=' . $action . '&token=' . $this->token;

        return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '"><i class="' . $icon . '"></i> ' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a>';
    }

    public function displayApproveLink($token, $id, $name = null)
    {
        return $this->actionLink('approve', $id, $this->module->l('Publish', 'adminblogmegcomments'), 'icon-check');
    }

    public function displaySpamLink($token, $id, $name = null)
    {
        return $this->actionLink('spam', $id, $this->module->l('Spam', 'adminblogmegcomments'), 'icon-ban');
    }

    public function postProcess()
    {
        $set = (string) Tools::getValue('blogmeg_set');
        $id = (int) Tools::getValue($this->identifier);
        if ($set !== '' && $id && in_array($set, array('approve', 'spam', 'pending'), true) && BlogmegCsrf::check(get_class($this))) {
            $this->setStatus(array($id), $set);
            Tools::redirectAdmin(self::$currentIndex . '&conf=5&token=' . $this->token);
        }

        return parent::postProcess();
    }

    protected function processBulkApprove()
    {
        $this->setStatus((array) $this->boxes, 'approve');
    }

    protected function processBulkSpam()
    {
        $this->setStatus((array) $this->boxes, 'spam');
    }

    /**
     * @param int[] $ids
     * @param string $set
     */
    protected function setStatus(array $ids, $set)
    {
        $status = $set === 'approve' ? BlogmegComment::STATUS_APPROVED : ($set === 'spam' ? BlogmegComment::STATUS_SPAM : BlogmegComment::STATUS_PENDING);
        $ids = BlogmegTools::parseIds($ids);
        if (count($ids)) {
            Db::getInstance()->update('blogmeg_comment', array('status' => $status, 'date_upd' => date('Y-m-d H:i:s')), 'id_blogmeg_comment IN (' . implode(',', $ids) . ')');
        }
    }

    public function renderForm()
    {
        $comment = $this->loadObject(true);
        if (!$comment || !(int) $comment->id) {
            return '';
        }
        $m = $this->module;
        $options = array();
        foreach ($this->statuses as $id => $name) {
            $options[] = array('id' => $id, 'name' => $name);
        }
        $postTitle = (string) Db::getInstance()->getValue(
            'SELECT `title` FROM `' . _DB_PREFIX_ . 'blogmeg_post_lang` WHERE `id_blogmeg_post` = ' . (int) $comment->id_blogmeg_post . ' AND `id_lang` = ' . (int) $this->context->language->id
        );
        $this->fields_form = array(
            'legend' => array('title' => sprintf($m->l('Comment on "%s"', 'adminblogmegcomments'), $postTitle), 'icon' => 'icon-comment'),
            'input' => array(
                array('type' => 'text', 'label' => $m->l('Name', 'adminblogmegcomments'), 'name' => 'name', 'required' => true),
                array('type' => 'text', 'label' => $m->l('E-mail', 'adminblogmegcomments'), 'name' => 'email', 'desc' => $m->l('Never shown on the shop.', 'adminblogmegcomments')),
                array('type' => 'textarea', 'label' => $m->l('Comment', 'adminblogmegcomments'), 'name' => 'content', 'required' => true, 'rows' => 8),
                array('type' => 'select', 'label' => $m->l('Status', 'adminblogmegcomments'), 'name' => 'status', 'options' => array('query' => $options, 'id' => 'id', 'name' => 'name')),
            ),
            'submit' => array('title' => $m->l('Save', 'adminblogmegcomments')),
        );

        return parent::renderForm();
    }
}
