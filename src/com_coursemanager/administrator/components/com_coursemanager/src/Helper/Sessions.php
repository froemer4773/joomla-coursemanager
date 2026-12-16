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

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Sessions of a course series: a date with sessions is booked as a whole.
 * All datetimes in the database are UTC; rules and form values use the user's timezone.
 */
final class Sessions
{
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * Upper limit of sessions per series (protects against a mistyped rule).
     */
    public const MAX_SESSIONS = 200;

    private const WEEKDAYS = [1 => 'MONDAY', 2 => 'TUESDAY', 3 => 'WEDNESDAY', 4 => 'THURSDAY', 5 => 'FRIDAY', 6 => 'SATURDAY', 7 => 'SUNDAY'];

    /**
     * Sessions of the given dates, ordered by start.
     *
     * @param list<int> $dateIds
     *
     * @return array<int, list<object>> date id → sessions (id, date_id, start_at, end_at, status, note)
     */
    public static function forDates(DatabaseInterface $db, array $dateIds): array
    {
        $dateIds = array_values(array_unique(array_filter(array_map('intval', $dateIds))));

        if (!$dateIds) {
            return [];
        }

        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'date_id', 'start_at', 'end_at', 'status', 'note']))
            ->from($db->quoteName('#__coursemanager_date_sessions'))
            ->whereIn($db->quoteName('date_id'), $dateIds, ParameterType::INTEGER)
            ->order($db->quoteName('start_at') . ' ASC')
            ->order($db->quoteName('id') . ' ASC');

        $result = [];

        foreach ($db->setQuery($query)->loadObjectList() ?: [] as $row) {
            $result[(int) $row->date_id][] = $row;
        }

        return $result;
    }

    /**
     * @param list<object> $sessions
     *
     * @return list<object>
     */
    public static function active(array $sessions): array
    {
        return array_values(array_filter($sessions, static fn (object $s): bool => $s->status !== self::STATUS_CANCELLED));
    }

    /**
     * Display data of a series; null for a single date (no sessions).
     *
     * @param list<object> $sessions
     *
     * @return object{count: int, cancelled: int, pattern: string, period: string}|null
     */
    public static function summary(array $sessions): ?object
    {
        if (!$sessions) {
            return null;
        }

        $active = self::active($sessions);
        $first  = $active[0] ?? $sessions[0];
        $last   = $active ? $active[\count($active) - 1] : $sessions[\count($sessions) - 1];

        return (object) [
            'count'     => \count($active),
            'cancelled' => \count($sessions) - \count($active),
            'pattern'   => self::pattern($active),
            'period'    => Format::date($first->start_at) . ' – ' . Format::date($last->start_at),
        ];
    }

    /**
     * "every Monday, 18:00–19:30" if all active sessions share weekday(s) and times, otherwise "".
     *
     * @param list<object> $active
     */
    public static function pattern(array $active): string
    {
        if (!$active) {
            return '';
        }

        $days  = [];
        $times = [];

        foreach ($active as $session) {
            $days[(int) HTMLHelper::_('date', $session->start_at, 'N')] = true;
            $timeFormat = Text::_('COM_COURSEMANAGER_TIME_FORMAT');
            $times[HTMLHelper::_('date', $session->start_at, $timeFormat) . ($session->end_at ? '–' . HTMLHelper::_('date', $session->end_at, $timeFormat) : '')] = true;
        }

        if (\count($times) !== 1 || \count($days) > 3) {
            return '';
        }

        ksort($days);
        $names = array_map(static fn (int $day): string => Text::_(self::WEEKDAYS[$day]), array_keys($days));
        $last  = array_pop($names);
        $list  = $names ? implode(', ', $names) . ' ' . Text::_('COM_COURSEMANAGER_SERIES_AND') . ' ' . $last : $last;

        return Text::sprintf('COM_COURSEMANAGER_SERIES_PATTERN', $list, array_key_first($times));
    }

    /**
     * weekday, date and time for one session (e.g. "Mon 2027-01-12 18:00-19:30").
     */
    public static function label(object $session): string
    {
        return HTMLHelper::_('date', $session->start_at, 'D') . ' ' . Format::dateRange($session->start_at, $session->end_at);
    }

    /**
     * Sessions of a rule, as UTC datetimes. Each start is built in the given timezone first, so
     * "Monday 18:00" stays 18:00 across daylight saving changes.
     *
     * @param array{weekdays?: mixed, time_start?: string, time_end?: string, from?: string, until?: string, interval?: mixed, exceptions?: string} $rule
     *
     * @return list<array{start_at: string, end_at: string|null}>
     *
     * @throws \InvalidArgumentException with a language key
     */
    public static function generate(array $rule, string $timezone): array
    {
        $tz       = new \DateTimeZone($timezone);
        $weekdays = array_values(array_intersect(array_map('intval', (array) ($rule['weekdays'] ?? [])), array_keys(self::WEEKDAYS)));
        $start    = self::time((string) ($rule['time_start'] ?? ''));
        $end      = self::time((string) ($rule['time_end'] ?? ''));
        $from     = self::day((string) ($rule['from'] ?? ''), $tz);
        $until    = self::day((string) ($rule['until'] ?? ''), $tz);
        $interval = max(1, min(4, (int) ($rule['interval'] ?? 1)));

        if (!$weekdays || $start === null || $from === null || $until === null) {
            throw new \InvalidArgumentException('COM_COURSEMANAGER_ERROR_RECURRENCE_INCOMPLETE');
        }

        if ($until < $from) {
            throw new \InvalidArgumentException('COM_COURSEMANAGER_ERROR_RECURRENCE_RANGE');
        }

        if ($end !== null && $end <= $start) {
            throw new \InvalidArgumentException('COM_COURSEMANAGER_ERROR_RECURRENCE_TIME');
        }

        $skip   = array_flip(self::exceptionDays((string) ($rule['exceptions'] ?? ''), $tz));
        $utc    = new \DateTimeZone('UTC');
        $week0  = $from->modify('monday this week');
        $result = [];

        for ($day = $from; $day <= $until; $day = $day->modify('+1 day')) {
            $week = intdiv((int) $week0->diff($day)->days, 7);

            if ($week % $interval !== 0 || !\in_array((int) $day->format('N'), $weekdays, true) || isset($skip[$day->format('Y-m-d')])) {
                continue;
            }

            if (\count($result) >= self::MAX_SESSIONS) {
                throw new \InvalidArgumentException('COM_COURSEMANAGER_ERROR_RECURRENCE_TOO_MANY');
            }

            $result[] = [
                'start_at' => $day->setTime($start[0], $start[1])->setTimezone($utc)->format('Y-m-d H:i:s'),
                'end_at'   => $end === null ? null : $day->setTime($end[0], $end[1])->setTimezone($utc)->format('Y-m-d H:i:s'),
            ];
        }

        if (!$result) {
            throw new \InvalidArgumentException('COM_COURSEMANAGER_ERROR_RECURRENCE_EMPTY');
        }

        return $result;
    }

    /**
     * Timezone of the current user (falls back to the site setting), like the "user_utc" filter.
     */
    public static function timezone(): string
    {
        $app = Factory::getApplication();

        return (string) ($app->getIdentity()?->getParam('timezone', $app->get('offset', 'UTC')) ?: $app->get('offset', 'UTC'));
    }

    /**
     * Local datetime of the form ("Y-m-d H:i[:s]") → UTC; null if empty or invalid.
     */
    public static function localToUtc(?string $local, string $timezone): ?string
    {
        $local = trim((string) $local);

        if ($local === '') {
            return null;
        }

        try {
            $date = new \DateTimeImmutable($local, new \DateTimeZone($timezone));
        } catch (\Exception) {
            return null;
        }

        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * UTC datetime → local "Y-m-d H:i:s" for the form; null if empty.
     */
    public static function utcToLocal(?string $utc, string $timezone): ?string
    {
        if (empty($utc)) {
            return null;
        }

        return (new \DateTimeImmutable($utc, new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone($timezone))->format('Y-m-d H:i:s');
    }

    /**
     * "18:30" → [18, 30]; null if invalid.
     *
     * @return array{0: int, 1: int}|null
     */
    private static function time(string $value): ?array
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})/', trim($value), $m) || (int) $m[1] > 23 || (int) $m[2] > 59) {
            return null;
        }

        return [(int) $m[1], (int) $m[2]];
    }

    /**
     * "2027-01-12[ …]" or "12.01.2027" → midnight of that day in the timezone; null if invalid.
     */
    private static function day(string $value, \DateTimeZone $tz): ?\DateTimeImmutable
    {
        $value = trim($value);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m)) {
            [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})/', $value, $m)) {
            [$y, $mo, $d] = [(int) $m[3], (int) $m[2], (int) $m[1]];
        } else {
            return null;
        }

        if (!checkdate($mo, $d, $y)) {
            return null;
        }

        return (new \DateTimeImmutable('now', $tz))->setDate($y, $mo, $d)->setTime(0, 0);
    }

    /**
     * Days ("Y-m-d") listed as exceptions: one per line or separated by commas/semicolons.
     *
     * @return list<string>
     */
    private static function exceptionDays(string $text, \DateTimeZone $tz): array
    {
        $days = [];

        foreach (preg_split('/[\s,;]+/', $text, -1, PREG_SPLIT_NO_EMPTY) as $token) {
            $day = self::day($token, $tz);

            if ($day !== null) {
                $days[] = $day->format('Y-m-d');
            }
        }

        return $days;
    }
}
