<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Model;

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Yearly financial overview (PRD §14 "Finanzübersicht").
 *
 * Expected income = confirmed bookings × date price; paid income = bookings with paid date × date price;
 * result = paid income − costs of the date.
 */
class FinanceModel extends BaseDatabaseModel
{
    /**
     * Years that have dates, newest first; always contains the current year.
     *
     * @return list<int>
     */
    public function getYears(): array
    {
        $db    = $this->getDatabase();
        $years = array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT YEAR(' . $db->quoteName('start_at') . ')')
                ->from($db->quoteName('#__coursemanager_dates'))
        )->loadColumn());

        $years[] = (int) Factory::getDate('now', $this->timezone())->format('Y', true);
        $years   = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    /**
     * One row per date starting in the given year (local time).
     *
     * @return list<object>
     */
    public function getRows(int $year): array
    {
        $db        = $this->getDatabase();
        $tz        = $this->timezone();
        $from      = Factory::getDate($year . '-01-01 00:00:00', $tz)->toSql();
        $to        = Factory::getDate(($year + 1) . '-01-01 00:00:00', $tz)->toSql();
        $confirmed = $db->quote(BookingStatus::Confirmed->value);

        $count = static fn (string $condition): string => '(SELECT COUNT(*) FROM ' . $db->quoteName('#__coursemanager_bookings', 'b')
            . ' WHERE ' . $db->quoteName('b.date_id') . ' = ' . $db->quoteName('d.id') . ' AND ' . $condition . ')';

        $query = $db->createQuery()
            ->select([
                $db->quoteName('d.id'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('d.status'),
                $db->quoteName('d.location'),
                'COALESCE(' . $db->quoteName('d.price') . ', 0) AS ' . $db->quoteName('price'),
                $db->quoteName('c.title', 'course_title'),
                $count($db->quoteName('b.status') . ' = ' . $confirmed) . ' AS ' . $db->quoteName('confirmed'),
                $count($db->quoteName('b.paid_at') . ' IS NOT NULL') . ' AS ' . $db->quoteName('paid'),
                $count($db->quoteName('b.status') . ' = ' . $confirmed . ' AND ' . $db->quoteName('b.paid_at') . ' IS NULL') . ' AS ' . $db->quoteName('unpaid'),
                '(SELECT COALESCE(SUM(' . $db->quoteName('k.amount') . '), 0) FROM ' . $db->quoteName('#__coursemanager_date_costs', 'k')
                    . ' WHERE ' . $db->quoteName('k.date_id') . ' = ' . $db->quoteName('d.id') . ') AS ' . $db->quoteName('costs'),
            ])
            ->from($db->quoteName('#__coursemanager_dates', 'd'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->where($db->quoteName('d.start_at') . ' >= :from')
            ->where($db->quoteName('d.start_at') . ' < :to')
            ->order($db->quoteName('d.start_at') . ' ASC')
            ->bind(':from', $from)
            ->bind(':to', $to);

        $now  = Factory::getDate()->toUnix();
        $rows = $db->setQuery($query)->loadObjectList() ?: [];

        foreach ($rows as $row) {
            $row->price           = (float) $row->price;
            $row->confirmed       = (int) $row->confirmed;
            $row->paid            = (int) $row->paid;
            $row->unpaid          = (int) $row->unpaid;
            $row->costs           = (float) $row->costs;
            $row->income_expected = $row->confirmed * $row->price;
            $row->income_paid     = $row->paid * $row->price;
            $row->income_open     = $row->unpaid * $row->price;
            $row->result          = $row->income_paid - $row->costs;
            // Held = start has passed and not cancelled ("inactive" only hides a date; legacy data marked past dates that way).
            $row->held            = $row->status !== 'cancelled' && Factory::getDate($row->start_at)->toUnix() < $now;
        }

        return $rows;
    }

    /**
     * @param list<object> $rows
     */
    public function getTotals(array $rows): object
    {
        $totals = (object) [
            'dates' => \count($rows), 'held' => 0, 'confirmed' => 0, 'paid' => 0,
            'income_expected' => 0.0, 'income_paid' => 0.0, 'income_open' => 0.0, 'costs' => 0.0, 'result' => 0.0,
        ];

        foreach ($rows as $row) {
            $totals->held += $row->held ? 1 : 0;

            foreach (['confirmed', 'paid', 'income_expected', 'income_paid', 'income_open', 'costs', 'result'] as $key) {
                $totals->$key += $row->$key;
            }
        }

        return $totals;
    }

    private function timezone(): string
    {
        $app = Factory::getApplication();

        return (string) $app->getIdentity()->getParam('timezone', $app->get('offset', 'UTC'));
    }
}
