<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;

/** @var \CourseManager\Component\CourseManager\Administrator\View\Dashboard\HtmlView $this */

$stats = $this->stats;

if ($stats['dates_total'] === 0) {
    $utilization = Text::_('COM_COURSEMANAGER_DASHBOARD_UTILIZATION_NO_DATES');
} elseif ($stats['utilization'] === null) {
    $utilization = Text::_('COM_COURSEMANAGER_DASHBOARD_UTILIZATION_NO_CAPACITY');
} else {
    $utilization = $stats['utilization'] . ' %';
}

$tiles = [
    ['COM_COURSEMANAGER_DASHBOARD_COURSES', Text::sprintf('COM_COURSEMANAGER_DASHBOARD_COURSES_VALUE', $stats['courses_total'], $stats['courses_active'])],
    ['COM_COURSEMANAGER_DASHBOARD_DATES', Text::sprintf('COM_COURSEMANAGER_DASHBOARD_TOTAL_VALUE', $stats['dates_total'])],
    ['COM_COURSEMANAGER_DASHBOARD_BOOKINGS', Text::sprintf('COM_COURSEMANAGER_DASHBOARD_TOTAL_VALUE', $stats['bookings_total'])],
    ['COM_COURSEMANAGER_DASHBOARD_PARTICIPANTS', Text::sprintf('COM_COURSEMANAGER_DASHBOARD_TOTAL_VALUE', $stats['participants_total'])],
    ['COM_COURSEMANAGER_DASHBOARD_UTILIZATION', $utilization],
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($tiles as [$label, $value]) : ?>
        <div class="col-6 col-lg">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 card-title text-body-secondary"><?php echo Text::_($label); ?></h2>
                    <p class="fs-4 mb-0"><?php echo $this->escape($value); ?></p>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 card-title"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_ACTIVITIES'); ?></h2>
                <?php if (!$this->recentBookings) : ?>
                    <p class="mb-0"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_NO_ACTIVITIES'); ?></p>
                <?php else : ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($this->recentBookings as $booking) : ?>
                            <?php $status = BookingStatus::tryFrom($booking->status); ?>
                            <li class="mb-2">
                                <?php echo Text::sprintf('COM_COURSEMANAGER_DASHBOARD_NEW_BOOKING_FROM', $this->escape($booking->participant_name)); ?>
                                <span class="text-body-secondary">
                                    – <?php echo $this->escape($booking->course_title); ?>,
                                    <?php echo HTMLHelper::_('date', $booking->start_at, Text::_('COM_COURSEMANAGER_DATETIME_FORMAT')); ?>
                                    <?php if ($status) : ?>(<?php echo Text::_($status->languageKey()); ?>)<?php endif; ?>
                                    · <?php echo HTMLHelper::_('date', $booking->created, Text::_('COM_COURSEMANAGER_DATETIME_FORMAT')); ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 card-title"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_TASKS'); ?></h2>
                <p class="mb-0"><?php echo Text::sprintf('COM_COURSEMANAGER_DASHBOARD_UNCONFIRMED', $stats['unconfirmed']); ?></p>
            </div>
        </div>
    </div>
</div>
