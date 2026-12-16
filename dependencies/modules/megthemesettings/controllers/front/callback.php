<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture & Consulting Ltd.
 * @license   https://opensource.org/licenses/MIT MIT License
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Where megventure.com sends the browser back after the merchant approved or
 * cancelled the connection. A front controller, so the return address that
 * travels through megventure.com carries neither the back office folder nor
 * an admin token. The state must match the one-time value this shop made, and
 * the code is worth something only when this shop redeems it server to server.
 */
class MegthemesettingsCallbackModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        parent::initContent();

        $status = 'error';
        try {
            if (Tools::getValue('mvu_denied')) {
                Configuration::updateGlobalValue('MTS_STATE', '');
                $status = 'denied';
            } elseif ($this->module->finishConnect((string) Tools::getValue('mvu_code'), (string) Tools::getValue('mvu_state')) === '') {
                $status = 'connected';
            }
        } catch (Exception $e) {
            $status = 'error';
        }

        $this->context->smarty->assign('mts_status', $status);
        $this->setTemplate('module:megthemesettings/views/templates/front/callback.tpl');
    }
}
