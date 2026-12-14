<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Controller;

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Administrator\Service\BookingMailer;
use CourseManager\Component\CourseManager\Site\Exception\BookingException;
use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use CourseManager\Component\CourseManager\Site\Helper\InputRules;
use CourseManager\Component\CourseManager\Site\Helper\RateLimiter;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;

/**
 * Public booking form (PRD §6.2). Answers JSON for the script and redirects without script.
 */
class BookingController extends BaseController
{
    public function submit(): void
    {
        DateListRenderer::loadLanguage();

        if (!Session::checkToken()) {
            $this->respond(false, Text::_('JINVALID_TOKEN_NOTICE'));

            return;
        }

        // Honeypot: bots fill every field. Pretend success, store nothing.
        if ($this->input->post->getString('cm_website', '') !== '') {
            $this->respond(true, Text::_('COM_COURSEMANAGER_BOOKING_SUCCESS'));

            return;
        }

        $dateId  = $this->input->post->getInt('date_id', 0);
        $name    = trim($this->input->post->getString('name', ''));
        $email   = trim($this->input->post->getString('email', ''));
        $phone   = trim($this->input->post->getString('phone', ''));
        $privacy = $this->input->post->getBool('privacy', false);

        if ($dateId <= 0 || $name === '' || $email === '') {
            $this->respond(false, Text::_('COM_COURSEMANAGER_BOOKING_ERROR_REQUIRED'));

            return;
        }

        if (!InputRules::isValidName($name)) {
            $this->respond(false, Text::_('COM_COURSEMANAGER_BOOKING_ERROR_NAME'));

            return;
        }

        if (mb_strlen($phone) > 50 || !InputRules::isValidPhone($phone)) {
            $this->respond(false, Text::_('COM_COURSEMANAGER_BOOKING_ERROR_PHONE'));

            return;
        }

        if (!MailHelper::isEmailAddress($email)) {
            $this->respond(false, Text::_('COM_COURSEMANAGER_ERROR_EMAIL_INVALID'));

            return;
        }

        $params = ComponentHelper::getParams('com_coursemanager');

        if (!$privacy) {
            $this->respond(false, Text::_('COM_COURSEMANAGER_BOOKING_ERROR_PRIVACY'));

            return;
        }

        // The checkbox is only shown, and therefore only required, when a terms page is configured.
        if ((int) $params->get('terms_menuitem', 0) > 0 && !$this->input->post->getBool('terms', false)) {
            $this->respond(false, Text::_('COM_COURSEMANAGER_BOOKING_ERROR_TERMS'));

            return;
        }

        $limiter = new RateLimiter(Factory::getContainer()->get(DatabaseInterface::class));

        if (!$limiter->hit('booking', (string) $this->input->server->getString('REMOTE_ADDR', ''), (int) $params->get('rate_limit_per_hour', 10))) {
            $this->respond(false, Text::_('COM_COURSEMANAGER_BOOKING_ERROR_RATE_LIMIT'));

            return;
        }

        /** @var \CourseManager\Component\CourseManager\Site\Model\BookingModel $model */
        $model = $this->getModel('Booking', 'Site', ['ignore_request' => true]);

        try {
            $photoConsent = (bool) $params->get('photo_consent', 0) && $this->input->post->getBool('photo_consent', false);
            $result       = $model->book($dateId, $name, mb_substr($email, 0, 255), $phone, $photoConsent);
        } catch (BookingException $e) {
            $this->respond(false, Text::_($e->getMessage()));

            return;
        } catch (\Throwable $e) {
            BookingMailer::log('Booking failed: ' . $e->getMessage());
            $this->respond(false, Text::_('COM_COURSEMANAGER_BOOKING_ERROR_FAILED'));

            return;
        }

        try {
            BookingMailer::create()->sendBookingMails($result['booking_id'], $this->cancelUrl($result['token']));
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
        $itemId = $this->input->post->getInt('Itemid', 0);

        $path = Route::link(
            'site',
            'index.php?option=com_coursemanager&view=cancel&token=' . $token . ($itemId > 0 ? '&Itemid=' . $itemId : ''),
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
