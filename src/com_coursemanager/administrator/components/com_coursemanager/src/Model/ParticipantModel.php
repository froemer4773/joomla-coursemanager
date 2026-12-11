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
 * Single participant (PRD §5.5). Deleting removes the participant's bookings and their tokens
 * as well (data protection deletion, PRD §9; the legacy system did the same).
 */
class ParticipantModel extends AdminModel
{
    public $typeAlias = 'com_coursemanager.participant';

    protected $text_prefix = 'COM_COURSEMANAGER_PARTICIPANT';

    public function getForm($data = [], $loadData = true): Form|false
    {
        return $this->loadForm('com_coursemanager.participant', 'participant', ['control' => 'jform', 'load_data' => $loadData]) ?: false;
    }

    protected function loadFormData(): mixed
    {
        $data = Factory::getApplication()->getUserState('com_coursemanager.edit.participant.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        $this->preprocessData('com_coursemanager.participant', $data);

        return $data;
    }

    /**
     * Deletes participants together with their bookings and cancel tokens (after an explicit
     * confirmation in the toolbar). For erasure requests that keep the bookkeeping, use anonymize().
     *
     * @param array<int|string> $pks
     */
    public function delete(&$pks): bool
    {
        $pks = array_values(array_filter(array_map('intval', (array) $pks)));

        if (!$pks) {
            return false;
        }

        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $bookingIds = array_map('intval', $db->setQuery(
                $db->createQuery()
                    ->select($db->quoteName('id'))
                    ->from($db->quoteName('#__coursemanager_bookings'))
                    ->whereIn($db->quoteName('participant_id'), $pks, ParameterType::INTEGER)
            )->loadColumn());

            if ($bookingIds) {
                $db->setQuery(
                    $db->createQuery()
                        ->delete($db->quoteName('#__coursemanager_booking_tokens'))
                        ->whereIn($db->quoteName('booking_id'), $bookingIds, ParameterType::INTEGER)
                )->execute();

                $db->setQuery(
                    $db->createQuery()
                        ->delete($db->quoteName('#__coursemanager_bookings'))
                        ->whereIn($db->quoteName('id'), $bookingIds, ParameterType::INTEGER)
                )->execute();
            }

            if (!parent::delete($pks)) {
                $db->transactionRollback();

                return false;
            }

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }

        return true;
    }

    /**
     * Replaces name, email and phone; bookings (status, paid) stay. Cancel tokens are removed.
     *
     * @param list<int> $pks
     *
     * @return int number of anonymised participants
     */
    public function anonymize(array $pks): int
    {
        $pks = array_values(array_filter(array_map('intval', $pks)));

        if (!$pks) {
            return 0;
        }

        $db   = $this->getDatabase();
        $now  = Factory::getDate()->toSql();
        $name = Text::_('COM_COURSEMANAGER_PARTICIPANT_ANONYMIZED_NAME');
        $none = '';

        $db->transactionStart();

        try {
            $db->setQuery(
                $db->createQuery()
                    ->update($db->quoteName('#__coursemanager_participants'))
                    ->set($db->quoteName('name') . ' = :name')
                    ->set($db->quoteName('email') . ' = :email')
                    ->set($db->quoteName('phone') . ' = NULL')
                    ->set($db->quoteName('anonymized_at') . ' = :now')
                    ->whereIn($db->quoteName('id'), $pks, ParameterType::INTEGER)
                    ->where($db->quoteName('anonymized_at') . ' IS NULL')
                    ->bind(':name', $name)
                    ->bind(':email', $none)
                    ->bind(':now', $now)
            )->execute();

            $count = (int) $db->getAffectedRows();

            $bookingIds = array_map('intval', $db->setQuery(
                $db->createQuery()
                    ->select($db->quoteName('id'))
                    ->from($db->quoteName('#__coursemanager_bookings'))
                    ->whereIn($db->quoteName('participant_id'), $pks, ParameterType::INTEGER)
            )->loadColumn());

            if ($bookingIds) {
                $db->setQuery(
                    $db->createQuery()
                        ->delete($db->quoteName('#__coursemanager_booking_tokens'))
                        ->whereIn($db->quoteName('booking_id'), $bookingIds, ParameterType::INTEGER)
                )->execute();
            }

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }

        return $count;
    }

}
