<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

/**
 * Simple per-IP rate limit (PRD §6.2). IPs are only stored as keyed hash.
 */
final class RateLimiter
{
    public function __construct(private DatabaseInterface $db)
    {
    }

    /**
     * Registers an attempt and returns false if the limit per hour is already reached.
     */
    public function hit(string $action, string $ip, int $limitPerHour): bool
    {
        $db       = $this->db;
        $hash     = hash_hmac('sha256', $ip, (string) Factory::getApplication()->get('secret'));
        $now      = Factory::getDate();
        $nowSql   = $now->toSql();
        $hourAgo  = (clone $now)->modify('-1 hour')->toSql();
        $dayAgo   = (clone $now)->modify('-1 day')->toSql();

        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName('#__coursemanager_rate_limits'))
                ->where($db->quoteName('created') . ' < :old')
                ->bind(':old', $dayAgo)
        )->execute();

        $count = (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName('#__coursemanager_rate_limits'))
                ->where($db->quoteName('ip_hash') . ' = :hash')
                ->where($db->quoteName('action') . ' = :action')
                ->where($db->quoteName('created') . ' > :since')
                ->bind(':hash', $hash)
                ->bind(':action', $action)
                ->bind(':since', $hourAgo)
        )->loadResult();

        if ($count >= max(1, $limitPerHour)) {
            return false;
        }

        $db->setQuery(
            $db->createQuery()
                ->insert($db->quoteName('#__coursemanager_rate_limits'))
                ->columns($db->quoteName(['ip_hash', 'action', 'created']))
                ->values(':hash, :action, :created')
                ->bind(':hash', $hash)
                ->bind(':action', $action)
                ->bind(':created', $nowSql, ParameterType::STRING)
        )->execute();

        return true;
    }
}
