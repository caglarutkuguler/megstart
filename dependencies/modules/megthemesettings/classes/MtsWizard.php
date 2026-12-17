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
     * The home page opening text as the wizard writes it: a heading and a
     * text. Both may hold HTML; MtsHtml keeps the allowed tags and nothing else.
     *
     * @return string|null '' when both parts are empty; null when a part is longer than allowed
     */
    public static function openingHtml($title, $text)
    {
        $title = MtsHtml::heading($title);
        $text = MtsHtml::text($text);
        if (strlen($title) > MtsHtml::HEADING_MAX || strlen($text) > MtsHtml::TEXT_MAX) {
            return null;
        }

        return ($title !== '' ? '<h2>' . $title . '</h2>' : '') . $text;
    }

    /**
     * Reads a stored opening text back into the two fields.
     *
     * @return array|null ['title' => ..., 'text' => ...]; null when the text holds markup the wizard
     *                    would not write (pictures, classes, styles), so it was written elsewhere
     */
    public static function openingParts($html)
    {
        $html = is_scalar($html) ? trim((string) $html) : '';
        if ($html === '') {
            return ['title' => '', 'text' => ''];
        }
        $title = '';
        $rest = $html;
        if (preg_match('#^<h2>(.*?)</h2>(.*)$#s', $html, $m)) {
            $title = $m[1];
            $rest = $m[2];
        }
        $title = MtsHtml::heading($title);
        if (MtsHtml::removedSomething()) {
            return null;
        }
        $text = MtsHtml::text($rest);
        if (MtsHtml::removedSomething()) {
            return null;
        }
        // One plain paragraph is shown as plain lines.
        if (preg_match('#^<p>((?:[^<]|<br>)*)</p>$#', $text, $m)) {
            $text = str_replace('<br>', "\n", $m[1]);
        }

        return ['title' => $title, 'text' => $text];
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
