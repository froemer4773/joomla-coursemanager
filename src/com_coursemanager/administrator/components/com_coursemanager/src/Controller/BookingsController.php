<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;

/**
 * List actions for "bookings".
 */
class BookingsController extends AdminController
{
    protected $text_prefix = 'COM_COURSEMANAGER_BOOKING';

    public function getModel($name = 'Booking', $prefix = 'Administrator', $config = ['ignore_request' => true]): BaseDatabaseModel|bool
    {
        return parent::getModel($name, $prefix, $config);
    }

    public function paid(): void
    {
        $this->setPaid(true);
    }

    public function unpaid(): void
    {
        $this->setPaid(false);
    }

    /**
     * Anonymises the participants of the selected bookings (erasure request without losing bookings).
     */
    public function anonymize(): void
    {
        $this->checkToken();

        $redirect = Route::_('index.php?option=com_coursemanager&view=bookings', false);

        if (!$this->app->getIdentity()->authorise('core.edit', 'com_coursemanager')) {
            $this->setRedirect($redirect, Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'), 'error');

            return;
        }

        /** @var \CourseManager\Component\CourseManager\Administrator\Model\BookingModel $model */
        $model = $this->getModel();
        $count = $model->anonymize(array_map('intval', (array) $this->input->get('cid', [], 'array')));

        $this->setRedirect($redirect, Text::plural('COM_COURSEMANAGER_BOOKING_N_ITEMS_ANONYMIZED', $count));
    }

    private function setPaid(bool $paid): void
    {
        $this->checkToken();

        $redirect = Route::_('index.php?option=com_coursemanager&view=bookings', false);

        if (!$this->app->getIdentity()->authorise('core.edit', 'com_coursemanager')) {
            $this->setRedirect($redirect, Text::_('JLIB_APPLICATION_ERROR_EDIT_NOT_PERMITTED'), 'error');

            return;
        }

        /** @var \CourseManager\Component\CourseManager\Administrator\Model\BookingModel $model */
        $model = $this->getModel();
        $count = $model->setPaid(array_map('intval', (array) $this->input->get('cid', [], 'array')), $paid);

        $this->setRedirect($redirect, Text::plural($paid ? 'COM_COURSEMANAGER_BOOKING_N_ITEMS_PAID' : 'COM_COURSEMANAGER_BOOKING_N_ITEMS_UNPAID', $count));
    }
}
