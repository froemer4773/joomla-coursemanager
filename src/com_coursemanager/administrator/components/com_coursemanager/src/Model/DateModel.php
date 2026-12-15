<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Model;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Administrator\Helper\Sessions;
use CourseManager\Component\CourseManager\Administrator\Service\BookingMailer;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\ParameterType;

/**
 * Single course date (PRD §5.3). Deleting is refused while bookings exist (PRD §14.6).
 *
 * A date with sessions is a course series (PRD §14 "Kursreihen"): it is booked as a whole, and
 * start_at/end_at always mirror the first and last active session.
 */
class DateModel extends AdminModel
{
    public $typeAlias = 'com_coursemanager.date';

    protected $text_prefix = 'COM_COURSEMANAGER_DATE';

    /**
     * Keys of the series rule; the form fields are named "rec_<key>".
     */
    private const RULE_KEYS = ['weekdays', 'time_start', 'time_end', 'from', 'until', 'interval', 'exceptions'];

    public function getForm($data = [], $loadData = true): Form|false
    {
        return $this->loadForm('com_coursemanager.date', 'date', ['control' => 'jform', 'load_data' => $loadData]) ?: false;
    }

    protected function loadFormData(): mixed
    {
        $data = Factory::getApplication()->getUserState('com_coursemanager.edit.date.data', []);

        if (empty($data)) {
            $data = $this->getItem();

            // New date: preselect the course from the list filter.
            if (empty($data->id)) {
                $courseId = (int) Factory::getApplication()->getUserState('com_coursemanager.dates.filter.course_id');

                if ($courseId > 0) {
                    $data->course_id = $courseId;
                }
            }
        }

        // Never restore the answer of an earlier, failed save: it is asked again (FR-001).
        if (\is_array($data)) {
            $data['notify_participants'] = 0;
        }

        $this->preprocessData('com_coursemanager.date', $data);

        return $data;
    }

