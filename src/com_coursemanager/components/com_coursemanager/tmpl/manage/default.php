<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

/** @var \CourseManager\Component\CourseManager\Site\View\Manage\HtmlView $this */
$s = $this->stats;

if ((int) $s['dates_total'] === 0) {
    $utilization = Text::_('COM_COURSEMANAGER_DASHBOARD_UTILIZATION_NO_DATES');
} elseif ($s['utilization'] === null) {
    $utilization = Text::_('COM_COURSEMANAGER_DASHBOARD_UTILIZATION_NO_CAPACITY');
} else {
    $utilization = (int) $s['utilization'] . ' %';
}

$cards = [
    'COM_COURSEMANAGER_DASHBOARD_COURSES'      => Text::sprintf('COM_COURSEMANAGER_DASHBOARD_COURSES_VALUE', (int) $s['courses_total'], (int) $s['courses_active']),
    'COM_COURSEMANAGER_DASHBOARD_DATES'        => Text::sprintf('COM_COURSEMANAGER_DASHBOARD_TOTAL_VALUE', (int) $s['dates_total']),
    'COM_COURSEMANAGER_DASHBOARD_BOOKINGS'     => Text::sprintf('COM_COURSEMANAGER_DASHBOARD_TOTAL_VALUE', (int) $s['bookings_total']),
    'COM_COURSEMANAGER_DASHBOARD_UTILIZATION'  => $utilization,
    'COM_COURSEMANAGER_MANAGE_UNCONFIRMED'     => (string) (int) $s['unconfirmed'],
];
?>
<div class="com-coursemanager-manage cm-manage">
    <div class="cm-manage-head">
        <h1><?php echo Text::_('COM_COURSEMANAGER_MANAGE_TITLE'); ?></h1>
        <div class="cm-actions">
            <a class="btn btn-primary" href="<?php echo $this->link('&layout=bookings'); ?>"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_ALL_BOOKINGS'); ?></a>
            <?php if ($this->canBackend) : ?>
                <a class="btn btn-outline-secondary" href="<?php echo Uri::root() . 'administrator/index.php?option=com_coursemanager'; ?>"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_BACKEND'); ?></a>
            <?php endif; ?>
        </div>
    </div>

    <ul class="cm-kpis">
        <?php foreach ($cards as $label => $value) : ?>
            <li class="cm-kpi">
                <span class="cm-kpi-label"><?php echo Text::_($label); ?></span>
                <span class="cm-kpi-value"><?php echo $this->escape($value); ?></span>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="cm-manage-head">
        <h2><?php echo Text::_($this->past ? 'COM_COURSEMANAGER_MANAGE_PAST' : 'COM_COURSEMANAGER_MANAGE_UPCOMING'); ?></h2>
        <a class="btn btn-outline-secondary btn-sm cm-noprint" href="<?php echo $this->link($this->past ? '' : '&past=1'); ?>">
            <?php echo Text::_($this->past ? 'COM_COURSEMANAGER_MANAGE_SHOW_UPCOMING' : 'COM_COURSEMANAGER_MANAGE_SHOW_PAST'); ?>
        </a>
    </div>

    <?php if (!$this->dates) : ?>
        <p class="alert alert-info"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_NO_DATES'); ?></p>
    <?php else : ?>
        <table class="table table-striped cm-table cm-stack">
            <caption class="visually-hidden"><?php echo Text::_($this->past ? 'COM_COURSEMANAGER_MANAGE_PAST' : 'COM_COURSEMANAGER_MANAGE_UPCOMING'); ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_COL_START'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_COL_COURSE'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_COL_LOCATION'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_BOOKED'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_WAITING'); ?></th>
                    <th scope="col"><span class="visually-hidden"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_PARTICIPANTS'); ?></span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->dates as $date) : ?>
                    <?php $max = (int) $date->max_participants; ?>
                    <tr<?php echo $date->status !== 'active' ? ' class="cm-inactive"' : ''; ?>>
                        <th scope="row">
                            <a href="<?php echo $this->link('&layout=date&id=' . (int) $date->id); ?>">
                                <?php echo $this->escape(Format::dateRange($date->start_at, $date->end_at)); ?>
                            </a>
                            <?php if ($date->status !== 'active') : ?>
                                <span class="badge bg-secondary"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_INACTIVE'); ?></span>
                            <?php endif; ?>
                            <?php if ($date->series) : ?>
                                <div class="small"><?php echo Text::plural('COM_COURSEMANAGER_SERIES_N_SESSIONS', $date->series->count); ?>, <?php echo $this->escape($date->series->period); ?></div>
                            <?php endif; ?>
                        </th>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_COL_COURSE'); ?>"><?php echo $this->escape($date->course_title); ?></td>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_COL_LOCATION'); ?>"><?php echo $this->escape($date->location ?: '-'); ?></td>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_BOOKED'); ?>">
                            <?php echo (int) $date->booked; ?> / <?php echo $max > 0 ? $max : Text::_('COM_COURSEMANAGER_MANAGE_UNLIMITED'); ?>
                        </td>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_WAITING'); ?>"><?php echo (int) $date->waiting; ?></td>
                        <td class="cm-row-action">
                            <a class="btn btn-sm btn-outline-primary" href="<?php echo $this->link('&layout=date&id=' . (int) $date->id); ?>">
                                <?php echo Text::_('COM_COURSEMANAGER_MANAGE_PARTICIPANTS'); ?>
                                <span class="visually-hidden">: <?php echo $this->escape($date->course_title . ', ' . Format::dateRange($date->start_at, $date->end_at)); ?></span>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
