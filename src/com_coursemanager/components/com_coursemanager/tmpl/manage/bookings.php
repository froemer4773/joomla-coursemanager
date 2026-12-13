<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \CourseManager\Component\CourseManager\Site\View\Manage\HtmlView $this */
?>
<div class="com-coursemanager-manage cm-manage cm-manage-bookings">
    <p class="cm-noprint">
        <a href="<?php echo $this->link(''); ?>">&larr; <?php echo Text::_('COM_COURSEMANAGER_MANAGE_BACK'); ?></a>
    </p>

    <h1><?php echo Text::_('COM_COURSEMANAGER_MANAGE_ALL_BOOKINGS'); ?></h1>

    <form method="get" action="<?php echo Route::_('index.php'); ?>" class="cm-filter cm-noprint" role="search">
        <div>
            <label class="form-label" for="cm-q"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_SEARCH'); ?></label>
            <input type="search" name="q" id="cm-q" class="form-control" value="<?php echo $this->escape($this->search); ?>">
        </div>
        <div>
            <label class="form-label" for="cm-filter-status"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_STATUS'); ?></label>
            <select name="status" id="cm-filter-status" class="form-select">
                <option value=""><?php echo Text::_('COM_COURSEMANAGER_MANAGE_ALL_STATUSES'); ?></option>
                <?php foreach (BookingStatus::cases() as $case) : ?>
                    <option value="<?php echo $case->value; ?>"<?php echo $case->value === $this->status ? ' selected' : ''; ?>><?php echo Text::_($case->languageKey()); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="cm-filter-buttons">
            <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_FILTER'); ?></button>
            <?php if ($this->search !== '' || $this->status !== '') : ?>
                <a class="btn btn-outline-secondary" href="<?php echo $this->link('&layout=bookings'); ?>"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_RESET'); ?></a>
            <?php endif; ?>
        </div>
        <input type="hidden" name="option" value="com_coursemanager">
        <input type="hidden" name="view" value="manage">
        <input type="hidden" name="layout" value="bookings">
        <?php if ($this->itemId) : ?>
            <input type="hidden" name="Itemid" value="<?php echo (int) $this->itemId; ?>">
        <?php endif; ?>
    </form>

    <?php if (!$this->bookings) : ?>
        <p class="alert alert-info"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_NO_RESULTS'); ?></p>
    <?php else : ?>
        <p class="small"><?php echo Text::plural('COM_COURSEMANAGER_MANAGE_N_BOOKINGS', \count($this->bookings)); ?></p>
        <table class="table table-striped cm-table cm-stack">
            <caption class="visually-hidden"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_ALL_BOOKINGS'); ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_FORM_NAME'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_COL_COURSE'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_COL_START'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_STATUS'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_PAID'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->bookings as $booking) : ?>
                    <?php
                    $status = BookingStatus::tryFrom($booking->status) ?? BookingStatus::Open;
                    $label  = Text::_($status->languageKey());

                    if ($booking->waitlist_position && \in_array($status->value, BookingStatus::queued(), true)) {
                        $label .= ' (' . Text::sprintf('COM_COURSEMANAGER_MANAGE_POSITION', (int) $booking->waitlist_position) . ')';
                    }
                    ?>
                    <tr class="cm-status-<?php echo $this->escape($status->value); ?>">
                        <th scope="row">
                            <?php echo $this->escape($booking->name); ?>
                            <?php if ($booking->email) : ?>
                                <br><a class="small" href="mailto:<?php echo $this->escape(str_replace('%40', '@', rawurlencode($booking->email))); ?>"><?php echo $this->escape($booking->email); ?></a>
                            <?php endif; ?>
                        </th>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_COL_COURSE'); ?>"><?php echo $this->escape($booking->course_title); ?></td>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_COL_START'); ?>">
                            <a href="<?php echo $this->link('&layout=date&id=' . (int) $booking->date_id) . '#cm-booking-' . (int) $booking->id; ?>">
                                <?php echo $this->escape(Format::dateRange($booking->start_at, $booking->end_at)); ?>
                            </a>
                        </td>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_STATUS'); ?>"><?php echo $this->escape($label); ?></td>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_PAID'); ?>">
                            <?php echo $this->escape($booking->paid_at ? HTMLHelper::_('date', $booking->paid_at, 'd.m.Y') : Text::_('COM_COURSEMANAGER_PAID_NO')); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
