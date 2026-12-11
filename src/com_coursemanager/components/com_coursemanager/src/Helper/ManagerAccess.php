<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;

/**
 * Access rules of the frontend manager area (PRD §14): members of the configured manager group
 * or users with the "manage" permission of the component (e.g. super users).
 */
final class ManagerAccess
{
    public static function canView(): bool
    {
        $user = Factory::getApplication()->getIdentity();

        if (!$user || $user->guest || $user->block) {
            return false;
        }

        return $user->authorise('core.manage', 'com_coursemanager') || self::inManagerGroup();
    }

    /**
     * Changing status and payment: manager group or the "edit" permission of the component.
     */
    public static function canEdit(): bool
    {
        if (!self::canView()) {
            return false;
        }

        return self::inManagerGroup() || Factory::getApplication()->getIdentity()->authorise('core.edit', 'com_coursemanager');
    }

    private static function inManagerGroup(): bool
    {
        $group = (int) ComponentHelper::getParams('com_coursemanager')->get('manager_group', 0);

        return $group > 0 && \in_array($group, array_map('intval', Factory::getApplication()->getIdentity()->getAuthorisedGroups()), true);
    }
}
