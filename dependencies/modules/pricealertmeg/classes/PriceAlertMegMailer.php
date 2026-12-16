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
 * Builds and sends the two e-mails: confirmation and price alert.
 */
class PriceAlertMegMailer
{
    protected $module;

    public function __construct($module)
    {
        $this->module = $module;
    }

    protected static function h($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }

    /** Language id to send in: the alert language when it is shipped, else English. */
    protected function mailLang($idLang)
    {
        $iso = Language::getIsoById((int) $idLang);
        if ($iso && in_array($iso, PriceAlertMegTools::supportedIsos(), true)) {
            return array((int) $idLang, $iso);
        }
        $en = (int) Language::getIdByIso('en');

        return array($en ? $en : (int) $idLang, 'en');
    }

    /**
     * @param array  $alert    alert row
     * @param string $kind     confirm | drop | target
     * @param float  $oldPrice price the alert compares with
     * @param float  $newPrice current price
     *
     * @return array subject, vars, id_lang
     */
    public function compose(array $alert, $kind, $oldPrice, $newPrice)
    {
        list($idLang, $iso) = $this->mailLang($alert['id_lang']);
        $idShop = (int) $alert['id_shop'];
        $shopName = (string) Configuration::get('PS_SHOP_NAME', null, null, $idShop);
        $state = PriceAlertMegPricing::productState($alert['id_product'], $alert['id_product_attribute'], $idShop, $idLang);
        $name = $state['name'] !== '' ? $state['name'] : ('#' . (int) $alert['id_product']);
        $link = Context::getContext()->link;
        $productUrl = $link->getProductLink((int) $alert['id_product'], null, null, null, $idLang, $idShop, (int) $alert['id_product_attribute']);
        $color = (string) Configuration::get('PS_MAIL_COLOR', null, null, $idShop);
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            $color = '#2d6cdf';
        }
        $args = array('a' => (int) $alert['id_alert'], 't' => $alert['token']);
        $unsub = $link->getModuleLink($this->module->name, 'unsubscribe', $args, true, $idLang, $idShop);
        $T = 'PriceAlertMegTexts';
        $isConfirm = $kind === 'confirm';
        $fmtNew = PriceAlertMegPricing::format($newPrice, $alert['id_currency'], $idLang);
        $fmtOld = PriceAlertMegPricing::format($oldPrice, $alert['id_currency'], $idLang);

        if ($isConfirm) {
            $subject = $T::get($iso, 'm_confirm_subject', array($name));
            $body = $T::get($iso, 'm_confirm_body', array($name, $shopName));
            $btnLabel = $T::get($iso, 'm_confirm_button');
            $btnUrl = $link->getModuleLink($this->module->name, 'confirm', $args, true, $idLang, $idShop);
            $note = $T::get($iso, 'm_confirm_ignore');
        } else {
            $isTarget = $kind === 'target';
            $subject = $T::get($iso, $isTarget ? 'm_target_subject' : 'm_drop_subject', array($name));
            $body = $isTarget
                ? $T::get($iso, 'm_target_body', array($name, $shopName, PriceAlertMegPricing::format($alert['target_price'], $alert['id_currency'], $idLang)))
                : $T::get($iso, 'm_drop_body', array($name, $shopName));
            $btnLabel = $T::get($iso, 'm_button');
            $btnUrl = $productUrl;
            $note = $T::get($iso, 'm_once');
        }

