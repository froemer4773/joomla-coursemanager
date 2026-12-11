<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Model;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

/**
 * Stored mail templates (at most one per type, so no paging or filters).
 */
class MailtemplatesModel extends ListModel
{
    protected function getListQuery(): QueryInterface
    {
        $db = $this->getDatabase();

        return $db->createQuery()
            ->select($db->quoteName(['id', 'template_type', 'subject', 'created', 'modified']))
            ->from($db->quoteName('#__coursemanager_mail_templates'));
    }

    protected function populateState($ordering = null, $direction = null): void
    {
        parent::populateState($ordering, $direction);
        $this->setState('list.limit', 0);
        $this->setState('list.start', 0);
    }
}
