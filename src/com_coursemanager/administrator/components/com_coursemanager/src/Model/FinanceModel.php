<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Model;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Yearly financial overview (PRD §14 "Finanzübersicht", "Kursreihen").
 *
 * Amounts use the price stored with each booking (fallback: price of the date). Two views:
 * - MODE_START: dates starting in the year; expected = confirmed bookings, paid = bookings with paid date,
 *   refunds = all refunds of these dates.
 * - MODE_PAYMENT (cash basis): payments with paid date in the year, refunds with refund date in the year,
 *   for any date. Costs have no payment date and always belong to the year the date starts.
 * Result = paid − refunds − costs. Costs "per session" count once per active session (single date = 1).
 */
class FinanceModel extends BaseDatabaseModel
{
    public const MODE_START   = 'start';
    public const MODE_PAYMENT = 'payment';

    /**
     * Figure columns of a view: key → [language key, is money]. Shared by the table and the CSV export.
     *
     * @return array<string, array{0: string, 1: bool}>
     */
    public static function columns(string $mode): array
    {
        $columns = [
            'confirmed'       => ['COM_COURSEMANAGER_FINANCE_COL_CONFIRMED', false],
            'paid'            => ['COM_COURSEMANAGER_FINANCE_COL_PAID', false],
            'income_expected' => ['COM_COURSEMANAGER_FINANCE_COL_EXPECTED', true],
            'income_paid'     => ['COM_COURSEMANAGER_FINANCE_COL_INCOME_PAID', true],
            'income_open'     => ['COM_COURSEMANAGER_FINANCE_COL_OPEN', true],
            'refunds'         => ['COM_COURSEMANAGER_FINANCE_COL_REFUNDS', true],
            'costs'           => ['COM_COURSEMANAGER_FINANCE_COL_COSTS', true],
            'result'          => ['COM_COURSEMANAGER_FINANCE_COL_RESULT', true],
        ];

        if ($mode === self::MODE_PAYMENT) {
            unset($columns['confirmed'], $columns['income_expected'], $columns['income_open']);
        }

        return $columns;
    }

    /**
     * Years that have dates or payments, newest first; always contains the current year.
     *
     * @return list<int>
     */
    public function getYears(): array
    {
        $db    = $this->getDatabase();
        $years = [];

        foreach ([['start_at', '#__coursemanager_dates'], ['paid_at', '#__coursemanager_bookings'], ['refunded_at', '#__coursemanager_bookings']] as [$column, $table]) {
            $years = array_merge($years, array_map('intval', $db->setQuery(
                $db->createQuery()
                    ->select('DISTINCT YEAR(' . $db->quoteName($column) . ')')
                    ->from($db->quoteName($table))
                    ->where($db->quoteName($column) . ' IS NOT NULL')
            )->loadColumn()));
        }

        $years[] = (int) Factory::getDate('now', $this->timezone())->format('Y', true);
        $years   = array_values(array_unique($years));
        rsort($years);

        return $years;
    }

