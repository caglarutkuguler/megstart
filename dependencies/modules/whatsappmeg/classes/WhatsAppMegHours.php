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
 * Working hours typed as text ("09:00-13:00, 14:00-18:00") and the schedule the browser checks.
 *
 * A day is a list of ranges. A range that ends before it starts runs past midnight into the next day.
 * A schedule is keyed by the JavaScript day number (0 = Sunday) and holds minute ranges; the end of a
 * range past midnight is above 1440.
 */
class WhatsAppMegHours
{
    /** @var array Day key => JavaScript day number */
    public static $days = array('mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 0);

    /**
     * Minute ranges of one day text, or null when the text cannot be read.
     * An empty text, "closed" or "off" is a closed day (an empty list).
     *
     * @param string $text
     *
     * @return array|null
     */
    public static function parseDay($text)
    {
        $text = strtolower(trim((string) $text));
        if ($text === '' || in_array($text, array('closed', 'off'), true)) {
            return array();
        }
        if (in_array($text, array('24h', '24/7', 'all day', 'open'), true)) {
            return array(array(0, 1440));
        }
        $ranges = array();
        $parts = preg_split('/\s*[,;]\s*/', $text);
        foreach ($parts ? $parts : array() as $part) {
            $range = self::parseRange($part);
            if ($range === null) {
                return null;
            }
            $ranges[] = $range;
        }

        return $ranges;
    }

    /**
     * Schedule for the browser from the seven day texts (keys mon to sun). A day that cannot be read is closed.
     *
     * @param array $dayTexts
     *
     * @return array
     */
    public static function schedule(array $dayTexts)
    {
        $schedule = array();
        foreach (self::$days as $key => $number) {
            $parsed = self::parseDay(isset($dayTexts[$key]) ? $dayTexts[$key] : '');
            $schedule[$number] = $parsed === null ? array() : $parsed;
        }
        ksort($schedule);

        return $schedule;
    }

    /**
     * Day keys whose text cannot be read.
     *
     * @param array $dayTexts
     *
     * @return array
     */
    public static function invalidDays(array $dayTexts)
    {
        $bad = array();
        foreach (array_keys(self::$days) as $key) {
            if (self::parseDay(isset($dayTexts[$key]) ? $dayTexts[$key] : '') === null) {
                $bad[] = $key;
            }
        }

        return $bad;
    }

    /**
     * True when no day has an open range.
     *
     * @param array $schedule
     *
     * @return bool
     */
    public static function isAlwaysClosed(array $schedule)
    {
        foreach ($schedule as $ranges) {
            if ($ranges) {
                return false;
            }
        }

        return true;
    }

    /**
     * Day text in one fixed form, for saving. An unreadable text is returned as it was typed.
     *
     * @param string $text
     *
     * @return string
     */
    public static function normalizeText($text)
    {
        $ranges = self::parseDay($text);
        if ($ranges === null) {
            return trim((string) $text);
        }
        $parts = array();
        foreach ($ranges as $range) {
            $to = $range[1] % 1440 === 0 && $range[1] > 0 ? 1440 : $range[1] % 1440;
            $parts[] = self::clock($range[0]) . '-' . self::clock($to);
        }

        return implode(', ', $parts);
    }

    /**
     * @param string $part
     *
     * @return array|null
     */
    protected static function parseRange($part)
    {
        if (!preg_match('/^(\d{1,2})(?::(\d{2}))?\s*-\s*(\d{1,2})(?::(\d{2}))?$/', trim($part), $m)) {
            return null;
        }
        $fromMinutes = isset($m[2]) ? (int) $m[2] : 0;
        $toMinutes = isset($m[4]) ? (int) $m[4] : 0;
        $from = (int) $m[1] * 60 + $fromMinutes;
        $to = (int) $m[3] * 60 + $toMinutes;
        if ($fromMinutes > 59 || $toMinutes > 59 || $from >= 1440 || $to > 1440 || $to === $from) {
            return null;
        }
        if ($to < $from) {
            $to += 1440;
        }

        return array($from, $to);
    }

    /**
     * @param int $minutes
     *
     * @return string
     */
    protected static function clock($minutes)
    {
        return sprintf('%02d:%02d', (int) floor($minutes / 60), $minutes % 60);
    }
}
