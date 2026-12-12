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

/** @var \CourseManager\Component\CourseManager\Administrator\View\Mailtemplate\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

$placeholders = [
    'participant_name', 'participant_email', 'participant_phone', 'course_title', 'course_location',
    'trainer_name', 'start_at', 'end_at', 'sessions', 'price', 'status_label', 'cancel_link', 'open_requests', 'footer',
];
?>
<form action="<?php echo Route::_('index.php?option=com_coursemanager&layout=edit&id=' . (int) $this->item->id); ?>"
      method="post" name="adminForm" id="mailtemplate-form" class="form-validate" aria-label="<?php echo $this->escape(Text::_('COM_COURSEMANAGER_MAILTEMPLATE_FORM_LABEL')); ?>">
    <div class="main-card">
        <div class="row">
            <div class="col-lg-9">
                <fieldset class="options-form">
                    <legend><?php echo Text::_('COM_COURSEMANAGER_FIELDSET_DETAILS'); ?></legend>
                    <?php echo $this->form->renderFieldset('details'); ?>
                </fieldset>
            </div>
            <div class="col-lg-3">
                <fieldset class="options-form">
                    <legend><?php echo Text::_('COM_COURSEMANAGER_MAILTEMPLATE_PLACEHOLDERS'); ?></legend>
                    <dl class="small mb-0">
                        <?php foreach ($placeholders as $placeholder) : ?>
                            <dt><code>{{<?php echo $placeholder; ?>}}</code></dt>
                            <dd><?php echo Text::_('COM_COURSEMANAGER_PLACEHOLDER_' . strtoupper($placeholder)); ?></dd>
                        <?php endforeach; ?>
                    </dl>
                </fieldset>
            </div>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
