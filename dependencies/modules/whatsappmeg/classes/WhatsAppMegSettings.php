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
 * Typed reader of the settings. Every configuration key carries the WHATSAPPMEG_ prefix.
 * Values that are missing or invalid fall back to the defaults.
 */
class WhatsAppMegSettings
{
    const PREFIX = 'WHATSAPPMEG_';

    public static $sides = array('right', 'left');
    public static $panelModes = array('auto', 'always');
    public static $devices = array('all', 'desktop', 'mobile');
    public static $productPositions = array('actions', 'info');
    public static $agentModes = array('first', 'choose');
    public static $offlineModes = array('ignore', 'note', 'hide');
    public static $offlineAgents = array('show', 'hide');
    public static $hoursModes = array('global', 'custom', 'always');
    public static $pageTypes = array('home', 'category', 'product', 'cms', 'search', 'cart', 'checkout', 'account', 'other');

    /** @var array Keys that hold a text per language */
    public static $langKeys = array('MESSAGE', 'LABEL', 'PTITLE', 'PSUB', 'GREET', 'PROD_LABEL', 'PROD_MSG', 'H_NOTE');

    const DEFAULT_COLOR = '#0B8457';
    const DEFAULT_TEXT_COLOR = '#FFFFFF';

    /**
     * Default of every setting (key without the prefix).
     *
     * @return array
     */
    public static function defaults()
    {
        return array(
            'ENABLED' => '1',
            'PHONE' => '',
            'COUNTRY' => '',
            'NEWTAB' => '1',
            'MESSAGE' => '',
            'FLOAT_ON' => '1',
            'SIDE' => 'right',
            'OFFX' => '20',
            'OFFY' => '20',
            'SIZE' => '56',
            'COLOR' => self::DEFAULT_COLOR,
            'TCOLOR' => self::DEFAULT_TEXT_COLOR,
            'LABEL' => '',
            'LABEL_D' => '0',
            'LABEL_M' => '0',
            'PANEL' => 'auto',
            'PTITLE' => '',
            'PSUB' => '',
            'PAGES' => 'home,category,product,cms,search,cart,account,other',
            'DEVICES' => 'all',
            'DELAY' => '0',
            'ZINDEX' => '998',
            'GREET_ON' => '0',
            'GREET' => '',
            'GREET_DELAY' => '5',
            'PROD_ON' => '1',
            'PROD_POS' => 'actions',
            'PROD_LABEL' => '',
            'PROD_AGENT' => 'first',
            'PROD_MSG' => '',
            'H_MODE' => 'ignore',
            'H_AGENTS' => 'show',
            'TZ' => '',
            'H_MON' => '09:00-18:00',
            'H_TUE' => '09:00-18:00',
            'H_WED' => '09:00-18:00',
            'H_THU' => '09:00-18:00',
            'H_FRI' => '09:00-18:00',
            'H_SAT' => '',
            'H_SUN' => '',
            'H_NOTE' => '',
            'CONSENT' => '0',
            'DATALAYER' => '0',
        );
    }

    /**
     * Raw value of a setting, or its default when never saved.
     *
     * @param string $key Without the prefix
     * @param int|null $idLang Only for the keys of $langKeys
     * @param int|null $idShop
     *
     * @return string
     */
    public static function value($key, $idLang = null, $idShop = null)
    {
        $defaults = self::defaults();
        if (in_array($key, self::$langKeys, true)) {
            $value = Configuration::get(self::PREFIX . $key, (int) $idLang, null, $idShop ? (int) $idShop : null);
        } else {
            $value = Configuration::get(self::PREFIX . $key, null, null, $idShop ? (int) $idShop : null);
        }
        if ($value === false || $value === null) {
            return isset($defaults[$key]) ? (string) $defaults[$key] : '';
        }

        return (string) $value;
    }

    /**
     * @param int|null $idShop
     *
     * @return bool
     */
    public static function isEnabled($idShop = null)
    {
        return (bool) (int) self::value('ENABLED', null, $idShop);
    }

    /**
     * @param int $idLang
     * @param int|null $idShop
     *
     * @return array
     */
    public static function general($idLang, $idShop = null)
    {
        $country = (string) preg_replace('/\D+/', '', self::value('COUNTRY', null, $idShop));
        $raw = trim(self::value('PHONE', null, $idShop));

        return array(
            'default_phone' => WhatsAppMegPhone::normalize($raw, $country),
            'raw_phone' => $raw,
            'country_code' => $country,
            'message' => trim(self::value('MESSAGE', $idLang, $idShop)),
            'new_tab' => (bool) (int) self::value('NEWTAB', null, $idShop),
        );
    }

