<?php

/**
 * @package     mod_coursemanager_dashboard
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use Joomla\CMS\Language\Text;

/** @var array{events: list<object>} $cardData */
/** @var callable $esc */
?>
<?php if (!$cardData['events']) : ?>
    <p class="mb-0"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_NO_ACTIVITIES'); ?></p>
<?php else : ?>
    <ul class="list-unstyled mb-0">
        <?php foreach ($cardData['events'] as $event) : ?>
            <li class="mb-2">
                <span class="badge text-bg-secondary"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_EVENT_' . strtoupper($event->type)); ?></span>
                <?php echo $esc($event->participant_name); ?>
                <span class="text-body-secondary">
                    – <?php echo $esc($event->course_title); ?>,
                    <?php echo Format::dateTime($event->start_at); ?>
                    · <?php echo Format::dateTime($event->event_at); ?>
                </span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
