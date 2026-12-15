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

use Joomla\CMS\Component\ComponentHelper;

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Imports data in the JSON format "coursemanager-import" (version 1), e.g. converted from a
 * previous system. Existing data is never changed or deleted: records get new IDs, and the
 * old → new IDs are remembered per source in #__coursemanager_import_map. Running the same
 * source again only adds records that were not imported before (incremental, no duplicates).
 *
 * Everything runs in one transaction; a dry run rolls back at the end. Any error aborts the
 * whole import, so it is either complete or nothing at all.
 */
final class Importer
{
    public const FORMAT  = 'coursemanager-import';
    public const VERSION = 1;

    private const ENTITIES = ['trainers', 'courses', 'dates', 'participants', 'bookings', 'mail_templates'];

    private const TEMPLATE_TYPES = BookingMailer::TYPES;

    private const DATE_STATUSES = ['active', 'inactive', 'cancelled'];

    private string $source = '';

    private \DateTimeZone $zone;

    private string $now = '';

    private int $userId = 0;

    /** @var array<string, array<int, int>> old ID → new ID per entity */
    private array $map = [];

    /** @var array<string, mixed> */
    private array $report = [];

    /** @var list<\Joomla\Database\QueryInterface> */
    private array $staleQueries = [];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param array<string, mixed> $data  decoded JSON
     *
     * @return array{dry_run: bool, source: string, counts: array<string, array{total: int, created: int, existing: int, skipped: int}>, statuses: array<string, int>, warnings: list<string>, errors: list<string>}
     */
    public function run(array $data, bool $dryRun, bool $openAsConfirmed): array
    {
        $this->report = [
            'dry_run'  => $dryRun,
            'source'   => '',
            'counts'   => [],
            'statuses' => [],
            'warnings' => [],
            'errors'   => [],
        ];

        foreach (self::ENTITIES as $entity) {
            $this->report['counts'][$entity] = ['total' => 0, 'created' => 0, 'existing' => 0, 'skipped' => 0];
        }

        try {
            $this->validateHeader($data);
        } catch (\RuntimeException $e) {
            $this->report['errors'][] = $e->getMessage();

            return $this->report;
        }

        $this->now    = Factory::getDate()->toSql();
        $this->userId = (int) (Factory::getApplication()->getIdentity()->id ?? 0);
        $this->loadMap();

        $this->db->transactionStart();

        try {
            // Mapping entries whose record was deleted since the last run are removed first.
            foreach ($this->staleQueries as $query) {
                $this->db->setQuery($query)->execute();
            }

            $this->importTrainers($this->rows($data, 'trainers'));
            $this->importCourses($this->rows($data, 'courses'));
            $this->importDates($this->rows($data, 'dates'));
            $this->importParticipants($this->rows($data, 'participants'));
            $this->importBookings($this->rows($data, 'bookings'), $openAsConfirmed);
            $this->importTemplates($this->rows($data, 'mail_templates'));
            $this->verify($data);

            if ($dryRun || $this->report['errors']) {
                $this->db->transactionRollback();
            } else {
                $this->db->transactionCommit();
            }
        } catch (\Throwable $e) {
            $this->db->transactionRollback();
            $this->report['errors'][] = $e->getMessage();
        }

        return $this->report;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function validateHeader(array $data): void
    {
        if (($data['format'] ?? '') !== self::FORMAT || (int) ($data['version'] ?? 0) !== self::VERSION) {
            throw new \RuntimeException('COM_COURSEMANAGER_IMPORT_ERROR_FORMAT');
        }

        $source = trim((string) ($data['source'] ?? ''));

        if ($source === '' || mb_strlen($source) > 100) {
            throw new \RuntimeException('COM_COURSEMANAGER_IMPORT_ERROR_SOURCE');
        }

        try {
            $this->zone = new \DateTimeZone((string) ($data['timezone'] ?? 'UTC'));
        } catch (\Exception) {
            throw new \RuntimeException('COM_COURSEMANAGER_IMPORT_ERROR_TIMEZONE');
        }

        $this->source           = $source;
        $this->report['source'] = $source;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return list<array<string, mixed>>
     */
    private function rows(array $data, string $entity): array
    {
        $rows = $data[$entity] ?? [];

        if (!\is_array($rows)) {
            throw new \RuntimeException('Invalid list: ' . $entity);
        }

        $this->report['counts'][$entity]['total'] = \count($rows);

        return array_values(array_filter($rows, 'is_array'));
    }

    private function importTrainers(array $rows): void
    {
        foreach ($rows as $row) {
            $this->insertOnce('trainers', $row, fn (): array => [
                'name'       => $this->text($row['name'] ?? '', 200, 'trainers', $row),
                'email'      => $this->nullableText($row['email'] ?? null, 255),
                'phone'      => $this->nullableText($row['phone'] ?? null, 50),
                'bio'        => $this->nullableText($row['bio'] ?? null),
                'photo_url'  => $this->nullableText($row['photo_url'] ?? null, 255),
                'state'      => (int) ($row['state'] ?? 1) === 1 ? 1 : 0,
                'created'    => $this->utc($row['created'] ?? null) ?? $this->now,
                'created_by' => $this->userId,
                'modified'   => $this->utc($row['modified'] ?? null),
            ], '#__coursemanager_trainers');
        }
    }

    private function importCourses(array $rows): void
    {
        foreach ($rows as $row) {
            $this->insertOnce('courses', $row, fn (): array => [
                'title'       => $this->text($row['title'] ?? '', 200, 'courses', $row),
                'description' => $this->nullableText($row['description'] ?? null),
                'state'       => (int) ($row['state'] ?? 1) === 1 ? 1 : 0,
                'created'     => $this->utc($row['created'] ?? null) ?? $this->now,
                'created_by'  => $this->userId,
                'modified'    => $this->utc($row['modified'] ?? null),
            ], '#__coursemanager_courses');
        }
    }

    private function importDates(array $rows): void
    {
        foreach ($rows as $row) {
            $this->insertOnce('dates', $row, function () use ($row): array {
                $courseId = $this->mapped('courses', $row['course_id'] ?? null);

                if ($courseId === null) {
                    throw new \RuntimeException(\sprintf('Date %s: course %s not found', $row['id'] ?? '?', $row['course_id'] ?? '?'));
                }

                $trainerId = null;

                if (($row['trainer_id'] ?? null) !== null && $row['trainer_id'] !== '') {
                    $trainerId = $this->mapped('trainers', $row['trainer_id']);

                    if ($trainerId === null) {
                        $this->report['warnings'][] = \sprintf('Date %s: trainer %s not found, saved without trainer', $row['id'] ?? '?', $row['trainer_id']);
                    }
                }

                $start = $this->utc($row['start_at'] ?? null);

                if ($start === null) {
                    throw new \RuntimeException(\sprintf('Date %s: start missing', $row['id'] ?? '?'));
                }

                $status = (string) ($row['status'] ?? 'active');

                if (!\in_array($status, self::DATE_STATUSES, true)) {
                    throw new \RuntimeException(\sprintf('Date %s: unknown status "%s"', $row['id'] ?? '?', $status));
                }

                return [
                    'course_id'             => $courseId,
                    'trainer_id'            => $trainerId,
                    'start_at'              => $start,
                    'end_at'                => $this->utc($row['end_at'] ?? null),
                    'registration_deadline' => $this->utc($row['registration_deadline'] ?? null),
                    'location'              => $this->nullableText($row['location'] ?? null, 255),
                    'max_participants'      => $this->nullableInt($row['max_participants'] ?? null),
                    'price'                 => $this->nullableMoney($row['price'] ?? null),
                    'registrations_count'   => max(0, (int) ($row['registrations_count'] ?? 0)),
                    'notes'                 => $this->nullableText($row['notes'] ?? null),
                    'status'                => $status,
                    'created'               => $this->utc($row['created'] ?? null) ?? $this->now,
                    'created_by'            => $this->userId,
                    'modified'              => $this->utc($row['modified'] ?? null),
                ];
            }, '#__coursemanager_dates');
        }
    }

    private function importParticipants(array $rows): void
    {
        foreach ($rows as $row) {
            $this->insertOnce('participants', $row, fn (): array => [
                'name'         => $this->text($row['name'] ?? '', 200, 'participants', $row),
                'email'        => (string) $this->nullableText($row['email'] ?? '', 255),
                'phone'        => $this->nullableText($row['phone'] ?? null, 50),
                'confirmed_at' => $this->utc($row['confirmed_at'] ?? null),
                'created'      => $this->utc($row['created'] ?? null) ?? $this->now,
            ], '#__coursemanager_participants');
        }
    }

    private function importBookings(array $rows, bool $openAsConfirmed): void
    {
        foreach ($rows as $row) {
            $this->insertOnce('bookings', $row, function () use ($row, $openAsConfirmed): array {
                $dateId        = $this->mapped('dates', $row['date_id'] ?? null);
                $participantId = $this->mapped('participants', $row['participant_id'] ?? null);

                if ($dateId === null || $participantId === null) {
                    throw new \RuntimeException(\sprintf('Booking %s: date or participant not found', $row['id'] ?? '?'));
                }

                $status = BookingStatus::tryFrom((string) ($row['status'] ?? ''));

                if ($status === null) {
                    throw new \RuntimeException(\sprintf('Booking %s: unknown status "%s"', $row['id'] ?? '?', $row['status'] ?? ''));
                }

                if ($openAsConfirmed && $status === BookingStatus::Open) {
                    $status = BookingStatus::Confirmed;
                }

                $position = \in_array($status->value, BookingStatus::queued(), true) ? $this->nullableInt($row['waitlist_position'] ?? null) : null;

                $this->report['statuses'][$status->value] = ($this->report['statuses'][$status->value] ?? 0) + 1;

                return [
                    'date_id'           => $dateId,
                    'participant_id'    => $participantId,
                    'status'            => $status->value,
                    'waitlist_position' => $position !== null ? max(1, $position) : null,
                    // Price at booking time; imported data may have none → current price of the date.
                    'price'             => $this->nullableMoney($row['price'] ?? null) ?? $this->datePrice($dateId),
                    'paid_at'           => $this->utc($row['paid_at'] ?? null),
                    'created'           => $this->utc($row['created'] ?? null) ?? $this->now,
                    'modified'          => $this->utc($row['modified'] ?? null),
                ];
            }, '#__coursemanager_bookings');
        }
    }

    private function datePrice(int $dateId): ?string
    {
        $price = $this->db->setQuery(
            $this->db->createQuery()
                ->select($this->db->quoteName('price'))
                ->from($this->db->quoteName('#__coursemanager_dates'))
                ->where($this->db->quoteName('id') . ' = :id')
                ->bind(':id', $dateId, ParameterType::INTEGER)
        )->loadResult();

        return $price === null ? null : (string) $price;
    }

    /**
     * Mail templates go into Joomla's mail templates (#__mail_templates, one row per template and language,
     * here for the site language): only types without such a row yet (a template already edited on this site wins).
     */
    private function importTemplates(array $rows): void
    {
        $language = (string) ComponentHelper::getParams('com_languages')->get('site', 'en-GB');

        foreach ($rows as $row) {
            $type = (string) ($row['type'] ?? '');

            if (!\in_array($type, self::TEMPLATE_TYPES, true)) {
                $this->report['counts']['mail_templates']['skipped']++;
                $this->report['warnings'][] = \sprintf('Mail template "%s": unknown type, skipped', $type);

                continue;
            }

            $id     = BookingMailer::TEMPLATE_PREFIX . $type;
            $exists = (int) $this->db->setQuery(
                $this->db->createQuery()
                    ->select('COUNT(*)')
                    ->from($this->db->quoteName('#__mail_templates'))
                    ->where($this->db->quoteName('template_id') . ' = :id')
                    ->where($this->db->quoteName('language') . ' = :language')
                    ->bind(':id', $id)
                    ->bind(':language', $language)
            )->loadResult();

            if ($exists) {
                $this->report['counts']['mail_templates']['skipped']++;
                $this->report['warnings'][] = \sprintf('Mail template "%s": already exists on this site, kept unchanged', $type);

                continue;
            }

            $record = (object) [
                'template_id' => $id,
                'extension'   => 'com_coursemanager',
                'language'    => $language,
                'subject'     => MailPlaceholderConverter::toJoomlaTags($this->text($row['subject'] ?? '', 255, 'mail_templates', $row)),
                'body'        => '',
                'htmlbody'    => MailPlaceholderConverter::toJoomlaTags((string) ($row['body_html'] ?? '')),
                'attachments' => '',
                'params'      => json_encode(['tags' => BookingMailer::TAGS]),
            ];

            $this->db->insertObject('#__mail_templates', $record);
            $this->report['counts']['mail_templates']['created']++;
        }
    }

    /**
     * Inserts a record unless this source already imported it, and remembers the new ID.
     *
     * @param array<string, mixed>          $row
     * @param callable(): array<string, mixed> $build
     */
    private function insertOnce(string $entity, array $row, callable $build, string $table): void
    {
        $oldId = $row['id'] ?? null;

        if (!is_numeric($oldId) || (int) $oldId <= 0) {
            throw new \RuntimeException(\sprintf('%s: record without valid id', $entity));
        }

        $oldId = (int) $oldId;

        if (isset($this->map[$entity][$oldId])) {
            $this->report['counts'][$entity]['existing']++;

            return;
        }

        $record = (object) $build();
        $this->db->insertObject($table, $record, 'id');
        $newId = (int) $record->id;

        $map = (object) [
            'source'  => $this->source,
            'entity'  => $entity,
            'old_id'  => $oldId,
            'new_id'  => $newId,
            'created' => $this->now,
        ];
        $this->db->insertObject('#__coursemanager_import_map', $map);

        $this->map[$entity][$oldId] = $newId;
        $this->report['counts'][$entity]['created']++;
    }

    /**
     * Mapping of earlier runs of the same source; entries whose record was deleted since are
     * dropped, so such records are imported again instead of being lost.
     */
    private function loadMap(): void
    {
        $tables = [
            'trainers'     => '#__coursemanager_trainers',
            'courses'      => '#__coursemanager_courses',
            'dates'        => '#__coursemanager_dates',
            'participants' => '#__coursemanager_participants',
            'bookings'     => '#__coursemanager_bookings',
        ];

        $this->map          = [];
        $this->staleQueries = [];

        foreach ($tables as $entity => $table) {
            $query = $this->db->createQuery()
                ->select([$this->db->quoteName('m.old_id'), $this->db->quoteName('m.new_id')])
                ->from($this->db->quoteName('#__coursemanager_import_map', 'm'))
                ->join('INNER', $this->db->quoteName($table, 't'), $this->db->quoteName('t.id') . ' = ' . $this->db->quoteName('m.new_id'))
                ->where($this->db->quoteName('m.source') . ' = :source')
                ->where($this->db->quoteName('m.entity') . ' = :entity')
                ->bind(':source', $this->source)
                ->bind(':entity', $entity);

            foreach ($this->db->setQuery($query)->loadObjectList() as $row) {
                $this->map[$entity][(int) $row->old_id] = (int) $row->new_id;
            }

            // Stale entries (record deleted later) would block a re-import.
            $stale = $this->db->createQuery()
                ->delete($this->db->quoteName('#__coursemanager_import_map'))
                ->where($this->db->quoteName('source') . ' = :source')
                ->where($this->db->quoteName('entity') . ' = :entity')
                ->bind(':source', $this->source)
                ->bind(':entity', $entity);

            if (!empty($this->map[$entity])) {
                $stale->whereNotIn($this->db->quoteName('new_id'), array_values($this->map[$entity]), ParameterType::INTEGER);
            }

            $this->staleQueries[] = $stale;
        }
    }

    /**
     * Every record of the file must now be mapped to an existing record (nothing lost).
     *
     * @param array<string, mixed> $data
     */
    private function verify(array $data): void
    {
        foreach (['trainers', 'courses', 'dates', 'participants', 'bookings'] as $entity) {
            foreach ((array) ($data[$entity] ?? []) as $row) {
                if (\is_array($row) && !isset($this->map[$entity][(int) ($row['id'] ?? 0)])) {
                    $this->report['errors'][] = \sprintf('%s %s was not imported', $entity, $row['id'] ?? '?');
                }
            }
        }
    }

    private function mapped(string $entity, mixed $oldId): ?int
    {
        if (!is_numeric($oldId)) {
            return null;
        }

        return $this->map[$entity][(int) $oldId] ?? null;
    }

    /**
     * Local time of the source → UTC; empty and zero dates → null.
     */
    private function utc(mixed $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, $this->zone)
            ?: \DateTimeImmutable::createFromFormat('!Y-m-d H:i', $value, $this->zone)
            ?: \DateTimeImmutable::createFromFormat('!Y-m-d', $value, $this->zone);

        if ($date === false) {
            throw new \RuntimeException(\sprintf('Invalid date "%s"', $value));
        }

        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    /**
     * @param array<string, mixed> $row
     */
    private function text(mixed $value, int $max, string $entity, array $row): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            throw new \RuntimeException(\sprintf('%s %s: required text missing', $entity, $row['id'] ?? '?'));
        }

        if (mb_strlen($value) > $max) {
            throw new \RuntimeException(\sprintf('%s %s: text longer than %d characters', $entity, $row['id'] ?? '?', $max));
        }

        return $value;
    }

    private function nullableText(mixed $value, int $max = 0): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = (string) $value;

        if ($max > 0 && mb_strlen($value) > $max) {
            throw new \RuntimeException(\sprintf('Text longer than %d characters: "%s…"', $max, mb_substr($value, 0, 20)));
        }

        return $value;
    }

    private function nullableInt(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : max(0, (int) $value);
    }

    private function nullableMoney(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_numeric($value)) {
            throw new \RuntimeException(\sprintf('Invalid amount "%s"', $value));
        }

        return number_format((float) $value, 2, '.', '');
    }
}
