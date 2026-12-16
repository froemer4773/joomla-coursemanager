<?php

/**
 * @package     mod_coursemanager_dashboard
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var array{weeks: list<int>, total: int, cancelled: int, rate: ?int} $cardData */
/** @var callable $esc */

// No bookings in the last 90 days: no output, the module style hides an empty module.
if ($cardData['total'] === 0) {
    return;
}

$weekMax = max(1, max($cardData['weeks']));
?>
<div class="d-flex align-items-end gap-1 mb-3" style="height: 7rem;" role="img" aria-label="<?php echo $esc(Text::sprintf('COM_COURSEMANAGER_DASHBOARD_TRENDS_WEEKLY_LABEL', implode(', ', $cardData['weeks']))); ?>">
    <?php foreach ($cardData['weeks'] as $count) : ?>
        <div class="flex-fill d-flex flex-column justify-content-end h-100 text-center small" aria-hidden="true">
            <span><?php echo (int) $count; ?></span>
            <div class="bg-primary rounded-top" style="height: <?php echo (int) round($count / $weekMax * 75); ?>%; min-height: 2px;"></div>
        </div>
    <?php endforeach; ?>
</div>
<p class="small text-body-secondary mb-0"><?php echo Text::sprintf('COM_COURSEMANAGER_DASHBOARD_TRENDS_CANCEL_RATE', $cardData['cancelled'], $cardData['total'], $cardData['rate']); ?></p>
