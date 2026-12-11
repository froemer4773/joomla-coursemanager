<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\DatabaseQuery;
use Joomla\Database\ParameterType;
use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;

/**
 * Key figures for the dashboard (PRD §5.1 with the counting rules of §14.2).
 */
class DashboardModel extends BaseDatabaseModel
{
    /**
     * @return array{
     *     courses_total: int, courses_active: int, dates_total: int, bookings_total: int,
     *     participants_total: int, booked: int, capacity: int, utilization: ?int, unconfirmed: int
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

        $query = $db->createQuery()
            ->select([
                'COUNT(*) AS ' . $db->quoteName('total'),
                'COALESCE(SUM(' . $db->quoteName('max_participants') . '), 0) AS ' . $db->quoteName('capacity'),
            ])
            ->from($db->quoteName('#__coursemanager_dates'));
        $dates = $db->setQuery($query)->loadObject();

        $booked      = $this->countBookings(BookingStatus::occupying());
        $capacity    = (int) $dates->capacity;
        $utilization = null;

        if ((int) $dates->total > 0 && $capacity > 0) {
            $utilization = min(100, (int) round($booked / $capacity * 100));
        }

        return [
            'courses_total'      => (int) $courses->total,
            'courses_active'     => (int) $courses->active,
            'dates_total'        => (int) $dates->total,
            'bookings_total'     => $this->countBookings(),
            'participants_total' => $this->countRows('#__coursemanager_participants'),
            'booked'             => $booked,
            'capacity'           => $capacity,
            'utilization'        => $utilization,
            'unconfirmed'        => $this->countBookings(BookingStatus::unconfirmed()),
        ];
    }

    /**
     * The five newest bookings.
     *
     * @return list<object>
     */
    public function getRecentBookings(int $limit = 5): array
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select([
                $db->quoteName('b.id'),
                $db->quoteName('b.status'),
                $db->quoteName('b.created'),
                $db->quoteName('p.name', 'participant_name'),
                $db->quoteName('c.title', 'course_title'),
                $db->quoteName('d.start_at'),
            ])
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('b.participant_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->order($db->quoteName('b.created') . ' DESC')
            ->order($db->quoteName('b.id') . ' DESC')
            ->setLimit($limit);

        return $db->setQuery($query)->loadObjectList();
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
