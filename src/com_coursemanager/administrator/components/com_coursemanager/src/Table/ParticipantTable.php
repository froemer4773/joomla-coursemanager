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
use Joomla\CMS\Mail\MailHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

/**
 * Participant table (#__coursemanager_participants). One record per booking (PRD §14.3).
 */
class ParticipantTable extends AbstractTable
{
    protected array $nullableColumns = ['phone', 'confirmed_at'];

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__coursemanager_participants', 'id', $db, $dispatcher);
    }

    public function check(): bool
    {
        $this->name  = trim((string) $this->name);
        $this->email = trim((string) $this->email);

        // Anonymised participants keep their bookings but have no valid address any more.
        if (!empty($this->anonymized_at)) {
            return parent::check();
        }

        if ($this->name === '') {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_NAME_REQUIRED'));

            return false;
        }

        if (!MailHelper::isEmailAddress($this->email)) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_EMAIL_INVALID'));

            return false;
        }

        return parent::check();
    }
}
