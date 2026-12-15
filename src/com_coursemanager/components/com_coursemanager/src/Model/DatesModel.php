<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Model;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use CourseManager\Component\CourseManager\Administrator\Helper\Sessions;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

/**
 * Public date list (PRD §6.1, §14 "vergangene Termine", §14 "Status bei öffentlicher Buchung").
 *
 * Used by the menu item, the module and the content plugin, so that all three count identically.
 */
class DatesModel extends BaseDatabaseModel
{
    /**
     * Bookable dates: active course, active date, start in the future; ordered by start.
     *
     * @param  list<int>  $courseIds  optional course filter
     * @param  int        $limit      0 = all
     *
     * @return list<object>
     */
    public function getDates(array $courseIds = [], int $limit = 0): array
    {
        $db    = $this->getDatabase();
        $query = $this->baseQuery();

        $courseIds = array_values(array_filter(array_map('intval', $courseIds)));

        if ($courseIds) {
            $query->whereIn($db->quoteName('d.course_id'), $courseIds);
        }

        $query->order($db->quoteName('d.start_at') . ' ASC');

        if ($limit > 0) {
            $query->setLimit($limit);
        }

        return $this->withArticles($this->withSessions(array_map([$this, 'decorate'], $db->setQuery($query)->loadObjectList() ?: [])));
    }

    /**
     * One bookable date or null.
     */
    public function getDate(int $dateId): ?object
    {
        $db    = $this->getDatabase();
        $query = $this->baseQuery()
            ->where($db->quoteName('d.id') . ' = :id')
            ->bind(':id', $dateId, ParameterType::INTEGER);

        $row = $db->setQuery($query)->loadObject();

        return $row ? $this->withArticles($this->withSessions([$this->decorate($row)]))[0] : null;
    }

    /**
     * Adds the sessions of course series (PRD §14 "Kursreihen"): $row->sessions (all, ordered) and
     * $row->series (summary, null for a single date).
     *
     * @param list<object> $rows
     *
     * @return list<object>
     */
    private function withSessions(array $rows): array
    {
        $sessions = Sessions::forDates($this->getDatabase(), array_map(static fn (object $row): int => (int) $row->id, $rows));

        foreach ($rows as $row) {
            $row->sessions = $sessions[(int) $row->id] ?? [];
            $row->series   = Sessions::summary($row->sessions);
        }

        return $rows;
    }

    /**
     * Adds $row->article_url: link to the course's Joomla article, empty unless the current visitor
     * may read it (published, within its publishing dates, article and category access).
     *
     * @param list<object> $rows
     *
     * @return list<object>
     */
    private function withArticles(array $rows): array
    {
        $ids = array_values(array_unique(array_filter(array_map(static fn (object $row): int => (int) $row->article_id, $rows))));
        $urls = [];

        if ($ids) {
            $db     = $this->getDatabase();
            $levels = Factory::getApplication()->getIdentity()->getAuthorisedViewLevels();
            $now    = Factory::getDate()->toSql();

            $query = $db->createQuery()
                ->select($db->quoteName(['a.id', 'a.alias', 'a.catid', 'a.language']))
                ->from($db->quoteName('#__content', 'a'))
                ->join('INNER', $db->quoteName('#__categories', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid'))
                ->whereIn($db->quoteName('a.id'), $ids)
                ->where($db->quoteName('a.state') . ' = 1')
                ->where($db->quoteName('c.published') . ' = 1')
                ->whereIn($db->quoteName('a.access'), $levels)
                ->whereIn($db->quoteName('c.access'), $levels)
                ->where('(' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= :up)')
                ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' >= :down)')
                ->bind(':up', $now)
                ->bind(':down', $now);

            foreach ($db->setQuery($query)->loadObjectList() ?: [] as $article) {
                $urls[(int) $article->id] = Route::_(
                    RouteHelper::getArticleRoute($article->id . ':' . $article->alias, (int) $article->catid, $article->language),
                    false
                );
            }
        }

        foreach ($rows as $row) {
            $row->article_url = $urls[(int) $row->article_id] ?? '';
        }

        return $rows;
    }

    /**
     * Whether only the waiting list is possible: full, or after the registration deadline
     * (without deadline: from the start of the date on).
     */
    public static function isWaitlistOnly(?int $max, int $booked, string $startUtc, ?string $deadlineUtc): bool
    {
        if ($max !== null && $booked >= $max) {
            return true;
        }

        return Factory::getDate()->toUnix() >= Factory::getDate($deadlineUtc ?: $startUtc)->toUnix();
    }

    private function baseQuery(): QueryInterface
    {
        $db  = $this->getDatabase();
        $now = Factory::getDate()->toSql();

        $booked = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__coursemanager_bookings', 'b'))
            ->where($db->quoteName('b.date_id') . ' = ' . $db->quoteName('d.id'))
            ->where($db->quoteName('b.status') . ' IN (' . implode(',', array_map([$db, 'quote'], BookingStatus::occupying())) . ')');

        return $db->createQuery()
            ->select([
                $db->quoteName('d.id'),
                $db->quoteName('d.course_id'),
                $db->quoteName('d.start_at'),
                $db->quoteName('d.end_at'),
                $db->quoteName('d.registration_deadline'),
                $db->quoteName('d.location'),
                $db->quoteName('d.max_participants'),
                $db->quoteName('d.price'),
                $db->quoteName('d.notes'),
                $db->quoteName('c.title', 'course_title'),
                $db->quoteName('c.description', 'course_description'),
                $db->quoteName('c.article_id'),
                $db->quoteName('t.name', 'trainer_name'),
                '(' . $booked . ') AS ' . $db->quoteName('booked_count'),
            ])
            ->from($db->quoteName('#__coursemanager_dates', 'd'))
            ->join('INNER', $db->quoteName('#__coursemanager_courses', 'c'), $db->quoteName('c.id') . ' = ' . $db->quoteName('d.course_id'))
            ->join('LEFT', $db->quoteName('#__coursemanager_trainers', 't'), $db->quoteName('t.id') . ' = ' . $db->quoteName('d.trainer_id'))
            ->where($db->quoteName('c.state') . ' = 1')
            ->where($db->quoteName('d.status') . ' = ' . $db->quote('active'))
            ->where($db->quoteName('d.start_at') . ' > :now')
            ->bind(':now', $now);
    }

    private function decorate(object $row): object
    {
        $row->booked_count     = (int) $row->booked_count;
        $row->max_participants = $row->max_participants === null ? null : (int) $row->max_participants;
        $row->available_slots  = $row->max_participants === null ? null : max($row->max_participants - $row->booked_count, 0);
        $row->is_full          = $row->max_participants !== null && $row->booked_count >= $row->max_participants;
        $row->waitlist_only     = self::isWaitlistOnly($row->max_participants, $row->booked_count, $row->start_at, $row->registration_deadline);
        $row->deadline_passed  = $row->waitlist_only && !$row->is_full;
        $row->description_text = Format::preview($row->course_description, PHP_INT_MAX);

        return $row;
    }
}
