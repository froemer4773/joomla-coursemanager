<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Model;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Administrator\Helper\Sessions;
use CourseManager\Component\CourseManager\Administrator\Table\BookingTable;
use CourseManager\Component\CourseManager\Administrator\Table\ParticipantTable;
use CourseManager\Component\CourseManager\Site\Exception\BookingException;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

/**
 * Data of the frontend manager area: key figures, dates with occupancy, participant list per date
 * and status/payment changes. Counting rules only via BookingStatus.
 */
class ManageModel extends BaseDatabaseModel
{
    /**
     * Key figures of the backend dashboard (same rules).
     *
     * @return array<string, int|null>
     */
    public function getStats(): array
    {
        /** @var \CourseManager\Component\CourseManager\Administrator\Model\DashboardModel $model */
        $model = Factory::getApplication()->bootComponent('com_coursemanager')->getMVCFactory()
            ->createModel('Dashboard', 'Administrator', ['ignore_request' => true]);

        return $model->getStats();
    }

    /**
     * Upcoming dates (ending today or later, so running course series stay here) or past dates, with booking counts.
     *
     * @return list<object>
     */
    public function getDates(bool $past = false, int $limit = 0): array
    {
        $db       = $this->getDatabase();
        $boundary = Factory::getDate('today', 'UTC')->toSql();

        $query = $this->dateQuery()
            ->where('COALESCE(' . $db->quoteName('d.end_at') . ', ' . $db->quoteName('d.start_at') . ')' . ($past ? ' < ' : ' >= ') . ':boundary')
            ->bind(':boundary', $boundary)
            ->order($db->quoteName('d.start_at') . ($past ? ' DESC' : ' ASC'));

        if ($limit > 0) {
            $query->setLimit($limit);
        }

        return $this->withSessions($db->setQuery($query)->loadObjectList() ?: []);
    }

