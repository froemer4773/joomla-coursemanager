<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Date list with live search, info dialog and booking dialog (PRD §7.1).
 * Override in templates/<template>/html/layouts/com_coursemanager/datelist.php
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var array $displayData */
$id    = $displayData['id'];
$items = $displayData['items'];
$e     = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<div id="<?php echo $id; ?>" class="cm-datelist<?php echo $displayData['embed'] ? ' cm-embed' : ''; ?>" data-cm-datelist
     data-error="<?php echo $e(Text::_('COM_COURSEMANAGER_BOOKING_ERROR_FAILED')); ?>"
     data-book-label="<?php echo $e($displayData['bookLabel']); ?>"
     data-waitlist-label="<?php echo $e($displayData['waitlistLabel']); ?>"
     data-submit-book="<?php echo $e(Text::_('COM_COURSEMANAGER_SUBMIT_BOOKING')); ?>"
     data-submit-waitlist="<?php echo $e(Text::_('COM_COURSEMANAGER_SUBMIT_WAITLIST')); ?>"
     data-title-book="<?php echo $e(Text::_('COM_COURSEMANAGER_DIALOG_BOOKING_TITLE')); ?>"
     data-title-waitlist="<?php echo $e(Text::_('COM_COURSEMANAGER_DIALOG_WAITLIST_TITLE')); ?>">

    <div class="cm-status" role="status" aria-live="polite" data-cm-status></div>

    <?php if (!$items) : ?>
        <p class="cm-empty"><?php echo Text::_('COM_COURSEMANAGER_NO_DATES'); ?></p>
    <?php else : ?>
        <div class="cm-search mb-3">
            <label class="visually-hidden" for="<?php echo $id; ?>-search"><?php echo Text::_('COM_COURSEMANAGER_SEARCH_LABEL'); ?></label>
            <input type="search" class="form-control" id="<?php echo $id; ?>-search" data-cm-search
                   placeholder="<?php echo $e(Text::_('COM_COURSEMANAGER_SEARCH_PLACEHOLDER')); ?>" value="<?php echo $e($displayData['search']); ?>">
        </div>

        <table class="table cm-table">
            <caption class="visually-hidden"><?php echo Text::_('COM_COURSEMANAGER_DATES_CAPTION'); ?></caption>
            <thead>
                <tr>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_COL_COURSE'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_COL_START'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_COL_LOCATION'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_COL_SLOTS'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_COL_PRICE'); ?></th>
                    <th scope="col"><span class="visually-hidden"><?php echo Text::_('COM_COURSEMANAGER_COL_ACTION'); ?></span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item) : ?>
                    <?php $when = Format::dateRange($item->start_at, $item->end_at); ?>
                    <tr data-cm-row data-id="<?php echo (int) $item->id; ?>" data-search="<?php echo $e(DateListRenderer::searchText($item)); ?>">
                        <th scope="row" data-label="<?php echo $e(Text::_('COM_COURSEMANAGER_COL_COURSE')); ?>">
                            <?php echo $e($item->course_title); ?>
                            <?php if ($item->description_text !== '') : ?>
                                <button type="button" class="btn btn-link btn-sm cm-info" data-cm-info
                                        data-title="<?php echo $e($item->course_title); ?>" data-text="<?php echo $e($item->description_text); ?>">
                                    <span class="icon-info-circle" aria-hidden="true"></span>
                                    <span class="visually-hidden"><?php echo Text::sprintf('COM_COURSEMANAGER_INFO_ABOUT', $e($item->course_title)); ?></span>
                                </button>
                            <?php endif; ?>
                        </th>
                        <td data-label="<?php echo $e(Text::_('COM_COURSEMANAGER_COL_START')); ?>">
                            <?php echo $e($when); ?>
                            <?php if ($item->registration_deadline) : ?>
                                <div class="small text-body-secondary"><?php echo Text::sprintf('COM_COURSEMANAGER_DEADLINE', Format::dateTime($item->registration_deadline)); ?></div>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?php echo $e(Text::_('COM_COURSEMANAGER_COL_LOCATION')); ?>"><?php echo $e($item->location ?: '-'); ?></td>
                        <td data-label="<?php echo $e(Text::_('COM_COURSEMANAGER_COL_SLOTS')); ?>">
                            <span data-cm-slots><?php echo $e(DateListRenderer::slotsText($item)); ?></span>
                            <?php if ($item->deadline_passed) : ?>
                                <div class="small text-body-secondary"><?php echo Text::_('COM_COURSEMANAGER_ONLY_WAITLIST'); ?></div>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?php echo $e(Text::_('COM_COURSEMANAGER_COL_PRICE')); ?>"><?php echo $e(Format::price($item->price)); ?></td>
                        <td class="cm-action">
                            <button type="button" class="btn btn-sm <?php echo $item->waitlist_only ? 'btn-outline-primary' : 'btn-primary'; ?>" data-cm-book
                                    data-date-id="<?php echo (int) $item->id; ?>"
                                    data-waitlist="<?php echo $item->waitlist_only ? '1' : '0'; ?>"
                                    data-summary="<?php echo $e($item->course_title . ' – ' . $when . ($item->location ? ' – ' . $item->location : '')); ?>">
                                <?php echo $e($item->waitlist_only ? $displayData['waitlistLabel'] : $displayData['bookLabel']); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="cm-empty" data-cm-empty hidden><?php echo Text::_('COM_COURSEMANAGER_NO_MATCHES'); ?></p>

        <dialog class="cm-dialog" data-cm-info-dialog aria-labelledby="<?php echo $id; ?>-info-title">
            <div class="cm-dialog-header">
                <h2 class="h4" id="<?php echo $id; ?>-info-title" data-cm-info-title></h2>
                <button type="button" class="btn-close" data-cm-close aria-label="<?php echo $e(Text::_('JCLOSE')); ?>"></button>
            </div>
            <p class="cm-info-text" data-cm-info-text></p>
        </dialog>

        <dialog class="cm-dialog" data-cm-book-dialog aria-labelledby="<?php echo $id; ?>-book-title">
            <form method="post" action="<?php echo $displayData['action']; ?>" data-cm-form novalidate>
                <div class="cm-dialog-header">
                    <h2 class="h4" id="<?php echo $id; ?>-book-title" data-cm-book-title><?php echo Text::_('COM_COURSEMANAGER_DIALOG_BOOKING_TITLE'); ?></h2>
                    <button type="button" class="btn-close" data-cm-close aria-label="<?php echo $e(Text::_('JCLOSE')); ?>"></button>
                </div>
                <p class="cm-summary fw-bold" data-cm-summary></p>
                <div class="alert alert-danger" role="alert" tabindex="-1" data-cm-error hidden></div>

                <div class="mb-3">
                    <label class="form-label" for="<?php echo $id; ?>-name"><?php echo Text::_('COM_COURSEMANAGER_FORM_NAME'); ?> <span aria-hidden="true">*</span></label>
                    <input class="form-control" type="text" id="<?php echo $id; ?>-name" name="name" required maxlength="200" autocomplete="name">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="<?php echo $id; ?>-email"><?php echo Text::_('COM_COURSEMANAGER_FORM_EMAIL'); ?> <span aria-hidden="true">*</span></label>
                    <input class="form-control" type="email" id="<?php echo $id; ?>-email" name="email" required maxlength="255" autocomplete="email">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="<?php echo $id; ?>-phone"><?php echo Text::_('COM_COURSEMANAGER_FORM_PHONE'); ?></label>
                    <input class="form-control" type="tel" id="<?php echo $id; ?>-phone" name="phone" maxlength="50" autocomplete="tel">
                </div>
                <div class="cm-hp" aria-hidden="true">
                    <label for="<?php echo $id; ?>-website">Website</label>
                    <input type="text" id="<?php echo $id; ?>-website" name="cm_website" tabindex="-1" autocomplete="off">
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" id="<?php echo $id; ?>-privacy" name="privacy" value="1" required>
                    <label class="form-check-label" for="<?php echo $id; ?>-privacy">
                        <?php if ($displayData['privacyUrl']) : ?>
                            <?php echo Text::sprintf('COM_COURSEMANAGER_FORM_PRIVACY_LINK', $e($displayData['privacyUrl'])); ?>
                        <?php else : ?>
                            <?php echo Text::_('COM_COURSEMANAGER_FORM_PRIVACY'); ?>
                        <?php endif; ?>
                        <span aria-hidden="true">*</span>
                    </label>
                </div>
                <p class="small text-body-secondary"><?php echo Text::_('COM_COURSEMANAGER_FORM_REQUIRED_HINT'); ?></p>

                <input type="hidden" name="date_id" value="" data-cm-date-id>
                <input type="hidden" name="return" value="<?php echo $e($displayData['return']); ?>">
                <input type="hidden" name="Itemid" value="<?php echo (int) $displayData['itemId']; ?>">
                <?php echo HTMLHelper::_('form.token'); ?>

                <div class="cm-dialog-footer">
                    <button type="button" class="btn btn-secondary" data-cm-close><?php echo Text::_('JCANCEL'); ?></button>
                    <button type="submit" class="btn btn-primary" data-cm-submit><?php echo Text::_('COM_COURSEMANAGER_SUBMIT_BOOKING'); ?></button>
                </div>
            </form>
        </dialog>
    <?php endif; ?>
</div>
