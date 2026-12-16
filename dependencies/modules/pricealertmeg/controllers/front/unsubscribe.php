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
 * Unsubscribe link of every e-mail. Opening it only shows buttons: mail
 * scanners open every link and must not remove anything.
 */
class PricealertmegUnsubscribeModuleFrontController extends ModuleFrontController
{
    protected $state = 'invalid';
    protected $done = '';
    protected $alert = null;

    public function postProcess()
    {
        $alert = PriceAlertMegStore::findByToken((int) Tools::getValue('a'), (string) Tools::getValue('t'));
        $iso = $this->module->iso();
        if (!$alert || (int) $alert['id_shop'] !== (int) $this->context->shop->id) {
            $this->state = PriceAlertMegStore::find((int) Tools::getValue('a')) ? 'invalid' : 'gone';
            if ($this->state === 'gone' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
                $this->done = PriceAlertMegTexts::get($iso, 'p_unsub_done');
            }

            return;
        }
        $this->alert = $alert;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (Tools::isSubmit('pam_all')) {
                PriceAlertMegStore::deleteByEmail($alert['email'], (int) $alert['id_shop']);
                $this->done = PriceAlertMegTexts::get($iso, 'p_unsub_all_done');
                $this->state = 'done';

                return;
            }
            if (Tools::isSubmit('pam_remove')) {
                PriceAlertMegStore::delete($alert['id_alert']);
                $this->done = PriceAlertMegTexts::get($iso, 'p_unsub_done');
                $this->state = 'done';

                return;
            }
        }
        $this->state = 'ask';
    }

    public function initContent()
    {
        parent::initContent();
        header('X-Robots-Tag: noindex, nofollow');
        $iso = $this->module->iso();
        $name = '';
        if ($this->alert && $this->state === 'ask') {
            $s = PriceAlertMegPricing::productState($this->alert['id_product'], $this->alert['id_product_attribute'], (int) $this->context->shop->id, (int) $this->context->language->id);
            $name = $s['name'];
        }
        $text = $this->state === 'ask' ? PriceAlertMegTexts::get($iso, 'p_unsub_text', array($name)) : ($this->done !== '' ? $this->done : PriceAlertMegTexts::get($iso, 'p_invalid'));
        $this->context->smarty->assign(array(
            'pam_title' => PriceAlertMegTexts::get($iso, 'p_unsub_title'),
            'pam_state' => $this->state,
            'pam_text' => $text,
            'pam_btn' => PriceAlertMegTexts::get($iso, 'p_unsub_btn'),
            'pam_btn_name' => 'pam_remove',
            'pam_form_url' => $this->context->link->getModuleLink($this->module->name, 'unsubscribe', array('a' => (int) Tools::getValue('a'), 't' => (string) Tools::getValue('t')), true),
            'pam_extra_btn' => PriceAlertMegTexts::get($iso, 'p_unsub_all'),
            'pam_extra_name' => 'pam_all',
            'pam_view_url' => '',
            'pam_view_label' => '',
            'pam_home_url' => $this->context->link->getPageLink('index', true),
            'pam_home_label' => PriceAlertMegTexts::get($iso, 'p_back'),
        ));
        $this->setTemplate('module:pricealertmeg/views/templates/front/message.tpl');
    }

    public function getTemplateVarPage()
    {
        $page = parent::getTemplateVarPage();
        $title = PriceAlertMegTexts::get($this->module->iso(), 'p_unsub_title');
        $page['meta']['title'] = $title;
        $page['meta']['description'] = $title;
        $page['meta']['robots'] = 'noindex';

        return $page;
    }
}