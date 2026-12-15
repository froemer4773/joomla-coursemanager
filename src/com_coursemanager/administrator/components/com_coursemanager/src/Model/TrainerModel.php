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
 * Single trainer (PRD §5.6). Deleting is refused while dates refer to the trainer.
 */
class TrainerModel extends AdminModel
{
    public $typeAlias = 'com_coursemanager.trainer';

    protected $text_prefix = 'COM_COURSEMANAGER_TRAINER';

    public function getForm($data = [], $loadData = true): Form|false
    {
        return $this->loadForm('com_coursemanager.trainer', 'trainer', ['control' => 'jform', 'load_data' => $loadData]) ?: false;
    }

    protected function loadFormData(): mixed
    {
        $data = Factory::getApplication()->getUserState('com_coursemanager.edit.trainer.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        $this->preprocessData('com_coursemanager.trainer', $data);

        return $data;
    }

    /**
     * @param array<int|string> $pks
     */
    public function delete(&$pks): bool
    {
        $pks = array_map('intval', (array) $pks);

        if (!$pks) {
            return false;
        }

        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select('DISTINCT ' . $db->quoteName('trainer_id'))
            ->from($db->quoteName('#__coursemanager_dates'))
            ->whereIn($db->quoteName('trainer_id'), $pks, ParameterType::INTEGER);

        $blocked   = array_map('intval', $db->setQuery($query)->loadColumn());
        $deletable = array_values(array_diff($pks, $blocked));

        if ($blocked) {
            Factory::getApplication()->enqueueMessage(Text::sprintf('COM_COURSEMANAGER_TRAINER_DELETE_BLOCKED', \count($blocked)), 'warning');
        }

        $pks = $deletable;

        return $deletable ? parent::delete($pks) : false;
    }
}
