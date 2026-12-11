<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;

/**
 * Single course date (PRD §5.3). Deleting is refused while bookings exist (PRD §14.6).
 */
class DateModel extends AdminModel
{
    public $typeAlias = 'com_coursemanager.date';

    protected $text_prefix = 'COM_COURSEMANAGER_DATE';

    public function getForm($data = [], $loadData = true): Form|false
    {
        return $this->loadForm('com_coursemanager.date', 'date', ['control' => 'jform', 'load_data' => $loadData]) ?: false;
    }

    protected function loadFormData(): mixed
    {
        $data = Factory::getApplication()->getUserState('com_coursemanager.edit.date.data', []);

        if (empty($data)) {
            $data = $this->getItem();

            // New date: preselect the course from the list filter.
            if (empty($data->id)) {
                $courseId = (int) Factory::getApplication()->getUserState('com_coursemanager.dates.filter.course_id');

                if ($courseId > 0) {
                    $data->course_id = $courseId;
                }
            }
        }

        $this->preprocessData('com_coursemanager.date', $data);

        return $data;
    }

    /**
     * Adds the cost items (PRD §14 "Kosten je Termin").
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item && !empty($item->id)) {
            $db    = $this->getDatabase();
            $id    = (int) $item->id;
            $query = $db->createQuery()
                ->select($db->quoteName(['label', 'amount']))
                ->from($db->quoteName('#__coursemanager_date_costs'))
                ->where($db->quoteName('date_id') . ' = :id')
                ->order($db->quoteName('ordering') . ' ASC')
                ->bind(':id', $id, ParameterType::INTEGER);

            $item->costs = [];

            foreach ($db->setQuery($query)->loadAssocList() as $i => $row) {
                $item->costs['costs' . $i] = $row;
            }
        }

        return $item;
    }

    public function save($data): bool
    {
        // An empty repeatable field is not submitted at all: then all items were removed.
        $costs = \is_array($data['costs'] ?? null) ? $data['costs'] : [];
        unset($data['costs']);

        if (!parent::save($data)) {
            return false;
        }

        $this->saveCosts((int) $this->getState($this->getName() . '.id'), $costs);

        return true;
    }

    /**
     * Replaces the cost items of a date. Rows without label and amount are skipped.
     *
     * @param array<string, array{label?: string, amount?: string}> $costs
     */
    private function saveCosts(int $dateId, array $costs): void
    {
        if ($dateId <= 0) {
            return;
        }

        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $db->setQuery(
                $db->createQuery()
                    ->delete($db->quoteName('#__coursemanager_date_costs'))
                    ->where($db->quoteName('date_id') . ' = :id')
                    ->bind(':id', $dateId, ParameterType::INTEGER)
            )->execute();

            $ordering = 0;

            foreach ($costs as $row) {
                $label  = trim((string) ($row['label'] ?? ''));
                $amount = str_replace(',', '.', trim((string) ($row['amount'] ?? '')));

                if ($label === '' && $amount === '') {
                    continue;
                }

                $label  = $label !== '' ? mb_substr($label, 0, 200) : Text::_('COM_COURSEMANAGER_FIELD_COST_LABEL_HINT');
                $amount = number_format(max(0, (float) $amount), 2, '.', '');
                $order  = $ordering++;

                $db->setQuery(
                    $db->createQuery()
                        ->insert($db->quoteName('#__coursemanager_date_costs'))
                        ->columns($db->quoteName(['date_id', 'label', 'amount', 'ordering']))
                        ->values(':date, :label, :amount, :ordering')
                        ->bind(':date', $dateId, ParameterType::INTEGER)
                        ->bind(':label', $label)
                        ->bind(':amount', $amount)
                        ->bind(':ordering', $order, ParameterType::INTEGER)
                )->execute();
            }

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }
    }

    /**
     * @param array<int|string> $pks
     */
    public function delete(&$pks): bool
    {
        $pks       = array_map('intval', (array) $pks);
        $blocked   = $this->datesWithBookings($pks);
        $deletable = array_values(array_diff($pks, $blocked));

        if ($blocked) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf('COM_COURSEMANAGER_DATE_DELETE_BLOCKED', \count($blocked)),
                'warning'
            );
        }

        if (!$deletable) {
            $pks = [];

            return false;
        }

        $pks = $deletable;

        if (!parent::delete($pks)) {
            return false;
        }

        $db = $this->getDatabase();
        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName('#__coursemanager_date_costs'))
                ->whereIn($db->quoteName('date_id'), array_map('intval', $pks), ParameterType::INTEGER)
        )->execute();

        return true;
    }

    /**
     * @param list<int> $pks
     *
     * @return list<int> ids of dates that still have bookings (any status)
     */
    private function datesWithBookings(array $pks): array
    {
        if (!$pks) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select('DISTINCT ' . $db->quoteName('date_id'))
            ->from($db->quoteName('#__coursemanager_bookings'))
            ->whereIn($db->quoteName('date_id'), $pks, ParameterType::INTEGER);

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }
}
