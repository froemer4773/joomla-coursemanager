<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;

/** @var \CourseManager\Component\CourseManager\Administrator\View\Bookings\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('table.columns')->useScript('multiselect');

$user      = $this->getCurrentUser();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
$canEdit   = $user->authorise('core.edit', 'com_coursemanager');
$showPhoto = (bool) ComponentHelper::getParams('com_coursemanager')->get('photo_consent', 0);

$badges = [
    'offen'      => 'bg-warning text-dark',
    'bestaetigt' => 'bg-success',
    'anfrage'    => 'bg-info text-dark',
    'warteliste' => 'bg-secondary',
    'storniert'  => 'bg-danger',
];
?>
<form action="<?php echo Route::_('index.php?option=com_coursemanager&view=bookings'); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container" class="j-main-container">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>

        <?php if (!$this->items) : ?>
            <div class="alert alert-info"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></div>
        <?php else : ?>
            <table class="table" id="bookingList">
                <caption class="visually-hidden"><?php echo Text::_('COM_COURSEMANAGER_BOOKINGS_TABLE_CAPTION'); ?></caption>
                <thead>
                    <tr>
                        <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_PARTICIPANT_NAME_LABEL', 'p.name', $listDirn, $listOrder); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_COURSE_LABEL', 'c.title', $listDirn, $listOrder); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_DATE_LABEL', 'd.start_at', $listDirn, $listOrder); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_STATUS_LABEL', 'a.status', $listDirn, $listOrder); ?></th>
                        <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_FIELD_PAID_AT_LABEL', 'a.paid_at', $listDirn, $listOrder); ?></th>
                        <th scope="col" class="text-center d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'COM_COURSEMANAGER_HEADING_WAITLIST', 'a.waitlist_position', $listDirn, $listOrder); ?></th>
                        <th scope="col" class="d-none d-lg-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_FIELD_CREATED_LABEL', 'a.created', $listDirn, $listOrder); ?></th>
                        <th scope="col" class="w-5 d-none d-lg-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->items as $i => $item) : ?>
                        <?php $status = BookingStatus::tryFrom($item->status); ?>
                        <tr class="row<?php echo $i % 2; ?>">
                            <td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->participant_name); ?></td>
                            <th scope="row">
                                <?php if ($canEdit) : ?>
                                    <a href="<?php echo Route::_('index.php?option=com_coursemanager&task=booking.edit&id=' . (int) $item->id); ?>"><?php echo $this->escape($item->participant_name); ?></a>
                                <?php else : ?>
                                    <?php echo $this->escape($item->participant_name); ?>
                                <?php endif; ?>
                                <?php if (!empty($item->anonymized_at)) : ?>
                                    <span class="badge bg-secondary"><?php echo Text::_('COM_COURSEMANAGER_ANONYMIZED'); ?></span>
                                <?php endif; ?>
                                <div class="small text-body-secondary"><?php echo $this->escape($item->participant_email); ?></div>
                                <?php if (!empty($item->photo_consent_at)) : ?>
                                    <span class="badge bg-info text-dark"><?php echo Text::_('COM_COURSEMANAGER_PHOTO_CONSENT_BADGE'); ?></span>
                                <?php elseif ($showPhoto && \in_array($item->status, BookingStatus::occupying(), true)) : ?>
                                    <span class="badge bg-danger"><?php echo Text::_('COM_COURSEMANAGER_PHOTO_CONSENT_NONE_BADGE'); ?></span>
                                <?php endif; ?>
                            </th>
                            <td><?php echo $this->escape($item->course_title); ?></td>
                            <td><?php echo $this->escape(Format::dateRange($item->start_at, $item->end_at)); ?></td>
                            <td>
                                <span class="badge <?php echo $badges[$item->status] ?? 'bg-secondary'; ?>">
                                    <?php echo $status ? Text::_($status->languageKey()) : $this->escape($item->status); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($item->paid_at) : ?>
                                    <span class="badge bg-success"><?php echo HTMLHelper::_('date', $item->paid_at, 'd.m.Y'); ?></span>
                                <?php else : ?>
                                    <span class="text-body-secondary"><?php echo Text::_('COM_COURSEMANAGER_PAID_NO'); ?></span>
                                <?php endif; ?>
                                <div class="small text-body-secondary"><?php echo $this->escape(Format::price($item->price)); ?></div>
                            </td>
                            <td class="text-center d-none d-md-table-cell"><?php echo $item->waitlist_position === null ? '-' : (int) $item->waitlist_position; ?></td>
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
