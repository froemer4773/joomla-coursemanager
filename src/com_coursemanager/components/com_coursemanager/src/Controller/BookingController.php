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
use CourseManager\Component\CourseManager\Administrator\Service\BookingMailer;
use CourseManager\Component\CourseManager\Site\Exception\BookingException;
use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/**
 * Public booking form (PRD §6.2). Answers JSON for the script and redirects without script.
 */
class BookingController extends BaseController
{
    public function submit(): void
    {
        DateListRenderer::loadLanguage();

        // No redirect: the script expects a JSON answer.
        if (!$this->checkToken('post', false)) {
            $this->respond(false, Text::_('JINVALID_TOKEN_NOTICE'));

            return;
        }

        /** @var \CourseManager\Component\CourseManager\Site\Model\BookingModel $model */
        $model = $this->getModel('Booking', 'Site', ['ignore_request' => true]);
        $form  = $model->getForm();

        if (!$form) {
            BookingMailer::log('Booking form could not be loaded: ' . $model->getError());
            $this->respond(false, Text::_('COM_COURSEMANAGER_BOOKING_ERROR_FAILED'));

            return;
        }

        // Filters and validates with forms/public_booking.xml: rules, required fields, Joomla captcha (if configured).
        $data = $model->validate($form, $this->input->post->get('jform', [], 'array'));

        if ($data === false) {
            $messages = array_map(
                static fn ($error): string => $error instanceof \Exception ? $error->getMessage() : (string) $error,
                $model->getErrors()
            );

            $this->respond(false, implode(' ', $messages) ?: Text::_('COM_COURSEMANAGER_BOOKING_ERROR_REQUIRED'));

            return;
        }

        $dateId = (int) ($data['date_id'] ?? 0);

        if ($dateId <= 0) {
            $this->respond(false, Text::_('COM_COURSEMANAGER_BOOKING_ERROR_NOT_FOUND'));

            return;
        }

        try {
            $result = $model->book(
                $dateId,
                trim((string) $data['name']),
                mb_substr(trim((string) $data['email']), 0, 255),
                trim((string) ($data['phone'] ?? '')),
                !empty($data['photo_consent'])
            );
        } catch (BookingException $e) {
            $this->respond(false, Text::_($e->getMessage()));

            return;
        } catch (\Throwable $e) {
            BookingMailer::log('Booking failed: ' . $e->getMessage());
            $this->respond(false, Text::_('COM_COURSEMANAGER_BOOKING_ERROR_FAILED'));

            return;
        }

        try {
            Factory::getContainer()->get(BookingMailer::class)->sendBookingMails($result['booking_id'], $this->cancelUrl($result['token']));
        } catch (\Throwable $e) {
            BookingMailer::log('Booking mails failed: ' . $e->getMessage());
        }

        $isWaitlist = $result['status'] === BookingStatus::Waitlist->value;

        /** @var \CourseManager\Component\CourseManager\Site\Model\DatesModel $dates */
        $dates = $this->getModel('Dates', 'Site', ['ignore_request' => true]);
        $date  = $dates->getDate($dateId);

        $this->respond(
            true,
            Text::_($isWaitlist ? 'COM_COURSEMANAGER_WAITLIST_SUCCESS' : 'COM_COURSEMANAGER_BOOKING_SUCCESS'),
            $date ? DateListRenderer::rowState($date) : ['id' => $dateId, 'removed' => true]
        );
    }

    private function cancelUrl(string $token): string
    {
        // No Itemid: the router picks the date list menu item (or /component/coursemanager/cancel/<token>).
        $path = Route::link(
            'site',
            'index.php?option=com_coursemanager&view=cancel&token=' . $token,
            false,
            Route::TLS_IGNORE,
            false
        );

        // The host of the request is chosen by the visitor, so a configured address takes precedence.
        $configured = trim((string) ComponentHelper::getParams('com_coursemanager')->get('site_url', ''))
            ?: trim((string) $this->app->get('live_site', ''));
        $base = new Uri($configured);

        if (!$base->getScheme() || !$base->getHost()) {
            $base = new Uri(Uri::root());
        }

        return $base->toString(['scheme', 'host', 'port']) . $path;
    }

    /**
     * @param array<string, mixed>|null $data
     */
    private function respond(bool $success, string $message, ?array $data = null): void
    {
        if ($this->input->post->getBool('ajax', false)) {
            $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
            $this->app->sendHeaders();
            echo new JsonResponse($data, $message, !$success);
            $this->app->close();
        }

        $return = base64_decode($this->input->post->getBase64('return', ''), true);

        if (!$return || !Uri::isInternal($return)) {
            $return = Route::_('index.php?option=com_coursemanager&view=dates', false);
        }

        $this->setRedirect($return, $message, $success ? 'success' : 'error');
    }
}
