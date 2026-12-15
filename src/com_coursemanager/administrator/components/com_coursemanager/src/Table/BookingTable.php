<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Table;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

/**
 * Booking table (#__coursemanager_bookings).
 */
class BookingTable extends AbstractTable
{
    protected array $nullableColumns = ['waitlist_position', 'price', 'paid_at', 'refund_amount', 'refunded_at', 'photo_consent_at', 'modified', 'modified_by'];

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__coursemanager_bookings', 'id', $db, $dispatcher);
    }

    public function check(): bool
    {
        if ((int) $this->date_id <= 0 || (int) $this->participant_id <= 0) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_DATE_REQUIRED'));

            return false;
        }

        if (BookingStatus::tryFrom((string) $this->status) === null) {
            $this->status = BookingStatus::Open->value;
        }

        if ($this->waitlist_position === null || trim((string) $this->waitlist_position) === '') {
            $this->waitlist_position = null;
        } else {
            $this->waitlist_position = max(1, (int) $this->waitlist_position);
        }

        foreach (['price', 'refund_amount'] as $column) {
            if (!property_exists($this, $column)) {
                continue;
            }

            if ($this->$column === null || trim((string) $this->$column) === '') {
                $this->$column = null;

                continue;
            }

            $amount = str_replace(',', '.', trim((string) $this->$column));

            if (!is_numeric($amount) || (float) $amount < 0) {
                $this->setError(Text::_('COM_COURSEMANAGER_ERROR_PRICE_INVALID'));

                return false;
            }

            $this->$column = round((float) $amount, 2);
        }

        return parent::check();
    }
}
