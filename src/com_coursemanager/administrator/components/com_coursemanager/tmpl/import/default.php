<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Enum\BookingStatus;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \CourseManager\Component\CourseManager\Administrator\View\Import\HtmlView $this */
$report = $this->report;
?>
<div class="row">
    <div class="col-lg-7">
        <?php if ($report) : ?>
            <div class="card mb-4">
                <div class="card-body">
                    <h2 class="h4">
                        <?php echo Text::_($report['dry_run'] ? 'COM_COURSEMANAGER_IMPORT_REPORT_DRY_RUN' : 'COM_COURSEMANAGER_IMPORT_REPORT'); ?>
                    </h2>
                    <p class="mb-2">
                        <?php echo Text::sprintf('COM_COURSEMANAGER_IMPORT_REPORT_FILE', $this->escape($report['file'] ?? ''), $this->escape($report['source'] ?? '')); ?>
                        <?php if (!empty($report['open_as_confirmed'])) : ?>
                            <br><?php echo Text::_('COM_COURSEMANAGER_IMPORT_REPORT_OPEN_CONFIRMED'); ?>
                        <?php endif; ?>
                    </p>

                    <?php if ($report['errors']) : ?>
                        <div class="alert alert-danger">
                            <p><strong><?php echo Text::_('COM_COURSEMANAGER_IMPORT_REPORT_ERRORS'); ?></strong></p>
                            <ul class="mb-0">
                                <?php foreach (array_slice($report['errors'], 0, 50) as $error) : ?>
                                    <li><?php echo $this->escape(Text::_($error)); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <table class="table table-sm">
                        <caption class="visually-hidden"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_REPORT'); ?></caption>
                        <thead>
                            <tr>
                                <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_COL_ENTITY'); ?></th>
                                <th scope="col" class="text-end"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_COL_TOTAL'); ?></th>
                                <th scope="col" class="text-end"><?php echo Text::_($report['dry_run'] ? 'COM_COURSEMANAGER_IMPORT_COL_WOULD_CREATE' : 'COM_COURSEMANAGER_IMPORT_COL_CREATED'); ?></th>
                                <th scope="col" class="text-end"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_COL_EXISTING'); ?></th>
                                <th scope="col" class="text-end"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_COL_SKIPPED'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($report['counts'] as $entity => $count) : ?>
                                <tr>
                                    <th scope="row"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_ENTITY_' . strtoupper($entity)); ?></th>
                                    <td class="text-end"><?php echo (int) $count['total']; ?></td>
                                    <td class="text-end"><?php echo (int) $count['created']; ?></td>
                                    <td class="text-end"><?php echo (int) $count['existing']; ?></td>
                                    <td class="text-end"><?php echo (int) $count['skipped']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php if (!empty($report['statuses'])) : ?>
                        <p class="mb-1"><strong><?php echo Text::_('COM_COURSEMANAGER_IMPORT_REPORT_STATUSES'); ?></strong></p>
                        <ul>
                            <?php foreach ($report['statuses'] as $status => $count) : ?>
                                <?php $case = BookingStatus::tryFrom($status); ?>
                                <li><?php echo $this->escape($case ? Text::_($case->languageKey()) : $status); ?>: <?php echo (int) $count; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>

                    <?php if ($report['warnings']) : ?>
                        <p class="mb-1"><strong><?php echo Text::_('COM_COURSEMANAGER_IMPORT_REPORT_WARNINGS'); ?></strong></p>
                        <ul>
                            <?php foreach (array_slice($report['warnings'], 0, 50) as $warning) : ?>
                                <li><?php echo $this->escape($warning); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <form action="<?php echo Route::_('index.php?option=com_coursemanager&task=import.run'); ?>" method="post" enctype="multipart/form-data" class="card">
            <div class="card-body">
                <h2 class="h4"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_FORM_TITLE'); ?></h2>
                <p><?php echo Text::_('COM_COURSEMANAGER_IMPORT_INTRO'); ?></p>

                <div class="mb-3">
                    <label for="importfile" class="form-label"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_FILE_LABEL'); ?></label>
                    <input type="file" name="importfile" id="importfile" class="form-control" accept=".json,application/json" required>
                </div>

                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="dry_run" id="dry_run" value="1" checked>
                    <label class="form-check-label" for="dry_run"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_DRY_RUN_LABEL'); ?></label>
                </div>

                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="open_as_confirmed" id="open_as_confirmed" value="1">
                    <label class="form-check-label" for="open_as_confirmed"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_OPEN_CONFIRMED_LABEL'); ?></label>
                    <div class="form-text"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_OPEN_CONFIRMED_DESC'); ?></div>
                </div>

                <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_SUBMIT'); ?></button>
            </div>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h4"><?php echo Text::_('COM_COURSEMANAGER_IMPORT_RULES_TITLE'); ?></h2>
                <ul class="mb-0">
                    <li><?php echo Text::_('COM_COURSEMANAGER_IMPORT_RULE_NOTHING_CHANGED'); ?></li>
                    <li><?php echo Text::_('COM_COURSEMANAGER_IMPORT_RULE_REPEAT'); ?></li>
                    <li><?php echo Text::_('COM_COURSEMANAGER_IMPORT_RULE_ALL_OR_NOTHING'); ?></li>
                    <li><?php echo Text::_('COM_COURSEMANAGER_IMPORT_RULE_TEMPLATES'); ?></li>
                    <li><?php echo Text::_('COM_COURSEMANAGER_IMPORT_RULE_TIMES'); ?></li>
                    <li><?php echo Text::_('COM_COURSEMANAGER_IMPORT_RULE_NO_MAILS'); ?></li>
                </ul>
            </div>
        </div>
    </div>
</div>
