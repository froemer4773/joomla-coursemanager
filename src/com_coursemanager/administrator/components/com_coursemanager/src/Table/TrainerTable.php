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
 * Trainer table (#__coursemanager_trainers).
 */
class TrainerTable extends AbstractTable
{
    protected array $nullableColumns = ['email', 'phone', 'bio', 'photo_url', 'modified', 'modified_by', 'checked_out', 'checked_out_time'];

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__coursemanager_trainers', 'id', $db, $dispatcher);

        $this->setColumnAlias('published', 'state');
    }

    public function check(): bool
    {
        $this->name  = trim((string) $this->name);
        $this->email = trim((string) $this->email);

        if ($this->name === '') {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_NAME_REQUIRED'));

            return false;
        }

        if ($this->email !== '' && !MailHelper::isEmailAddress($this->email)) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_EMAIL_INVALID'));

            return false;
        }

        return parent::check();
    }
}
