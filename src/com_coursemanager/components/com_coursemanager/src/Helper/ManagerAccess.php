<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;

/**
 * Access rules of the frontend manager area: Joomla permissions of the component ("Access Administration
 * Interface" = core.manage, "Edit" = core.edit), assigned to user groups under Options → Permissions.
 */
final class ManagerAccess
{
    public static function canView(): bool
    {
        $user = Factory::getApplication()->getIdentity();

        return $user && !$user->guest && !$user->block && $user->authorise('core.manage', 'com_coursemanager');
    }

    /**
     * Changing status and payment needs the "edit" permission as well.
     */
    public static function canEdit(): bool
    {
        return self::canView() && Factory::getApplication()->getIdentity()->authorise('core.edit', 'com_coursemanager');
    }
}
