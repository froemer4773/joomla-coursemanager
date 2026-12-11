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
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \CourseManager\Component\CourseManager\Administrator\View\Participants\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('table.columns')->useScript('multiselect');

$user      = $this->getCurrentUser();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$canEdit   = $user->authorise('core.edit', 'com_coursemanager');
?>
<form action="<?php echo Route::_('index.php?option=com_coursemanager&view=participants'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container" class="j-main-container">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

        <?php if (!$this->items) : ?>
            <div class="alert alert-info"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></div>
        <?php else : ?>
            <table class="table" id="participantList">
                <caption class="visually-hidden"><?php echo Text::_('COM_COURSEMANAGER_PARTICIPANTS_TABLE_CAPTION'); ?></caption>
                <thead>
                    <tr>
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_NAME_LABEL', 'a.name', $listDirn, $listOrder); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_EMAIL_LABEL', 'a.email', $listDirn, $listOrder); ?></th>
                        <th scope="col" class="d-none d-md-table-cell"><?php echo Text::_('COM_COURSEMANAGER_HEADING_COURSES'); ?></th>
                        <th scope="col" class="d-none d-lg-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_CONFIRMED_AT_LABEL', 'a.confirmed_at', $listDirn, $listOrder); ?></th>
                        <th scope="col" class="d-none d-lg-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_FIELD_CREATED_LABEL', 'a.created', $listDirn, $listOrder); ?></th>
                        <th scope="col" class="w-5 d-none d-lg-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->items as $i => $item) : ?>
                        <tr class="row<?php echo $i % 2; ?>">
                            <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->name); ?></td>
                            <th scope="row">
                                <?php if (!empty($item->anonymized_at)) : ?>
                                    <span class="text-body-secondary"><?php echo $this->escape($item->name); ?></span>
                                    <span class="badge bg-secondary"><?php echo Text::_('COM_COURSEMANAGER_ANONYMIZED'); ?></span>
                                <?php elseif ($canEdit) : ?>
                                    <a href="<?php echo Route::_('index.php?option=com_coursemanager&task=participant.edit&id=' . (int) $item->id); ?>"><?php echo $this->escape($item->name); ?></a>
                                <?php else : ?>
                                    <?php echo $this->escape($item->name); ?>
                                <?php endif; ?>
                            </th>
                            <td><?php echo $this->escape($item->email); ?></td>
                            <td class="d-none d-md-table-cell small"><?php echo $this->escape($item->course_titles ?? ''); ?></td>
                            <td class="d-none d-lg-table-cell"><?php echo Format::dateTime($item->confirmed_at); ?></td>
                            <td class="d-none d-lg-table-cell"><?php echo Format::dateTime($item->created); ?></td>
                            <td class="d-none d-lg-table-cell"><?php echo (int) $item->id; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php echo $this->pagination->getListFooter(); ?>
        <?php endif; ?>

        <input type="hidden" name="task" value="">
        <input type="hidden" name="boxchecked" value="0">
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
