<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Model;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Administrator\Table\BookingTable;
use CourseManager\Component\CourseManager\Administrator\Table\ParticipantTable;
use CourseManager\Component\CourseManager\Site\Exception\BookingException;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\Database\ParameterType;

/**
 * Public booking (PRD §6.2 with the corrections of §6.2 and §14) and visitor cancellation (§14.5).
 */
class BookingModel extends FormModel
{
    /**
     * Public booking form (forms/public_booking.xml). The form path is added explicitly because the model also runs
     * inside module and plugin requests, where JPATH_COMPONENT is not this component.
     *
     * @param array<string, mixed>|object $data     Form data
     * @param bool                        $loadData Not used: the page may be cached, so no stored input is filled in.
     *
     * @return Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        Form::addFormPath(JPATH_SITE . '/components/com_coursemanager/forms');

        return $this->loadForm('com_coursemanager.public_booking', 'public_booking', ['control' => 'jform', 'load_data' => false]) ?: false;
    }

    /**
     * Fields that depend on the component options are only part of the form when the option is set.
     */
    protected function preprocessForm(Form $form, $data, $group = 'content')
    {
        $params = ComponentHelper::getParams('com_coursemanager');

        if ((int) $params->get('terms_menuitem', 0) <= 0) {
            $form->removeField('terms');
        }

        if (!(bool) $params->get('photo_consent', 0)) {
            $form->removeField('photo_consent');
        }

        parent::preprocessForm($form, $data, $group);
    }

    public const TOKEN_PURPOSE_CANCEL = 'cancel';

    /**
     * Creates participant, booking and cancel token in one transaction. The date row is locked
     * (SELECT … FOR UPDATE), so parallel bookings cannot overbook.
     *
     * @return array{booking_id: int, status: string, token: string}
     *
     * @throws BookingException
     */
    public function book(int $dateId, string $name, string $email, string $phone, bool $photoConsent = false): array
    {
        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $date = $db->setQuery(
                'SELECT ' . $db->quoteName('d.start_at') . ', ' . $db->quoteName('d.registration_deadline') . ', '
                . $db->quoteName('d.max_participants') . ', ' . $db->quoteName('d.price') . ', ' . $db->quoteName('d.status') . ', ' . $db->quoteName('c.state', 'course_state')
                . ' FROM ' . $db->quoteName('#__coursemanager_dates', 'd')
                . ' INNER JOIN ' . $db->quoteName('#__coursemanager_courses', 'c') . ' ON ' . $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id')
                . ' WHERE ' . $db->quoteName('d.id') . ' = ' . (int) $dateId
                . ' FOR UPDATE'
            )->loadObject();

            if (!$date || (int) $date->course_state !== 1) {
                throw new BookingException('COM_COURSEMANAGER_BOOKING_ERROR_NOT_FOUND');
            }

            $now = Factory::getDate();

            if ($date->status !== 'active' || Factory::getDate($date->start_at)->toUnix() <= $now->toUnix()) {
                throw new BookingException('COM_COURSEMANAGER_BOOKING_ERROR_NOT_AVAILABLE');
            }

            $max         = $date->max_participants === null ? null : (int) $date->max_participants;
            $booked      = $this->countByStatus($dateId, BookingStatus::occupying());
            $waitlistOnly = DatesModel::isWaitlistOnly($max, $booked, $date->start_at, $date->registration_deadline);

            $participant = new ParticipantTable($db);

            if (!$participant->save(['name' => $name, 'email' => $email, 'phone' => $phone])) {
                throw new BookingException($participant->getError() ?: 'COM_COURSEMANAGER_BOOKING_ERROR_FAILED');
            }

            $booking = new BookingTable($db);
            // PRD §14 (after first test): free place → confirmed, otherwise waiting list.
            $status  = $waitlistOnly ? BookingStatus::Waitlist->value : BookingStatus::Confirmed->value;

            if (
                !$booking->save([
                'date_id'           => $dateId,
                'participant_id'    => (int) $participant->id,
                'status'            => $status,
                'waitlist_position' => $waitlistOnly ? $this->maxWaitlistPosition($dateId) + 1 : null,
                // Price at booking time (PRD §14 "Preis je Buchung").
                'price'             => $date->price,
                'photo_consent_at'  => $photoConsent ? $now->toSql() : null,
                ])
            ) {
                throw new BookingException('COM_COURSEMANAGER_BOOKING_ERROR_FAILED');
            }

            $token = bin2hex(random_bytes(32));
            $this->storeToken((int) $booking->id, $token, $date->registration_deadline ?: $date->start_at);

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }

        return ['booking_id' => (int) $booking->id, 'status' => $status, 'token' => $token];
    }

    /**
     * @param list<string> $statuses
     */
    private function countByStatus(int $dateId, array $statuses): int
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__coursemanager_bookings'))
            ->where($db->quoteName('date_id') . ' = :date')
            ->whereIn($db->quoteName('status'), $statuses, ParameterType::STRING)
            ->bind(':date', $dateId, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult();
    }

    private function maxWaitlistPosition(int $dateId): int
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select('MAX(' . $db->quoteName('waitlist_position') . ')')
            ->from($db->quoteName('#__coursemanager_bookings'))
            ->where($db->quoteName('date_id') . ' = :date')
            ->whereIn($db->quoteName('status'), BookingStatus::queued(), ParameterType::STRING)
            ->bind(':date', $dateId, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult();
    }

    private function storeToken(int $bookingId, string $token, string $expiresUtc): void
    {
        $db      = $this->getDatabase();
        $hash    = hash('sha256', $token);
        $purpose = self::TOKEN_PURPOSE_CANCEL;
        $now     = Factory::getDate()->toSql();

        $db->setQuery(
            $db->createQuery()
                ->insert($db->quoteName('#__coursemanager_booking_tokens'))
                ->columns($db->quoteName(['booking_id', 'token_hash', 'purpose', 'expires_at', 'created']))
                ->values(':booking, :hash, :purpose, :expires, :created')
                ->bind(':booking', $bookingId, ParameterType::INTEGER)
                ->bind(':hash', $hash)
                ->bind(':purpose', $purpose)
                ->bind(':expires', $expiresUtc)
                ->bind(':created', $now)
        )->execute();
    }
}
