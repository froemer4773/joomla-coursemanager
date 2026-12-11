<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Model;

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Table\ParticipantTable;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;

/**
 * Single booking (PRD §5.4).
 *
 * New (manual) booking: date, participant name and email → creates a participant and the booking.
 * No emails are sent. Existing booking: only status and waitlist position can be changed.
 */
class BookingModel extends AdminModel
{
    public $typeAlias = 'com_coursemanager.booking';

    protected $text_prefix = 'COM_COURSEMANAGER_BOOKING';

    /**
     * Fields that only exist when creating a booking.
     */
    private const NEW_ONLY_FIELDS = ['date_id', 'participant_name', 'participant_email'];

    public function getForm($data = [], $loadData = true): Form|false
    {
        $form = $this->loadForm('com_coursemanager.booking', 'booking', ['control' => 'jform', 'load_data' => $loadData]);

        if (!$form) {
            return false;
        }

        $id = (int) ($data['id'] ?? $form->getValue('id') ?? $this->getState($this->getName() . '.id'));

        if ($id > 0) {
            foreach (self::NEW_ONLY_FIELDS as $field) {
                $form->removeField($field);
            }
        }

        return $form;
    }

    protected function loadFormData(): mixed
    {
        $data = Factory::getApplication()->getUserState('com_coursemanager.edit.booking.data', []);

        if (empty($data)) {
            $data = $this->getItem();
        }

        $this->preprocessData('com_coursemanager.booking', $data);

        return $data;
    }

    /**
     * Booking plus participant, date and course details for the edit view.
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if (!$item || empty($item->id)) {
            return $item;
        }

        $db    = $this->getDatabase();
        $id    = (int) $item->id;
        $query = $db->createQuery()
            ->select([
                $db->quoteName('p.name', 'participant_name'),
                $db->quoteName('p.email', 'participant_email'),
                $db->quoteName('p.phone', 'participant_phone'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('c.title', 'course_title'),
            ])
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('b.participant_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->where($db->quoteName('b.id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        foreach ((array) $db->setQuery($query)->loadObject() as $key => $value) {
            $item->$key = $value;
        }

        return $item;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function save($data): bool
    {
        $id = (int) ($data['id'] ?? 0);

        if ($id > 0) {
            // PRD §5.4: only status and waitlist position are editable.
            $data = array_intersect_key($data, array_flip(['id', 'status', 'waitlist_position', 'paid_at']));

            return parent::save($data);
        }

        $dateId = (int) ($data['date_id'] ?? 0);

        if (!$this->dateExists($dateId)) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_DATE_REQUIRED'));

            return false;
        }

        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $participant = new ParticipantTable($db);

            if (!$participant->save([
                'name'  => (string) ($data['participant_name'] ?? ''),
                'email' => (string) ($data['participant_email'] ?? ''),
            ])) {
                $db->transactionRollback();
                $this->setError($participant->getError());

                return false;
            }

            $bookingData = [
                'date_id'           => $dateId,
                'participant_id'    => (int) $participant->id,
                'status'            => (string) ($data['status'] ?? ''),
                'waitlist_position' => $data['waitlist_position'] ?? null,
                'paid_at'           => $data['paid_at'] ?? null,
            ];

            if (!parent::save($bookingData)) {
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

    private function dateExists(int $dateId): bool
    {
        if ($dateId <= 0) {
            return false;
        }

        $db = $this->getDatabase();

        return (bool) $db->setQuery(
            $db->createQuery()
                ->select('1')
                ->from($db->quoteName('#__coursemanager_dates'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $dateId, ParameterType::INTEGER),
            0,
            1
        )->loadResult();
    }

    /**
     * Deleting is possible after an explicit confirmation (it changes the financial overview);
     * the cancel tokens of the bookings are removed as well.
     *
     * @param array<int|string> $pks
     */
    public function delete(&$pks): bool
    {
        $pks = array_values(array_filter(array_map('intval', (array) $pks)));

        if (!$pks || !parent::delete($pks)) {
            return false;
        }

        $db = $this->getDatabase();
        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName('#__coursemanager_booking_tokens'))
                ->whereIn($db->quoteName('booking_id'), $pks, ParameterType::INTEGER)
        )->execute();

        return true;
    }

    /**
     * Marks bookings as paid today (only those not yet paid) or clears the paid date.
     *
     * @param list<int> $pks
     */
    public function setPaid(array $pks, bool $paid): int
    {
        $pks = array_values(array_filter(array_map('intval', $pks)));

        if (!$pks) {
            return 0;
        }

        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->update($db->quoteName('#__coursemanager_bookings'))
            ->whereIn($db->quoteName('id'), $pks, ParameterType::INTEGER);

        if ($paid) {
            $now = Factory::getDate()->toSql();
            $query->set($db->quoteName('paid_at') . ' = :now')
                ->where($db->quoteName('paid_at') . ' IS NULL')
                ->bind(':now', $now);
        } else {
            $query->set($db->quoteName('paid_at') . ' = NULL');
        }

        $db->setQuery($query)->execute();

        return (int) $db->getAffectedRows();
    }
}
