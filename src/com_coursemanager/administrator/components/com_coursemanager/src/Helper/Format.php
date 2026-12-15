<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;

/**
 * Display formats of PRD §3.2. Input values are UTC (database), output is in the user's timezone.
 */
final class Format
{
    public const DATETIME = 'd.m.Y H:i';

    /**
     * "dd.mm.yyyy HH:ii", or "dd.mm.yyyy HH:ii-HH:ii" if start and end are on the same day.
     * Without end only the start. Empty start → "-".
     */
    public static function dateRange(?string $startUtc, ?string $endUtc = null): string
    {
        if (empty($startUtc)) {
            return '-';
        }

        $start = HTMLHelper::_('date', $startUtc, self::DATETIME);

        if (empty($endUtc)) {
            return $start;
        }

        if (HTMLHelper::_('date', $startUtc, 'Y-m-d') === HTMLHelper::_('date', $endUtc, 'Y-m-d')) {
            return $start . '-' . HTMLHelper::_('date', $endUtc, 'H:i');
        }

        return $start;
    }

    public static function dateTime(?string $utc): string
    {
        return empty($utc) ? '-' : HTMLHelper::_('date', $utc, self::DATETIME);
    }

    /**
     * "12.50 EUR", "-" if empty.
     */
    public static function price(int|float|string|null $price): string
    {
        if ($price === null || $price === '') {
            return '-';
        }

        return number_format((float) $price, 2, '.', '') . ' EUR';
    }

    /**
     * Plain-text preview of HTML, cut to $length characters plus "…".
     */
    public static function preview(?string $html, int $length = 120): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        if (mb_strlen($text) <= $length) {
            return $text;
        }

        return mb_substr($text, 0, $length) . '…';
    }
}
