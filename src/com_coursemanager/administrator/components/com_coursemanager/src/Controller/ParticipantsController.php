<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;

/**
 * List actions for "participants".
 */
class ParticipantsController extends AdminController
{
    protected $text_prefix = 'COM_COURSEMANAGER_PARTICIPANT';

    public function getModel($name = 'Participant', $prefix = 'Administrator', $config = ['ignore_request' => true]): BaseDatabaseModel|bool
    {
        return parent::getModel($name, $prefix, $config);
    }

    /**
     * Anonymises the selected participants (erasure request without losing bookings).
     */
    public function anonymize(): void
    {
        $this->checkToken();

        $redirect = Route::_('index.php?option=com_coursemanager&view=participants', false);

        if (!$this->app->getIdentity()->authorise('core.edit', 'com_coursemanager')) {
            $this->setRedirect($redirect, Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'), 'error');

            return;
        }

        $ids = array_map('intval', (array) $this->input->get('cid', [], 'array'));

        /** @var \CourseManager\Component\CourseManager\Administrator\Model\ParticipantModel $model */
        $model = $this->getModel();
        $count = $model->anonymize($ids);

        $this->setRedirect($redirect, Text::plural('COM_COURSEMANAGER_PARTICIPANT_N_ITEMS_ANONYMIZED', $count));
    }
}
