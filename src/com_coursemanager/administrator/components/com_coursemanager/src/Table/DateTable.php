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

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;

/**
 * Course date table (#__coursemanager_dates). All datetimes in UTC.
 */
class DateTable extends AbstractTable
{
    public const STATUSES = ['active', 'inactive', 'cancelled'];

    protected array $nullableColumns = [
        'trainer_id', 'end_at', 'registration_deadline', 'location', 'max_participants', 'price', 'notes', 'recurrence',
        'modified', 'modified_by', 'checked_out', 'checked_out_time',
    ];

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__coursemanager_dates', 'id', $db, $dispatcher);
    }

    public function check(): bool
    {
        if ((int) $this->course_id <= 0) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_COURSE_REQUIRED'));

            return false;
        }

        if (empty($this->start_at)) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_START_REQUIRED'));

            return false;
        }

        // The registration deadline is also the end of the free cancellation, so every date needs one.
        if (empty($this->registration_deadline)) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_DEADLINE_REQUIRED'));

            return false;
        }

        if ($this->registration_deadline > $this->start_at) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_DEADLINE_AFTER_START'));

            return false;
        }

        // Linked records must exist.
        if (!$this->recordExists('#__coursemanager_courses', (int) $this->course_id)) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_COURSE_NOT_FOUND'));

            return false;
        }

        if (!empty($this->trainer_id) && !$this->recordExists('#__coursemanager_trainers', (int) $this->trainer_id)) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_TRAINER_NOT_FOUND'));

            return false;
        }

        if (!\in_array($this->status, self::STATUSES, true)) {
            $this->status = 'active';
        }

        $this->registrations_count = max(0, (int) $this->registrations_count);

        // Empty = NULL: no trainer, unlimited places, no price.
        $this->trainer_id = empty($this->trainer_id) ? null : (int) $this->trainer_id;

        if ($this->max_participants === null || trim((string) $this->max_participants) === '') {
            $this->max_participants = null;
        } elseif (!ctype_digit(trim((string) $this->max_participants)) || (int) $this->max_participants < 1) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_MAX_PARTICIPANTS_INVALID'));

            return false;
        } else {
            $this->max_participants = (int) $this->max_participants;
        }

        if ($this->price === null || trim((string) $this->price) === '') {
            $this->price = null;
        } else {
            $price = str_replace(',', '.', trim((string) $this->price));

            if (!is_numeric($price) || (float) $price < 0) {
                $this->setError(Text::_('COM_COURSEMANAGER_ERROR_PRICE_INVALID'));

                return false;
            }

            $this->price = round((float) $price, 2);
        }

        return parent::check();
    }

    private function recordExists(string $table, int $id): bool
    {
        $db    = $this->_db;
        $query = $db->createQuery()
            ->select('1')
            ->from($db->quoteName($table))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);

        return (bool) $db->setQuery($query, 0, 1)->loadResult();
    }
}
