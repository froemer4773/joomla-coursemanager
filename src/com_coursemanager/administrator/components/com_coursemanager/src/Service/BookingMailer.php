<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Service;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Administrator\Helper\Deadline;
use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use CourseManager\Component\CourseManager\Administrator\Helper\Sessions;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\Mail;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Mail\MailTemplate;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

/**
 * Booking notifications.
 *
 * Mails are sent for public bookings, visitor cancellations and, on request, when a date is
 * cancelled. A failing mail never aborts the action: errors are logged, the public response never contains recipients.
 */
final class BookingMailer
{
    public const TYPE_PARTICIPANT = 'participant';
    public const TYPE_ADMIN       = 'admin';
    public const TYPE_SLOT_FREED  = 'slot_freed';
    public const TYPE_DATE_CANCELLED = 'date_cancelled';
    public const TYPE_CANCEL_CONFIRMED = 'cancel_confirmed';

    public const TYPES = [self::TYPE_PARTICIPANT, self::TYPE_ADMIN, self::TYPE_SLOT_FREED, self::TYPE_DATE_CANCELLED, self::TYPE_CANCEL_CONFIRMED];

    /**
     * Mail template ids in Joomla's mail templates (System → Mail Templates): "com_coursemanager.<type>".
     */
    public const TEMPLATE_PREFIX = 'com_coursemanager.';

    /**
     * Tags every template offers (replaced as {TAG}, case-insensitive). Shown in the template editor.
     */
    public const TAGS = [
        'participant_name', 'participant_email', 'participant_phone', 'course_title', 'course_location',
        'trainer_name', 'start_at', 'end_at', 'price', 'status_label', 'sessions', 'sessions_row',
        'cancel_link', 'cancel_until', 'open_requests',
    ];

    /**
     * Tags whose value is already HTML (all others are escaped by MailTemplate in the HTML body).
     */
    private const RAW_TAGS = ['sessions', 'sessions_row'];

    public function __construct(private DatabaseInterface $db, private Registry $params)
    {
    }

    /**
     * The default texts live in the site language file, so that backend and frontend use the same ones.
     */
    public static function loadLanguage(): void
    {
        $language = Factory::getApplication()->getLanguage();
        $language->load('com_coursemanager', JPATH_SITE . '/components/com_coursemanager')
            || $language->load('com_coursemanager', JPATH_SITE);
    }

    /**
     * Participant mail plus manager mail after a public booking.
     */
    public function sendBookingMails(int $bookingId, string $cancelUrl): void
    {
        self::loadLanguage();

        $context = $this->loadContext($bookingId);

        if ($context === null) {
            return;
        }

        $values = $this->placeholders($context, ['cancel_link' => $cancelUrl]);

        $this->send(self::TYPE_PARTICIPANT, $context->participant_email, $values);

        foreach ($this->managerRecipients($context->trainer_email, $context->participant_email) as $recipient) {
            $this->send(self::TYPE_ADMIN, $recipient, $values);
        }
    }

    /**
     * Confirmation to the participant after a visitor cancellation with the link of the booking mail.
     */
    public function sendCancelConfirmed(int $bookingId): void
    {
        self::loadLanguage();

        $context = $this->loadContext($bookingId);

        if ($context === null) {
            return;
        }

        $this->send(self::TYPE_CANCEL_CONFIRMED, $context->participant_email, $this->placeholders($context));
    }

    /**
     * Manager mail when a visitor cancellation frees an occupied place (no automatic move-up).
     */
    public function sendSlotFreed(int $bookingId): void
    {
        self::loadLanguage();

        $context = $this->loadContext($bookingId);

        if ($context === null) {
            return;
        }

        $values = $this->placeholders($context, ['open_requests' => (string) $this->countQueued((int) $context->date_id)]);

        foreach ($this->managerRecipients($context->trainer_email, null) as $recipient) {
            $this->send(self::TYPE_SLOT_FREED, $recipient, $values);
        }
    }

