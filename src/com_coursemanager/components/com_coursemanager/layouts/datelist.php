<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Date list with live search, info dialog and booking dialog.
 * Override in templates/<template>/html/layouts/com_coursemanager/datelist.php
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use CourseManager\Component\CourseManager\Administrator\Helper\Sessions;
use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var array $displayData */
$id    = $displayData['id'];
$items = $displayData['items'];
/** @var \Joomla\CMS\Form\Form|false $form Booking form of this instance (forms/public_booking.xml) */
$form  = $displayData['form'];
$e     = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
// Own icon: templates restyle Bootstrap's .btn-close, which can leave it without a visible cross.
$closeIcon = '<svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" focusable="false"><path d="M3 3l12 12M15 3L3 15" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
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
        <?php if ($displayData['searchBox'] ?? true) : ?>
            <div class="cm-search mb-3">
                <label class="visually-hidden" for="<?php echo $id; ?>-search"><?php echo Text::_('COM_COURSEMANAGER_SEARCH_LABEL'); ?></label>
                <input type="search" class="form-control" id="<?php echo $id; ?>-search" data-cm-search
                       placeholder="<?php echo $e(Text::_('COM_COURSEMANAGER_SEARCH_PLACEHOLDER')); ?>" value="<?php echo $e($displayData['search']); ?>">
            </div>
        <?php else : ?>
            <?php // The preset search still filters the rows: the script reads this field. ?>
            <input type="hidden" data-cm-search value="<?php echo $e($displayData['search']); ?>">
        <?php endif; ?>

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
                    <?php $when = DateListRenderer::whenText($item); ?>
                    <?php $series = $item->series ?? null; ?>
                    <tr data-cm-row data-id="<?php echo (int) $item->id; ?>" data-search="<?php echo $e(DateListRenderer::searchText($item)); ?>">
                        <th scope="row" data-label="<?php echo $e(Text::_('COM_COURSEMANAGER_COL_COURSE')); ?>">
                            <?php echo $e($item->course_title); ?>
                            <?php if ($item->description_text !== '' && $item->article_url === '') : ?>
                                <button type="button" class="btn btn-link btn-sm cm-info" data-cm-info
                                        data-title="<?php echo $e($item->course_title); ?>" data-text="<?php echo $e($item->description_text); ?>">
                                    <span class="icon-info-circle" aria-hidden="true"></span>
                                    <span class="visually-hidden"><?php echo Text::sprintf('COM_COURSEMANAGER_INFO_ABOUT', $e($item->course_title)); ?></span>
                                </button>
                            <?php endif; ?>
                            <?php if ($item->article_url !== '') : ?>
                                <div class="cm-more">
                                    <a href="<?php echo $e($item->article_url); ?>"><?php echo Text::_('COM_COURSEMANAGER_MORE_INFO'); ?><span class="visually-hidden"> <?php echo $e(Text::sprintf('COM_COURSEMANAGER_MORE_INFO_ABOUT', $item->course_title)); ?></span> <span aria-hidden="true">&rarr;</span></a>
                                </div>
                            <?php endif; ?>
                            <?php if ($series) : ?>
                                <div><span class="badge cm-series-badge"><?php echo Text::plural('COM_COURSEMANAGER_SERIES_N_SESSIONS', $series->count); ?></span></div>
                            <?php endif; ?>
                        </th>
                        <td data-label="<?php echo $e(Text::_('COM_COURSEMANAGER_COL_START')); ?>">
                            <?php echo $e($when); ?>
                            <?php if ($series) : ?>
                                <?php if ($series->pattern !== '') : ?>
                                    <div class="cm-series-pattern"><?php echo $e($series->pattern); ?></div>
                                <?php endif; ?>
                                <details class="cm-sessions">
                                    <summary><?php echo Text::_('COM_COURSEMANAGER_SERIES_SHOW_SESSIONS'); ?></summary>
                                    <ol>
                                        <?php foreach ($item->sessions as $session) : ?>
                                            <?php $cancelled = $session->status === Sessions::STATUS_CANCELLED; ?>
                                            <li<?php echo $cancelled ? ' class="cm-session-cancelled"' : ''; ?>>
                                                <?php if ($cancelled) : ?>
                                                    <del><?php echo $e(Sessions::label($session)); ?></del>
                                                    <span class="visually-hidden"><?php echo Text::_('COM_COURSEMANAGER_SESSION_CANCELLED'); ?></span>
                                                <?php else : ?>
                                                    <?php echo $e(Sessions::label($session)); ?>
                                                <?php endif; ?>
                                                <?php if (!empty($session->note)) : ?>
                                                    <span class="small text-body-secondary">(<?php echo $e($session->note); ?>)</span>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ol>
                                </details>
                            <?php endif; ?>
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
                        <td data-label="<?php echo $e(Text::_('COM_COURSEMANAGER_COL_PRICE')); ?>">
                            <?php echo $e(Format::price($item->price)); ?>
                            <?php if ($series && $item->price !== null && $series->count > 1) : ?>
                                <div class="small text-body-secondary"><?php echo Text::plural('COM_COURSEMANAGER_SERIES_PRICE_FOR_ALL', $series->count); ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="cm-action">
                            <button type="button" class="btn btn-sm <?php echo $item->waitlist_only ? 'btn-outline-primary' : 'btn-primary'; ?>" data-cm-book
                                    data-date-id="<?php echo (int) $item->id; ?>"
                                    data-waitlist="<?php echo $item->waitlist_only ? '1' : '0'; ?>"
                                    data-series-note="<?php echo $series ? $e(Text::plural('COM_COURSEMANAGER_SERIES_BOOKING_NOTE', $series->count)) : ''; ?>"
                                    data-course="<?php echo $e($item->course_title); ?>"
                                    data-article="<?php echo $e($item->article_url); ?>"
                                    data-when="<?php echo $e($when); ?>"
                                    data-when-label="<?php echo $e(Text::_($series ? 'COM_COURSEMANAGER_FACT_PERIOD' : 'COM_COURSEMANAGER_FACT_DATE')); ?>"
                                    data-location="<?php echo $e($item->location); ?>"
                                    data-deadline="<?php echo $item->registration_deadline && !$item->waitlist_only ? $e(Format::dateTime($item->registration_deadline)) : ''; ?>"
                                    data-scope="<?php echo $series ? $e(Text::plural('COM_COURSEMANAGER_SERIES_N_SESSIONS', $series->count)) : ''; ?>"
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
                <button type="button" class="cm-close" data-cm-close aria-label="<?php echo $e(Text::_('JCLOSE')); ?>"><?php echo $closeIcon; ?></button>
            </div>
            <p class="cm-info-text" data-cm-info-text></p>
        </dialog>

        <?php if ($form) : ?>
        <dialog class="cm-dialog cm-book" data-cm-book-dialog aria-labelledby="<?php echo $id; ?>-book-title <?php echo $id; ?>-book-course"
                style="--cm-accent: <?php echo $e($displayData['dialogColor']); ?>">
            <form class="cm-book-grid" method="post" action="<?php echo $displayData['action']; ?>" data-cm-form novalidate>
                <div class="cm-book-aside">
                    <p class="cm-book-kicker" id="<?php echo $id; ?>-book-title" data-cm-book-title><?php echo Text::_('COM_COURSEMANAGER_DIALOG_BOOKING_TITLE'); ?></p>
                    <h2 class="cm-book-course" id="<?php echo $id; ?>-book-course" data-cm-fact="course"></h2>
                    <dl class="cm-facts-list">
                        <div data-cm-fact-row>
                            <dt data-cm-fact="whenLabel"></dt>
                            <dd data-cm-fact="when"></dd>
                        </div>
                        <div data-cm-fact-row>
                            <dt><?php echo Text::_('COM_COURSEMANAGER_COL_LOCATION'); ?></dt>
                            <dd data-cm-fact="location"></dd>
                        </div>
                        <div data-cm-fact-row>
                            <dt><?php echo Text::_('COM_COURSEMANAGER_FACT_DEADLINE'); ?></dt>
                            <dd data-cm-fact="deadline"></dd>
                        </div>
                        <div data-cm-fact-row>
                            <dt><?php echo Text::_('COM_COURSEMANAGER_FACT_SCOPE'); ?></dt>
                            <dd data-cm-fact="scope"></dd>
                        </div>
                    </dl>
                    <p class="cm-series-note" data-cm-series-note hidden></p>
                    <p class="cm-book-more" data-cm-article-row hidden>
                        <a href="#" target="_blank" rel="noopener" data-cm-article><?php echo Text::_('COM_COURSEMANAGER_MORE_ABOUT_COURSE'); ?><span class="visually-hidden"> <?php echo Text::_('COM_COURSEMANAGER_OPENS_NEW_TAB'); ?></span></a>
                    </p>
                </div>

                <div class="cm-book-main">
                    <div class="cm-dialog-header">
                        <h3 class="cm-book-heading"><?php echo Text::_('COM_COURSEMANAGER_FORM_HEADING'); ?></h3>
                        <button type="button" class="cm-close" data-cm-close aria-label="<?php echo $e(Text::_('JCLOSE')); ?>"><?php echo $closeIcon; ?></button>
                    </div>
                    <div class="alert alert-danger" role="alert" tabindex="-1" data-cm-error hidden></div>

                    <div>
                        <?php echo $form->getLabel('name'); ?>
                        <?php echo $form->getInput('name'); ?>
                    </div>
                    <div class="cm-book-row">
                        <div>
                            <?php echo $form->getLabel('email'); ?>
                            <?php echo $form->getInput('email'); ?>
                        </div>
                        <div>
                            <?php echo $form->getLabel('phone'); ?>
                            <?php echo $form->getInput('phone'); ?>
                        </div>
                    </div>

                    <div class="cm-check">
                        <?php echo $form->getInput('privacy'); ?>
                        <label for="<?php echo $form->getField('privacy')->id; ?>">
                            <?php if ($displayData['privacyUrl']) : ?>
                                <?php echo Text::sprintf('COM_COURSEMANAGER_FORM_PRIVACY_LINK', $e($displayData['privacyUrl'])); ?>
                            <?php else : ?>
                                <?php echo Text::_('COM_COURSEMANAGER_FORM_PRIVACY'); ?>
                            <?php endif; ?>
                            <span aria-hidden="true">*</span>
                        </label>
                    </div>
                    <?php if ($form->getField('terms')) : ?>
                        <div class="cm-check">
                            <?php echo $form->getInput('terms'); ?>
                            <label for="<?php echo $form->getField('terms')->id; ?>">
                                <?php echo Text::sprintf('COM_COURSEMANAGER_FORM_TERMS_LINK', $e($displayData['termsUrl'])); ?>
                                <span aria-hidden="true">*</span>
                            </label>
                        </div>
                    <?php endif; ?>
                    <?php if ($form->getField('photo_consent')) : ?>
                        <?php
                        // Voluntary consent: never required, never pre-checked.
                        $privacyLink = $displayData['privacyUrl']
                            ? '<a href="' . $e($displayData['privacyUrl']) . '" target="_blank" rel="noopener">' . $e(Text::_('COM_COURSEMANAGER_FORM_PRIVACY_NAME')) . '</a>'
                            : $e(Text::_('COM_COURSEMANAGER_FORM_PRIVACY_NAME'));
                        $photoText = $displayData['photoText'] !== ''
                            ? nl2br(str_replace('{{privacy_link}}', $privacyLink, $e($displayData['photoText'])))
                            : Text::sprintf('COM_COURSEMANAGER_FORM_PHOTO_CONSENT', $privacyLink);
                        ?>
                        <div class="cm-check cm-check-voluntary">
                            <?php echo $form->getInput('photo_consent'); ?>
                            <label for="<?php echo $form->getField('photo_consent')->id; ?>"><?php echo $photoText; ?></label>
                        </div>
                    <?php endif; ?>
                    <?php
                    // Empty when no captcha plugin is selected in the Global Configuration.
                    $captcha = $form->getInput('captcha');
                    ?>
                    <?php if ($captcha !== '') : ?>
                        <div class="cm-captcha" data-cm-captcha><?php echo $captcha; ?></div>
                    <?php endif; ?>

                    <?php echo $form->getInput('date_id'); ?>
                    <input type="hidden" name="return" value="<?php echo $e($displayData['return']); ?>">
                    <input type="hidden" name="Itemid" value="<?php echo (int) $displayData['itemId']; ?>">
                    <?php echo HTMLHelper::_('form.token'); ?>

                    <div class="cm-dialog-footer">
                        <p class="cm-required-hint"><?php echo Text::_('COM_COURSEMANAGER_FORM_REQUIRED_HINT'); ?></p>
                        <button type="button" class="btn cm-btn cm-btn-secondary" data-cm-close><?php echo Text::_('JCANCEL'); ?></button>
                        <button type="submit" class="btn cm-btn cm-btn-primary" data-cm-submit><?php echo Text::_('COM_COURSEMANAGER_SUBMIT_BOOKING'); ?></button>
                    </div>
                </div>
            </form>
        </dialog>
        <?php endif; ?>
    <?php endif; ?>
</div>
