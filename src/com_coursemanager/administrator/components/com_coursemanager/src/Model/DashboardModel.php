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

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\DatabaseQuery;
use Joomla\Database\ParameterType;
use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;

/**
 * Key figures and to-dos for the dashboard.
 *
 * Everything that counts places uses BookingStatus. Open payments and refunds look at all dates, the other
 * to-dos only at dates that have not started yet and are active.
 */
class DashboardModel extends BaseDatabaseModel
{
    /**
     * Number of days the "upcoming dates" list looks ahead.
     */
    public const UPCOMING_DAYS = 14;

    /**
     * Active dates that have not started yet, with place counts. Loaded once per request.
     *
     * @var list<object>|null
     */
    private ?array $futureDates = null;

    /**
     * @return array{
     *     courses_total: int, courses_active: int, dates_total: int, bookings_total: int,
     *     booked: int, capacity: int, utilization: ?int
     * }
     */
    public function getStats(): array
    {
        $db = $this->getDatabase();

        $query = $db->createQuery()
            ->select([
                'COUNT(*) AS ' . $db->quoteName('total'),
                'COALESCE(SUM(' . $db->quoteName('state') . ' = 1), 0) AS ' . $db->quoteName('active'),
            ])
            ->from($db->quoteName('#__coursemanager_courses'));
        $courses = $db->setQuery($query)->loadObject();

        $datesTotal = $this->countRows('#__coursemanager_dates');

        // Utilization of the dates to come (past dates would only dilute the figure).
        $booked   = 0;
        $capacity = 0;

        foreach ($this->futureDates() as $date) {
            if ((int) $date->max_participants > 0) {
                $capacity += (int) $date->max_participants;
                $booked   += min((int) $date->booked, (int) $date->max_participants);
            }
        }

        return [
            'courses_total'  => (int) $courses->total,
            'courses_active' => (int) $courses->active,
            'dates_total'    => $datesTotal,
            'bookings_total' => $this->countBookings(),
            'booked'         => $booked,
            'capacity'       => $capacity,
            'utilization'    => $capacity > 0 ? (int) round($booked / $capacity * 100) : null,
        ];
    }

    /**
     * Age in days from which an open booking counts as unconfirmed (component option).
     */
    public function getUnconfirmedDays(): int
    {
        return max(1, (int) ComponentHelper::getParams('com_coursemanager')->get('dashboard_unconfirmed_days', 3));
    }

    /**
     * Counts of the to-dos, keyed by task: promote (free places and a waiting list), unconfirmed (open
     * bookings older than the configured days), requests, unpaid (confirmed, price, not paid), refunds
     * (refund set, not paid out).
     *
     * @return array<string, int>
     */
    public function getTasks(): array
    {
        $db        = $this->getDatabase();
        $days      = $this->getUnconfirmedDays();
        $now       = Factory::getDate();
        $nowSql    = $now->toSql();
        $cutoff    = (clone $now)->modify('-' . $days . ' days')->toSql();
        $active    = 'active';
        $cancelled = 'cancelled';
        $open      = BookingStatus::Open->value;
        $request   = BookingStatus::Request->value;
        $confirmed = BookingStatus::Confirmed->value;
        $storno    = BookingStatus::Cancelled->value;

        $promote = 0;

        foreach ($this->futureDates() as $date) {
            if ((int) $date->max_participants > 0 && (int) $date->booked < (int) $date->max_participants && (int) $date->queued > 0) {
                $promote++;
            }
        }

        $upcoming = function (string $status, ?string $createdBefore) use ($db, $nowSql, $active) {
            $query = $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName('#__coursemanager_bookings', 'b'))
                ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'))
                ->where($db->quoteName('b.status') . ' = :status')
                ->where($db->quoteName('d.status') . ' = :dateStatus')
                ->where($db->quoteName('d.start_at') . ' >= :now')
                ->bind(':status', $status)
                ->bind(':dateStatus', $active)
                ->bind(':now', $nowSql);

            if ($createdBefore !== null) {
                $query->where($db->quoteName('b.created') . ' < :cutoff')->bind(':cutoff', $createdBefore);
            }

            return (int) $db->setQuery($query)->loadResult();
        };