    public function getDate(int $id): ?object
    {
        $db    = $this->getDatabase();
        $query = $this->dateQuery()
            ->where($db->quoteName('d.id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        $date = $db->setQuery($query)->loadObject();

        return $date ? $this->withSessions([$date])[0] : null;
    }

    /**
     * Adds $date->sessions and $date->series (null for a single date), PRD §14 "Kursreihen".
     *
     * @param list<object> $dates
     *
     * @return list<object>
     */
    private function withSessions(array $dates): array
    {
        $sessions = Sessions::forDates($this->getDatabase(), array_map(static fn (object $d): int => (int) $d->id, $dates));

        foreach ($dates as $date) {
            $date->sessions = $sessions[(int) $date->id] ?? [];
            $date->series   = Sessions::summary($date->sessions);
        }

        return $dates;
    }

    /**
     * Bookings of a date: occupying first, then waitlist by position, cancelled last.
     *
     * @return list<object>
     */
    public function getBookings(int $dateId): array
    {
        $db    = $this->getDatabase();
        $order = 'CASE'
            . ' WHEN ' . $db->quoteName('b.status') . ' IN (' . implode(',', array_map([$db, 'quote'], BookingStatus::occupying())) . ') THEN 0'
            . ' WHEN ' . $db->quoteName('b.status') . ' IN (' . implode(',', array_map([$db, 'quote'], BookingStatus::queued())) . ') THEN 1'
            . ' ELSE 2 END';

        $query = $db->createQuery()
            ->select([
                $db->quoteName('b.id'),
                $db->quoteName('b.status'),
                $db->quoteName('b.waitlist_position'),
                $db->quoteName('b.paid_at'),
                $db->quoteName('b.photo_consent_at'),
                $db->quoteName('b.created'),
                $db->quoteName('p.name'),
                $db->quoteName('p.email'),
                $db->quoteName('p.phone'),
            ])
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('b.participant_id'))
            ->where($db->quoteName('b.date_id') . ' = :date')
            ->bind(':date', $dateId, ParameterType::INTEGER)
            ->order($order)
            ->order('COALESCE(' . $db->quoteName('b.waitlist_position') . ', 0)')
            ->order($db->quoteName('b.created'))
            ->order($db->quoteName('b.id'));

        return $db->setQuery($query)->loadObjectList();
    }

    /**
     * Changes the status of a booking of the given date. Entering the waitlist assigns the next
     * position, leaving it clears the position. Returns false if the booking does not belong to the date.
     */
    public function setStatus(int $bookingId, int $dateId, BookingStatus $status): bool
    {
        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $db->setQuery(
                'SELECT ' . $db->quoteName('b.status') . ', ' . $db->quoteName('b.waitlist_position')
                . ' FROM ' . $db->quoteName('#__coursemanager_dates') . ' AS ' . $db->quoteName('d')
                . ' INNER JOIN ' . $db->quoteName('#__coursemanager_bookings') . ' AS ' . $db->quoteName('b')
                . ' ON ' . $db->quoteName('b.date_id') . ' = ' . $db->quoteName('d.id')
                . ' WHERE ' . $db->quoteName('b.id') . ' = ' . $bookingId
                . ' AND ' . $db->quoteName('d.id') . ' = ' . $dateId
                . ' FOR UPDATE'
            );
            $booking = $db->loadObject();

            if (!$booking) {
                $db->transactionRollback();

                return false;
            }

            $queued   = BookingStatus::queued();
            $position = $booking->waitlist_position;

            if (\in_array($status->value, $queued, true)) {
                if ($position === null || !\in_array($booking->status, $queued, true)) {
                    $max = (int) $db->setQuery(
                        $db->createQuery()
                            ->select('MAX(' . $db->quoteName('waitlist_position') . ')')
                            ->from($db->quoteName('#__coursemanager_bookings'))
                            ->where($db->quoteName('date_id') . ' = :date')
                            ->whereIn($db->quoteName('status'), $queued, ParameterType::STRING)
                            ->bind(':date', $dateId, ParameterType::INTEGER)
                    )->loadResult();
                    $position = $max + 1;
                }
            } else {
                $position = null;
            }

            $now    = Factory::getDate()->toSql();
            $userId = (int) Factory::getApplication()->getIdentity()->id;
            $value  = $status->value;
            $query  = $db->createQuery()
                ->update($db->quoteName('#__coursemanager_bookings'))
                ->set($db->quoteName('status') . ' = :status')
                ->set($db->quoteName('modified') . ' = :now')
                ->set($db->quoteName('modified_by') . ' = :user')
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':status', $value)
                ->bind(':now', $now)
                ->bind(':user', $userId, ParameterType::INTEGER)
                ->bind(':id', $bookingId, ParameterType::INTEGER);

            if ($position === null) {
                $query->set($db->quoteName('waitlist_position') . ' = NULL');
            } else {
                $position = (int) $position;
                $query->set($db->quoteName('waitlist_position') . ' = :pos')->bind(':pos', $position, ParameterType::INTEGER);
            }

            $db->setQuery($query)->execute();
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }

