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
 * Cleans a phone number into the digits wa.me wants (country code first, no plus, no spaces).
 */
class WhatsAppMegPhone
{
    /**
     * Digits of a number, or an empty string when it cannot be a WhatsApp number.
     *
     * A number written with + or 00 is international. A number that starts with one 0 gets the default
     * country code in front, when one is given.
     *
     * @param string $raw
     * @param string $defaultCountryCode
     *
     * @return string
     */
    public static function normalize($raw, $defaultCountryCode = '')
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return '';
        }
        $international = substr($raw, 0, 1) === '+';
        $digits = (string) preg_replace('/\D+/', '', $raw);
        $country = ltrim((string) preg_replace('/\D+/', '', (string) $defaultCountryCode), '0');
        if (!$international && substr($digits, 0, 2) === '00') {
            $digits = substr($digits, 2);
        } elseif (!$international && $country !== '' && substr($digits, 0, 1) === '0') {
            $digits = $country . substr($digits, 1);
        }

        return self::isValid($digits) ? $digits : '';
    }

    /**
     * Whether the digits can be an international number (7 to 15 digits, no leading zero).
     *
     * @param string $digits
     *
     * @return bool
     */
    public static function isValid($digits)
    {
        return (bool) preg_match('/^[1-9][0-9]{6,14}$/', (string) $digits);
    }

    /**
     * Address that opens a chat with the number.
     *
     * @param string $digits
     *
     * @return string
     */
    public static function chatUrl($digits)
    {
        return 'https://wa.me/' . $digits;
    }
}
