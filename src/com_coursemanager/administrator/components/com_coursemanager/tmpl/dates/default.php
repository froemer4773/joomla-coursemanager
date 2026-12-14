<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use CourseManager\Component\CourseManager\Administrator\Helper\Format;

/** @var \CourseManager\Component\CourseManager\Administrator\View\Dates\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('table.columns')->useScript('multiselect');

$user      = $this->getCurrentUser();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$canEdit   = $user->authorise('core.edit', 'com_coursemanager');
$showPhoto = (bool) ComponentHelper::getParams('com_coursemanager')->get('photo_consent', 0);

$statusBadge = [
    'active'    => 'bg-success',
    'inactive'  => 'bg-secondary',
    'cancelled' => 'bg-danger',
];
?>
<form action="<?php echo Route::_('index.php?option=com_coursemanager&view=dates'); ?>" method="post" name="adminForm" id="adminForm">
    <div class="row">
        <div class="col-md-12">
            <div id="j-main-container" class="j-main-container">
                <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

                <?php if (!$this->items) : ?>
                    <div class="alert alert-info">
                        <span class="icon-info-circle" aria-hidden="true"></span><span class="visually-hidden"><?php echo Text::_('INFO'); ?></span>
                        <?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?>
                    </div>
                <?php else : ?>
                    <table class="table" id="dateList">
                        <caption class="visually-hidden">
                            <?php echo Text::_('COM_COURSEMANAGER_DATES_TABLE_CAPTION'); ?>,
                            <span id="orderedBy"><?php echo Text::_('JGLOBAL_SORTED_BY'); ?> </span>,
                            <span id="filteredBy"><?php echo Text::_('JGLOBAL_FILTERED_BY'); ?></span>
                        </caption>
                        <thead>
                            <tr>
                                <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                                <th scope="col">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_START_LABEL', 'a.start_at', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_COURSE_LABEL', 'c.title', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="d-none d-md-table-cell">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_TRAINER_LABEL', 't.name', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="d-none d-md-table-cell">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_LOCATION_LABEL', 'a.location', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_STATUS_LABEL', 'a.status', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="text-center">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_HEADING_BOOKED', 'booked_count', $listDirn, $listOrder); ?>
                                </th>
                                <?php if ($showPhoto) : ?>
                                    <th scope="col" class="text-center"><?php echo Text::_('COM_COURSEMANAGER_HEADING_PHOTO_CONSENT'); ?></th>
                                <?php endif; ?>
                                <th scope="col" class="text-center d-none d-lg-table-cell"><?php echo Text::_('COM_COURSEMANAGER_HEADING_REGISTRATIONS_MANUAL'); ?></th>
                                <th scope="col" class="d-none d-lg-table-cell">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_PRICE_LABEL', 'a.price', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="d-none d-lg-table-cell">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_DEADLINE_LABEL', 'a.registration_deadline', $listDirn, $listOrder); ?>
                                </th>
                                <th scope="col" class="w-5 d-none d-lg-table-cell">
                                    <?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($this->items as $i => $item) : ?>
                                <tr class="row<?php echo $i % 2; ?>">
                                    <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->course_title); ?></td>
                                    <th scope="row">
                                        <?php if ($item->checked_out) : ?>
                                            <?php echo HTMLHelper::_('jgrid.checkedout', $i, $item->editor, $item->checked_out_time, 'dates.', $canEdit); ?>
                                        <?php endif; ?>
                                        <?php $label = Format::dateRange($item->start_at, $item->end_at); ?>
                                        <?php if ($canEdit) : ?>
                                            <a href="<?php echo Route::_('index.php?option=com_coursemanager&task=date.edit&id=' . (int) $item->id); ?>"><?php echo $this->escape($label); ?></a>
                                        <?php else : ?>
                                            <?php echo $this->escape($label); ?>
                                        <?php endif; ?>
                                        <?php if ((int) $item->session_count > 0) : ?>
                                            <div><span class="badge bg-info text-dark"><?php echo Text::sprintf('COM_COURSEMANAGER_SERIES_BADGE', (int) $item->session_count); ?></span></div>
                                        <?php endif; ?>
                                    </th>
                                    <td><?php echo $this->escape($item->course_title); ?></td>
                                    <td class="d-none d-md-table-cell"><?php echo $this->escape($item->trainer_name ?? '-'); ?></td>
                                    <td class="d-none d-md-table-cell"><?php echo $this->escape($item->location ?? ''); ?></td>
                                    <td>
                                        <span class="badge <?php echo $statusBadge[$item->status] ?? 'bg-secondary'; ?>">
                                            <?php echo Text::_('COM_COURSEMANAGER_DATE_STATUS_' . strtoupper($item->status)); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?php echo Route::_('index.php?option=com_coursemanager&view=bookings&filter[date_id]=' . (int) $item->id); ?>">
                                            <?php echo (int) $item->booked_count; ?> /
                                            <?php echo $item->max_participants === null ? Text::_('COM_COURSEMANAGER_UNLIMITED') : (int) $item->max_participants; ?>
                                        </a>
                                    </td>
                                    <?php if ($showPhoto) : ?>
                                        <td class="text-center">
                                            <?php $booked = (int) $item->booked_count; ?>
                                            <?php $consented = (int) $item->consent_count; ?>
                                            <?php if ($booked === 0) : ?>
                                                -
                                            <?php else : ?>
                                                <?php $all = $consented === $booked; ?>
                                                <a href="<?php echo Route::_('index.php?option=com_coursemanager&view=bookings&filter[date_id]=' . (int) $item->id); ?>">
                                                    <span class="<?php echo $all ? 'icon-check text-success' : 'icon-times text-danger'; ?>" aria-hidden="true"></span>
                                                    <span class="visually-hidden"><?php echo Text::_($all ? 'COM_COURSEMANAGER_PHOTO_CONSENT_ALL' : 'COM_COURSEMANAGER_PHOTO_CONSENT_MISSING'); ?></span>
                                                    <span class="small"><?php echo $consented . '/' . $booked; ?></span>
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    <?php endif; ?>
                                    <td class="text-center d-none d-lg-table-cell"><?php echo (int) $item->registrations_count; ?></td>
                                    <td class="d-none d-lg-table-cell"><?php echo $this->escape(Format::price($item->price)); ?></td>
                                    <td class="d-none d-lg-table-cell"><?php echo Format::dateTime($item->registration_deadline); ?></td>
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
        </div>
    </div>
</form>
