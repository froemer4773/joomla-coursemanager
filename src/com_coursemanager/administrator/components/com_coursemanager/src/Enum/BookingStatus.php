<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Enum;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Booking status values (stored as in the legacy system) and the central counting rules
 * (PRD §6.4 and §14.2). Every count of "booked" places must use these helpers.
 */
enum BookingStatus: string
{
    case Open      = 'offen';
    case Confirmed = 'bestaetigt';
    case Request   = 'anfrage';
    case Waitlist  = 'warteliste';
    case Cancelled = 'storniert';

    /**
     * Statuses that occupy a place: offen + bestaetigt.
     *
     * @return list<string>
     */
    public static function occupying(): array
    {
        return [self::Open->value, self::Confirmed->value];
    }

    /**
     * Statuses shown as "not confirmed" on the dashboard: offen + anfrage.
     *
     * @return list<string>
     */
    public static function unconfirmed(): array
    {
        return [self::Open->value, self::Request->value];
    }

    /**
     * Statuses that hold a waitlist position: warteliste + anfrage.
     *
     * @return list<string>
     */
    public static function queued(): array
    {
        return [self::Waitlist->value, self::Request->value];
    }

    /**
     * Language key for the status label.
     */
    public function languageKey(): string
    {
        return 'COM_COURSEMANAGER_BOOKING_STATUS_' . strtoupper($this->value);
    }
}