    /**
     * @param int $idLang
     * @param int|null $idShop
     *
     * @return array
     */
    public static function floating($idLang, $idShop = null)
    {
        $v = self::value('PAGES', null, $idShop);

        return array(
            'enabled' => (bool) (int) self::value('FLOAT_ON', null, $idShop),
            'side' => self::oneOf(self::value('SIDE', null, $idShop), self::$sides, 'right'),
            'offset_x' => self::number(self::value('OFFX', null, $idShop), 0, 400, 20),
            'offset_y' => self::number(self::value('OFFY', null, $idShop), 0, 800, 20),
            'size' => self::number(self::value('SIZE', null, $idShop), 32, 120, 56),
            'color' => self::color(self::value('COLOR', null, $idShop), self::DEFAULT_COLOR),
            'text_color' => self::color(self::value('TCOLOR', null, $idShop), self::DEFAULT_TEXT_COLOR),
            'label' => trim(self::value('LABEL', $idLang, $idShop)),
            'show_label' => (bool) (int) self::value('LABEL_D', null, $idShop),
            'show_label_mobile' => (bool) (int) self::value('LABEL_M', null, $idShop),
            'panel_mode' => self::oneOf(self::value('PANEL', null, $idShop), self::$panelModes, 'auto'),
            'panel_title' => trim(self::value('PTITLE', $idLang, $idShop)),
            'panel_subtitle' => trim(self::value('PSUB', $idLang, $idShop)),
            'pages' => array_values(array_intersect(self::$pageTypes, self::csv($v))),
            'devices' => self::oneOf(self::value('DEVICES', null, $idShop), self::$devices, 'all'),
            'delay' => self::number(self::value('DELAY', null, $idShop), 0, 600, 0),
            'z_index' => self::number(self::value('ZINDEX', null, $idShop), 1, 2147483000, 998),
            'greeting_enabled' => (bool) (int) self::value('GREET_ON', null, $idShop),
            'greeting_text' => trim(self::value('GREET', $idLang, $idShop)),
            'greeting_delay' => self::number(self::value('GREET_DELAY', null, $idShop), 0, 600, 5),
        );
    }

    /**
     * @param int $idLang
     * @param int|null $idShop
     *
     * @return array
     */
    public static function product($idLang, $idShop = null)
    {
        return array(
            'enabled' => (bool) (int) self::value('PROD_ON', null, $idShop),
            'position' => self::oneOf(self::value('PROD_POS', null, $idShop), self::$productPositions, 'actions'),
            'label' => trim(self::value('PROD_LABEL', $idLang, $idShop)),
            'agent_mode' => self::oneOf(self::value('PROD_AGENT', null, $idShop), self::$agentModes, 'first'),
            'message' => trim(self::value('PROD_MSG', $idLang, $idShop)),
        );
    }

    /**
     * Store working hours. Key days holds the typed text of each day, schedule the parsed form.
     *
     * @param int $idLang
     * @param int|null $idShop
     *
     * @return array
     */
    public static function hours($idLang, $idShop = null)
    {
        $days = array();
        foreach (array_keys(WhatsAppMegHours::$days) as $key) {
            $days[$key] = trim(self::value('H_' . strtoupper($key), null, $idShop));
        }
        $timezone = trim(self::value('TZ', null, $idShop));
        if ($timezone === '' || !in_array($timezone, DateTimeZone::listIdentifiers(), true)) {
            $timezone = (string) Configuration::get('PS_TIMEZONE');
        }

        return array(
            'mode' => self::oneOf(self::value('H_MODE', null, $idShop), self::$offlineModes, 'ignore'),
            'offline_agents' => self::oneOf(self::value('H_AGENTS', null, $idShop), self::$offlineAgents, 'show'),
            'timezone' => $timezone !== '' ? $timezone : 'UTC',
            'note' => trim(self::value('H_NOTE', $idLang, $idShop)),
            'days' => $days,
            'schedule' => WhatsAppMegHours::schedule($days),
        );
    }

    /**
     * @param int|null $idShop
     *
     * @return array
     */
    public static function privacy($idShop = null)
    {
        return array(
            'require_consent' => (bool) (int) self::value('CONSENT', null, $idShop),
            'datalayer' => (bool) (int) self::value('DATALAYER', null, $idShop),
        );
    }

    /**
     * @param string $value
     * @param array $allowed
     * @param string $default
     *
     * @return string
     */
    public static function oneOf($value, array $allowed, $default)
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    }

    /**
     * Whole number inside a range, or the default when the value is empty or not a number.
     *
     * @param mixed $value
     * @param int $min
     * @param int $max
     * @param int $default
     *
     * @return int
     */
    public static function number($value, $min, $max, $default)
    {
        if (!is_numeric($value)) {
            return (int) $default;
        }

        return (int) max($min, min($max, (int) $value));
    }

    /**
     * Six digit hex colour in upper case, or the default.
     *
     * @param mixed $value
     * @param string $default
     *
     * @return string
     */
    public static function color($value, $default)
    {
        $value = is_string($value) ? trim($value) : '';

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtoupper($value) : $default;
    }

    /**
     * Comma separated list to a trimmed array without empty items.
     *
     * @param string $value
     *
     * @return array
     */
    public static function csv($value)
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $value)), 'strlen'));
    }

    /**
     * Contrast ratio of two six digit hex colours (WCAG 2), or 0 when one cannot be read.
     *
     * @param string $a
     * @param string $b
     *
     * @return float
     */
    public static function contrast($a, $b)
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);
        if ($la < 0 || $lb < 0) {
            return 0.0;
        }

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /**
     * @param string $hex
     *
     * @return float -1 when the colour cannot be read
     */
    protected static function luminance($hex)
    {
        if (!preg_match('/^#([0-9a-fA-F]{2})([0-9a-fA-F]{2})([0-9a-fA-F]{2})$/', (string) $hex, $m)) {
            return -1.0;
        }
        $sum = 0.0;
        $weights = array(0.2126, 0.7152, 0.0722);
        for ($i = 1; $i <= 3; ++$i) {
            $c = hexdec($m[$i]) / 255;
            $c = $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
            $sum += $weights[$i - 1] * $c;
        }

        return $sum;
    }
}
