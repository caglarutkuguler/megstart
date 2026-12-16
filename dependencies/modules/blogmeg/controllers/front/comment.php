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
 * Comment endpoint, called by views/js/front.js with POST only:
 *  - action=token: a fresh signed form token (the post page itself may come
 *    from a full-page cache, so the token cannot be printed in it), plus the
 *    name and e-mail of a signed-in customer to prefill the form;
 *  - action=submit: checks and stores a comment.
 * Answers are JSON and never cached.
 */
class BlogmegCommentModuleFrontController extends ModuleFrontController
{
    /** @var Blogmeg */
    public $module;

    public function initContent()
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Robots-Tag: noindex');
        if (strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'POST') {
            header('HTTP/1.1 405 Method Not Allowed');
            $this->reply(array('ok' => false, 'message' => 'POST only'));
        }
        if (!(int) $this->module->getSetting('COMMENTS_ENABLED')) {
            $this->reply(array('ok' => false, 'message' => $this->module->l('Comments are closed.', 'comment')));
        }
        $idPost = (int) Tools::getValue('id_post');
        $action = (string) Tools::getValue('action');
        if ($action === 'token') {
            $customer = $this->context->customer;
            $logged = $customer && $customer->isLogged();
            $this->reply(array(
                'ok' => true,
                'token' => BlogmegTools::makeToken($this->module->commentSecret($logged ? (int) $customer->id : 0), $idPost),
                'name' => $logged ? trim($customer->firstname . ' ' . $customer->lastname) : '',
                'email' => $logged ? (string) $customer->email : '',
                'logged' => (bool) $logged,
            ));
        }
        if ($action !== 'submit') {
            $this->reply(array('ok' => false, 'message' => 'Unknown action'));
        }
        if (!$this->sameOrigin()) {
            header('HTTP/1.1 403 Forbidden');
            $this->reply(array('ok' => false, 'message' => 'Forbidden'));
        }
        $result = $this->module->submitComment($idPost, array(
            'name' => (string) Tools::getValue('name'),
            'email' => (string) Tools::getValue('email'),
            'content' => (string) Tools::getValue('content'),
            'id_parent' => (int) Tools::getValue('id_parent'),
            'consent' => (bool) Tools::getValue('consent'),
            'token' => (string) Tools::getValue('token'),
            'trap' => (string) Tools::getValue('blogmeg_url'),
            'ip' => (string) Tools::getRemoteAddr(),
        ), $this->context);
        $this->reply($result);
    }

    /**
     * Comments may only be posted from a page of this shop: a browser always
     * sends Origin (or at least Referer) with a cross-site POST.
     *
     * @return bool
     */
    protected function sameOrigin()
    {
        $source = '';
        if (!empty($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] !== 'null') {
            $source = (string) $_SERVER['HTTP_ORIGIN'];
        } elseif (!empty($_SERVER['HTTP_REFERER'])) {
            $source = (string) $_SERVER['HTTP_REFERER'];
        }
        if ($source === '') {
            return true;
        }
        $host = strtolower((string) parse_url($source, PHP_URL_HOST));
        $port = parse_url($source, PHP_URL_PORT);
        if ($port) {
            $host .= ':' . (int) $port;
        }
        $shop = strtolower((string) (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : ''));
        $allowed = array($shop, strtolower((string) $this->context->shop->domain), strtolower((string) $this->context->shop->domain_ssl));

        return in_array($host, $allowed, true);
    }

    /**
     * @param array $data
     */
    protected function reply(array $data)
    {
        echo json_encode($data);
        exit;
    }
}