        return true;
    }

    /**
     * Sets or clears the paid date of a booking of the given date.
     */
    public function setPaid(int $bookingId, int $dateId, bool $paid): bool
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->update($db->quoteName('#__coursemanager_bookings'))
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('date_id') . ' = :date')
            ->bind(':id', $bookingId, ParameterType::INTEGER)
            ->bind(':date', $dateId, ParameterType::INTEGER);

        if ($paid) {
            $now = Factory::getDate()->toSql();
            $query->set($db->quoteName('paid_at') . ' = COALESCE(' . $db->quoteName('paid_at') . ', :now)')->bind(':now', $now);
        } else {
            $query->set($db->quoteName('paid_at') . ' = NULL');
        }

        $db->setQuery($query)->execute();

        return true;
    }

    /**
     * All bookings across dates, newest date first, filtered by search text (name, email, course,
     * location) and status.
     *
     * @return list<object>
     */
    public function getAllBookings(string $search = '', string $status = '', int $limit = 200): array
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select([
                $db->quoteName('b.id'),
                $db->quoteName('b.status'),
                $db->quoteName('b.waitlist_position'),
                $db->quoteName('b.paid_at'),
                $db->quoteName('b.created'),
                $db->quoteName('p.name'),
                $db->quoteName('p.email'),
                $db->quoteName('d.id', 'date_id'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('c.title', 'course_title'),
            ])
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('b.participant_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->order($db->quoteName('d.start_at') . ' DESC')
            ->order($db->quoteName('b.created') . ' DESC')
            ->setLimit($limit);

        if ($search !== '') {
            $like = '%' . $db->escape($search, true) . '%';
            $query->where('(' . implode(' OR ', [
                $db->quoteName('p.name') . ' LIKE :s1',
                $db->quoteName('p.email') . ' LIKE :s2',
                $db->quoteName('c.title') . ' LIKE :s3',
                $db->quoteName('d.location') . ' LIKE :s4',
            ]) . ')')
                ->bind(':s1', $like)
                ->bind(':s2', $like)
                ->bind(':s3', $like)
                ->bind(':s4', $like);
        }

        if (BookingStatus::tryFrom($status) !== null) {
            $query->where($db->quoteName('b.status') . ' = :status')->bind(':status', $status);
        }

        return $db->setQuery($query)->loadObjectList();
    }

    /**
     * Manual booking by a manager (PRD §5.4): creates participant and booking, no mails,
     * no capacity check. Waitlist statuses get the next position.
     */
    public function addBooking(int $dateId, string $name, string $email, string $phone, BookingStatus $status): int
    {
        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $date = $db->setQuery(
                'SELECT ' . $db->quoteName('id') . ', ' . $db->quoteName('price') . ' FROM ' . $db->quoteName('#__coursemanager_dates')
                . ' WHERE ' . $db->quoteName('id') . ' = ' . $dateId . ' FOR UPDATE'
            )->loadObject();

            if (!$date) {
                throw new BookingException('COM_COURSEMANAGER_MANAGE_NOT_FOUND');
            }

            $participant = new ParticipantTable($db);

            if (!$participant->save(['name' => $name, 'email' => $email, 'phone' => $phone !== '' ? $phone : null])) {
                throw new BookingException($participant->getError() ?: 'COM_COURSEMANAGER_BOOKING_ERROR_FAILED');
            }

            $position = null;

            if (\in_array($status->value, BookingStatus::queued(), true)) {
                $position = (int) $db->setQuery(
                    $db->createQuery()
                        ->select('MAX(' . $db->quoteName('waitlist_position') . ')')
                        ->from($db->quoteName('#__coursemanager_bookings'))
                        ->where($db->quoteName('date_id') . ' = :date')
                        ->whereIn($db->quoteName('status'), BookingStatus::queued(), ParameterType::STRING)
                        ->bind(':date', $dateId, ParameterType::INTEGER)
                )->loadResult() + 1;
            }

            $booking = new BookingTable($db);

            if (
                !$booking->save([
                'date_id'           => $dateId,
                'participant_id'    => (int) $participant->id,
                'status'            => $status->value,
                'waitlist_position' => $position,
                'price'             => $date->price,
                ])
            ) {
                throw new BookingException('COM_COURSEMANAGER_BOOKING_ERROR_FAILED');
            }

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }

        return (int) $booking->id;
    }

    private function dateQuery(): \Joomla\Database\QueryInterface
    {
        $db       = $this->getDatabase();
        $occupied = implode(',', array_map([$db, 'quote'], BookingStatus::occupying()));
        $queued   = implode(',', array_map([$db, 'quote'], BookingStatus::queued()));

        return $db->createQuery()
            ->select([
                $db->quoteName('d.id'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('d.location'),
                $db->quoteName('d.max_participants'),
                $db->quoteName('d.price'),
                $db->quoteName('d.status'),
                $db->quoteName('d.notes'),
                $db->quoteName('c.title', 'course_title'),
                $db->quoteName('t.name', 'trainer_name'),
                'SUM(' . $db->quoteName('b.status') . ' IN (' . $occupied . ')) AS ' . $db->quoteName('booked'),
                'SUM(' . $db->quoteName('b.status') . ' IN (' . $queued . ')) AS ' . $db->quoteName('waiting'),
            ])
            ->from($db->quoteName('#__coursemanager_dates', 'd'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->join('LEFT', $db->quoteName('#__coursemanager_trainers', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('d.trainer_id'))
            ->join('LEFT', $db->quoteName('#__coursemanager_bookings', 'b'), $db->quoteName('b.date_id') . ' = ' . $db->quoteName('d.id'))
            ->group($db->quoteName(['d.id', 'd.start_at', 'd.end_at', 'd.location', 'd.max_participants', 'd.price', 'd.status', 'd.notes', 'c.title', 't.name']));
    }
}
