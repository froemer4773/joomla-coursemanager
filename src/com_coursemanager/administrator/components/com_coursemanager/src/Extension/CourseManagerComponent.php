<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\MVCComponent;

/**
 * Component class for com_coursemanager.
 *
 * The site router is `Site\Service\Router`, created through the RouterFactory (services/provider.php).
 */
final class CourseManagerComponent extends MVCComponent implements RouterServiceInterface
{
    use RouterServiceTrait;
}
