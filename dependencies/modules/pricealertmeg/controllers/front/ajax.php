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
 * Product page script endpoint. POST only, JSON out, never cached: the page
 * itself holds nothing personal, so full-page caches can keep it.
 *   action=state      price, e-mail of the signed-in customer, form token
 *   action=subscribe  creates or updates an alert
 */
class PricealertmegAjaxModuleFrontController extends ModuleFrontController
{
    protected function out(array $data, $code = 200)
    {
        if ($code !== 200) {
            header('HTTP/1.1 ' . $code);
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('X-Robots-Tag: noindex, nofollow');
        echo json_encode($data);
        exit;
    }

    protected function t($key, $args = array())
    {
        return PriceAlertMegTexts::get($this->module->iso(), $key, $args);
    }

    /**
     * @param string $field the form field the answer is about (shown under it by front.js), or ''
     */
    protected function fail($key, $args = array(), $field = '')
    {
        $out = array('ok' => false, 'message' => $this->t($key, $args));
        if ($field !== '') {
            $out['field'] = $field;
        }
        $this->out($out);
    }

    /** @return array id_currency, id_country of the visitor */
    protected function visitor()
    {
        $idCurrency = isset($this->context->currency) && $this->context->currency->id ? (int) $this->context->currency->id : (int) Configuration::get('PS_CURRENCY_DEFAULT');
        $idCountry = isset($this->context->country) && $this->context->country->id ? (int) $this->context->country->id : (int) Configuration::get('PS_COUNTRY_DEFAULT');

        return array($idCurrency, $idCountry);
    }

    protected function customer()
    {
        $c = $this->context->customer;

        return (is_object($c) && $c->isLogged()) ? $c : null;
    }

    public function postProcess()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->out(array('ok' => false), 405);
        }
        $idProduct = (int) Tools::getValue('id_product');
        $idShop = (int) $this->context->shop->id;
        $idLang = (int) $this->context->language->id;
        $pa = PriceAlertMegPricing::resolveCombination($idProduct, (int) Tools::getValue('id_product_attribute'));
        if ($idProduct <= 0 || $pa < 0) {
            $this->fail('e_product');
        }
        $state = PriceAlertMegPricing::productState($idProduct, $pa, $idShop, $idLang);
        if (!$state['ok']) {
            $this->fail('e_product');
        }
        $customer = $this->customer();
        list($idCurrency, $idCountry) = $this->visitor();
        $idCustomer = $customer ? (int) $customer->id : 0;
        $price = PriceAlertMegPricing::price($idProduct, $pa, $idShop, $idCurrency, $idCountry, $idCustomer, $idLang);
        if ($price === null || $price <= 0) {
            $this->fail('e_product');
        }
        if (Tools::getValue('action') === 'subscribe') {
            $this->subscribe($idProduct, $pa, $idShop, $idLang, $idCurrency, $idCountry, $customer, $price);
        }

