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
 * Small helpers without database access, shared by the module, the
 * controllers and the tests. Nothing here reads the request.
 */
class BlogmegTools
{
    /** Path segments the module uses itself; a post slug may not take them. */
    public static function reservedSlugs()
    {
        return array('category', 'tag', 'author', 'search', 'rss', 'sitemap.xml', 'sitemap', 'comment', 'page', 'feed');
    }

    /**
     * URL slug from free text. Uses PrestaShop's own Tools::str2url() when it
     * is loaded, so the result follows the shop's "accented characters in
     * URLs" setting; the fallback keeps ASCII letters, digits and dashes.
     *
     * @param string $text
     *
     * @return string
     */
    public static function slugify($text)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return '';
        }
        if (class_exists('Tools', false) && method_exists('Tools', 'str2url')) {
            $slug = (string) Tools::str2url($text);
        } else {
            $slug = strtolower($text);
            if (function_exists('iconv')) {
                $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $slug);
                if ($converted !== false) {
                    $slug = $converted;
                }
            }
            $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($slug));
        }
        $slug = preg_replace('/-{2,}/', '-', (string) $slug);

        return trim(self::cut($slug, 120), '-');
    }

    /**
     * True for a slug the router can match: letters (any script), digits,
     * dash and underscore, at least one character.
     *
     * @param string $slug
     *
     * @return bool
     */
    public static function isValidSlug($slug)
    {
        return is_string($slug) && $slug !== '' && (bool) preg_match('/^[_a-zA-Z0-9\pL\pS-]+$/u', $slug)
            && !in_array(strtolower($slug), self::reservedSlugs(), true);
    }

    /**
     * Normalises the route prefix: lower case, segments of letters, digits,
     * dash and underscore separated by single slashes, no leading or
     * trailing slash. Returns '' for an unusable value.
     *
     * @param string $prefix
     *
     * @return string
     */
    public static function normalizePrefix($prefix)
    {
        $prefix = strtolower(trim((string) $prefix));
        $prefix = trim(preg_replace('#/+#', '/', str_replace('\\', '/', $prefix)), '/');
        if ($prefix === '' || !preg_match('#^[a-z0-9_-]+(/[a-z0-9_-]+)*$#', $prefix)) {
            return '';
        }

        return $prefix;
    }

    /**
     * Multibyte-safe cut.
     *
     * @param string $text
     * @param int $length
     *
     * @return string
     */
    public static function cut($text, $length)
    {
        $text = (string) $text;
        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, (int) $length, 'UTF-8');
        }

        return substr($text, 0, (int) $length);
    }

    /**
     * @param string $text
     *
     * @return int
     */
    public static function length($text)
    {
        return function_exists('mb_strlen') ? mb_strlen((string) $text, 'UTF-8') : strlen((string) $text);
    }

    /**
     * Plain text from HTML: tags removed, entities decoded, whitespace folded.
     *
     * @param string $html
     *
     * @return string
     */
    public static function plainText($html)
    {
        $html = preg_replace('#<(script|style)[^>]*>.*?</\1>#is', ' ', (string) $html);
        $html = preg_replace('#<(br|/p|/div|/li|/h[1-6])[^>]*>#i', ' ', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Excerpt cut on a word boundary, with an ellipsis when cut.
     *
     * @param string $html
     * @param int $length
     *
     * @return string
     */
    public static function excerpt($html, $length)
    {
        $text = self::plainText($html);
        $length = max(20, (int) $length);
        if (self::length($text) <= $length) {
            return $text;
        }
        $cut = self::cut($text, $length);
        $space = function_exists('mb_strrpos') ? mb_strrpos($cut, ' ', 0, 'UTF-8') : strrpos($cut, ' ');
        if ($space !== false && $space > $length * 0.6) {
            $cut = self::cut($cut, $space);
        }

        return rtrim($cut, " ,.;:-\t") . "\xE2\x80\xA6";
    }

    /**
     * Reading time in minutes, 200 words a minute, at least 1.
     *
     * @param string $html
     *
     * @return int
     */
    public static function readingMinutes($html)
    {
        $text = self::plainText($html);
        if ($text === '') {
            return 1;
        }
        $words = count(preg_split('/\s+/u', $text));

        return max(1, (int) ceil($words / 200));
    }

    /**
     * Parses a comma separated tag field into unique, trimmed names.
     *
     * @param string $value
     *
     * @return string[]
     */
    public static function parseTags($value)
    {
        $out = array();
        foreach (preg_split('/[,;\n]+/', (string) $value) as $name) {
            $name = trim(preg_replace('/\s+/u', ' ', strip_tags($name)));
            if ($name === '') {
                continue;
            }
            $name = self::cut($name, 64);
            $key = function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
            if (!isset($out[$key])) {
                $out[$key] = $name;
            }
        }

        return array_values($out);
    }

    /**
     * Parses a list of ids ("12, 7 9") into unique positive integers, order kept.
     *
     * @param string|array $value
     *
     * @return int[]
     */
    public static function parseIds($value)
    {
        if (is_array($value)) {
            $value = implode(',', $value);
        }
        $out = array();
        foreach (preg_split('/[^0-9]+/', (string) $value) as $id) {
            $id = (int) $id;
            if ($id > 0 && !in_array($id, $out, true)) {
                $out[] = $id;
            }
        }

        return $out;
    }

    /**
     * Normalises a date-time typed in the back office ("2026-12-01 09:30",
     * "2026-12-01T09:30", "2026-12-01"). Returns '' when unreadable.
     *
     * @param string $value
     *
     * @return string Y-m-d H:i:s
     */
    public static function normalizeDateTime($value)
    {
        $value = trim(str_replace('T', ' ', (string) $value));
        if ($value === '' || strpos($value, '0000-00-00') === 0) {
            return '';
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?)?$/', $value, $m)) {
            return '';
        }
        if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return '';
        }
        $h = isset($m[4]) && $m[4] !== '' ? (int) $m[4] : 0;
        $i = isset($m[5]) && $m[5] !== '' ? (int) $m[5] : 0;
        $s = isset($m[6]) && $m[6] !== '' ? (int) $m[6] : 0;
        if ($h > 23 || $i > 59 || $s > 59) {
            return '';
        }

        return sprintf('%04d-%02d-%02d %02d:%02d:%02d', $m[1], $m[2], $m[3], $h, $i, $s);
    }

    /**
     * "Now" for publication checks, rounded down to the minute so that SQL
     * texts repeat within a minute.
     *
     * @param int|null $time
     *
     * @return string
     */
    public static function now($time = null)
    {
        $time = $time === null ? time() : (int) $time;

        return date('Y-m-d H:i:00', $time);
    }

    /**
     * ISO 8601 date for feeds and structured data, in the shop time zone.
     *
     * @param string $datetime
     *
     * @return string
     */
    public static function isoDate($datetime)
    {
        $ts = strtotime((string) $datetime);

        return $ts ? date('c', $ts) : '';
    }

    /**
     * RFC 822 date for RSS.
     *
     * @param string $datetime
     *
     * @return string
     */
    public static function rssDate($datetime)
    {
        $ts = strtotime((string) $datetime);

        return $ts ? date('r', $ts) : '';
    }

    /**
     * Counts links in a comment: URLs and anchor tags.
     *
     * @param string $text
     *
     * @return int
     */
    public static function countLinks($text)
    {
        $text = (string) $text;

        return (int) preg_match_all('#(https?://|www\.|<a\s|\[url)#i', $text, $m);
    }

    /**
     * True when the text contains one of the blocked words (one per line or
     * comma separated, case insensitive, whole-substring match).
     *
     * @param string $text
     * @param string $blocklist
     *
     * @return bool
     */
    public static function containsBlockedWord($text, $blocklist)
    {
        $haystack = function_exists('mb_strtolower') ? mb_strtolower((string) $text, 'UTF-8') : strtolower((string) $text);
        foreach (preg_split('/[\n,]+/', (string) $blocklist) as $word) {
            $word = trim($word);
            if ($word === '') {
                continue;
            }
            $word = function_exists('mb_strtolower') ? mb_strtolower($word, 'UTF-8') : strtolower($word);
            if (strpos($haystack, $word) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Signed, time-stamped form token. The page that shows the form can be
     * served from a full-page cache, so the browser asks for a fresh token
     * when the visitor starts typing; the token proves when that was.
     *
     * @param string $secret
     * @param int $idPost
     * @param int|null $time
     *
     * @return string
     */
    public static function makeToken($secret, $idPost, $time = null)
    {
        $time = $time === null ? time() : (int) $time;
        $data = (int) $idPost . '.' . $time;

        return $data . '.' . substr(hash_hmac('sha256', $data, (string) $secret), 0, 32);
    }

    /**
     * @param string $secret
     * @param string $token
     * @param int $idPost
     * @param int $minSeconds
     * @param int $maxSeconds
     * @param int|null $now
     *
     * @return string '' when valid, otherwise 'invalid', 'too_fast' or 'expired'
     */
    public static function checkToken($secret, $token, $idPost, $minSeconds, $maxSeconds, $now = null)
    {
        $now = $now === null ? time() : (int) $now;
        $parts = explode('.', (string) $token);
        if (count($parts) !== 3 || (int) $parts[0] !== (int) $idPost || !ctype_digit($parts[1])) {
            return 'invalid';
        }
        $expected = substr(hash_hmac('sha256', $parts[0] . '.' . $parts[1], (string) $secret), 0, 32);
        if (!self::equals($expected, $parts[2])) {
            return 'invalid';
        }
        $age = $now - (int) $parts[1];
        if ($age < (int) $minSeconds) {
            return 'too_fast';
        }
        if ($age > (int) $maxSeconds) {
            return 'expired';
        }

        return '';
    }

    /**
     * Constant-time string comparison (hash_equals is PHP 5.6+).
     *
     * @param string $a
     * @param string $b
     *
     * @return bool
     */
    public static function equals($a, $b)
    {
        if (function_exists('hash_equals')) {
            return hash_equals((string) $a, (string) $b);
        }
        $a = (string) $a;
        $b = (string) $b;
        if (strlen($a) !== strlen($b)) {
            return false;
        }
        $r = 0;
        for ($i = 0, $n = strlen($a); $i < $n; ++$i) {
            $r |= ord($a[$i]) ^ ord($b[$i]);
        }

        return $r === 0;
    }

    /**
     * Random hex string.
     *
     * @param int $bytes
     *
     * @return string
     */
    public static function randomHex($bytes)
    {
        $bytes = max(8, (int) $bytes);
        if (function_exists('openssl_random_pseudo_bytes')) {
            return bin2hex(openssl_random_pseudo_bytes($bytes));
        }
        $out = '';
        while (strlen($out) < $bytes * 2) {
            $out .= sha1(uniqid(mt_rand(), true));
        }

        return substr($out, 0, $bytes * 2);
    }

    /**
     * Hash of the visitor address kept with a comment for rate limiting. The
     * address itself is never stored.
     *
     * @param string $ip
     * @param string $secret
     *
     * @return string
     */
    public static function ipHash($ip, $secret)
    {
        return substr(hash_hmac('sha256', (string) $ip, (string) $secret), 0, 40);
    }

    /**
     * Escapes the LIKE wildcards of a search term (the caller still applies pSQL).
     *
     * @param string $term
     *
     * @return string
     */
    public static function likeEscape($term)
    {
        return addcslashes((string) $term, '%_\\');
    }

    /**
     * Splits a search query into at most 6 words of 2+ characters.
     *
     * @param string $query
     *
     * @return string[]
     */
    public static function searchWords($query)
    {
        $words = array();
        foreach (preg_split('/\s+/u', trim(strip_tags((string) $query))) as $w) {
            if (self::length($w) >= 2 && !in_array($w, $words, true)) {
                $words[] = self::cut($w, 64);
            }
            if (count($words) >= 6) {
                break;
            }
        }

        return $words;
    }
}
