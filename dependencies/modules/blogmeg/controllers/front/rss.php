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
 * RSS 2.0 feed of the latest posts in the current language.
 */
class BlogmegRssModuleFrontController extends ModuleFrontController
{
    /** @var Blogmeg */
    public $module;

    public function initContent()
    {
        if (!(int) $this->module->getSetting('RSS_ENABLED')) {
            header('HTTP/1.1 404 Not Found');
            header('Content-Type: text/plain; charset=utf-8');
            exit('Not found');
        }
        $repo = $this->module->repository($this->context);
        $link = $this->context->link;
        $idLang = (int) $this->context->language->id;
        $full = (int) $this->module->getSetting('RSS_FULL');
        $rows = $repo->getPosts(array(), max(1, min(100, (int) $this->module->getSetting('RSS_COUNT'))));
        $items = array();
        $updated = '';
        foreach ($rows as $row) {
            $card = $repo->presentCard($row, 300);
            $item = array(
                'title' => $card['title'],
                'link' => $card['url'],
                'description' => $card['excerpt'],
                'date' => $row['date_publish'],
                'author' => $card['author'] ? $card['author']['name'] : '',
                'categories' => $card['category'] ? array($card['category']['name']) : array(),
            );
            if ($full) {
                $content = Db::getInstance()->getValue(
                    'SELECT `content` FROM `' . _DB_PREFIX_ . 'blogmeg_post_lang` WHERE `id_blogmeg_post` = ' . (int) $row['id_blogmeg_post'] . ' AND `id_lang` = ' . $idLang
                );
                $item['content'] = (string) $content;
            }
            if ($card['cover']) {
                $item['image'] = array('url' => $card['cover']['original'], 'length' => $card['cover']['bytes'], 'type' => $card['cover']['mime']);
            }
            if ($updated === '' || strtotime($row['date_publish']) > strtotime($updated)) {
                $updated = $row['date_publish'];
            }
            $items[] = $item;
        }
        $xml = BlogmegSeo::rss(array(
            'title' => $this->module->blogTitle($idLang) . ' - ' . Configuration::get('PS_SHOP_NAME'),
            'link' => BlogmegUrl::home($link),
            'description' => BlogmegTools::plainText($this->module->getLangSetting('META_DESCRIPTION', $idLang)),
            'language' => (string) $this->context->language->iso_code,
            'self' => BlogmegUrl::rss($link),
            'updated' => $updated,
        ), $items);

        header('Content-Type: application/rss+xml; charset=utf-8');
        header('X-Robots-Tag: noindex');
        echo $xml;
        exit;
    }
}
