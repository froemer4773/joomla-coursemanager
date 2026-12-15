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

/**
 * Booking list (PRD §5.4), newest first.
 */
class BookingsModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = [
                'id', 'a.id',
                'status', 'a.status',
                'waitlist_position', 'a.waitlist_position',
                'created', 'a.created',
                'participant_name', 'p.name',
                'course_title', 'c.title',
                'start_at', 'd.start_at',
                'paid_at', 'a.paid_at',
                'date_id', 'course_id', 'paid',
            ];
        }

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.created', $direction = 'DESC'): void
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = ''): string
    {
        $id .= ':' . $this->getState('filter.search');
        $id .= ':' . $this->getState('filter.status');
        $id .= ':' . $this->getState('filter.date_id');
        $id .= ':' . $this->getState('filter.course_id');
        $id .= ':' . $this->getState('filter.paid');

        return parent::getStoreId($id);
    }

    protected function getListQuery(): DatabaseQuery
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select([
                $db->quoteName('a') . '.*',
                $db->quoteName('p.name', 'participant_name'),
                $db->quoteName('p.email', 'participant_email'),
                $db->quoteName('p.phone', 'participant_phone'),
                $db->quoteName('p.anonymized_at'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('d.course_id'),
                $db->quoteName('c.title', 'course_title'),
                $db->quoteName('d.price'),
            ])
            ->from($db->quoteName('#__coursemanager_bookings', 'a'))
            ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('a.participant_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('a.date_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'));

        $paid = (string) $this->getState('filter.paid');

        if ($paid === '1') {
            $query->where($db->quoteName('a.paid_at') . ' IS NOT NULL');
        } elseif ($paid === '0') {
            $query->where($db->quoteName('a.paid_at') . ' IS NULL');
        }

        $status = (string) $this->getState('filter.status');

        if ($status !== '') {
            $query->where($db->quoteName('a.status') . ' = :status')->bind(':status', $status);
        }

        $dateId = (int) $this->getState('filter.date_id');

        if ($dateId > 0) {
            $query->where($db->quoteName('a.date_id') . ' = :dateId')->bind(':dateId', $dateId, ParameterType::INTEGER);
        }

        $courseId = (int) $this->getState('filter.course_id');

        if ($courseId > 0) {
            $query->where($db->quoteName('d.course_id') . ' = :courseId')->bind(':courseId', $courseId, ParameterType::INTEGER);
        }

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            if (stripos($search, 'id:') === 0) {
                $id = (int) substr($search, 3);
                $query->where($db->quoteName('a.id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER);
            } else {
                $like  = '%' . $search . '%';
                $parts = [];

                foreach (['c.title', 'p.name', 'p.email', 'p.phone', 'a.status'] as $i => $column) {
                    $parts[] = $db->quoteName($column) . ' LIKE :s' . $i;
                    $query->bind(':s' . $i, $like);
                }

                $query->where('(' . implode(' OR ', $parts) . ')');
            }
        }

        $ordering  = $this->getState('list.ordering', 'a.created');
        $direction = strtoupper($this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $query->order($db->escape($ordering) . ' ' . $direction)
            ->order($db->quoteName('a.id') . ' ' . $direction);

        return $query;
    }
}
