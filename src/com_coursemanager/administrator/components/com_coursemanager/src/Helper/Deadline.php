<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;

/**
 * The one place that decides until when a visitor can cancel with the link of the booking mail.
 */
final class Deadline
{
    /**
     * UTC datetime until which the booking can be cancelled with the link.
     *
     * A booking that holds a place can be cancelled until the registration deadline of the date (the end of
     * the free cancellation). A non-binding entry (waiting list, request) can be withdrawn until the start.
     * Dates without a deadline (older data) count from the start.
     */
    public static function cancelUntil(string $status, ?string $deadlineUtc, string $startUtc): string
    {
        if (\in_array($status, BookingStatus::queued(), true)) {
            return $startUtc;
        }

        return $deadlineUtc ?: $startUtc;
    }
}