        $query = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'))
            ->where($db->quoteName('b.status') . ' = :status')
            ->where($db->quoteName('b.paid_at') . ' IS NULL')
            ->where($db->quoteName('d.status') . ' != :dateStatus')
            ->where('COALESCE(' . $db->quoteName('b.price') . ', ' . $db->quoteName('d.price') . ', 0) > 0')
            ->bind(':status', $confirmed)
            ->bind(':dateStatus', $cancelled);
        $unpaid = (int) $db->setQuery($query)->loadResult();

        $query = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__coursemanager_bookings'))
            ->where($db->quoteName('status') . ' = :status')
            ->where($db->quoteName('refund_amount') . ' > 0')
            ->where($db->quoteName('refunded_at') . ' IS NULL')
            ->bind(':status', $storno);
        $refunds = (int) $db->setQuery($query)->loadResult();

        return [
            'promote'     => $promote,
            'unconfirmed' => $upcoming($open, $cutoff),
            'requests'    => $upcoming($request, null),
            'unpaid'      => $unpaid,
            'refunds'     => $refunds,
        ];
    }

    /**
     * Dates starting within the next UPCOMING_DAYS days.
     *
     * @return list<object>
     */
    public function getUpcomingDates(int $limit = 10): array
    {
        $until = (clone Factory::getDate())->modify('+' . self::UPCOMING_DAYS . ' days')->toSql();
        $rows  = array_filter($this->futureDates(), static fn (object $date): bool => $date->start_at <= $until);

        return \array_slice(array_values($rows), 0, $limit);
    }

    /**
     * Dates that call for a decision: nearly empty shortly before the start, registration deadline close
     * with places left, fully booked with a waiting list.
     *
     * @return list<array{type: string, date: object}>
     */
    public function getAttention(int $limit = 10): array
    {
        $params      = ComponentHelper::getParams('com_coursemanager');
        $now         = Factory::getDate();
        $nowSql      = $now->toSql();
        $lowUntil    = (clone $now)->modify('+' . max(1, (int) $params->get('dashboard_low_days', 7)) . ' days')->toSql();
        $lowPercent  = max(1, min(100, (int) $params->get('dashboard_low_percent', 30)));
        $deadlineEnd = (clone $now)->modify('+' . max(1, (int) $params->get('dashboard_deadline_days', 3)) . ' days')->toSql();
        $items       = [];

        foreach ($this->futureDates() as $date) {
            $capacity = (int) $date->max_participants;

            if ($capacity <= 0) {
                continue;
            }

            $free = $capacity - (int) $date->booked;

            if ($date->start_at <= $lowUntil && (int) $date->booked * 100 < $lowPercent * $capacity) {
                $items[] = ['type' => 'low', 'date' => $date];
            }

            if ($free > 0 && !empty($date->registration_deadline) && $date->registration_deadline >= $nowSql && $date->registration_deadline <= $deadlineEnd) {
                $items[] = ['type' => 'deadline', 'date' => $date];
            }

            if ($free <= 0 && (int) $date->queued > 0) {
                $items[] = ['type' => 'full', 'date' => $date];
            }
        }

        return \array_slice($items, 0, $limit);
    }

    /**
     * Active dates that have not started yet (booked = places taken, queued = waiting list and requests).
     *
     * @return list<object>
     */
    private function futureDates(): array
    {
        if ($this->futureDates !== null) {
            return $this->futureDates;
        }

        $db     = $this->getDatabase();
        $now    = Factory::getDate()->toSql();
        $active = 'active';
        $query  = $db->createQuery()
            ->select([
                $db->quoteName('d.id'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('d.registration_deadline'),
                $db->quoteName('d.location'),
                $db->quoteName('d.max_participants'),
                $db->quoteName('c.title', 'course_title'),
            ])
            ->from($db->quoteName('#__coursemanager_dates', 'd'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->where($db->quoteName('d.status') . ' = :status')
            ->where($db->quoteName('d.start_at') . ' >= :now')
            ->order($db->quoteName('d.start_at') . ' ASC')
            ->order($db->quoteName('d.id') . ' ASC')
            ->bind(':status', $active)
            ->bind(':now', $now);
        $dates = $db->setQuery($query)->loadObjectList();

        $counts = [];

        if ($dates) {
            $ids      = array_map(static fn (object $date): int => (int) $date->id, $dates);
            $statuses = array_merge(BookingStatus::occupying(), BookingStatus::queued());
            $query    = $db->createQuery()
                ->select([
                    $db->quoteName('date_id'),
                    $db->quoteName('status'),
                    'COUNT(*) AS ' . $db->quoteName('cnt'),
                ])
                ->from($db->quoteName('#__coursemanager_bookings'))
                ->whereIn($db->quoteName('date_id'), $ids)
                ->whereIn($db->quoteName('status'), $statuses, ParameterType::STRING)
                ->group([$db->quoteName('date_id'), $db->quoteName('status')]);

            foreach ($db->setQuery($query)->loadObjectList() as $row) {
                $counts[(int) $row->date_id][$row->status] = (int) $row->cnt;
            }
        }

        foreach ($dates as $date) {
            $date->booked = 0;
            $date->queued = 0;

            foreach ($counts[(int) $date->id] ?? [] as $status => $count) {
                if (\in_array($status, BookingStatus::occupying(), true)) {
                    $date->booked += $count;
                } else {
                    $date->queued += $count;
                }
            }
        }

        return $this->futureDates = $dates;
    }

    /**
     * The latest events: booking made, booking cancelled, payment received, refund paid out.
     *
     * Each event comes from one column of the booking. The cancellation time is the last change of a
     * cancelled booking, so it moves if the booking is edited later.
     *
     * @return list<object{type: string, event_at: string, id: int, participant_name: string, course_title: string, start_at: string}>
     */
    public function getActivities(int $limit = 8): array
    {
        $db        = $this->getDatabase();
        $cancelled = BookingStatus::Cancelled->value;
        $sources   = [
            'booked'    => ['b.created', null],
            'cancelled' => ['b.modified', 'status'],
            'paid'      => ['b.paid_at', null],
            'refunded'  => ['b.refunded_at', null],
        ];
        $events    = [];

        foreach ($sources as $type => [$column, $filter]) {
            $query = $db->createQuery()
                ->select([
                    $db->quoteName('b.id'),
                    $db->quoteName($column, 'event_at'),
                    $db->quoteName('p.name', 'participant_name'),
                    $db->quoteName('c.title', 'course_title'),
                    $db->quoteName('d.start_at'),
                ])
                ->from($db->quoteName('#__coursemanager_bookings', 'b'))
                ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('b.participant_id'))
                ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'))
                ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
                ->where($db->quoteName($column) . ' IS NOT NULL')
                ->order($db->quoteName($column) . ' DESC')
                ->order($db->quoteName('b.id') . ' DESC')
                ->setLimit($limit);

            if ($filter === 'status') {
                $query->where($db->quoteName('b.status') . ' = :status')->bind(':status', $cancelled);
            }

            foreach ($db->setQuery($query)->loadObjectList() as $row) {
                $row->type = $type;
                $events[]  = $row;
            }
        }

        usort($events, static fn (object $x, object $y): int => [$y->event_at, $y->id] <=> [$x->event_at, $x->id]);

        return \array_slice($events, 0, $limit);
    }

    /**
     * Money of the current month (month of the user's time zone) and the amount still open.
     * paid = payments with a paid date in the month, refunded = refunds with a refund date in the month,
     * open = confirmed bookings of dates that are not cancelled and not paid yet. Prices as in the
     * finance overview: price of the booking, else price of the date.
     *
     * @return array{paid: float, refunded: float, open: float}
     */
    public function getMoney(): array
    {
        $db        = $this->getDatabase();
        $app       = Factory::getApplication();
        $tz        = (string) $app->getIdentity()->getParam('timezone', $app->get('offset', 'UTC'));
        $month     = Factory::getDate('now', $tz);
        $year      = (int) $month->format('Y', true);
        $number    = (int) $month->format('n', true);
        $from      = Factory::getDate(sprintf('%04d-%02d-01 00:00:00', $year, $number), $tz)->toSql();
        $to        = Factory::getDate(sprintf('%04d-%02d-01 00:00:00', $number === 12 ? $year + 1 : $year, $number === 12 ? 1 : $number + 1), $tz)->toSql();
        $confirmed = BookingStatus::Confirmed->value;
        $cancelled = 'cancelled';
        $price     = 'COALESCE(' . $db->quoteName('b.price') . ', ' . $db->quoteName('d.price') . ', 0)';

        $sum = function (string $expression, callable $where) use ($db): float {
            $query = $db->createQuery()
                ->select('COALESCE(SUM(' . $expression . '), 0)')
                ->from($db->quoteName('#__coursemanager_bookings', 'b'))
                ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'));
            $where($query);

            return (float) $db->setQuery($query)->loadResult();
        };

        $paid = $sum($price, static function (DatabaseQuery $query) use ($db, $from, $to): void {
            $query->where($db->quoteName('b.paid_at') . ' >= :from')
                ->where($db->quoteName('b.paid_at') . ' < :to')
                ->bind(':from', $from)
                ->bind(':to', $to);
        });

        $refunded = $sum($db->quoteName('b.refund_amount'), static function (DatabaseQuery $query) use ($db, $from, $to): void {
            $query->where($db->quoteName('b.refunded_at') . ' >= :from')
                ->where($db->quoteName('b.refunded_at') . ' < :to')
                ->bind(':from', $from)
                ->bind(':to', $to);
        });

        $open = $sum($price, static function (DatabaseQuery $query) use ($db, $confirmed, $cancelled): void {
            $query->where($db->quoteName('b.status') . ' = :status')
                ->where($db->quoteName('b.paid_at') . ' IS NULL')
                ->where($db->quoteName('d.status') . ' != :dateStatus')
                ->bind(':status', $confirmed)
                ->bind(':dateStatus', $cancelled);
        });

        return ['paid' => $paid, 'refunded' => $refunded, 'open' => $open];
    }

    /**
     * Booking trends of the last 90 days: bookings received per week (12 rolling weeks of 7 days up to
     * now, oldest first), the cancellation rate and the most booked courses. Cancelled bookings count as
     * received; the course ranking leaves them out.
     *
     * @return array{weeks: list<int>, total: int, cancelled: int, rate: ?int, top: list<object{title: string, cnt: string}>}
     */
    public function getTrends(int $topLimit = 5): array
    {
        $db        = $this->getDatabase();
        $now       = Factory::getDate();
        $nowUnix   = $now->toUnix();
        $since     = (clone $now)->modify('-90 days')->toSql();
        $cancelled = BookingStatus::Cancelled->value;
        $weeks     = array_fill(0, 12, 0);
        $total     = 0;
        $storno    = 0;

        $query = $db->createQuery()
            ->select([$db->quoteName('created'), $db->quoteName('status')])
            ->from($db->quoteName('#__coursemanager_bookings'))
            ->where($db->quoteName('created') . ' >= :since')
            ->bind(':since', $since);

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $total++;
            $storno += $row->status === $cancelled ? 1 : 0;
            $ago     = intdiv(max(0, $nowUnix - Factory::getDate($row->created)->toUnix()), 7 * 86400);

            if ($ago < 12) {
                $weeks[11 - $ago]++;
            }
        }

        $query = $db->createQuery()
            ->select([
                $db->quoteName('c.title'),
                'COUNT(*) AS ' . $db->quoteName('cnt'),
            ])
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->where($db->quoteName('b.created') . ' >= :since')
            ->where($db->quoteName('b.status') . ' != :status')
            ->group([$db->quoteName('c.id'), $db->quoteName('c.title')])
            ->order('COUNT(*) DESC')
            ->order($db->quoteName('c.title') . ' ASC')
            ->bind(':since', $since)
            ->bind(':status', $cancelled)
            ->setLimit($topLimit);

        return [
            'weeks'     => $weeks,
            'total'     => $total,
            'cancelled' => $storno,
            'rate'      => $total > 0 ? (int) round($storno / $total * 100) : null,
            'top'       => $db->setQuery($query)->loadObjectList(),
        ];
    }

    /**
     * @param list<string>|null $statuses  null = all bookings
     */
    private function countBookings(?array $statuses = null): int
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__coursemanager_bookings'));

        if ($statuses !== null) {
            $this->whereStatusIn($query, $statuses);
        }

        return (int) $db->setQuery($query)->loadResult();
    }

    private function countRows(string $table): int
    {
        $db = $this->getDatabase();

        return (int) $db->setQuery($db->createQuery()->select('COUNT(*)')->from($db->quoteName($table)))->loadResult();
    }

    /**
     * @param list<string> $statuses
     */
    private function whereStatusIn(DatabaseQuery $query, array $statuses): void
    {
        $query->whereIn($this->getDatabase()->quoteName('status'), $statuses, ParameterType::STRING);
    }
}