    /**
     * Tells everybody who holds or waits for a place that the date is cancelled.
     * One mail per booking.
     *
     * @param  list<int>  $bookingIds  from DateModel::getNotifiableBookingIds(), read before the bookings were cancelled
     *
     * @return array{sent: int, failed: int}
     */
    public function sendDateCancelled(array $bookingIds): array
    {
        self::loadLanguage();

        $result = ['sent' => 0, 'failed' => 0];
        foreach ($bookingIds as $bookingId) {
            $context = $this->loadContext($bookingId);

            if ($context === null) {
                continue;
            }

            $values = $this->placeholders($context);

            $result[$this->send(self::TYPE_DATE_CANCELLED, $context->participant_email, $values) ? 'sent' : 'failed']++;
        }

        return $result;
    }

    /**
     * Values for the mail template tags, once as plain text and once for the HTML body. The values are raw
     * (MailTemplate escapes them in the HTML body); only `sessions`, and `sessions_row` carry markup there.
     *
     * @param  array<string, string>  $extra  cancel_link, open_requests
     *
     * @return array{html: array<string, string>, plain: array<string, string>}
     */
    public function placeholders(object $context, array $extra = []): array
    {
        $isWaitlist = \in_array($context->status, BookingStatus::queued(), true);
        $sessions   = Sessions::forDates($this->db, [(int) $context->date_id])[(int) $context->date_id] ?? [];
        $series     = Sessions::summary($sessions);
        $price      = $context->booking_price ?? $context->date_price;
        $listHtml   = '';
        $listPlain  = [];

        foreach ($sessions as $session) {
            $cancelled = $session->status === Sessions::STATUS_CANCELLED;
            $text      = Sessions::label($session) . ($session->note ? ' (' . $session->note . ')' : '');
            $label     = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
            $listHtml .= ($listHtml === '' ? '' : '<br>') . ($cancelled ? '<s>' . $label . '</s>' : $label);
            $listPlain[] = ($cancelled ? '(' . Text::_('COM_COURSEMANAGER_SESSION_STATUS_CANCELLED') . ') ' : '') . $text;
        }

        $heading = $series === null ? '' : Text::plural('COM_COURSEMANAGER_MAIL_SESSIONS', $series->count);

        $text = [
            'participant_name'  => (string) $context->participant_name,
            'participant_email' => (string) $context->participant_email,
            'participant_phone' => (string) ($context->participant_phone ?: '-'),
            'course_title'      => (string) $context->course_title,
            'course_location'   => (string) ($context->location ?: '-'),
            'trainer_name'      => (string) ($context->trainer_name ?: '-'),
            'start_at'          => Format::dateTime($context->start_at),
            'end_at'            => Format::dateTime($context->end_at),
            'price'             => $price === null ? '-' : Format::price($price)
                . ($series !== null && $series->count > 1 ? ' ' . Text::plural('COM_COURSEMANAGER_SERIES_PRICE_FOR_ALL', $series->count) : ''),
            'status_label'      => Text::_($isWaitlist ? 'COM_COURSEMANAGER_MAIL_LABEL_WAITLIST' : 'COM_COURSEMANAGER_MAIL_LABEL_BOOKING'),
            'cancel_link'       => (string) ($extra['cancel_link'] ?? ''),
            'cancel_until'      => Format::dateTime(Deadline::cancelUntil((string) $context->status, $context->registration_deadline, $context->start_at)),
            'open_requests'     => (string) ($extra['open_requests'] ?? '0'),
        ];

        return [
            'html'  => $text + [
                'sessions'     => $listHtml,
                'sessions_row' => $series === null ? '' : '<tr><th style=\'text-align:left;padding:4px 12px 4px 0;vertical-align:top\'>'
                    . htmlspecialchars($heading, ENT_QUOTES, 'UTF-8') . '</th><td style=\'padding:4px 0\'>' . $listHtml . '</td></tr>',
            ],
            'plain' => $text + [
                'sessions'     => implode("\n", $listPlain),
                'sessions_row' => $series === null ? '' : $heading . ":\n" . implode("\n", $listPlain),
            ],
        ];
    }

