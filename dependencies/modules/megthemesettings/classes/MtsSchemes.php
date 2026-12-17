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
 * The colour schemes of each MEG theme. Pure data and string building, no
 * PrestaShop calls, so tests/SchemesTest.php can run it on its own.
 */
class MtsSchemes
{
    /**
     * @return array theme name => [scheme name => [role => hex]]; the first scheme is the default
     */
    public static function all()
    {
        return [
            'megstart' => [
                'market' => ['ink' => '#1E2A2F', 'primary' => '#0B6E5B', 'pop' => '#FFC53D', 'tint' => '#E7F1EE'],
                'harbour' => ['ink' => '#14213D', 'primary' => '#1B3A6B', 'pop' => '#FF8A65', 'tint' => '#E8EEF6'],
                'violet' => ['ink' => '#231B3A', 'primary' => '#4B3FA7', 'pop' => '#FFB84D', 'tint' => '#ECEAF8'],
            ],
        ];
    }

    /**
     * @return bool whether megthemesettings knows this theme
     */
    public static function isMegTheme($theme)
    {
        $all = self::all();

        return isset($all[(string) $theme]);
    }

    /**
     * @return string[] scheme names of a theme, default first
     */
    public static function names($theme)
    {
        $all = self::all();

        return isset($all[(string) $theme]) ? array_keys($all[(string) $theme]) : [];
    }

    /**
     * @return array scheme name => [role => hex] of a theme, default first; only well-formed colours
     */
    public static function colours($theme)
    {
        $all = self::all();
        $out = [];
        foreach (isset($all[(string) $theme]) ? $all[(string) $theme] : [] as $name => $roles) {
            foreach ($roles as $role => $hex) {
                if (preg_match('/^[a-z]{1,16}$/', $role) && preg_match('/^#[0-9A-Fa-f]{6}$/', $hex)) {
                    $out[$name][$role] = $hex;
                }
            }
        }

        return $out;
    }

    /**
     * @return string the given scheme when the theme has it, else the theme's default, '' for an unknown theme
     */
    public static function resolve($theme, $scheme)
    {
        $names = self::names($theme);
        if (!$names) {
            return '';
        }

        return in_array((string) $scheme, $names, true) ? (string) $scheme : $names[0];
    }

    /**
     * @return string a ":root{--meg-ink:#...;--meg-ink-rgb:r,g,b;...}" rule, '' for an unknown theme
     */
    public static function css($theme, $scheme)
    {
        $scheme = self::resolve($theme, $scheme);
        if ($scheme === '') {
            return '';
        }
        $all = self::all();
        $out = '';
        foreach ($all[(string) $theme][$scheme] as $role => $hex) {
            if (preg_match('/^[a-z]{1,16}$/', $role) && preg_match('/^#[0-9A-Fa-f]{6}$/', $hex)) {
                $out .= '--meg-' . $role . ':' . $hex . ';';
                // The same colour as "r,g,b", for rules that need rgba().
                $out .= '--meg-' . $role . '-rgb:' . implode(',', array_map('hexdec', str_split(substr($hex, 1), 2))) . ';';
            }
        }

        return ':root{' . $out . '}';
    }
}
