<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;

/**
 * Edit controller for one mail template.
 */
class MailtemplateController extends FormController
{
    protected $text_prefix = 'COM_COURSEMANAGER_MAILTEMPLATE';

    /**
     * Keeps the requested type when a new template is opened.
     */
    protected function getRedirectToItemAppend($recordId = null, $urlVar = 'id'): string
    {
        $append = parent::getRedirectToItemAppend($recordId, $urlVar);
        $type   = $this->input->getCmd('type', '');

        if ($type !== '' && empty($recordId)) {
            $append .= '&type=' . $type;
        }

        return $append;
    }
}
