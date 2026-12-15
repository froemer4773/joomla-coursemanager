<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use CourseManager\Component\CourseManager\Administrator\Helper\Sessions;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \CourseManager\Component\CourseManager\Site\View\Manage\HtmlView $this */

$showPhoto = (bool) ComponentHelper::getParams('com_coursemanager')->get('photo_consent', 0);
$date   = $this->date;
$max    = (int) $date->max_participants;
$action = Route::_('index.php?option=com_coursemanager' . ($this->itemId ? '&Itemid=' . $this->itemId : ''));
$queued = BookingStatus::queued();
$nr     = 0;
?>
<div class="com-coursemanager-manage cm-manage cm-manage-date">
    <p class="cm-noprint">
        <a href="<?php echo $this->link(''); ?>">&larr; <?php echo Text::_('COM_COURSEMANAGER_MANAGE_BACK'); ?></a>
        &nbsp;|&nbsp;
        <a href="<?php echo $this->link('&layout=bookings'); ?>"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_ALL_BOOKINGS'); ?></a>
    </p>

    <div class="cm-manage-head">
        <h1><?php echo $this->escape($date->course_title); ?></h1>
        <button type="button" class="btn btn-outline-secondary cm-noprint" data-cm-print><?php echo Text::_('COM_COURSEMANAGER_MANAGE_PRINT'); ?></button>
    </div>

    <dl class="cm-facts">
        <?php if ($date->series) : ?>
            <div><dt><?php echo Text::_('COM_COURSEMANAGER_SERIES'); ?></dt><dd><?php echo Text::plural('COM_COURSEMANAGER_SERIES_N_SESSIONS', $date->series->count); ?>, <?php echo $this->escape($date->series->period); ?><?php echo $date->series->pattern !== '' ? '<br>' . $this->escape($date->series->pattern) : ''; ?></dd></div>
        <?php else : ?>
            <div><dt><?php echo Text::_('COM_COURSEMANAGER_COL_START'); ?></dt><dd><?php echo $this->escape(Format::dateRange($date->start_at, $date->end_at)); ?></dd></div>
        <?php endif; ?>
        <div><dt><?php echo Text::_('COM_COURSEMANAGER_COL_LOCATION'); ?></dt><dd><?php echo $this->escape($date->location ?: '-'); ?></dd></div>
        <div><dt><?php echo Text::_('COM_COURSEMANAGER_MANAGE_TRAINER'); ?></dt><dd><?php echo $this->escape($date->trainer_name ?: '-'); ?></dd></div>
        <div><dt><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_BOOKED'); ?></dt><dd><?php echo (int) $date->booked; ?> / <?php echo $max > 0 ? $max : Text::_('COM_COURSEMANAGER_MANAGE_UNLIMITED'); ?></dd></div>
        <div><dt><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_WAITING'); ?></dt><dd><?php echo (int) $date->waiting; ?></dd></div>
    </dl>
    <?php if ($date->series) : ?>
        <details class="cm-sessions" open>
            <summary><?php echo Text::_('COM_COURSEMANAGER_SERIES_SHOW_SESSIONS'); ?></summary>
            <ol>
                <?php foreach ($date->sessions as $session) : ?>
                    <li>
                        <?php if ($session->status === Sessions::STATUS_CANCELLED) : ?>
                            <del><?php echo $this->escape(Sessions::label($session)); ?></del> <?php echo Text::_('COM_COURSEMANAGER_SESSION_CANCELLED'); ?>
                        <?php else : ?>
                            <?php echo $this->escape(Sessions::label($session)); ?>
                        <?php endif; ?>
                        <?php if (!empty($session->note)) :
                            ?>(<?php echo $this->escape($session->note); ?>)<?php
                        endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </details>
    <?php endif; ?>
    <p class="cm-printonly"><?php echo Text::sprintf('COM_COURSEMANAGER_MANAGE_PRINTED', HTMLHelper::_('date', Factory::getDate()->toSql(), Format::DATETIME)); ?></p>

    <?php if ($this->canEdit) : ?>
        <details class="cm-add cm-noprint">
            <summary class="btn btn-outline-primary"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_ADD'); ?></summary>
            <form method="post" action="<?php echo $action; ?>" class="cm-add-form">
                <p class="small"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_ADD_HINT'); ?></p>
                <div class="cm-add-grid">
                    <div>
                        <label class="form-label" for="cm-add-name"><?php echo Text::_('COM_COURSEMANAGER_FORM_NAME'); ?> *</label>
                        <input type="text" name="name" id="cm-add-name" class="form-control" required maxlength="200" autocomplete="off">
                    </div>
                    <div>
                        <label class="form-label" for="cm-add-email"><?php echo Text::_('COM_COURSEMANAGER_FORM_EMAIL'); ?> *</label>
                        <input type="email" name="email" id="cm-add-email" class="form-control" required maxlength="255" autocomplete="off">
                    </div>
                    <div>
                        <label class="form-label" for="cm-add-phone"><?php echo Text::_('COM_COURSEMANAGER_FORM_PHONE'); ?></label>
                        <input type="tel" name="phone" id="cm-add-phone" class="form-control" maxlength="50" autocomplete="off">
                    </div>
                    <div>
                        <label class="form-label" for="cm-add-status"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_STATUS'); ?></label>
                        <select name="status" id="cm-add-status" class="form-select">
                            <?php foreach (BookingStatus::cases() as $case) : ?>
                                <option value="<?php echo $case->value; ?>"<?php echo $case === BookingStatus::Confirmed ? ' selected' : ''; ?>><?php echo Text::_($case->languageKey()); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_ADD_SUBMIT'); ?></button>
                <input type="hidden" name="task" value="manage.add">
                <input type="hidden" name="date_id" value="<?php echo (int) $date->id; ?>">
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        </details>
    <?php endif; ?>

    <?php if (!$this->bookings) : ?>
        <p class="alert alert-info"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_NO_BOOKINGS'); ?></p>
    <?php else : ?>
        <table class="table cm-table cm-stack cm-participants">
            <caption class="visually-hidden"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_PARTICIPANTS'); ?></caption>
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_FORM_NAME'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_CONTACT'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_STATUS'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_PAID'); ?></th>
                    <th scope="col" class="cm-printonly"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_PRESENT'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->bookings as $booking) : ?>
                    <?php
                    $status    = BookingStatus::tryFrom($booking->status) ?? BookingStatus::Open;
                    $occupying = \in_array($status->value, BookingStatus::occupying(), true);
                    $label     = Text::_($status->languageKey());

                    if (\in_array($status->value, $queued, true) && $booking->waitlist_position) {
                        $label .= ' (' . Text::sprintf('COM_COURSEMANAGER_MANAGE_POSITION', (int) $booking->waitlist_position) . ')';
                    }
                    ?>
                    <tr id="cm-booking-<?php echo (int) $booking->id; ?>" class="cm-status-<?php echo $this->escape($status->value); ?>">
                        <td data-label="#"><?php echo $occupying ? ++$nr : ''; ?></td>
                        <th scope="row">
                            <?php echo $this->escape($booking->name); ?>
                            <?php if ($showPhoto || $booking->photo_consent_at) : ?>
                                <div class="small fw-normal"><?php echo Text::_($booking->photo_consent_at ? 'COM_COURSEMANAGER_MANAGE_PHOTO_YES' : 'COM_COURSEMANAGER_MANAGE_PHOTO_NO'); ?></div>
                            <?php endif; ?>
                        </th>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_CONTACT'); ?>">
                            <?php if ($booking->email) : ?>
                                <a href="mailto:<?php echo $this->escape(str_replace('%40', '@', rawurlencode($booking->email))); ?>"><?php echo $this->escape($booking->email); ?></a>
                            <?php endif; ?>
                            <?php if ($booking->phone) : ?>
                                <br><a href="tel:<?php echo $this->escape(preg_replace('/[^0-9+]/', '', $booking->phone)); ?>"><?php echo $this->escape($booking->phone); ?></a>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_STATUS'); ?>">
                            <span class="cm-printonly"><?php echo $this->escape($label); ?></span>
                            <?php if ($this->canEdit) : ?>
                                <form method="post" action="<?php echo $action; ?>" class="cm-inline-form cm-noprint">
                                    <label class="visually-hidden" for="cm-status-<?php echo (int) $booking->id; ?>"><?php echo Text::sprintf('COM_COURSEMANAGER_MANAGE_STATUS_FOR', $this->escape($booking->name)); ?></label>
                                    <select name="status" id="cm-status-<?php echo (int) $booking->id; ?>" class="form-select form-select-sm">
                                        <?php foreach (BookingStatus::cases() as $case) : ?>
                                            <option value="<?php echo $case->value; ?>"<?php echo $case === $status ? ' selected' : ''; ?>><?php echo Text::_($case->languageKey()); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary"><?php echo Text::_('COM_COURSEMANAGER_MANAGE_CHANGE'); ?></button>
                                    <input type="hidden" name="task" value="manage.status">
                                    <input type="hidden" name="booking_id" value="<?php echo (int) $booking->id; ?>">
                                    <input type="hidden" name="date_id" value="<?php echo (int) $date->id; ?>">
                                    <?php echo HTMLHelper::_('form.token'); ?>
                                </form>
                                <?php if ($booking->waitlist_position && \in_array($status->value, $queued, true)) : ?>
                                    <small class="cm-noprint"><?php echo Text::sprintf('COM_COURSEMANAGER_MANAGE_POSITION', (int) $booking->waitlist_position); ?></small>
                                <?php endif; ?>
                            <?php else : ?>
                                <span class="cm-noprint"><?php echo $this->escape($label); ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?php echo Text::_('COM_COURSEMANAGER_MANAGE_COL_PAID'); ?>">
                            <?php $paidText = $booking->paid_at ? HTMLHelper::_('date', $booking->paid_at, 'd.m.Y') : Text::_('COM_COURSEMANAGER_PAID_NO'); ?>
                            <span><?php echo $this->escape($paidText); ?></span>
                            <?php if ($this->canEdit) : ?>
                                <form method="post" action="<?php echo $action; ?>" class="cm-inline-form cm-noprint">
                                    <button type="submit" class="btn btn-sm <?php echo $booking->paid_at ? 'btn-outline-secondary' : 'btn-outline-success'; ?>">
                                        <?php echo Text::_($booking->paid_at ? 'COM_COURSEMANAGER_MANAGE_MARK_UNPAID' : 'COM_COURSEMANAGER_MANAGE_MARK_PAID'); ?>
                                        <span class="visually-hidden">: <?php echo $this->escape($booking->name); ?></span>
                                    </button>
                                    <input type="hidden" name="task" value="manage.paid">
                                    <input type="hidden" name="paid" value="<?php echo $booking->paid_at ? 0 : 1; ?>">
                                    <input type="hidden" name="booking_id" value="<?php echo (int) $booking->id; ?>">
                                    <input type="hidden" name="date_id" value="<?php echo (int) $date->id; ?>">
                                    <?php echo HTMLHelper::_('form.token'); ?>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td class="cm-printonly cm-present"></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
