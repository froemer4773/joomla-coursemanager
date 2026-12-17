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

use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\DatabaseQuery;
use Joomla\Database\ParameterType;
use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;

/**
 * List of course dates. Default ordering: start descending (newest first).
 * Without a status filter inactive dates are hidden; "*" shows all.
 * "booked_count" follows the unified counting rule (offen + bestaetigt).
 */
class DatesModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'start_at', 'a.start_at',
                'end_at', 'a.end_at',
                'status', 'a.status',
                'location', 'a.location',
                'max_participants', 'a.max_participants',
                'price', 'a.price',
                'registration_deadline', 'a.registration_deadline',
                'course_title', 'c.title',
                'trainer_name', 't.name',
                'booked_count',
                'course_id',
            ];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.start_at', $direction = 'DESC'): void
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = ''): string
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.status');
        $id .= ':' . $this->getState('filter.course_id');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): DatabaseQuery
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery();

        $occupying = fn () => $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->where($db->quoteName('b.date_id') . ' = ' . $db->quoteName('a.id'))
            ->where($db->quoteName('b.status') . ' IN (' . implode(',', array_map([$db, 'quote'], BookingStatus::occupying())) . ')');

        $booked = $occupying();
        // Occupying bookings with photo consent, compared with booked_count in the list.
        $consented = $occupying()->where($db->quoteName('b.photo_consent_at') . ' IS NOT NULL');

        $query->select([
                $db->quoteName('a') . '.*',
                $db->quoteName('c.title', 'course_title'),
                $db->quoteName('t.name', 'trainer_name'),
                '(' . $booked . ') AS ' . $db->quoteName('booked_count'),
                '(' . $consented . ') AS ' . $db->quoteName('consent_count'),
                '(SELECT COUNT(*) FROM ' . $db->quoteName('#__coursemanager_date_sessions', 's')
                    . ' WHERE ' . $db->quoteName('s.date_id') . ' = ' . $db->quoteName('a.id')
                    . ' AND ' . $db->quoteName('s.status') . ' = ' . $db->quote('active') . ') AS ' . $db->quoteName('session_count'),
                $db->quoteName('u.name', 'editor'),
            ])
            ->from($db->quoteName('#__coursemanager_dates', 'a'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.course_id'))
            ->join('LEFT', $db->quoteName('#__coursemanager_trainers', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('a.trainer_id'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('a.checked_out'));

        $status = (string) $this->getState('filter.status');

        if ($status === '') {
            $hidden = 'inactive';
            $query->where($db->quoteName('a.status') . ' <> :hidden')
                ->bind(':hidden', $hidden);
        } elseif ($status !== '*') {
            $query->where($db->quoteName('a.status') . ' = :status')
                ->bind(':status', $status);
        }

        $courseId = (int) $this->getState('filter.course_id');

        if ($courseId > 0) {
            $query->where($db->quoteName('a.course_id') . ' = :courseId')
                ->bind(':courseId', $courseId, ParameterType::INTEGER);
        }

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            if (stripos($search, 'id:') === 0) {
                $id = (int) substr($search, 3);
                $query->where($db->quoteName('a.id') . ' = :id')
                    ->bind(':id', $id, ParameterType::INTEGER);
            } else {
                $columns = ['c.title', 't.name', 'a.status', 'a.location', 'a.notes', 'a.price', 'a.max_participants'];
                $parts   = [];
                $like    = '%' . $search . '%';

                foreach ($columns as $i => $column) {
                    $parts[] = $db->quoteName($column) . ' LIKE :s' . $i;
                    $query->bind(':s' . $i, $like);
                }

                $query->where('(' . implode(' OR ', $parts) . ')');
            }
        }

        $ordering  = $this->getState('list.ordering', 'a.start_at');
        $direction = strtoupper($this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $query->order($db->escape($ordering) . ' ' . $direction);

        return $query;
    }
}
