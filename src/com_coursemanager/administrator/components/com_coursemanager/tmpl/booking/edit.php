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

/** @var \CourseManager\Component\CourseManager\Administrator\View\Booking\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

$isNew = empty($this->item->id);
?>
<form action="<?php echo Route::_('index.php?option=com_coursemanager&layout=edit&id=' . (int) $this->item->id); ?>"
      method="post" name="adminForm" id="booking-form" class="form-validate" aria-label="<?php echo $this->escape(Text::_('COM_COURSEMANAGER_BOOKING_FORM_LABEL')); ?>">
    <div class="main-card">
        <div class="row">
            <div class="col-lg-8">
                <fieldset class="options-form">
                    <legend><?php echo Text::_('COM_COURSEMANAGER_FIELDSET_DETAILS'); ?></legend>
                    <?php if ($isNew) : ?>
                        <p class="text-body-secondary"><?php echo Text::_('COM_COURSEMANAGER_BOOKING_NEW_HINT'); ?></p>
                        <?php echo $this->form->renderFieldset('details'); ?>
                    <?php else : ?>
                        <?php echo $this->form->renderField('id'); ?>
                        <dl class="row mb-0">
                            <dt class="col-sm-4"><?php echo Text::_('COM_COURSEMANAGER_FIELD_COURSE_LABEL'); ?></dt>
                            <dd class="col-sm-8"><?php echo $this->escape($this->item->course_title); ?></dd>
                            <dt class="col-sm-4"><?php echo Text::_('COM_COURSEMANAGER_FIELD_DATE_LABEL'); ?></dt>
                            <dd class="col-sm-8"><?php echo $this->escape(Format::dateRange($this->item->start_at, $this->item->end_at)); ?></dd>
                            <dt class="col-sm-4"><?php echo Text::_('JGLOBAL_FIELD_CREATED_LABEL'); ?></dt>
                            <dd class="col-sm-8"><?php echo Format::dateTime($this->item->created); ?></dd>
                        </dl>
                        <?php if (!empty($this->item->anonymized_at)) : ?>
                            <p class="mt-3 mb-0">
                                <span class="badge bg-secondary"><?php echo Text::_('COM_COURSEMANAGER_ANONYMIZED'); ?></span>
                                <?php echo Format::dateTime($this->item->anonymized_at); ?>
                            </p>
                        <?php else : ?>
                            <div class="mt-3">
                                <?php echo $this->form->renderField('participant_name'); ?>
                                <?php echo $this->form->renderField('participant_email'); ?>
                                <?php echo $this->form->renderField('participant_phone'); ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </fieldset>
            </div>
            <div class="col-lg-4">
                <fieldset class="options-form">
                    <legend><?php echo Text::_('COM_COURSEMANAGER_FIELDSET_BOOKING'); ?></legend>
                    <?php echo $this->form->renderFieldset('booking'); ?>
                </fieldset>
            </div>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
