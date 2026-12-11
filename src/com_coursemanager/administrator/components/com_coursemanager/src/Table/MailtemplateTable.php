<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Table;

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Service\BookingMailer;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;

/**
 * Stored mail template, at most one per type.
 */
class MailtemplateTable extends AbstractTable
{
    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__coursemanager_mail_templates', 'id', $db, $dispatcher);
    }

    public function check(): bool
    {
        $this->subject = trim((string) $this->subject);

        if (!\in_array($this->template_type, BookingMailer::TYPES, true)) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_MAILTEMPLATE_TYPE'));

            return false;
        }

        if ($this->subject === '' || trim(strip_tags((string) $this->body_html)) === '') {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_MAILTEMPLATE_REQUIRED'));

            return false;
        }

        $id    = (int) $this->id;
        $type  = (string) $this->template_type;
        $query = $this->_db->createQuery()
            ->select('COUNT(*)')
            ->from($this->_db->quoteName('#__coursemanager_mail_templates'))
            ->where($this->_db->quoteName('template_type') . ' = :type')
            ->where($this->_db->quoteName('id') . ' <> :id')
            ->bind(':type', $type)
            ->bind(':id', $id, ParameterType::INTEGER);

        if ((int) $this->_db->setQuery($query)->loadResult() > 0) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_MAILTEMPLATE_EXISTS'));

            return false;
        }

        return parent::check();
    }
}
