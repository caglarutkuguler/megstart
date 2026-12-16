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
 * Pure helpers: no PrestaShop calls, so the unit tests run without a shop.
 * PHP 5.6 syntax only.
 */
class PriceAlertMegTools
{
    const MODE_DROP = 1;
    const MODE_TARGET = 2;

    const STATUS_PENDING = 0;
    const STATUS_ACTIVE = 1;
    const STATUS_NOTIFIED = 2;

    /** Languages the module ships texts and mail templates for. */
    public static function supportedIsos()
    {
        return array('en', 'tr', 'fr', 'es', 'de', 'it', 'nl', 'pl', 'pt');
    }

    /** Signed token: first 32 hex characters of an HMAC. */
    public static function sign($data, $secret)
    {
        return substr(hash_hmac('sha256', (string) $data, (string) $secret), 0, 32);
    }

    public static function verify($data, $token, $secret)
    {
        $token = (string) $token;
        if (strlen($token) !== 32) {
            return false;
        }

        return hash_equals(self::sign($data, $secret), $token);
    }

    /** Random 32-character hex token. */
    public static function randomToken()
    {
        $bytes = '';
        $rb = 'random_bytes';
        if (function_exists($rb)) {
            try {
                $bytes = $rb(16);
            } catch (Exception $e) {
                $bytes = '';
            }
        }
        if (strlen($bytes) !== 16 && function_exists('openssl_random_pseudo_bytes')) {
            $strong = false;
            $bytes = openssl_random_pseudo_bytes(16, $strong);
        }
        if (!is_string($bytes) || strlen($bytes) !== 16) {
            $bytes = '';
            for ($i = 0; $i < 16; $i++) {
                $bytes .= chr(mt_rand(0, 255));
            }
        }

        return bin2hex($bytes);
    }

    public static function normalizeEmail($email)
    {
        return strtolower(trim((string) $email));
    }

    public static function isEmail($email)
    {
        $email = (string) $email;
        if ($email === '' || strlen($email) > 254) {
            return false;
        }

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Reads a price a visitor typed: "12", "12.5", "12,50", "1.234,56", "1,234.56".
     *
     * @return float|null null when it is not a positive amount
     */
    public static function parsePrice($value)
    {
        $s = trim((string) $value);
        if (strpos($s, '-') === 0) {
            return null;
        }
        $s = preg_replace('/[^0-9.,]/', '', $s);
        if ($s === '' || !preg_match('/[0-9]/', $s)) {
            return null;
        }
        $lastDot = strrpos($s, '.');
        $lastComma = strrpos($s, ',');
        if ($lastDot !== false && $lastComma !== false) {
            if ($lastComma > $lastDot) {
                $s = str_replace('.', '', $s);
                $s = str_replace(',', '.', $s);
            } else {
                $s = str_replace(',', '', $s);
            }
        } elseif ($lastComma !== false) {
            $s = (substr_count($s, ',') > 1 || strlen($s) - $lastComma - 1 === 3) ? str_replace(',', '', $s) : str_replace(',', '.', $s);
        } elseif ($lastDot !== false) {
            if (substr_count($s, '.') > 1 || strlen($s) - $lastDot - 1 === 3) {
                $s = str_replace('.', '', $s);
            }
        }
        if (!is_numeric($s)) {
            return null;
        }
        $f = (float) $s;

        return $f > 0 && $f < 1000000000 ? $f : null;
    }

    /**
     * Decides whether an alert fires.
     *
     * @param int   $mode        MODE_DROP or MODE_TARGET
     * @param float $base        price when the alert was set (or re-armed)
     * @param float $target      wanted price (target mode)
     * @param float $current     price now
     * @param float $minDropPct  smallest drop in percent that counts (drop mode)
     */
    public static function shouldNotify($mode, $base, $target, $current, $minDropPct)
    {
        $current = (float) $current;
        if ($current < 0) {
            return false;
        }
        if ((int) $mode === self::MODE_TARGET) {
            return $current <= (float) $target + 0.00001;
        }
        $base = (float) $base;
        if ($base <= 0 || $base - $current <= 0.00001) {
            return false;
        }

        return (($base - $current) / $base) * 100 + 0.00001 >= (float) $minDropPct;
    }

    public static function percentOff($old, $new)
    {
        $old = (float) $old;
        if ($old <= 0 || (float) $new >= $old) {
            return 0;
        }

        return (int) round(($old - (float) $new) / $old * 100);
    }

    /** Short non-reversible fingerprint of an address, for the rate limit. */
    public static function hashIp($ip, $salt)
    {
        return substr(hash('sha256', (string) $salt . '|' . (string) $ip), 0, 16);
    }

    public static function cut($s, $max)
    {
        $s = (string) $s;
        if (function_exists('mb_substr')) {
            return mb_substr($s, 0, (int) $max, 'UTF-8');
        }

        return substr($s, 0, (int) $max);
    }

    /**
     * Whether a visitor who is not signed in may change or re-arm an existing alert of an address.
     * Only an alert that was never confirmed and has no customer account may be changed (its
     * confirmation e-mail is sent again); anything else needs the owner (signed in, or the e-mail link).
     *
     * @param array|null $existing alert row, or null when there is none
     */
    public static function guestMayChange($existing)
    {
        if (!is_array($existing) || !$existing) {
            return true;
        }

        return (int) $existing['status'] === self::STATUS_PENDING
            && empty($existing['confirmed_at'])
            && (int) $existing['id_customer'] === 0;
    }

    /** One CSV line; cells starting with = + - @ are neutralised for spreadsheets. */
    public static function csvLine(array $cells, $delimiter = ';')
    {
        $out = array();
        foreach ($cells as $cell) {
            $cell = (string) $cell;
            if ($cell !== '' && strpos("=+-@\t\r", $cell[0]) !== false && !is_numeric($cell)) {
                $cell = "'" . $cell;
            }
            $out[] = '"' . str_replace('"', '""', $cell) . '"';
        }

        return implode($delimiter, $out) . "\r\n";
    }

    /** Keeps an integer inside a range. */
    public static function clamp($value, $min, $max)
    {
        return max((int) $min, min((int) $max, (int) $value));
    }
}