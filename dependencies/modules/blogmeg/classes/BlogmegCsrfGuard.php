<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Module token for the Blog back-office lists and forms (posts, categories, authors, comments), on top of the core
 * admin token. Every link and form of the page is built from the controller's current index, so the token is added
 * there; an action that changes data (save, delete, status, bulk actions, publish/spam links) without a valid token
 * changes nothing and shows an error. Viewing, filtering, the add/edit forms and the search stay open.
 */
trait BlogmegCsrfGuard
{
    public function init()
    {
        parent::init();
        $scope = get_class($this);
        $action = (string) $this->action;
        $set = Tools::getValue('blogmeg_set');
        $changes = ($set !== false && $set !== '')
            || ($action !== '' && !in_array($action, array('new', 'view', 'details', 'edit', 'filter', 'reset_filters', 'export', 'search'), true));
        if ($changes && !BlogmegCsrf::check($scope)) {
            $this->errors[] = $this->module->csrfError();
            $this->action = '';
            unset($_GET['blogmeg_set'], $_POST['blogmeg_set']);
        }
        self::$currentIndex .= BlogmegCsrf::query($scope);
    }
}
