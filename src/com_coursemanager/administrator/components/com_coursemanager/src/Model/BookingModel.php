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
 * No emails are sent. Existing booking: the date cannot be changed; status, price, paid date, refund,
 * waitlist position and the participant's name, email and phone can (one participant per booking, PRD §14).
 * There is no separate participant administration.
 */
class BookingModel extends AdminModel
{
    public $typeAlias = 'com_coursemanager.booking';

    protected $text_prefix = 'COM_COURSEMANAGER_BOOKING';

    /**
     * Fields that only exist when creating a booking.
     */
    private const NEW_ONLY_FIELDS = ['date_id'];

    /**
     * Participant fields, not editable once the participant is anonymised.
     */
    private const PARTICIPANT_FIELDS = ['participant_name', 'participant_email', 'participant_phone'];

    public function getForm($data = [], $loadData = true): Form|false
    {
        $form = $this->loadForm('com_coursemanager.booking', 'booking', ['control' => 'jform', 'load_data' => $loadData]);

        if (!$form) {
            return false;
        }

        $id = (int) ($data['id'] ?? $form->getValue('id') ?? $this->getState($this->getName() . '.id'));

        if ($id > 0) {
            $fields = self::NEW_ONLY_FIELDS;

            if ($this->isAnonymized($id)) {
                $fields = array_merge($fields, self::PARTICIPANT_FIELDS);
            }

            foreach ($fields as $field) {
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
                $db->quoteName('p.anonymized_at'),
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
            return $this->saveExisting($id, $data);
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

            if (
                !$participant->save([
                'name'  => (string) ($data['participant_name'] ?? ''),
                'email' => (string) ($data['participant_email'] ?? ''),
                'phone' => $this->phone($data),
                ])
            ) {
                $db->transactionRollback();
                $this->setError($participant->getError());

                return false;
            }

            $price       = trim((string) ($data['price'] ?? ''));
            $bookingData = [
                'date_id'           => $dateId,
                'participant_id'    => (int) $participant->id,
                'status'            => (string) ($data['status'] ?? ''),
                'waitlist_position' => $data['waitlist_position'] ?? null,
                // Empty price: the price of the date at booking time (PRD §14 "Preis je Buchung").
                'price'             => $price !== '' ? $price : $this->datePrice($dateId),
                'paid_at'           => $data['paid_at'] ?? null,
                'refund_amount'     => $data['refund_amount'] ?? null,
                'refunded_at'       => $data['refunded_at'] ?? null,
                'photo_consent_at'  => $data['photo_consent_at'] ?? null,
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

    /**
     * Saves status, paid date and waitlist position of the booking plus the participant's contact data
     * (unless anonymised) in one transaction. The date cannot be changed.
     *
     * @param array<string, mixed> $data
     */
    private function saveExisting(int $id, array $data): bool
    {
        $participantId = $this->participantIds([$id])[0] ?? 0;

        if ($participantId <= 0) {
            $this->setError(Text::_('JLIB_APPLICATION_ERROR_NOT_EXIST'));

            return false;
        }

        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $participant = new ParticipantTable($db);

            if (!$participant->load($participantId)) {
                $db->transactionRollback();
                $this->setError(Text::_('JLIB_APPLICATION_ERROR_NOT_EXIST'));

                return false;
            }

            if (empty($participant->anonymized_at) && array_key_exists('participant_name', $data)) {
                $contact = [
                    'name'  => (string) ($data['participant_name'] ?? ''),
                    'email' => (string) ($data['participant_email'] ?? ''),
                    'phone' => $this->phone($data),
                ];

                if (!$participant->bind($contact) || !$participant->check() || !$participant->store(true)) {
                    $db->transactionRollback();
                    $this->setError($participant->getError());

                    return false;
                }
            }

            $bookingData = array_intersect_key($data, array_flip(['id', 'status', 'waitlist_position', 'price', 'paid_at', 'refund_amount', 'refunded_at', 'photo_consent_at']));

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

    /**
     * @param array<string, mixed> $data
     */
    private function phone(array $data): ?string
    {
        $phone = trim((string) ($data['participant_phone'] ?? ''));

        return $phone === '' ? null : $phone;
    }

    private function isAnonymized(int $bookingId): bool
    {
        $db = $this->getDatabase();

        return (bool) $db->setQuery(
            $db->createQuery()
                ->select('1')
                ->from($db->quoteName('#__coursemanager_bookings', 'b'))
                ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('b.participant_id'))
                ->where($db->quoteName('b.id') . ' = :id')
                ->where($db->quoteName('p.anonymized_at') . ' IS NOT NULL')
                ->bind(':id', $bookingId, ParameterType::INTEGER),
            0,
            1
        )->loadResult();
    }

    /**
     * Participant ids of the given bookings.
     *
     * @param list<int> $bookingIds
     *
     * @return list<int>
     */
    private function participantIds(array $bookingIds): array
    {
        if (!$bookingIds) {
            return [];
        }

        $db = $this->getDatabase();

        return array_values(array_unique(array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('participant_id'))
                ->from($db->quoteName('#__coursemanager_bookings'))
                ->whereIn($db->quoteName('id'), $bookingIds, ParameterType::INTEGER)
        )->loadColumn())));
    }

    private function datePrice(int $dateId): ?string
    {
        $db    = $this->getDatabase();
        $price = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('price'))
                ->from($db->quoteName('#__coursemanager_dates'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $dateId, ParameterType::INTEGER)
        )->loadResult();

        return $price === null ? null : (string) $price;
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
     * the cancel tokens of the bookings and participants left without a booking are removed as well.
     *
     * @param array<int|string> $pks
     */
    public function delete(&$pks): bool
    {
        $pks = array_values(array_filter(array_map('intval', (array) $pks)));

        if (!$pks) {
            return false;
        }

        $participantIds = $this->participantIds($pks);

        if (!parent::delete($pks)) {
            return false;
        }

        $db = $this->getDatabase();
        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName('#__coursemanager_booking_tokens'))
                ->whereIn($db->quoteName('booking_id'), $pks, ParameterType::INTEGER)
        )->execute();

        $stillBooked = $participantIds ? array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select('DISTINCT ' . $db->quoteName('participant_id'))
                ->from($db->quoteName('#__coursemanager_bookings'))
                ->whereIn($db->quoteName('participant_id'), $participantIds, ParameterType::INTEGER)
        )->loadColumn()) : [];
        $orphans = array_values(array_diff($participantIds, $stillBooked));

        if ($orphans) {
            $db->setQuery(
                $db->createQuery()
                    ->delete($db->quoteName('#__coursemanager_participants'))
                    ->whereIn($db->quoteName('id'), $orphans, ParameterType::INTEGER)
            )->execute();
        }

        return true;
    }

    /**
     * Data protection erasure without losing the bookkeeping: replaces name, email and phone of the
     * bookings' participants; bookings (status, paid) stay. Cancel tokens are removed.
     *
     * @param list<int> $pks booking ids
     *
     * @return int number of anonymised bookings
     */
    public function anonymize(array $pks): int
    {
        $pks            = array_values(array_filter(array_map('intval', $pks)));
        $participantIds = $this->participantIds($pks);

        if (!$participantIds) {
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
                    ->whereIn($db->quoteName('id'), $participantIds, ParameterType::INTEGER)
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
                    ->whereIn($db->quoteName('participant_id'), $participantIds, ParameterType::INTEGER)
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
