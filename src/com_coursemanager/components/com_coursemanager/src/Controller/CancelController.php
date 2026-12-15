<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Service\BookingMailer;
use CourseManager\Component\CourseManager\Site\Exception\BookingException;
use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/**
 * Visitor cancellation via the link of the participant mail (PRD §14.5).
 * Opening the link only shows the booking; cancelling needs the confirmation button (POST).
 */
class CancelController extends BaseController
{
    public function confirm(): void
    {
        DateListRenderer::loadLanguage();

        $token  = $this->input->post->getAlnum('token', '');
        $itemId = $this->input->getInt('Itemid', 0);
        $back   = Route::_('index.php?option=com_coursemanager&view=cancel&token=' . $token . ($itemId ? '&Itemid=' . $itemId : ''), false);

        if (!Session::checkToken()) {
            $this->setRedirect($back, Text::_('JINVALID_TOKEN_NOTICE'), 'error');

            return;
        }

        /** @var \CourseManager\Component\CourseManager\Site\Model\CancelModel $model */
        $model = $this->getModel('Cancel', 'Site', ['ignore_request' => true]);

        try {
            $result = $model->cancel(strtolower($token));
        } catch (BookingException $e) {
            $this->setRedirect($back, Text::_($e->getMessage()), 'warning');

            return;
        } catch (\Throwable $e) {
            BookingMailer::log('Cancellation failed: ' . $e->getMessage());
            $this->setRedirect($back, Text::_('COM_COURSEMANAGER_CANCEL_ERROR_FAILED'), 'error');

            return;
        }

        if ($result['freed']) {
            try {
                Factory::getContainer()->get(BookingMailer::class)->sendSlotFreed($result['booking_id']);
            } catch (\Throwable $e) {
                BookingMailer::log('Slot mail failed: ' . $e->getMessage());
            }
        }

        $this->setRedirect($back, Text::_('COM_COURSEMANAGER_CANCEL_SUCCESS'), 'success');
    }
}