    /**
     * Adds the cost items (PRD §14 "Kosten je Termin"), the sessions (in the user's timezone, for the
     * form) and the series rule.
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if (!$item) {
            return $item;
        }

        $item->is_series = 0;
        $item->sessions  = [];
        $rule            = json_decode((string) ($item->recurrence ?? ''), true);

        foreach (\is_array($rule) ? $rule : [] as $key => $value) {
            if (\in_array($key, self::RULE_KEYS, true)) {
                $item->{'rec_' . $key} = $value;
            }
        }

        if (empty($item->id)) {
            return $item;
        }

        $db    = $this->getDatabase();
        $id    = (int) $item->id;
        $query = $db->createQuery()
            ->select($db->quoteName(['label', 'amount', 'per_session']))
            ->from($db->quoteName('#__coursemanager_date_costs'))
            ->where($db->quoteName('date_id') . ' = :id')
            ->order($db->quoteName('ordering') . ' ASC')
            ->bind(':id', $id, ParameterType::INTEGER);

        $item->costs = [];

        foreach ($db->setQuery($query)->loadAssocList() as $i => $row) {
            $item->costs['costs' . $i] = $row;
        }

        $tz = Sessions::timezone();

        foreach (Sessions::forDates($db, [$id])[$id] ?? [] as $i => $session) {
            $item->sessions['sessions' . $i] = [
                'start_at' => Sessions::utcToLocal($session->start_at, $tz),
                'end_at'   => Sessions::utcToLocal($session->end_at, $tz),
                'status'   => $session->status,
                'note'     => (string) $session->note,
            ];
        }

        $item->is_series = $item->sessions ? 1 : 0;

        return $item;
    }

    public function save($data): bool
    {
        // An empty repeatable field is not submitted at all: then all items were removed.
        $costs = \is_array($data['costs'] ?? null) ? $data['costs'] : [];
        unset($data['costs']);

        $notify = !empty($data['notify_participants']);
        unset($data['notify_participants']);

        // Read before saving: mails only go out when an existing date changes to "cancelled".
        $oldId     = (int) ($data['id'] ?? $this->getState($this->getName() . '.id'));
        $oldStatus = $oldId > 0 ? ($this->loadStatus($oldId)->status ?? null) : null;

        $sessions = $this->prepareSeries($data);

        if ($sessions === false) {
            return false;
        }

        if (!parent::save($data)) {
            return false;
        }

        $dateId = (int) $this->getState($this->getName() . '.id');

        $this->saveCosts($dateId, $costs);
        $this->saveSessions($dateId, $sessions);

        if ($oldStatus !== null && $oldStatus !== 'cancelled' && ($this->loadStatus($dateId)->status ?? null) === 'cancelled') {
            $this->cancelBookings($dateId, $notify);
        }

        return true;
    }

    private function loadStatus(int $dateId): ?object
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['status', 'start_at']))
            ->from($db->quoteName('#__coursemanager_dates'))
            ->where($db->quoteName('id') . ' = :id')
            ->bind(':id', $dateId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadObject() ?: null;
    }

    /**
     * Bookings of a date that are informed about its cancellation (FR-001). Anonymised bookings have no
     * address and are left out.
     *
     * @return list<int>
     */
    public function getNotifiableBookingIds(int $dateId): array
    {
        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName('b.id'))
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->join('INNER', $db->quoteName('#__coursemanager_participants', 'p'), $db->quoteName('p.id') . ' = ' . $db->quoteName('b.participant_id'))
            ->where($db->quoteName('b.date_id') . ' = :date')
            ->where($db->quoteName('p.email') . ' <> ' . $db->quote(''))
            ->whereIn($db->quoteName('b.status'), array_merge(BookingStatus::occupying(), BookingStatus::queued()), ParameterType::STRING)
            ->order($db->quoteName('b.id'))
            ->bind(':date', $dateId, ParameterType::INTEGER);

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }

    /**
     * Number of participants that would be informed if the date was cancelled now.
     */
    public function countNotifiableBookings(int $dateId): int
    {
        return \count($this->getNotifiableBookingIds($dateId));
    }

    /**
     * A freshly cancelled date (FR-001): all open places and waiting entries are set to "cancelled"
     * first, then the participants are mailed if the user asked for it. That order keeps the
     * bookings right even if sending fails. Payments stay recorded on the bookings. Reactivating
     * the date does not restore the old statuses. No mails for past dates.
     */
    private function cancelBookings(int $dateId, bool $notify): void
    {
        $app    = Factory::getApplication();
        $db     = $this->getDatabase();
        $date   = $this->loadStatus($dateId);
        $future = $date && Factory::getDate($date->start_at)->toUnix() > Factory::getDate()->toUnix();
        $mailer = null;
        $ids    = [];

        try {
            if ($notify && $future) {
                $mailer = Factory::getContainer()->get(BookingMailer::class);
                // Read before the update: afterwards no booking holds a place any more.
                $ids = $this->getNotifiableBookingIds($dateId);
            }

            $status  = BookingStatus::Cancelled->value;
            $now     = Factory::getDate()->toSql();
            $userId  = (int) $app->getIdentity()->id;
            $query   = $db->createQuery()
                ->update($db->quoteName('#__coursemanager_bookings'))
                ->set($db->quoteName('status') . ' = :status')
                ->set($db->quoteName('waitlist_position') . ' = NULL')
                ->set($db->quoteName('modified') . ' = :now')
                ->set($db->quoteName('modified_by') . ' = :user')
                ->where($db->quoteName('date_id') . ' = :date')
                ->whereIn($db->quoteName('status'), array_merge(BookingStatus::occupying(), BookingStatus::queued()), ParameterType::STRING)
                ->bind(':status', $status)
                ->bind(':now', $now)
                ->bind(':user', $userId, ParameterType::INTEGER)
                ->bind(':date', $dateId, ParameterType::INTEGER);

            $db->setQuery($query)->execute();
            $changed = (int) $db->getAffectedRows();

            if ($changed > 0) {
                $app->enqueueMessage(Text::sprintf('COM_COURSEMANAGER_DATE_BOOKINGS_CANCELLED', $changed));
            }

            if ($mailer === null || !$ids) {
                return;
            }

            // Finish sending even if the browser gives up or the list is long.
            ignore_user_abort(true);
            @set_time_limit(300);

            BookingMailer::log(\sprintf('Sending %d cancellation mails for date %d', \count($ids), $dateId));
            $result = $mailer->sendDateCancelled($ids);
            BookingMailer::log(\sprintf('Cancellation mails for date %d: %d sent, %d failed', $dateId, $result['sent'], $result['failed']));
        } catch (\Throwable $e) {
            BookingMailer::log('Cancelling bookings failed: ' . $e->getMessage());
            $app->enqueueMessage(Text::_('COM_COURSEMANAGER_DATE_NOTIFY_ERROR'), 'error');

            return;
        }

        $app->enqueueMessage(
            Text::sprintf('COM_COURSEMANAGER_DATE_NOTIFY_RESULT', $result['sent'], $result['failed']),
            $result['failed'] > 0 ? 'warning' : 'message'
        );
    }

    /**
     * Turns the series fields of the form into UTC sessions and sets start_at, end_at and the rule.
     * Single date: no sessions, no rule.
     *
     * @param array<string, mixed> $data
     *
     * @return list<array{start_at: string, end_at: string|null, status: string, note: string|null}>|false
     */
    private function prepareSeries(array &$data): array|false
    {
        $isSeries = !empty($data['is_series']);
        $rows     = \is_array($data['sessions'] ?? null) ? $data['sessions'] : [];
        $generate = !empty($data['sessions_generate']);
        $rule     = [];

        foreach (self::RULE_KEYS as $key) {
            $value = $data['rec_' . $key] ?? null;
            unset($data['rec_' . $key]);

            if ($value !== null && $value !== '' && $value !== []) {
                $rule[$key] = \is_array($value) ? array_values(array_map('intval', $value)) : trim((string) $value);
            }
        }

        unset($data['is_series'], $data['sessions'], $data['sessions_generate']);

        if (!$isSeries) {
            $data['recurrence'] = null;

            return [];
        }

        $tz       = Sessions::timezone();
        $sessions = [];

        if ($generate || !$rows) {
            try {
                foreach (Sessions::generate($rule, $tz) as $session) {
                    $sessions[] = $session + ['status' => Sessions::STATUS_ACTIVE, 'note' => null];
                }
            } catch (\InvalidArgumentException $e) {
                $this->setError(Text::_($e->getMessage()));

                return false;
            }
        } else {
            foreach ($rows as $row) {
                $start = Sessions::localToUtc((string) ($row['start_at'] ?? ''), $tz);

                if ($start === null) {
                    continue;
                }

                $end  = Sessions::localToUtc((string) ($row['end_at'] ?? ''), $tz);
                $note = trim((string) ($row['note'] ?? ''));

                $sessions[] = [
                    'start_at' => $start,
                    'end_at'   => $end !== null && $end > $start ? $end : null,
                    'status'   => ($row['status'] ?? '') === Sessions::STATUS_CANCELLED ? Sessions::STATUS_CANCELLED : Sessions::STATUS_ACTIVE,
                    'note'     => $note !== '' ? mb_substr($note, 0, 255) : null,
                ];
            }

            usort($sessions, static fn (array $a, array $b): int => strcmp($a['start_at'], $b['start_at']));
        }

        if (!$sessions) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_SERIES_NO_SESSIONS'));

            return false;
        }

        if (\count($sessions) > Sessions::MAX_SESSIONS) {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_RECURRENCE_TOO_MANY'));

            return false;
        }

        $active = array_values(array_filter($sessions, static fn (array $s): bool => $s['status'] === Sessions::STATUS_ACTIVE)) ?: $sessions;
        $last   = $active[\count($active) - 1];

        // Invariant (PRD §14): the series date spans its first to its last active session.
        $data['start_at']   = $active[0]['start_at'];
        $data['end_at']     = $last['end_at'];
        $data['recurrence'] = $rule ? json_encode($rule, JSON_UNESCAPED_UNICODE) : null;

        return $sessions;
    }

    /**
     * Replaces the sessions of a date (empty list = single date).
     *
     * @param list<array{start_at: string, end_at: string|null, status: string, note: string|null}> $sessions
     */
    private function saveSessions(int $dateId, array $sessions): void
    {
        if ($dateId <= 0) {
            return;
        }

        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $db->setQuery(
                $db->createQuery()
                    ->delete($db->quoteName('#__coursemanager_date_sessions'))
                    ->where($db->quoteName('date_id') . ' = :id')
                    ->bind(':id', $dateId, ParameterType::INTEGER)
            )->execute();

            foreach ($sessions as $session) {
                $query = $db->createQuery()
                    ->insert($db->quoteName('#__coursemanager_date_sessions'))
                    ->columns($db->quoteName(['date_id', 'start_at', 'end_at', 'status', 'note']))
                    ->values(':date, :start, :end, :status, :note')
                    ->bind(':date', $dateId, ParameterType::INTEGER)
                    ->bind(':start', $session['start_at'])
                    ->bind(':end', $session['end_at'], $session['end_at'] === null ? ParameterType::NULL : ParameterType::STRING)
                    ->bind(':status', $session['status'])
                    ->bind(':note', $session['note'], $session['note'] === null ? ParameterType::NULL : ParameterType::STRING);

                $db->setQuery($query)->execute();
            }

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }
    }

    /**
     * Replaces the cost items of a date. Rows without label and amount are skipped.
     *
     * @param array<string, array{label?: string, amount?: string, per_session?: string}> $costs
     */
    private function saveCosts(int $dateId, array $costs): void
    {
        if ($dateId <= 0) {
            return;
        }

        $db = $this->getDatabase();
        $db->transactionStart();

        try {
            $db->setQuery(
                $db->createQuery()
                    ->delete($db->quoteName('#__coursemanager_date_costs'))
                    ->where($db->quoteName('date_id') . ' = :id')
                    ->bind(':id', $dateId, ParameterType::INTEGER)
            )->execute();

            $ordering = 0;

            foreach ($costs as $row) {
                $label  = trim((string) ($row['label'] ?? ''));
                $amount = str_replace(',', '.', trim((string) ($row['amount'] ?? '')));

                if ($label === '' && $amount === '') {
                    continue;
                }

                $label  = $label !== '' ? mb_substr($label, 0, 200) : Text::_('COM_COURSEMANAGER_FIELD_COST_LABEL_HINT');
                $amount = number_format(max(0, (float) $amount), 2, '.', '');
                $per    = (int) !empty($row['per_session']);
                $order  = $ordering++;

                $db->setQuery(
                    $db->createQuery()
                        ->insert($db->quoteName('#__coursemanager_date_costs'))
                        ->columns($db->quoteName(['date_id', 'label', 'amount', 'per_session', 'ordering']))
                        ->values(':date, :label, :amount, :per, :ordering')
                        ->bind(':date', $dateId, ParameterType::INTEGER)
                        ->bind(':label', $label)
                        ->bind(':amount', $amount)
                        ->bind(':per', $per, ParameterType::INTEGER)
                        ->bind(':ordering', $order, ParameterType::INTEGER)
                )->execute();
            }

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();

            throw $e;
        }
    }

    /**
     * @param array<int|string> $pks
     */
    public function delete(&$pks): bool
    {
        $pks       = array_map('intval', (array) $pks);
        $blocked   = $this->datesWithBookings($pks);
        $deletable = array_values(array_diff($pks, $blocked));

        if ($blocked) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf('COM_COURSEMANAGER_DATE_DELETE_BLOCKED', \count($blocked)),
                'warning'
            );
        }

        if (!$deletable) {
            $pks = [];

            return false;
        }

        $pks = $deletable;

        if (!parent::delete($pks)) {
            return false;
        }

        $db = $this->getDatabase();

        foreach (['#__coursemanager_date_costs', '#__coursemanager_date_sessions'] as $table) {
            $db->setQuery(
                $db->createQuery()
                    ->delete($db->quoteName($table))
                    ->whereIn($db->quoteName('date_id'), array_map('intval', $pks), ParameterType::INTEGER)
            )->execute();
        }

        return true;
    }

    /**
     * @param list<int> $pks
     *
     * @return list<int> ids of dates that still have bookings (any status)
     */
    private function datesWithBookings(array $pks): array
    {
        if (!$pks) {
            return [];
        }

        $db    = $this->getDatabase();
        $query = $db->createQuery()
            ->select('DISTINCT ' . $db->quoteName('date_id'))
            ->from($db->quoteName('#__coursemanager_bookings'))
            ->whereIn($db->quoteName('date_id'), $pks, ParameterType::INTEGER);

        return array_map('intval', $db->setQuery($query)->loadColumn());
    }
}
