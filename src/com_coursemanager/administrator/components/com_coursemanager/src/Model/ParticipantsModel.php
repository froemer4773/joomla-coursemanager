<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\DatabaseQuery;

/**
 * Participant list (PRD §5.5): newest first, with the booked course titles
 * (distinct, alphabetical, comma separated).
 */
class ParticipantsModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        if (empty($config['filter_fields'])) {
            $config['filter_fields'] = ['id', 'a.id', 'name', 'a.name', 'email', 'a.email', 'confirmed_at', 'a.confirmed_at', 'created', 'a.created'];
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

        return parent::getStoreId($id);
    }

    protected function getListQuery(): DatabaseQuery
    {
        $db = $this->getDatabase();

        $courses = $db->createQuery()
            ->select('GROUP_CONCAT(DISTINCT ' . $db->quoteName('c.title') . ' ORDER BY ' . $db->quoteName('c.title') . ' SEPARATOR ' . $db->quote(', ') . ')')
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->where($db->quoteName('b.participant_id') . ' = ' . $db->quoteName('a.id'));

        $query = $db->createQuery()
            ->select([$db->quoteName('a') . '.*', '(' . $courses . ') AS ' . $db->quoteName('course_titles')])
            ->from($db->quoteName('#__coursemanager_participants', 'a'));

        $search = trim((string) $this->getState('filter.search'));

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where('(' . $db->quoteName('a.name') . ' LIKE :s1 OR ' . $db->quoteName('a.email') . ' LIKE :s2 OR ' . $db->quoteName('a.phone') . ' LIKE :s3)')
                ->bind(':s1', $like)
                ->bind(':s2', $like)
                ->bind(':s3', $like);
        }

        $ordering  = $this->getState('list.ordering', 'a.created');
        $direction = strtoupper($this->getState('list.direction', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
        $query->order($db->escape($ordering) . ' ' . $direction)
            ->order($db->quoteName('a.id') . ' ' . $direction);

        return $query;
    }
}
