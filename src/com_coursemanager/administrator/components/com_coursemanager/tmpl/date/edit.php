<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \CourseManager\Component\CourseManager\Administrator\View\Date\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate')->useScript('com_coursemanager.date-edit');

Text::script('COM_COURSEMANAGER_DATE_CONFIRM_CANCEL');
Text::script('COM_COURSEMANAGER_DATE_CONFIRM_NOTIFY');
?>
<form action="<?php echo Route::_('index.php?option=com_coursemanager&layout=edit&id=' . (int) $this->item->id); ?>"
      method="post" name="adminForm" id="date-form" class="form-validate"
      data-cm-new="<?php echo empty($this->item->id) ? 1 : 0; ?>" data-cm-status="<?php echo $this->escape((string) ($this->item->status ?? '')); ?>"
      data-cm-recipients="<?php echo $this->recipients; ?>" aria-label="<?php echo $this->escape(Text::_('COM_COURSEMANAGER_DATE_FORM_LABEL')); ?>">
    <div class="main-card">
        <div class="row">
            <div class="col-lg-8">
                <fieldset class="options-form">
                    <legend><?php echo Text::_('COM_COURSEMANAGER_FIELDSET_DETAILS'); ?></legend>
                    <?php echo $this->form->renderFieldset('details'); ?>
                </fieldset>
                <fieldset class="options-form">
                    <legend><?php echo Text::_('COM_COURSEMANAGER_FIELDSET_SERIES'); ?></legend>
                    <p class="text-body-secondary"><?php echo Text::_('COM_COURSEMANAGER_SERIES_FORM_HINT'); ?></p>
                    <?php echo $this->form->renderFieldset('series'); ?>
                </fieldset>
                <fieldset class="options-form">
                    <legend><?php echo Text::_('COM_COURSEMANAGER_FIELDSET_COSTS'); ?></legend>
                    <?php echo $this->form->renderFieldset('costs'); ?>
                </fieldset>
            </div>
            <div class="col-lg-4">
                <?php if ($this->form->getFieldset('booking')) : ?>
                    <fieldset class="options-form">
                        <legend><?php echo Text::_('COM_COURSEMANAGER_FIELDSET_BOOKING'); ?></legend>
                        <?php echo $this->form->renderFieldset('booking'); ?>
                    </fieldset>
                <?php endif; ?>
                <?php echo $this->form->renderFieldset('audit'); ?>
            </div>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
