<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \CourseManager\Component\CourseManager\Site\View\Cancel\HtmlView $this */
$info = $this->info;
?>
<div class="com-coursemanager-cancel">
    <h1><?php echo Text::_('COM_COURSEMANAGER_CANCEL_TITLE'); ?></h1>

    <?php if ($info === null) : ?>
        <div class="alert alert-warning"><?php echo Text::_('COM_COURSEMANAGER_CANCEL_ERROR_INVALID'); ?></div>
    <?php else : ?>
        <dl class="row">
            <dt class="col-sm-3"><?php echo Text::_('COM_COURSEMANAGER_COL_COURSE'); ?></dt>
            <dd class="col-sm-9"><?php echo $this->escape($info->course_title); ?></dd>
            <dt class="col-sm-3"><?php echo Text::_('COM_COURSEMANAGER_COL_START'); ?></dt>
            <dd class="col-sm-9"><?php echo $this->escape(Format::dateRange($info->start_at, $info->end_at)); ?></dd>
            <dt class="col-sm-3"><?php echo Text::_('COM_COURSEMANAGER_COL_LOCATION'); ?></dt>
            <dd class="col-sm-9"><?php echo $this->escape($info->location ?: '-'); ?></dd>
            <dt class="col-sm-3"><?php echo Text::_('COM_COURSEMANAGER_FORM_NAME'); ?></dt>
            <dd class="col-sm-9"><?php echo $this->escape($info->participant_name); ?></dd>
        </dl>

        <?php if ($info->cancelled) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_COURSEMANAGER_CANCEL_ALREADY'); ?></div>
        <?php elseif ($info->expired) : ?>
            <div class="alert alert-warning"><?php echo Text::sprintf('COM_COURSEMANAGER_CANCEL_EXPIRED_UNTIL', Format::dateTime($info->cancel_until)); ?></div>
        <?php else : ?>
            <p><?php echo Text::sprintf($info->queued ? 'COM_COURSEMANAGER_CANCEL_QUESTION_QUEUED' : 'COM_COURSEMANAGER_CANCEL_QUESTION', Format::dateTime($info->cancel_until)); ?></p>
            <form method="post" action="<?php echo Route::_('index.php?option=com_coursemanager&task=cancel.confirm'); ?>">
                <input type="hidden" name="token" value="<?php echo $this->escape($this->token); ?>">
                <?php echo HTMLHelper::_('form.token'); ?>
                <button type="submit" class="btn btn-danger"><?php echo Text::_('COM_COURSEMANAGER_CANCEL_BUTTON'); ?></button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
