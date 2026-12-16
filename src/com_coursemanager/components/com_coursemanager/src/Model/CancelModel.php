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
use CourseManager\Component\CourseManager\Administrator\Helper\Deadline;
use CourseManager\Component\CourseManager\Site\Exception\BookingException;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;

/**
 * Visitor cancellation via the link of the participant mail.
 */
class CancelModel extends BaseDatabaseModel
{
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
        $type  = BookingModel::TOKEN_PURPOSE_CANCEL;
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
        $info->queued       = \in_array($info->status, BookingStatus::queued(), true);
        $info->cancel_until = Deadline::cancelUntil($info->status, $info->registration_deadline, $info->start_at);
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
}
