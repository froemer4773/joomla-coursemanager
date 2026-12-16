<?php

/**
 * @package     mod_coursemanager_dashboard
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var array{stats: array<string, int|null>} $cardData */

$stats = $cardData['stats'];
?>
<dl class="row mb-0">
    <dt class="col-6 fw-normal"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_COURSES'); ?></dt>
    <dd class="col-6 text-end mb-1"><?php echo Text::sprintf('COM_COURSEMANAGER_DASHBOARD_COURSES_VALUE', $stats['courses_total'], $stats['courses_active']); ?></dd>
    <dt class="col-6 fw-normal"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_DATES'); ?></dt>
    <dd class="col-6 text-end mb-1"><?php echo Text::sprintf('COM_COURSEMANAGER_DASHBOARD_TOTAL_VALUE', $stats['dates_total']); ?></dd>
    <dt class="col-6 fw-normal"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_BOOKINGS'); ?></dt>
    <dd class="col-6 text-end mb-0"><?php echo Text::sprintf('COM_COURSEMANAGER_DASHBOARD_TOTAL_VALUE', $stats['bookings_total']); ?></dd>
</dl>
