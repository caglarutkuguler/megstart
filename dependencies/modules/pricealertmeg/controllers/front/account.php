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
 * My account > My price alerts: list, remove, activate again.
 */
class PricealertmegAccountModuleFrontController extends ModuleFrontController
{
    public $auth = true;

    protected $flash = '';
    protected $flashType = 'success';

    protected function t($key, $args = array())
    {
        return PriceAlertMegTexts::get($this->module->iso(), $key, $args);
    }

    public function postProcess()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->context->customer->isLogged()) {
            return;
        }
        if (!Tools::getValue('token') || Tools::getValue('token') !== Tools::getToken(false)) {
            $this->flash = $this->t('e_expired');
            $this->flashType = 'danger';

            return;
        }
        $idCustomer = (int) $this->context->customer->id;
        $alert = PriceAlertMegStore::find((int) Tools::getValue('id_alert'));
        if (!$alert || (int) $alert['id_customer'] !== $idCustomer || (int) $alert['id_shop'] !== (int) $this->context->shop->id) {
            $this->flash = $this->t('a_gone');
            $this->flashType = 'danger';

            return;
        }
        if (Tools::isSubmit('pam_remove')) {
            PriceAlertMegStore::delete($alert['id_alert']);
            $this->flash = $this->t('a_removed');

            return;
        }
        if (Tools::isSubmit('pam_rearm')) {
            $idLang = (int) $this->context->language->id;
            $price = PriceAlertMegPricing::price($alert['id_product'], $alert['id_product_attribute'], (int) $alert['id_shop'], $alert['id_currency'], $alert['id_country'], $idCustomer, $idLang);
            if ($price === null || $price <= 0) {
                $this->flash = $this->t('e_product');
                $this->flashType = 'danger';

                return;
            }
            if ((int) $alert['mode'] === PriceAlertMegTools::MODE_TARGET && (float) $alert['target_price'] >= $price - 0.00001) {
                $this->flash = $this->t('e_target', array(PriceAlertMegPricing::format($price, $alert['id_currency'], $idLang)));
                $this->flashType = 'danger';

                return;
            }
            PriceAlertMegStore::setStatus($alert['id_alert'], PriceAlertMegTools::STATUS_ACTIVE, $price);
            $this->flash = $this->t('a_rearmed');
        }
    }

    public function initContent()
    {
        parent::initContent();
        $idLang = (int) $this->context->language->id;
        $rows = array();
        foreach (PriceAlertMegReport::listForCustomer((int) $this->context->customer->id, (int) $this->context->shop->id, $idLang) as $a) {
            $price = PriceAlertMegPricing::format($a['base_price'], $a['id_currency'], $idLang);
            $rows[] = array(
                'id' => (int) $a['id_alert'],
                'name' => (string) $a['product_name'] !== '' ? $a['product_name'] : ('#' . (int) $a['id_product']),
                'url' => $this->context->link->getProductLink((int) $a['id_product'], null, null, null, $idLang, (int) $a['id_shop'], (int) $a['id_product_attribute']),
                'alert' => (int) $a['mode'] === PriceAlertMegTools::MODE_TARGET
                    ? $this->t('a_mode_target', array(PriceAlertMegPricing::format($a['target_price'], $a['id_currency'], $idLang)))
                    : $this->t('a_mode_drop', array($price)),
                'status' => (int) $a['status'],
                'status_text' => $this->t((int) $a['status'] === 1 ? 'a_s_active' : ((int) $a['status'] === 2 ? 'a_s_notified' : 'a_s_pending')),
                'date' => Tools::displayDate($a['date_add']),
            );
        }
        $this->context->smarty->assign(array(
            'pam_rows' => $rows,
            'pam_flash' => $this->flash,
            'pam_flash_type' => $this->flashType,
            'pam_token' => Tools::getToken(false),
            'pam_form_url' => $this->context->link->getModuleLink($this->module->name, 'account', array(), true),
            'pam_t' => PriceAlertMegTexts::all($this->module->iso()),
        ));
        $this->setTemplate('module:pricealertmeg/views/templates/front/account.tpl');
    }

    public function getTemplateVarPage()
    {
        $page = parent::getTemplateVarPage();
        $title = $this->t('a_title');
        $page['meta']['title'] = $title;
        $page['meta']['description'] = $title;
        $page['meta']['robots'] = 'noindex';

        return $page;
    }

    public function getBreadcrumbLinks()
    {
        $b = parent::getBreadcrumbLinks();
        $b['links'][] = $this->addMyAccountToBreadcrumb();

        return $b;
    }
}