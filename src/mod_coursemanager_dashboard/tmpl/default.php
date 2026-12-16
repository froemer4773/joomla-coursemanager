<?php

/**
 * @package     mod_coursemanager_dashboard
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Helper\ModuleHelper;

/**
 * Variables of the dispatcher: $card (name of the card), $cardData (its figures).
 * The title is the module title (shown by the module style), so the card layouts have no heading.
 */

// Escapes a value for HTML output; used by the card layouts.
$esc = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');

require ModuleHelper::getLayoutPath('mod_coursemanager_dashboard', 'card_' . $card);
