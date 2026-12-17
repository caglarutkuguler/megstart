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
 * The rules of the setup wizard: its steps and the checks on what the merchant
 * types. Pure string and array work, no PrestaShop calls, so
 * tests/WizardTest.php can run it on its own.
 */
class MtsWizard
{
    const FEATURED_MIN = 1;
    const FEATURED_MAX = 24;
    const FAQ_MIN = 1;
    const FAQ_MAX = 20;
    const TITLE_MAX = 120;
    const TEXT_MAX = 600;

    /**
     * @return string[] step names in the order the wizard shows them
     */
    public static function steps()
    {
        return ['scheme', 'modules', 'settings', 'home', 'connect', 'summary'];
    }

    /**
     * @return string the given step when the wizard has it, else the first step
     */
    public static function step($value)
    {
        $steps = self::steps();

        return is_string($value) && in_array($value, $steps, true) ? $value : $steps[0];
    }

    /**
     * @return string the step after the given one; the last step follows itself
     */
    public static function next($step)
    {
        $steps = self::steps();
        $at = array_search(self::step($step), $steps, true);

        return $steps[min($at + 1, count($steps) - 1)];
    }

    /**
     * @return int|null the whole number when it lies inside the range, else null
     */
    public static function wholeNumber($value, $min, $max)
    {
        $value = is_scalar($value) ? trim((string) $value) : '';
        if ($value === '' || !ctype_digit($value) || strlen($value) > 9) {
            return null;
        }
        $number = (int) $value;

        return $number >= $min && $number <= $max ? $number : null;
    }

    /**
     * A WhatsApp number in digits only. Same rule as the WhatsApp Chat module: 7 to
     * 15 digits, no leading zero; "00" in front counts as "+", and a single
     * leading zero is replaced by the country code when one is given.
     *
     * @return string the digits, '' when the number cannot be used
     */
    public static function phoneDigits($raw, $country)
    {
        $raw = is_scalar($raw) ? trim((string) $raw) : '';
        if ($raw === '') {
            return '';
        }
        $international = substr($raw, 0, 1) === '+';
        $digits = (string) preg_replace('/\D+/', '', $raw);
        $country = ltrim((string) preg_replace('/\D+/', '', is_scalar($country) ? (string) $country : ''), '0');
        if (!$international && substr($digits, 0, 2) === '00') {
            $digits = substr($digits, 2);
        } elseif (!$international && $country !== '' && substr($digits, 0, 1) === '0') {
            $digits = $country . substr($digits, 1);
        }

        return preg_match('/^[1-9][0-9]{6,14}$/', $digits) ? $digits : '';
    }

    /**
     * @return string[]|null the trimmed addresses of a comma separated list; null when it is empty or one is not an address
     */
    public static function emails($raw)
    {
        $out = [];
        foreach (explode(',', is_scalar($raw) ? (string) $raw : '') as $address) {
            $address = trim($address);
            if ($address === '') {
                continue;
            }
            if (strlen($address) > 254 || !preg_match('/^[^\s@<>"\',;]+@[^\s@<>"\',;]+\.[^\s@<>"\',;.]+$/', $address)) {
                return null;
            }
            $out[] = $address;
        }

        return $out ? $out : null;
    }

    /**
     * One line of plain text, cut to a length.
     */
    public static function line($value, $max)
    {
        $value = is_scalar($value) ? (string) $value : '';
        $value = trim((string) preg_replace('/\s+/u', ' ', strip_tags($value)));

        return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max);
    }

    /**
     * Plain text that may hold line breaks, cut to a length.
     */
    public static function paragraph($value, $max)
    {
        $value = is_scalar($value) ? (string) $value : '';
        $value = str_replace(["\r\n", "\r"], "\n", strip_tags($value));
        $lines = [];
        foreach (explode("\n", $value) as $one) {
            $one = trim((string) preg_replace('/[ \t]+/u', ' ', $one));
            if ($one !== '') {
                $lines[] = $one;
            }
        }
        $value = implode("\n", $lines);

        return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max);
    }

    /**
     * The home page opening text as the wizard writes it: a heading and one
     * paragraph, everything escaped.
     *
     * @return string '' when both parts are empty
     */
    public static function openingHtml($title, $text)
    {
        $title = self::line($title, self::TITLE_MAX);
        $text = self::paragraph($text, self::TEXT_MAX);
        $html = '';
        if ($title !== '') {
            $html .= '<h2>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2>';
        }
        if ($text !== '') {
            $html .= '<p>' . str_replace("\n", '<br>', htmlspecialchars($text, ENT_QUOTES, 'UTF-8')) . '</p>';
        }

        return $html;
    }

    /**
     * Reads back a text this wizard wrote.
     *
     * @return array|null ['title' => ..., 'text' => ...]; null when the text has another shape, so it was written elsewhere
     */
    public static function openingParts($html)
    {
        $html = is_scalar($html) ? trim((string) $html) : '';
        if ($html === '') {
            return ['title' => '', 'text' => ''];
        }
        if (!preg_match('#^(?:<h2>([^<]*)</h2>)?\s*(?:<p>((?:[^<]|<br\s*/?>)*)</p>)?$#', $html, $m)) {
            return null;
        }
        $title = isset($m[1]) ? $m[1] : '';
        $text = isset($m[2]) ? (string) preg_replace('#<br\s*/?>#', "\n", $m[2]) : '';

        return [
            'title' => html_entity_decode($title, ENT_QUOTES, 'UTF-8'),
            'text' => html_entity_decode($text, ENT_QUOTES, 'UTF-8'),
        ];
    }

    /**
     * Order of the home page blocks after one was added: the wanted ones
     * first, in the given order, then every other block as it stood.
     *
     * @param string[] $current module names in their present order
     * @param string[] $wanted module names in the order they should lead
     *
     * @return string[]
     */
    public static function homeOrder(array $current, array $wanted)
    {
        $out = [];
        foreach ($wanted as $name) {
            if (in_array($name, $current, true) && !in_array($name, $out, true)) {
                $out[] = $name;
            }
        }
        foreach ($current as $name) {
            if (!in_array($name, $out, true)) {
                $out[] = $name;
            }
        }

        return $out;
    }
}
