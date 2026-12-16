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

/** @var array{money: array{paid: float, refunded: float, open: float}} $cardData */

// Without any amount there is nothing to show: no output, the module style hides an empty module.
if (!array_filter($cardData['money'])) {
    return;
}
?>
<dl class="row mb-2">
    <dt class="col-7 fw-normal"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_MONEY_PAID'); ?></dt>
    <dd class="col-5 text-end mb-1"><?php echo Format::price($cardData['money']['paid']); ?></dd>
    <dt class="col-7 fw-normal"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_MONEY_REFUNDED'); ?></dt>
    <dd class="col-5 text-end mb-1"><?php echo Format::price($cardData['money']['refunded']); ?></dd>
    <dt class="col-7 fw-normal"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_MONEY_OPEN'); ?></dt>
    <dd class="col-5 text-end mb-1"><?php echo Format::price($cardData['money']['open']); ?></dd>
</dl>
<a class="small" href="<?php echo Route::_('index.php?option=com_coursemanager&view=finance'); ?>"><?php echo Text::_('COM_COURSEMANAGER_DASHBOARD_MONEY_FINANCE'); ?></a>
