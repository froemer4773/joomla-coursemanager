<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Model;

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Administrator\Table\BookingTable;
use CourseManager\Component\CourseManager\Administrator\Table\ParticipantTable;
use CourseManager\Component\CourseManager\Site\Exception\BookingException;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

/**
 * Public booking (PRD §6.2 with the corrections of §6.2 and §14) and visitor cancellation (§14.5).
 */
class BookingModel extends BaseDatabaseModel
{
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

            if (!$booking->save([
                'date_id'           => $dateId,
                'participant_id'    => (int) $participant->id,
                'status'            => $status,
                'waitlist_position' => $waitlistOnly ? $this->maxWaitlistPosition($dateId) + 1 : null,
                // Price at booking time (PRD §14 "Preis je Buchung").
                'price'             => $date->price,
                'photo_consent_at'  => $photoConsent ? $now->toSql() : null,
            ])) {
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
     * Booking behind a cancel token, with the flags the cancel page needs; null if the token is unknown.
     */
    public function getCancelInfo(string $token): ?object
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        $db    = $this->getDatabase();
        $hash  = hash('sha256', $token);
        $type  = self::TOKEN_PURPOSE_CANCEL;
        $query = $db->createQuery()
            ->select([
                $db->quoteName('k.id', 'token_id'),
                $db->quoteName('k.used_at'),
                $db->quoteName('b.id', 'booking_id'),
                $db->quoteName('b.status'),
                $db->quoteName('p.name', 'participant_name'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('d.registration_deadline'),
                $db->quoteName('d.location'),
                $db->quoteName('c.title', 'course_title'),
            ])
            ->from($db->quoteName('#__coursemanager_booking_tokens', 'k'))
            ->join('INNER', $db->quoteName('#__coursemanager_bookings', 'b'), $db->quoteName('b.id') . ' = ' . $db->quoteName('k.booking_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('b.participant_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->where($db->quoteName('k.token_hash') . ' = :hash')
            ->where($db->quoteName('k.purpose') . ' = :purpose')
            ->bind(':hash', $hash)
            ->bind(':purpose', $type);

        $info = $db->setQuery($query)->loadObject();

        if (!$info) {
            return null;
        }

        // Deadline is evaluated now (the date may have been moved since the mail was sent).
        $info->cancel_until = $info->registration_deadline ?: $info->start_at;
        $info->cancelled    = $info->status === BookingStatus::Cancelled->value;
        $info->expired      = Factory::getDate()->toUnix() >= Factory::getDate($info->cancel_until)->toUnix();

        return $info;
    }

    /**
     * Sets the booking to "storniert". Returns whether an occupied place was freed.
     *
     * @throws BookingException
     */
    public function cancel(string $token): array
    {
        $info = $this->getCancelInfo($token);

        if ($info === null) {
            throw new BookingException('COM_COURSEMANAGER_CANCEL_ERROR_INVALID');
        }

        if ($info->cancelled) {
            throw new BookingException('COM_COURSEMANAGER_CANCEL_ALREADY');
        }

        if ($info->expired) {
            throw new BookingException('COM_COURSEMANAGER_CANCEL_ERROR_EXPIRED');
        }

        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $status = (string) $db->setQuery(
                'SELECT ' . $db->quoteName('status') . ' FROM ' . $db->quoteName('#__coursemanager_bookings')
                . ' WHERE ' . $db->quoteName('id') . ' = ' . (int) $info->booking_id . ' FOR UPDATE'
            )->loadResult();

            if ($status === BookingStatus::Cancelled->value) {
                throw new BookingException('COM_COURSEMANAGER_CANCEL_ALREADY');
            }

            $now       = Factory::getDate()->toSql();
            $cancelled = BookingStatus::Cancelled->value;
            $bookingId = (int) $info->booking_id;
            $tokenId   = (int) $info->token_id;

            $db->setQuery(
                $db->createQuery()
                    ->update($db->quoteName('#__coursemanager_bookings'))
                    ->set($db->quoteName('status') . ' = :status')
                    ->set($db->quoteName('modified') . ' = :now')
                    ->where($db->quoteName('id') . ' = :id')
                    ->bind(':status', $cancelled)
                    ->bind(':now', $now)
                    ->bind(':id', $bookingId, ParameterType::INTEGER)
            )->execute();

            $db->setQuery(
                $db->createQuery()
                    ->update($db->quoteName('#__coursemanager_booking_tokens'))
                    ->set($db->quoteName('used_at') . ' = :now')
                    ->where($db->quoteName('id') . ' = :id')
                    ->bind(':now', $now)
                    ->bind(':id', $tokenId, ParameterType::INTEGER)
            )->execute();

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }

        return ['booking_id' => $bookingId, 'freed' => \in_array($status, BookingStatus::occupying(), true)];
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