    /**
     * Users who may manage the component (permission core.manage) and have "Receive System Emails" enabled,
     * plus the trainer; case-insensitively unique, without the participant.
     *
     * @return list<string>
     */
    public function managerRecipients(?string $trainerEmail, ?string $participantEmail): array
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['id', 'email']))
            ->from($this->db->quoteName('#__users'))
            ->where($this->db->quoteName('block') . ' = 0')
            ->where($this->db->quoteName('sendEmail') . ' = 1');

        $userFactory = Factory::getContainer()->get(UserFactoryInterface::class);
        $emails      = [];

        foreach ($this->db->setQuery($query)->loadObjectList() ?: [] as $row) {
            if ($userFactory->loadUserById((int) $row->id)->authorise('core.manage', 'com_coursemanager')) {
                $emails[] = $row->email;
            }
        }

        if (!empty($trainerEmail)) {
            $emails[] = $trainerEmail;
        }

        $result  = [];
        $exclude = strtolower(trim((string) $participantEmail));

        foreach ($emails as $email) {
            $key = strtolower(trim((string) $email));

            if ($key === '' || $key === $exclude || isset($result[$key]) || !MailHelper::isEmailAddress($key)) {
                continue;
            }

            $result[$key] = trim((string) $email);
        }

        return array_values($result);
    }

    /**
     * Booking with participant, date, course and trainer.
     */
    public function loadContext(int $bookingId): ?object
    {
        $db    = $this->db;
        $query = $db->createQuery()
            ->select([
                $db->quoteName('b.id'),
                $db->quoteName('b.status'),
                $db->quoteName('b.date_id'),
                $db->quoteName('b.price', 'booking_price'),
                $db->quoteName('d.price', 'date_price'),
                $db->quoteName('p.name', 'participant_name'),
                $db->quoteName('p.email', 'participant_email'),
                $db->quoteName('p.phone', 'participant_phone'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('d.registration_deadline'),
                $db->quoteName('d.location'),
                $db->quoteName('c.title', 'course_title'),
                $db->quoteName('t.name', 'trainer_name'),
                $db->quoteName('t.email', 'trainer_email'),
            ])
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('b.participant_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_dates', 'd'), $db->quoteName('d.id') . ' = ' . $db->quoteName('b.date_id'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->join('LEFT', $db->quoteName('#__coursemanager_trainers', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('d.trainer_id'))
            ->where($db->quoteName('b.id') . ' = :id')
            ->bind(':id', $bookingId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject() ?: null;
    }

    private function countQueued(int $dateId): int
    {
        $query = $this->db->createQuery()
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__coursemanager_bookings'))
            ->where($this->db->quoteName('date_id') . ' = :date')
            ->whereIn($this->db->quoteName('status'), BookingStatus::queued(), ParameterType::STRING)
            ->bind(':date', $dateId, ParameterType::INTEGER);

        return (int) $this->db->setQuery($query)->loadResult();
    }

    /**
     * Sends one mail with the Joomla mail template "com_coursemanager.<type>" (subject, plain and HTML body
     * and the mail format come from System → Mail Templates). Never throws: failures are logged.
     *
     * @param  array{html: array<string, string>, plain: array<string, string>}  $values
     */
    private function send(string $type, string $recipient, array $values): bool
    {
        try {
            $mail = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();

            if (!$mail instanceof Mail) {
                return false;
            }

            $template = new MailTemplate(self::TEMPLATE_PREFIX . $type, $this->languageTag(), $mail);
            $template->addRecipient($recipient);

            $template->addTemplateData($values['html']);
            $template->addTemplateData($values['plain'], true);
            // Visitor input ends up in the HTML body: escape everything except the tags that carry markup.
            $template->addUnsafeTags(array_diff(array_keys($values['html']), self::RAW_TAGS));

            if (!$template->send()) {
                self::log('Mail could not be sent: template "' . self::TEMPLATE_PREFIX . $type . '" missing or sending failed');

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            self::log('Mail could not be sent: ' . $e->getMessage());

            return false;
        }
    }

    /**
     * Language of the mail: the language of the visitor on the site, the site default language in the backend.
     */
    private function languageTag(): string
    {
        $app = Factory::getApplication();

        return $app->isClient('site')
            ? $app->getLanguage()->getTag()
            : (string) ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
    }

    /**
     * Writes to administrator/logs/com_coursemanager.php (never into the public response).
     */
    public static function log(string $message): void
    {
        static $registered = false;

        if (!$registered) {
            Log::addLogger(['text_file' => 'com_coursemanager.php'], Log::ALL, ['com_coursemanager']);
            $registered = true;
        }

        Log::add($message, Log::WARNING, 'com_coursemanager');
    }
}
