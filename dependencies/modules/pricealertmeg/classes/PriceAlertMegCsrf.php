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
 * Form token of this module's back office, checked by the module itself on top of the core admin token.
 *
 * PrestaShop 9.0 runs a module's configuration page for a POST to the legacy AdminModules address without a
 * valid core token, so every form, action link and AJAX call of the module carries this token too, and a request
 * without it changes nothing. The token is an HMAC bound to the module, the signed-in employee (id and password
 * hash) and a scope, compared in constant time. Tools::getAdminTokenLite() is not part of it: on PrestaShop 9 it
 * returns a new random value on every call. PHP 5.6 syntax.
 */
class PriceAlertMegCsrf
{
    const FIELD = 'pameg_csrf';

    /**
     * @param string $scope Page or controller the token is valid for
     *
     * @return string 40 hexadecimal characters, or an empty string without a signed-in employee
     */
    public static function token($scope = '')
    {
        $context = Context::getContext();
        $employee = isset($context->employee) ? $context->employee : null;
        if (!is_object($employee) || !(int) $employee->id) {
            return '';
        }
        $data = 'pricealertmeg|' . (string) $scope . '|' . (int) $employee->id . '|' . (string) $employee->passwd;
        $key = (defined('_COOKIE_KEY_') ? _COOKIE_KEY_ : '') . '|' . (string) Configuration::getGlobalValue('PAMEG_SECRET');

        return substr(hash_hmac('sha256', $data, $key), 0, 40);
    }

    /**
     * @param mixed $given Value from the request
     * @param string $scope
     *
     * @return bool
     */
    public static function isValid($given, $scope = '')
    {
        $expected = self::token($scope);

        return $expected !== '' && is_string($given) && strlen($given) === 40 && hash_equals($expected, $given);
    }

    /**
     * Whether the request carries a valid token.
     *
     * @param string $scope
     *
     * @return bool
     */
    public static function check($scope = '')
    {
        return self::isValid(Tools::getValue(self::FIELD), $scope);
    }

    /**
     * Hidden form field with the token.
     *
     * @param string $scope
     *
     * @return string
     */
    public static function field($scope = '')
    {
        return '<input type="hidden" name="' . self::FIELD . '" value="' . htmlspecialchars(self::token($scope), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * URL query part with the token, to add to an address.
     *
     * @param string $scope
     *
     * @return string
     */
    public static function query($scope = '')
    {
        return '&' . self::FIELD . '=' . self::token($scope);
    }
}
