<?php

/**
 * @package     mod_coursemanager_dashboard
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var array{total: int, top: list<object>} $cardData */
/** @var callable $esc */

if ($cardData['total'] === 0) {
    return;
}
?>
<?php if (!$cardData['top']) : ?>
    <p class="mb-0"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_TRENDS_TOP_NONE'); ?></p>
<?php else : ?>
    <ol class="mb-0">
        <?php foreach ($cardData['top'] as $course) : ?>
            <li>
                <?php echo $esc($course->title); ?>
                <span class="text-body-secondary">– <?php echo Text::plural('COM_COURSEMANAGER_DASHBOARD_TRENDS_TOP_COUNT', (int) $course->cnt); ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>
