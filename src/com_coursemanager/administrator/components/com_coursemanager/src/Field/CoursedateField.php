<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Field;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Database\DatabaseInterface;

/**
 * Select list of course dates: "Course title – date and time in the language's format", newest first.
 */
class CoursedateField extends ListField
{
    protected $type = 'Coursedate';

    protected function getOptions(): array
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $query = $db->createQuery()
            ->select([
                $db->quoteName('d.id'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('c.title'),
            ])
            ->from($db->quoteName('#__coursemanager_dates', 'd'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->order($db->quoteName('d.start_at') . ' DESC');

        $options = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $options[] = HTMLHelper::_('select.option', (int) $row->id, $row->title . ' – ' . Format::dateRange($row->start_at, $row->end_at));
        }

        return array_merge(parent::getOptions(), $options);
    }
}
