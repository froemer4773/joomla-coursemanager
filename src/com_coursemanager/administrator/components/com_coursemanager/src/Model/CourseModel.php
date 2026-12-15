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

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;

/**
 * Single course (PRD §5.2). Deleting is refused while dates exist (PRD §14.6).
 */
class CourseModel extends AdminModel
{
    public $typeAlias = 'com_coursemanager.course';

    protected $text_prefix = 'COM_COURSEMANAGER_COURSE';

    public function getForm($data = [], $loadData = true): Form|false
    {
        return $this->loadForm('com_coursemanager.course', 'course', ['control' => 'jform', 'load_data' => $loadData]) ?: false;
    }

    protected function loadFormData(): mixed
    {
        $data = Factory::getApplication()->getUserState('com_coursemanager.edit.course.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        $this->preprocessData('com_coursemanager.course', $data);

        return $data;
    }

    /**
     * @param array<int|string> $pks
     */
    public function delete(&$pks): bool
    {
        $pks       = array_map('intval', (array) $pks);
        $blocked   = $this->coursesWithDates($pks);
        $deletable = array_values(array_diff($pks, array_keys($blocked)));

        if ($blocked) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf('COM_COURSEMANAGER_COURSE_DELETE_BLOCKED', implode(', ', $blocked)),
                'warning'
            );
        }

        if (!$deletable) {
            $pks = [];

            return false;
        }

        $pks = $deletable;

        return parent::delete($pks);
    }

    /**
     * @param list<int> $pks
     *
     * @return array<int, string> id => title of courses that still have dates
     */
    private function coursesWithDates(array $pks): array
    {
        if (!$pks) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select('DISTINCT ' . implode(', ', $db->quoteName(['c.id', 'c.title'])))
            ->from($db->quoteName('#__coursemanager_courses', 'c'))
            ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.course_id') . ' = ' . $db->quoteName('c.id'))
            ->whereIn($db->quoteName('c.id'), $pks, ParameterType::INTEGER);

        return $db->setQuery($query)->loadAssocList('id', 'title');
    }
}
