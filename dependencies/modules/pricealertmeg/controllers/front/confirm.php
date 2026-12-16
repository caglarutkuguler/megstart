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
 * Link of the confirmation e-mail. Opening it only shows a button: mail
 * scanners open every link of a message and must not confirm anything.
 */
class PricealertmegConfirmModuleFrontController extends ModuleFrontController
{
    protected $state = 'invalid';
    protected $alert = null;

    public function postProcess()
    {
        $alert = PriceAlertMegStore::findByToken((int) Tools::getValue('a'), (string) Tools::getValue('t'));
        if (!$alert || (int) $alert['id_shop'] !== (int) $this->context->shop->id) {
            return;
        }
        $this->alert = $alert;
        if ((int) $alert['status'] !== PriceAlertMegTools::STATUS_PENDING) {
            $this->state = 'done';

            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Tools::isSubmit('pam_confirm')) {
            PriceAlertMegStore::setStatus($alert['id_alert'], PriceAlertMegTools::STATUS_ACTIVE);
            $this->state = 'done';

            return;
        }
        $this->state = 'ask';
    }

    public function initContent()
    {
        parent::initContent();
        header('X-Robots-Tag: noindex, nofollow');
        $iso = $this->module->iso();
        $name = '';
        $url = '';
        if ($this->alert) {
            $s = PriceAlertMegPricing::productState($this->alert['id_product'], $this->alert['id_product_attribute'], (int) $this->context->shop->id, (int) $this->context->language->id);
            $name = $s['name'];
            $url = $this->context->link->getProductLink((int) $this->alert['id_product'], null, null, null, (int) $this->context->language->id, (int) $this->context->shop->id, (int) $this->alert['id_product_attribute']);
        }
        $this->context->smarty->assign(array(
            'pam_title' => PriceAlertMegTexts::get($iso, 'p_confirm_title'),
            'pam_state' => $this->state,
            'pam_text' => $this->state === 'ask' ? PriceAlertMegTexts::get($iso, 'p_confirm_text', array($name)) : ($this->state === 'done' ? PriceAlertMegTexts::get($iso, 'p_confirm_done') : PriceAlertMegTexts::get($iso, 'p_invalid')),
            'pam_btn' => PriceAlertMegTexts::get($iso, 'p_confirm_btn'),
            'pam_btn_name' => 'pam_confirm',
            'pam_form_url' => $this->context->link->getModuleLink($this->module->name, 'confirm', array('a' => (int) Tools::getValue('a'), 't' => (string) Tools::getValue('t')), true),
            'pam_extra_btn' => '',
            'pam_extra_name' => '',
            'pam_view_url' => $this->state === 'done' ? $url : '',
            'pam_view_label' => PriceAlertMegTexts::get($iso, 'p_view'),
            'pam_home_url' => $this->context->link->getPageLink('index', true),
            'pam_home_label' => PriceAlertMegTexts::get($iso, 'p_back'),
        ));
        $this->setTemplate('module:pricealertmeg/views/templates/front/message.tpl');
    }

    /** A module page has no Meta entry: give it its own title. */
    public function getTemplateVarPage()
    {
        $page = parent::getTemplateVarPage();
        $title = PriceAlertMegTexts::get($this->module->iso(), 'p_confirm_title');
        $page['meta']['title'] = $title;
        $page['meta']['description'] = $title;
        $page['meta']['robots'] = 'noindex';

        return $page;
    }
}