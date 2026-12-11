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

/** @var \CourseManager\Component\CourseManager\Administrator\View\Mailtemplates\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('multiselect');

$user    = $this->getCurrentUser();
$canEdit = $user->authorise('core.edit', 'com_coursemanager');
$canNew  = $user->authorise('core.create', 'com_coursemanager');
?>
<form action="<?php echo Route::_('index.php?option=com_coursemanager&view=mailtemplates'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container" class="j-main-container">
        <p><?php echo Text::_('COM_COURSEMANAGER_MAILTEMPLATES_INTRO'); ?></p>
        <table class="table" id="mailtemplateList">
            <caption class="visually-hidden"><?php echo Text::_('COM_COURSEMANAGER_MAILTEMPLATES_TABLE_CAPTION'); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_FIELD_TEMPLATE_TYPE_LABEL'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_FIELD_SUBJECT_LABEL'); ?></th>
                    <th scope="col"><?php echo Text::_('JSTATUS'); ?></th>
                    <th scope="col" class="d-none d-md-table-cell"><?php echo Text::_('JGLOBAL_FIELD_MODIFIED_LABEL'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->rows as $i => $row) : ?>
                    <?php
                    $typeLabel = Text::_('COM_COURSEMANAGER_MAILTEMPLATE_TYPE_' . strtoupper($row->template_type));
                    $link      = $row->id
                        ? Route::_('index.php?option=com_coursemanager&task=mailtemplate.edit&id=' . (int) $row->id)
                        : Route::_('index.php?option=com_coursemanager&task=mailtemplate.add&type=' . $row->template_type);
                    $allowed   = $row->id ? $canEdit : $canNew;
                    ?>
                    <tr class="row<?php echo $i % 2; ?>">
                        <td class="text-center">
                            <?php if ($row->id) : ?>
                                <?php echo HTMLHelper::_('grid.id', $i, $row->id, false, 'cid', 'cb', $typeLabel); ?>
                            <?php endif; ?>
                        </td>
                        <th scope="row">
                            <?php if ($allowed) : ?>
                                <a href="<?php echo $link; ?>"><?php echo $this->escape($typeLabel); ?></a>
                            <?php else : ?>
                                <?php echo $this->escape($typeLabel); ?>
                            <?php endif; ?>
                            <div class="small text-body-secondary"><?php echo Text::_('COM_COURSEMANAGER_MAILTEMPLATE_TYPE_' . strtoupper($row->template_type) . '_DESC'); ?></div>
                        </th>
                        <td><?php echo $row->id ? $this->escape($row->subject) : '<span class="text-body-secondary">' . Text::_('COM_COURSEMANAGER_MAILTEMPLATES_DEFAULT_TEXT') . '</span>'; ?></td>
                        <td>
                            <?php if ($row->id) : ?>
                                <span class="badge bg-success"><?php echo Text::_('COM_COURSEMANAGER_MAILTEMPLATES_CUSTOM'); ?></span>
                            <?php else : ?>
                                <span class="badge bg-secondary"><?php echo Text::_('COM_COURSEMANAGER_MAILTEMPLATES_DEFAULT'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="d-none d-md-table-cell"><?php echo Format::dateTime($row->modified ?: $row->created); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <input type="hidden" name="task" value="">
        <input type="hidden" name="boxchecked" value="0">
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
