<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Service;

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use CourseManager\Component\CourseManager\Administrator\Helper\Sessions;
use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\Mail;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

/**
 * Booking notifications (PRD §6.3, §14.5, §14.8, §14.9).
 *
 * Mails are sent for public bookings, visitor cancellations and, on request, when a date is
 * cancelled (FR-001). A failing mail never aborts the action: errors are logged, the public response never contains recipients.
 */
final class BookingMailer
{
    public const TYPE_PARTICIPANT = 'participant';
    public const TYPE_ADMIN       = 'admin';
    public const TYPE_SLOT_FREED  = 'slot_freed';
    public const TYPE_DATE_CANCELLED = 'date_cancelled';

    public const TYPES = [self::TYPE_PARTICIPANT, self::TYPE_ADMIN, self::TYPE_SLOT_FREED, self::TYPE_DATE_CANCELLED];

    /**
     * Placeholders whose value is inserted as HTML (all others are escaped).
     */
    private const RAW_PLACEHOLDERS = ['footer', 'sessions', 'sessions_row'];

    public function __construct(private DatabaseInterface $db, private Registry $params)
    {
    }

    public static function create(): self
    {
        self::loadLanguage();

        return new self(Factory::getContainer()->get(DatabaseInterface::class), ComponentHelper::getParams('com_coursemanager'));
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
        $context = $this->loadContext($bookingId);

        if ($context === null) {
            return;
        }

        $values = $this->placeholders($context, ['cancel_link' => $cancelUrl]);

        [$subject, $body] = $this->render(self::TYPE_PARTICIPANT, $values);
        $this->send($context->participant_email, $subject, $body);

        [$subject, $body] = $this->render(self::TYPE_ADMIN, $values);

        foreach ($this->managerRecipients($context->trainer_email, $context->participant_email) as $recipient) {
            $this->send($recipient, $subject, $body);
        }
    }

    /**
     * Manager mail when a visitor cancellation frees an occupied place (no automatic move-up).
     */
    public function sendSlotFreed(int $bookingId): void
    {
        $context = $this->loadContext($bookingId);

        if ($context === null) {
            return;
        }

        $values = $this->placeholders($context, ['open_requests' => (string) $this->countQueued((int) $context->date_id)]);

        [$subject, $body] = $this->render(self::TYPE_SLOT_FREED, $values);

        foreach ($this->managerRecipients($context->trainer_email, null) as $recipient) {
            $this->send($recipient, $subject, $body);
        }
    }

    /**
     * Tells everybody who holds or waits for a place that the date is cancelled (FR-001).
     * One mail per booking.
     *
     * @param  list<int>  $bookingIds  from dateRecipientIds(), read before the bookings were cancelled
     *
     * @return array{sent: int, failed: int}
     */
    public function sendDateCancelled(array $bookingIds): array
    {
        $result = ['sent' => 0, 'failed' => 0];
        // Without a configured footer none is added: the neutral default talks about attending.
        $footer = trim((string) $this->params->get('mail_default_footer', ''));

        foreach ($bookingIds as $bookingId) {
            $context = $this->loadContext($bookingId);

            if ($context === null) {
                continue;
            }

            [$subject, $body] = $this->render(self::TYPE_DATE_CANCELLED, $this->placeholders($context, ['footer' => $footer]));

            $result[$this->send($context->participant_email, $subject, $body) ? 'sent' : 'failed']++;
        }

        return $result;
    }

    /**
     * Bookings of a date that are informed about its cancellation. Anonymised bookings have no
     * address and are left out.
     *
     * @return list<int>
     */
    public function dateRecipientIds(int $dateId): array
    {
        $db    = $this->db;
        $query = $db->createQuery()
            ->select($db->quoteName('b.id'))
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('b.participant_id'))
            ->where($db->quoteName('b.date_id') . ' = :date')
            ->where($db->quoteName('p.email') . ' <> ' . $db->quote(''))
            ->whereIn($db->quoteName('b.status'), array_merge(BookingStatus::occupying(), BookingStatus::queued()), ParameterType::STRING)
            ->order($db->quoteName('b.id'))
            ->bind(':date', $dateId, ParameterType::INTEGER);