        $modes = $this->module->getSetting('MODES');
        $email = $customer ? PriceAlertMegTools::normalizeEmail($customer->email) : '';
        $exists = $email !== '' && PriceAlertMegStore::findExisting($idShop, $idProduct, $pa, $email) ? true : false;
        $ts = time();
        $privacy = '';
        $cms = (int) Configuration::get('PSGDPR_CMS_PRIVACY') ?: (int) Configuration::get('PS_CONDITIONS_CMS_ID');
        if ($cms > 0) {
            $privacy = $this->context->link->getCMSLink($cms, null, true, $idLang, $idShop);
        }
        $this->out(array(
            'ok' => true,
            'logged' => (bool) $customer,
            'guests' => (bool) $this->module->getSetting('GUESTS') || (bool) $customer,
            'email' => $email,
            'exists' => $exists,
            'modes' => in_array($modes, array('drop', 'target'), true) ? $modes : 'both',
            'consent' => !$customer && (bool) $this->module->getSetting('CONSENT'),
            'price' => $price,
            'price_text' => PriceAlertMegPricing::format($price, $idCurrency, $idLang),
            'sign' => isset($this->context->currency->sign) ? $this->context->currency->sign : '',
            'pa' => $pa,
            'ts' => $ts,
            'sig' => $this->module->sign('form|' . $ts . '|' . $idCustomer),
            'privacy_url' => $privacy,
            'account_url' => $customer ? $this->context->link->getModuleLink($this->module->name, 'account', array(), true) : '',
            'login' => $this->t('e_login'),
        ));
    }

    protected function subscribe($idProduct, $pa, $idShop, $idLang, $idCurrency, $idCountry, $customer, $price)
    {
        // Honeypot: a real visitor never fills the hidden field. Answer as if all went well.
        if (trim((string) Tools::getValue('pam_website')) !== '') {
            $this->out(array('ok' => true, 'status' => 'pending', 'message' => $this->t('r_pending')));
        }
        $ts = (int) Tools::getValue('ts');
        $age = time() - $ts;
        // The signature is bound to the visitor: a form token fetched by someone else (a guest, another
        // customer) does not work for a signed-in customer, so another site cannot post alerts in their name.
        $idCustomer = $customer ? (int) $customer->id : 0;
        if (!$this->module->verify('form|' . $ts . '|' . $idCustomer, (string) Tools::getValue('sig')) || $age < 3 || $age > 21600) {
            $this->fail('e_expired');
        }
        if (!$customer && !(int) $this->module->getSetting('GUESTS')) {
            $this->fail('e_login');
        }
        $email = PriceAlertMegTools::normalizeEmail($customer ? $customer->email : Tools::getValue('email'));
        if (!PriceAlertMegTools::isEmail($email) || !Validate::isEmail($email)) {
            $this->fail('e_email', array(), 'email');
        }
        if (!$customer && (int) $this->module->getSetting('CONSENT') && !Tools::getValue('consent')) {
            $this->fail('e_consent', array(), 'consent');
        }
        $modes = $this->module->getSetting('MODES');
        $mode = (int) Tools::getValue('mode') === PriceAlertMegTools::MODE_TARGET ? PriceAlertMegTools::MODE_TARGET : PriceAlertMegTools::MODE_DROP;
        if (($mode === PriceAlertMegTools::MODE_TARGET && $modes === 'drop') || ($mode === PriceAlertMegTools::MODE_DROP && $modes === 'target')) {
            $mode = $modes === 'target' ? PriceAlertMegTools::MODE_TARGET : PriceAlertMegTools::MODE_DROP;
        }
        $target = 0;
        if ($mode === PriceAlertMegTools::MODE_TARGET) {
            $target = PriceAlertMegTools::parsePrice(Tools::getValue('target'));
            if ($target === null || $target >= $price - 0.00001) {
                $this->fail('e_target', array(PriceAlertMegPricing::format($price, $idCurrency, $idLang)), 'target');
            }
        }
        $ipHash = PriceAlertMegTools::hashIp(Tools::getRemoteAddr(), $this->module->secret());
        if (PriceAlertMegStore::countRecentByIp($ipHash, 3600) >= max(1, (int) $this->module->getSetting('RATE'))) {
            $this->fail('e_rate');
        }
        $existing = PriceAlertMegStore::findExisting($idShop, $idProduct, $pa, $email);
        $overLimit = !$existing && PriceAlertMegStore::countByEmail($idShop, $email) >= max(1, (int) $this->module->getSetting('MAX_EMAIL'));
        if (!$customer && ($overLimit || !PriceAlertMegTools::guestMayChange($existing))) {
            // A guest has not shown that the address is theirs. An alert its owner confirmed, or one that
            // belongs to a customer account, is left as it is, and the answer is the same as for a new
            // alert, so the form tells nobody which addresses already have alerts.
            $guestConfirm = (bool) (int) $this->module->getSetting('DOI');
            $this->out(array('ok' => true, 'status' => $guestConfirm ? 'pending' : 'active', 'message' => $this->t($guestConfirm ? 'r_pending' : 'r_active')));
        }
        if ($overLimit) {
            $this->fail('e_limit');
        }
        $needConfirm = $customer ? (bool) (int) $this->module->getSetting('DOI_CUST') : (bool) (int) $this->module->getSetting('DOI');
        if ($existing && $existing['confirmed_at'] && (int) $existing['status'] !== PriceAlertMegTools::STATUS_PENDING) {
            $needConfirm = false;
        }
        $status = $needConfirm ? PriceAlertMegTools::STATUS_PENDING : PriceAlertMegTools::STATUS_ACTIVE;
        $id = PriceAlertMegStore::save(array(
            'id_shop' => $idShop, 'id_product' => $idProduct, 'id_product_attribute' => $pa, 'id_customer' => $customer ? (int) $customer->id : 0,
            'email' => $email, 'id_lang' => $idLang, 'id_currency' => $idCurrency, 'id_country' => $idCountry, 'mode' => $mode,
            'target_price' => $target, 'base_price' => $price, 'status' => $status, 'ip_hash' => $ipHash,
        ));
        if (!$id) {
            $this->fail('e_generic');
        }
        if ($needConfirm) {
            // At most three confirmation e-mails per address and hour: nobody can be mail-bombed through this form.
            if (PriceAlertMegReport::countRecentMails($email, 'confirm', 3600) < 3) {
                $mailer = new PriceAlertMegMailer($this->module);
                $mailer->send(PriceAlertMegStore::find($id), 'confirm', $price, $price);
            }
        }
        $this->out(array('ok' => true, 'status' => $needConfirm ? 'pending' : 'active', 'message' => $this->t($needConfirm ? 'r_pending' : 'r_active')));
    }
}