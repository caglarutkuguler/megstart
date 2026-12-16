<?php
/**
 * @author    MEG Venture <info@megventure.com>
 * @copyright 2007-2026 MEG Venture
 * @license   Proprietary - All rights reserved to MEG Venture
 */
if (!defined('_PS_VERSION_') && !defined('PAMEG_TESTING')) {
    exit;
}

/**
 * Texts of the module in nine languages (texts/<iso>.php). Missing keys and
 * languages the module does not ship fall back to English.
 */
class PriceAlertMegTexts
{
    protected static $cache = array();

    /** Language code to use for a shop language code. */
    public static function resolveIso($iso)
    {
        $iso = strtolower((string) $iso);
        if (in_array($iso, PriceAlertMegTools::supportedIsos(), true)) {
            return $iso;
        }

        return 'en';
    }

    public static function all($iso)
    {
        $iso = self::resolveIso($iso);
        if (!isset(self::$cache[$iso])) {
            $file = dirname(__FILE__) . '/../texts/' . $iso . '.php';
            $texts = is_file($file) ? include $file : array();
            self::$cache[$iso] = is_array($texts) ? $texts : array();
        }

        return self::$cache[$iso];
    }

    /** Plain text (not HTML-escaped) of one key, with sprintf arguments. */
    public static function get($iso, $key, $args = array())
    {
        $all = self::all($iso);
        if (!isset($all[$key])) {
            $en = self::all('en');
            $text = isset($en[$key]) ? $en[$key] : $key;
        } else {
            $text = $all[$key];
        }
        if (count($args)) {
            $text = vsprintf($text, $args);
        }

        return $text;
    }
}