        $img = PriceAlertMegPricing::imageUrl($alert['id_product'], $alert['id_product_attribute'], $idShop, $idLang);
        $off = PriceAlertMegTools::percentOff($oldPrice, $newPrice);
        $ph = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:6px 0 4px 0;border:1px solid #eeeeee;"><tr>';
        if ($img !== '') {
            $ph .= '<td width="110" style="padding:10px;"><img src="' . self::h($img) . '" alt="" width="90" style="display:block;border:0;max-width:90px;height:auto;"></td>';
        }
        $ph .= '<td style="padding:10px;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#333333;"><a href="' . self::h($productUrl)
            . '" style="color:#222222;font-weight:bold;text-decoration:none;">' . self::h($name) . '</a>';
        if (!$isConfirm) {
            $ph .= '<br><span style="color:#888888;">' . self::h($T::get($iso, 'm_was')) . ': <s>' . self::h($fmtOld) . '</s></span><br><strong style="font-size:18px;color:'
                . self::h($color) . ';">' . self::h($T::get($iso, 'm_now')) . ': ' . self::h($fmtNew) . '</strong>'
                . ($off > 0 ? ' <span style="color:#2e8b57;">(' . self::h($T::get($iso, 'm_off', array($off))) . ')</span>' : '');
        }
        $ph .= '</td></tr></table>';
        $pt = $name . ($isConfirm ? '' : "\n" . $T::get($iso, 'm_was') . ': ' . $fmtOld . "\n" . $T::get($iso, 'm_now') . ': ' . $fmtNew) . "\n";

        $button = '<a href="' . self::h($btnUrl) . '" style="display:inline-block;background-color:' . self::h($color)
            . ';color:#ffffff;font-family:Arial,Helvetica,sans-serif;font-size:16px;font-weight:bold;text-decoration:none;padding:12px 26px;border-radius:6px;">' . self::h($btnLabel) . '</a>';
        $footer = self::h($T::get($iso, 'm_footer', array($shopName))) . '<br><a href="' . self::h($unsub) . '" style="color:#888888;">' . self::h($T::get($iso, 'm_unsub')) . '</a>';
        if ((int) $alert['id_customer'] > 0) {
            $acc = $link->getModuleLink($this->module->name, 'account', array(), true, $idLang, $idShop);
            $footer .= ' | <a href="' . self::h($acc) . '" style="color:#888888;">' . self::h($T::get($iso, 'm_manage')) . '</a>';
        }

        return array(
            'subject' => $subject,
            'id_lang' => $idLang,
            'vars' => array(
                '{pam_preheader}' => self::h($subject),
                '{pam_greeting}' => self::h($T::get($iso, 'm_hello')),
                '{pam_greeting_txt}' => $T::get($iso, 'm_hello'),
                '{pam_body_html}' => '<p style="margin:0 0 12px 0;">' . self::h($body) . '</p>' . $ph
                    . '<p style="margin:14px 0 0 0;font-size:13px;color:#777777;">' . self::h($note) . '</p>',
                '{pam_body_txt}' => $body . "\n\n" . $pt . "\n" . $note,
                '{pam_button_html}' => $button,
                '{pam_button_label}' => $btnLabel,
                '{pam_button_url}' => $btnUrl,
                '{pam_footer_html}' => $footer,
                '{pam_footer_txt}' => $T::get($iso, 'm_footer', array($shopName)) . "\n" . $T::get($iso, 'm_unsub') . ': ' . $unsub,
            ),
        );
    }

    /**
     * Sends one e-mail.
     *
     * @param string|null $to override recipient (test e-mail, not logged)
     *
     * @return array ok (bool), error (string)
     */
    public function send(array $alert, $kind, $oldPrice, $newPrice, $to = null)
    {
        $mail = $this->compose($alert, $kind, $oldPrice, $newPrice);
        $ok = false;
        $error = '';
        try {
            $ok = (bool) Mail::send(
                $mail['id_lang'],
                'pricealertmeg',
                $mail['subject'],
                $mail['vars'],
                $to !== null ? $to : $alert['email'],
                null,
                null,
                null,
                null,
                null,
                _PS_MODULE_DIR_ . $this->module->name . '/mails/',
                false,
                (int) $alert['id_shop']
            );
        } catch (Exception $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
        if (!$ok && $error === '') {
            $error = 'Mail::send returned false';
        }
        if ($to === null) {
            PriceAlertMegReport::log($alert, $kind, $oldPrice, $newPrice, $ok, $error);
        }

        return array('ok' => $ok, 'error' => $error);
    }
}