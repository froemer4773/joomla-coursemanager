<?php

/**
 * @package     mod_coursemanager_dashboard
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var array{tasks: array<string, int>, days: int} $cardData */
/** @var callable $esc */

$base  = 'index.php?option=com_coursemanager';
$links = [
    'promote'     => $base . '&view=dates&filter[status]=active',
    'unconfirmed' => $base . '&view=bookings&filter[status]=offen',
    'requests'    => $base . '&view=bookings&filter[status]=anfrage',
    'unpaid'      => $base . '&view=bookings&filter[status]=bestaetigt&filter[paid]=0',
    'refunds'     => $base . '&view=bookings&filter[status]=storniert&filter[paid]=1',
];
$open  = array_filter($cardData['tasks']);
?>
<?php if (!$open) : ?>
    <p class="alert alert-success mb-0"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_ALL_DONE'); ?></p>
<?php else : ?>
    <ul class="list-unstyled mb-0">
        <?php foreach ($open as $key => $count) : ?>
            <?php $upper = strtoupper($key); ?>
            <li class="d-flex align-items-start gap-3 mb-3">
                <span class="fs-2 lh-1"><?php echo (int) $count; ?></span>
                <div>
                    <a class="fw-bold" href="<?php echo Route::_($links[$key]); ?>"><?php echo Text::plural('COM_COURSEMANAGER_DASHBOARD_TASK_' . $upper, (int) $count); ?></a>
                    <div class="small text-body-secondary">
                        <?php echo $key === 'unconfirmed'
                            ? Text::sprintf('COM_COURSEMANAGER_DASHBOARD_TASK_UNCONFIRMED_HINT', $cardData['days'])
                            : Text::_('COM_COURSEMANAGER_DASHBOARD_TASK_' . $upper . '_HINT'); ?>
                    </div>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
