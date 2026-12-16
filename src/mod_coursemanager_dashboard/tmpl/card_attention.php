<?php

/**
 * @package     mod_coursemanager_dashboard
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var array{items: list<array{type: string, date: object}>} $cardData */
/** @var callable $esc */
?>
<?php if (!$cardData['items']) : ?>
    <p class="mb-0"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_ATTENTION_NONE'); ?></p>
<?php else : ?>
    <ul class="list-unstyled mb-0">
        <?php foreach ($cardData['items'] as $item) : ?>
            <?php
            $date     = $item['date'];
            $capacity = (int) $date->max_participants;
            $title    = '<a href="' . Route::_('index.php?option=com_coursemanager&task=date.edit&id=' . (int) $date->id) . '">' . $esc($date->course_title) . '</a>';

            if ($item['type'] === 'low') {
                $text = Text::sprintf('COM_COURSEMANAGER_DASHBOARD_ATTENTION_LOW', $title, (int) $date->booked, $capacity, Format::dateTime($date->start_at));
            } elseif ($item['type'] === 'deadline') {
                $text = Text::sprintf('COM_COURSEMANAGER_DASHBOARD_ATTENTION_DEADLINE', $title, Format::dateTime($date->registration_deadline), $capacity - (int) $date->booked);
            } else {
                $text = Text::sprintf('COM_COURSEMANAGER_DASHBOARD_ATTENTION_FULL', $title, Format::dateTime($date->start_at), (int) $date->queued);
            }
            ?>
            <li class="mb-2"><?php echo $text; ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
