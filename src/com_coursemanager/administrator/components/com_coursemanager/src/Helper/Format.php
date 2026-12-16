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
use Joomla\CMS\Language\Text;

/**
 * Display formats. Input values are UTC (database), output is in the user's timezone.
 *
 * Date and time patterns come from Joomla's own language constants (DATE_FORMAT_LC4 date,
 * DATE_FORMAT_LC5 date and time), so they follow the language of the site. Only the time of day
 * has no core constant, it is COM_COURSEMANAGER_TIME_FORMAT.
 */
final class Format
{
    /**
     * Date and time in the language's format, or "date time-time" if start and end are on the same
     * day. Without end only the start. Empty start → "-".
     */
    public static function dateRange(?string $startUtc, ?string $endUtc = null): string
    {
        if (empty($startUtc)) {
            return '-';
        }

        $start = HTMLHelper::_('date', $startUtc, Text::_('DATE_FORMAT_LC5'));

        if (empty($endUtc)) {
            return $start;
        }

        if (HTMLHelper::_('date', $startUtc, 'Y-m-d') === HTMLHelper::_('date', $endUtc, 'Y-m-d')) {
            return $start . '-' . HTMLHelper::_('date', $endUtc, Text::_('COM_COURSEMANAGER_TIME_FORMAT'));
        }

        return $start;
    }

    public static function dateTime(?string $utc): string
    {
        return empty($utc) ? '-' : HTMLHelper::_('date', $utc, Text::_('DATE_FORMAT_LC5'));
    }

    /**
     * Date only, in the language's format. Empty value → "-".
     */
    public static function date(?string $utc): string
    {
        return empty($utc) ? '-' : HTMLHelper::_('date', $utc, Text::_('DATE_FORMAT_LC4'));
    }

    /**
     * Amount in EUR with the separators of the active language (core strings DECIMALS_SEPARATOR / THOUSANDS_SEPARATOR), "-" if empty.
     */
    public static function price(int|float|string|null $price): string
    {
        if ($price === null || $price === '') {
            return '-';
        }

        return number_format((float) $price, 2, Text::_('DECIMALS_SEPARATOR'), Text::_('THOUSANDS_SEPARATOR')) . ' EUR';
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