        return array_map('intval', $this->db->setQuery($query)->loadColumn());
    }

    /**
     * Subject and HTML body of a template type with replaced placeholders.
     *
     * @param  array<string, string>  $values
     *
     * @return array{0: string, 1: string}
     */
    public function render(string $type, array $values): array
    {
        [$subject, $body] = $this->loadTemplate($type) ?? self::defaultTemplate($type);

        // WYSIWYG editors may store href="{{cancel_link}}" URL-encoded or with a path in front.
        $body = str_ireplace(['%7B%7B', '%7D%7D'], ['{{', '}}'], $body);
        $body = preg_replace('~(href=")[^"]*?(\{\{\w+\}\})"~i', '$1$2"', $body);

        $plain = [];
        $html  = [];

        foreach ($values as $key => $value) {
            $plain['{{' . $key . '}}'] = $value;
            $html['{{' . $key . '}}']  = \in_array($key, self::RAW_PLACEHOLDERS, true) ? $value : htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
        }

        // Header lines must not contain markup or line breaks.
        $subject = MailHelper::cleanSubject(strtr($subject, $plain));
        $subject = trim(preg_replace('/\s+/u', ' ', strip_tags($subject)));

        return [$subject, strtr($body, $html)];
    }

    /**
     * Neutral default template (PRD §6.3; the operator text belongs into the options or the stored template).
     *
     * @return array{0: string, 1: string}
     */
    public static function defaultTemplate(string $type): array
    {
        self::loadLanguage();

        $rows = [
            'COM_COURSEMANAGER_MAIL_PARTICIPANT' => '{{participant_name}}',
            'COM_COURSEMANAGER_MAIL_EMAIL'       => '{{participant_email}}',
            'COM_COURSEMANAGER_MAIL_PHONE'       => '{{participant_phone}}',
            'COM_COURSEMANAGER_MAIL_COURSE'      => '{{course_title}}',
            'COM_COURSEMANAGER_MAIL_START'       => '{{start_at}}',
            'COM_COURSEMANAGER_MAIL_END'         => '{{end_at}}',
            'COM_COURSEMANAGER_MAIL_LOCATION'    => '{{course_location}}',
            'COM_COURSEMANAGER_MAIL_TRAINER'     => '{{trainer_name}}',
            'COM_COURSEMANAGER_MAIL_PRICE'       => '{{price}}',
        ];

        $cancelled = $type === self::TYPE_DATE_CANCELLED;

        if ($cancelled) {
            $rows = array_intersect_key($rows, array_flip(['COM_COURSEMANAGER_MAIL_COURSE', 'COM_COURSEMANAGER_MAIL_START', 'COM_COURSEMANAGER_MAIL_LOCATION']));
        }

        $table = '';

        foreach ($rows as $label => $placeholder) {
            $table .= '<tr><th style="text-align:left;padding:4px 12px 4px 0;vertical-align:top">'
                . htmlspecialchars(Text::_($label), ENT_QUOTES, 'UTF-8') . '</th><td style="padding:4px 0">' . $placeholder . '</td></tr>';
        }

        // Course series only: list of all sessions (empty for single dates).
        $table .= '{{sessions_row}}';

        $intro = match ($type) {
            self::TYPE_PARTICIPANT => '<p>' . Text::_('COM_COURSEMANAGER_MAIL_DEFAULT_PARTICIPANT_INTRO') . '</p>',
            self::TYPE_SLOT_FREED  => '<p>' . Text::_('COM_COURSEMANAGER_MAIL_DEFAULT_SLOT_FREED_INTRO') . '</p>',
            self::TYPE_DATE_CANCELLED => '<p>' . Text::_('COM_COURSEMANAGER_MAIL_DEFAULT_DATE_CANCELLED_INTRO') . '</p>',
            default                => '',
        };

        $outro = match ($type) {
            self::TYPE_PARTICIPANT => '<p>' . Text::_('COM_COURSEMANAGER_MAIL_DEFAULT_CANCEL_TEXT')
                . ' <a href="{{cancel_link}}">' . Text::_('COM_COURSEMANAGER_MAIL_DEFAULT_CANCEL_LINK') . '</a></p><p>{{footer}}</p>',
            self::TYPE_DATE_CANCELLED => '<p>' . Text::_('COM_COURSEMANAGER_MAIL_DEFAULT_DATE_CANCELLED_OUTRO') . '</p><p>{{footer}}</p>',
            default => '',
        };

        $header = Text::_(match ($type) {
            self::TYPE_SLOT_FREED     => 'COM_COURSEMANAGER_MAIL_DEFAULT_SLOT_FREED_HEADER',
            self::TYPE_DATE_CANCELLED => 'COM_COURSEMANAGER_MAIL_DEFAULT_DATE_CANCELLED_HEADER',
            default                   => 'COM_COURSEMANAGER_MAIL_DEFAULT_HEADER',
        });

        $body = '<div style="font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#222">'
            . '<div style="background:#2f5d8a;color:#fff;padding:10px 14px;font-weight:bold">' . $header . '</div>'
            . '<div style="padding:14px">' . $intro
            . '<table style="border-collapse:collapse">' . $table . '</table>'
            . $outro . '</div></div>';

        $subject = Text::_(match ($type) {
            self::TYPE_SLOT_FREED     => 'COM_COURSEMANAGER_MAIL_DEFAULT_SLOT_FREED_SUBJECT',
            self::TYPE_DATE_CANCELLED => 'COM_COURSEMANAGER_MAIL_DEFAULT_DATE_CANCELLED_SUBJECT',
            default                   => 'COM_COURSEMANAGER_MAIL_DEFAULT_SUBJECT',
        });

        return [$subject, $body];
    }

    /**
     * @param  array<string, string>  $extra
     *
     * @return array<string, string>
     */
    public function placeholders(object $context, array $extra = []): array
    {
        $isWaitlist = \in_array($context->status, BookingStatus::queued(), true);
        $footer    = trim((string) $this->params->get('mail_default_footer', ''));
        $sessions  = Sessions::forDates($this->db, [(int) $context->date_id])[(int) $context->date_id] ?? [];
        $series    = Sessions::summary($sessions);
        $price     = $context->booking_price ?? $context->date_price;
        $list      = '';

        foreach ($sessions as $session) {
            $label = htmlspecialchars(Sessions::label($session) . ($session->note ? ' (' . $session->note . ')' : ''), ENT_QUOTES, 'UTF-8');
            $list .= ($list === '' ? '' : '<br>') . ($session->status === Sessions::STATUS_CANCELLED ? '<s>' . $label . '</s>' : $label);
        }

        return array_merge([
            'participant_name'  => (string) $context->participant_name,
            'participant_email' => (string) $context->participant_email,
            'participant_phone' => (string) ($context->participant_phone ?: '-'),
            'course_title'      => (string) $context->course_title,
            'course_location'   => (string) ($context->location ?: '-'),
            'trainer_name'      => (string) ($context->trainer_name ?: '-'),
            'start_at'          => Format::dateTime($context->start_at),
            'end_at'            => Format::dateTime($context->end_at),
            'sessions'          => $list,
            'sessions_row'      => $series === null ? '' : '<tr><th style="text-align:left;padding:4px 12px 4px 0;vertical-align:top">'
                . htmlspecialchars(Text::plural('COM_COURSEMANAGER_MAIL_SESSIONS', $series->count), ENT_QUOTES, 'UTF-8')
                . '</th><td style="padding:4px 0">' . $list . '</td></tr>',
            'price'             => $price === null ? '-' : Format::price($price)
                . ($series !== null && $series->count > 1 ? ' ' . Text::plural('COM_COURSEMANAGER_SERIES_PRICE_FOR_ALL', $series->count) : ''),
            'status_label'      => Text::_($isWaitlist ? 'COM_COURSEMANAGER_MAIL_LABEL_WAITLIST' : 'COM_COURSEMANAGER_MAIL_LABEL_BOOKING'),
            'cancel_link'       => '',
            'open_requests'     => '0',
            'footer'            => $footer !== '' ? $footer : htmlspecialchars(Text::_('COM_COURSEMANAGER_MAIL_DEFAULT_FOOTER'), ENT_QUOTES, 'UTF-8'),
        ], $extra);
    }

    /**
     * Active members of the manager group plus the trainer, case-insensitively unique, without the participant.
     *
     * @return list<string>
     */
    public function managerRecipients(?string $trainerEmail, ?string $participantEmail): array
    {
        $emails  = [];
        $groupId = (int) $this->params->get('manager_group', 0);

        if ($groupId > 0) {
            $userIds = array_map('intval', Access::getUsersByGroup($groupId, true));

            if ($userIds) {
                $query = $this->db->createQuery()
                    ->select($this->db->quoteName('email'))
                    ->from($this->db->quoteName('#__users'))
                    ->whereIn($this->db->quoteName('id'), $userIds)
                    ->where($this->db->quoteName('block') . ' = 0');

                $emails = $this->db->setQuery($query)->loadColumn();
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
     * @return array{0: string, 1: string}|null
     */
    private function loadTemplate(string $type): ?array
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName(['subject', 'body_html']))
            ->from($this->db->quoteName('#__coursemanager_mail_templates'))
            ->where($this->db->quoteName('template_type') . ' = :type')
            ->bind(':type', $type);

        $row = $this->db->setQuery($query)->loadObject();

        if (!$row || trim((string) $row->subject) === '' || trim((string) $row->body_html) === '') {
            return null;
        }

        return [(string) $row->subject, (string) $row->body_html];
    }

    private function send(string $recipient, string $subject, string $html): bool
    {
        try {
            $mail = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();

            if (!$mail instanceof Mail) {
                return false;
            }

            $fromEmail = trim((string) $this->params->get('mail_from_email', ''));
            $fromName  = trim((string) $this->params->get('mail_from_name', ''));
            $replyTo   = trim((string) $this->params->get('mail_reply_to', ''));

            if ($fromEmail !== '') {
                $mail->setFrom($fromEmail, $fromName !== '' ? $fromName : Factory::getApplication()->get('fromname'));
            }

            if ($replyTo !== '') {
                $mail->clearReplyTos();
                $mail->addReplyTo($replyTo);
            }

            $mail->CharSet = 'UTF-8';
            $mail->addAddress($recipient);
            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body    = $html;
            $mail->AltBody = self::toText($html);

            if (!$mail->send()) {
                self::log('Mail could not be sent: ' . $mail->ErrorInfo);

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            self::log('Mail could not be sent: ' . $e->getMessage());

            return false;
        }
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

    private static function toText(string $html): string
    {
        $html = preg_replace(['~<br\s*/?>~i', '~</(p|div|tr|h[1-6])>~i', '~</t[hd]>~i'], ["\n", "\n", ' '], $html);
        $html = preg_replace('~<a\s[^>]*href="([^"]*)"[^>]*>(.*?)</a>~is', '$2 ($1)', $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/[ \t]+/", ' ', preg_replace("/\n\s*\n+/", "\n\n", $text)));
    }
}