    /**
     * One row per date of the year (see class comment for the two views).
     *
     * @return list<object>
     */
    public function getRows(int $year, string $mode = self::MODE_START): array
    {
        $db        = $this->getDatabase();
        $tz        = $this->timezone();
        $fromAt    = Factory::getDate($year . '-01-01 00:00:00', $tz)->toSql();
        $toAt      = Factory::getDate(($year + 1) . '-01-01 00:00:00', $tz)->toSql();
        $from      = ':from_at';
        $to        = ':to_at';
        $payment   = $mode === self::MODE_PAYMENT;
        $confirmedValue = BookingStatus::Confirmed->value;
        $activeValue    = 'active';
        $confirmed = ':confirmed';
        $price     = 'COALESCE(' . $db->quoteName('b.price') . ', ' . $db->quoteName('d.price') . ', 0)';
        $inYear    = static fn (string $column): string => $db->quoteName($column) . ' >= ' . $from . ' AND ' . $db->quoteName($column) . ' < ' . $to;

        $bookings = static fn (string $select, string $condition): string => '(SELECT ' . $select . ' FROM ' . $db->quoteName('#__coursemanager_bookings', 'b')
            . ' WHERE ' . $db->quoteName('b.date_id') . ' = ' . $db->quoteName('d.id') . ' AND ' . $condition . ')';
        $costs = static fn (int $perSession): string => '(SELECT COALESCE(SUM(' . $db->quoteName('k.amount') . '), 0) FROM ' . $db->quoteName('#__coursemanager_date_costs', 'k')
            . ' WHERE ' . $db->quoteName('k.date_id') . ' = ' . $db->quoteName('d.id') . ' AND ' . $db->quoteName('k.per_session') . ' = ' . $perSession . ')';
        $sessions = static fn (bool $activeOnly): string => '(SELECT COUNT(*) FROM ' . $db->quoteName('#__coursemanager_date_sessions', 's')
            . ' WHERE ' . $db->quoteName('s.date_id') . ' = ' . $db->quoteName('d.id')
            . ($activeOnly ? ' AND ' . $db->quoteName('s.status') . ' = ' . ':active' : '') . ')';

        $paidCondition   = $db->quoteName('b.paid_at') . ' IS NOT NULL' . ($payment ? ' AND ' . $inYear('b.paid_at') : '');
        $refundCondition = $db->quoteName('b.refund_amount') . ' IS NOT NULL' . ($payment ? ' AND ' . $inYear('b.refunded_at') : '');

        $query = $db->createQuery()
            ->select([
                $db->quoteName('d.id'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('d.status'),
                $db->quoteName('d.location'),
                'COALESCE(' . $db->quoteName('d.price') . ', 0) AS ' . $db->quoteName('price'),
                $db->quoteName('c.title', 'course_title'),
                '(' . $inYear('d.start_at') . ') AS ' . $db->quoteName('starts_in_year'),
                $bookings('COUNT(*)', $db->quoteName('b.status') . ' = ' . $confirmed) . ' AS ' . $db->quoteName('confirmed'),
                $bookings('COUNT(*)', $paidCondition) . ' AS ' . $db->quoteName('paid'),
                $bookings('COALESCE(SUM(' . $price . '), 0)', $db->quoteName('b.status') . ' = ' . $confirmed) . ' AS ' . $db->quoteName('income_expected'),
                $bookings('COALESCE(SUM(' . $price . '), 0)', $paidCondition) . ' AS ' . $db->quoteName('income_gross'),
                $bookings('COALESCE(SUM(' . $price . '), 0)', $db->quoteName('b.status') . ' = ' . $confirmed . ' AND ' . $db->quoteName('b.paid_at') . ' IS NULL') . ' AS ' . $db->quoteName('income_open'),
                $bookings('COALESCE(SUM(' . $db->quoteName('b.refund_amount') . '), 0)', $refundCondition) . ' AS ' . $db->quoteName('refunds'),
                $costs(0) . ' AS ' . $db->quoteName('costs_once'),
                $costs(1) . ' AS ' . $db->quoteName('costs_per_session'),
                $sessions(false) . ' AS ' . $db->quoteName('sessions_total'),
                $sessions(true) . ' AS ' . $db->quoteName('sessions_active'),
            ])
            ->from($db->quoteName('#__coursemanager_dates', 'd'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->order($db->quoteName('d.start_at') . ' ASC');

        if ($payment) {
            $query->where('(' . $inYear('d.start_at')
                . ' OR EXISTS ' . $bookings('1', $inYear('b.paid_at'))
                . ' OR EXISTS ' . $bookings('1', $db->quoteName('b.refund_amount') . ' IS NOT NULL AND ' . $inYear('b.refunded_at')) . ')');
        } else {
            $query->where($inYear('d.start_at'));
        }

        // The values are bound (prepared statement); a placeholder may occur several times in the SQL.
        $query->bind(':from_at', $fromAt)
            ->bind(':to_at', $toAt)
            ->bind(':confirmed', $confirmedValue)
            ->bind(':active', $activeValue);

        $now  = Factory::getDate()->toUnix();
        $rows = $db->setQuery($query)->loadObjectList() ?: [];

        foreach ($rows as $row) {
            $row->price           = (float) $row->price;
            $row->confirmed       = (int) $row->confirmed;
            $row->paid            = (int) $row->paid;
            $row->starts_in_year  = (bool) $row->starts_in_year;
            $row->sessions_total  = (int) $row->sessions_total;
            $row->sessions_active = (int) $row->sessions_active;
            $row->is_series       = $row->sessions_total > 0;
            $units                = $row->is_series ? $row->sessions_active : 1;
            // Costs belong to the year the date starts, also in the payment view.
            $row->costs           = $row->starts_in_year ? (float) $row->costs_once + $units * (float) $row->costs_per_session : 0.0;
            $row->refunds         = (float) $row->refunds;
            $row->income_expected = (float) $row->income_expected;
            $row->income_open     = (float) $row->income_open;
            $row->income_paid     = (float) $row->income_gross - $row->refunds;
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
            'dates' => 0, 'held' => 0, 'confirmed' => 0, 'paid' => 0,
            'income_expected' => 0.0, 'income_paid' => 0.0, 'income_open' => 0.0, 'refunds' => 0.0, 'costs' => 0.0, 'result' => 0.0,
        ];

        foreach ($rows as $row) {
            // In the payment view rows of other years can appear (payments only): they are no dates of this year.
            $totals->dates += $row->starts_in_year ? 1 : 0;
            $totals->held  += $row->starts_in_year && $row->held ? 1 : 0;

            foreach (['confirmed', 'paid', 'income_expected', 'income_paid', 'income_open', 'refunds', 'costs', 'result'] as $key) {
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
