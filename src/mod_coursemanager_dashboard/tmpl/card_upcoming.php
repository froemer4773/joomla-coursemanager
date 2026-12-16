<?php

/**
 * @package     mod_coursemanager_dashboard
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use CourseManager\Component\CourseManager\Administrator\Model\DashboardModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var array{dates: list<object>, stats: array<string, int|null>} $cardData */
/** @var callable $esc */

$stats = $cardData['stats'];
?>
<?php if (!$cardData['dates']) : ?>
    <p><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_UPCOMING_NONE'); ?></p>
<?php else : ?>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <caption class="visually-hidden"><?php echo Text::sprintf('COM_COURSEMANAGER_DASHBOARD_UPCOMING', DashboardModel::UPCOMING_DAYS); ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_COL_DATE'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_COL_COURSE'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_COL_OCCUPANCY'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cardData['dates'] as $date) : ?>
                    <?php
                    $capacity = (int) $date->max_participants;
                    $booked   = (int) $date->booked;
                    $percent  = $capacity > 0 ? min(100, (int) round($booked / $capacity * 100)) : 0;
                    $label    = $capacity > 0
                        ? Text::sprintf('COM_COURSEMANAGER_DASHBOARD_OCCUPANCY', $booked, $capacity)
                        : Text::sprintf('COM_COURSEMANAGER_DASHBOARD_OCCUPANCY_NO_LIMIT', $booked);
                    ?>
                    <tr>
                        <td class="text-nowrap"><?php echo Format::dateRange($date->start_at, $date->end_at); ?></td>
                        <td>
                            <a href="<?php echo Route::_('index.php?option=com_coursemanager&task=date.edit&id=' . (int) $date->id); ?>"><?php echo $esc($date->course_title); ?></a>
                            <?php if (!empty($date->location)) : ?>
                                <span class="small text-body-secondary d-block"><?php echo $esc($date->location); ?></span>
                            <?php endif; ?>
                        </td>
                        <td style="min-width: 11rem;">
                            <?php if ($capacity > 0) : ?>
                                <div class="progress" role="progressbar" aria-label="<?php echo $esc($label); ?>" aria-valuenow="<?php echo $percent; ?>" aria-valuemin="0" aria-valuemax="100">
                                    <div class="progress-bar<?php echo $booked >= $capacity ? ' bg-success' : ''; ?>" style="width: <?php echo $percent; ?>%"></div>
                                </div>
                            <?php endif; ?>
                            <span class="small"><?php echo $esc($label); ?></span>
                            <?php if ($capacity > 0 && $booked >= $capacity) : ?>
                                <span class="badge text-bg-success"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_BADGE_FULL'); ?></span>
                            <?php endif; ?>
                            <?php if ((int) $date->queued > 0) : ?>
                                <span class="badge text-bg-warning"><?php echo Text::sprintf('COM_COURSEMANAGER_DASHBOARD_BADGE_QUEUE', (int) $date->queued); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php if ($stats['utilization'] !== null) : ?>
    <p class="small text-body-secondary mb-0"><?php echo Text::sprintf('COM_COURSEMANAGER_DASHBOARD_UPCOMING_UTILIZATION', $stats['booked'], $stats['capacity'], $stats['utilization']); ?></p>
<?php endif; ?>
