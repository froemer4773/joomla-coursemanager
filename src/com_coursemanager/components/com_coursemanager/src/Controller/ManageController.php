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

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Site\Exception\BookingException;
use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use CourseManager\Component\CourseManager\Site\Helper\ManagerAccess;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

/**
 * Write actions of the frontend manager area: booking status and payment (POST + CSRF token).
 * No mails are sent (PRD §8: mails only for public bookings and visitor cancellations).
 */
class ManageController extends BaseController
{
    public function status(): void
    {
        $this->handle(function ($model, int $bookingId, int $dateId): string {
            $status = BookingStatus::tryFrom($this->input->post->getCmd('status', ''));

            if ($status === null || !$model->setStatus($bookingId, $dateId, $status)) {
                throw new BookingException('COM_COURSEMANAGER_MANAGE_NOT_FOUND');
            }

            return 'COM_COURSEMANAGER_MANAGE_STATUS_SAVED';
        });
    }

    public function paid(): void
    {
        $this->handle(function ($model, int $bookingId, int $dateId): string {
            $model->setPaid($bookingId, $dateId, $this->input->post->getInt('paid', 0) === 1);

            return 'COM_COURSEMANAGER_MANAGE_PAID_SAVED';
        });
    }

    public function add(): void
    {
        $this->handle(function ($model, int $bookingId, int $dateId): string {
            $name   = trim($this->input->post->getString('name', ''));
            $email  = trim($this->input->post->getString('email', ''));
            $phone  = trim($this->input->post->getString('phone', ''));
            $status = BookingStatus::tryFrom($this->input->post->getCmd('status', '')) ?? BookingStatus::Confirmed;

            if ($name === '' || !MailHelper::isEmailAddress($email)) {
                throw new BookingException('COM_COURSEMANAGER_MANAGE_ADD_INVALID');
            }

            $model->addBooking($dateId, $name, $email, $phone, $status);

            return 'COM_COURSEMANAGER_MANAGE_ADD_SAVED';
        });
    }

    /**
     * @param callable(\CourseManager\Component\CourseManager\Site\Model\ManageModel, int, int): string $action
     */
    private function handle(callable $action): void
    {
        DateListRenderer::loadLanguage();

        $dateId    = $this->input->post->getInt('date_id', 0);
        $bookingId = $this->input->post->getInt('booking_id', 0);
        $itemId    = $this->input->getInt('Itemid', 0);
        $back      = Route::_('index.php?option=com_coursemanager&view=manage&layout=date&id=' . $dateId . ($itemId ? '&Itemid=' . $itemId : ''), false)
            . ($bookingId ? '#cm-booking-' . $bookingId : '');

        if (!Session::checkToken()) {
            $this->setRedirect($back, Text::_('JINVALID_TOKEN_NOTICE'), 'error');

            return;
        }

        if (!ManagerAccess::canEdit()) {
            $this->setRedirect($back, Text::_('COM_COURSEMANAGER_MANAGE_NO_ACCESS'), 'error');

            return;
        }

        /** @var \CourseManager\Component\CourseManager\Site\Model\ManageModel $model */
        $model = $this->getModel('Manage', 'Site', ['ignore_request' => true]);

        try {
            $message = $action($model, $bookingId, $dateId);
        } catch (BookingException $e) {
            $this->setRedirect($back, Text::_($e->getMessage()), 'warning');

            return;
        }

        $this->setRedirect($back, Text::_($message), 'success');
    }
}
