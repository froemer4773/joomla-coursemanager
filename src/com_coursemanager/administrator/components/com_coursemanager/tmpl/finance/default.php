<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */


\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use CourseManager\Component\CourseManager\Administrator\Model\FinanceModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \CourseManager\Component\CourseManager\Administrator\View\Finance\HtmlView $this */

$t       = $this->totals;
$payment = $this->mode === FinanceModel::MODE_PAYMENT;
$columns = FinanceModel::columns($this->mode);
$money   = static fn (float $value): string => Format::price($value);
$value   = static fn (object $row, string $key, bool $isMoney): string => $isMoney ? $money((float) $row->$key) : (string) (int) $row->$key;
$cards   = array_filter([
    'COM_COURSEMANAGER_FINANCE_KPI_HELD'      => $t->held . ' / ' . $t->dates,
    'COM_COURSEMANAGER_FINANCE_KPI_CONFIRMED' => $payment ? null : (string) $t->confirmed,
    'COM_COURSEMANAGER_FINANCE_KPI_EXPECTED'  => $payment ? null : $money($t->income_expected),
    'COM_COURSEMANAGER_FINANCE_KPI_PAID'      => $money($t->income_paid),
    'COM_COURSEMANAGER_FINANCE_KPI_OPEN'      => $payment ? null : $money($t->income_open),
    'COM_COURSEMANAGER_FINANCE_KPI_REFUNDS'   => $t->refunds > 0 ? $money($t->refunds) : null,
    'COM_COURSEMANAGER_FINANCE_KPI_COSTS'     => $money($t->costs),
    'COM_COURSEMANAGER_FINANCE_KPI_RESULT'    => $money($t->result),
], static fn ($v): bool => $v !== null);
?>
<div id="j-main-container" class="j-main-container">
    <form action="<?php echo Route::_('index.php?option=com_coursemanager&view=finance'); ?>" method="get" class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <input type="hidden" name="option" value="com_coursemanager">
        <input type="hidden" name="view" value="finance">
        <label for="finance-year" class="form-label mb-0"><?php echo Text::_('COM_COURSEMANAGER_FINANCE_YEAR'); ?></label>
        <select id="finance-year" name="year" class="form-select w-auto" onchange="this.form.submit()">
            <?php foreach ($this->years as $year) : ?>
                <option value="<?php echo $year; ?>"<?php echo $year === $this->year ? ' selected' : ''; ?>><?php echo $year; ?></option>
            <?php endforeach; ?>
        </select>
        <label for="finance-mode" class="form-label mb-0 ms-md-3"><?php echo Text::_('COM_COURSEMANAGER_FINANCE_MODE'); ?></label>
        <select id="finance-mode" name="mode" class="form-select w-auto" onchange="this.form.submit()">
            <option value="<?php echo FinanceModel::MODE_START; ?>"<?php echo $payment ? '' : ' selected'; ?>><?php echo Text::_('COM_COURSEMANAGER_FINANCE_MODE_START'); ?></option>
            <option value="<?php echo FinanceModel::MODE_PAYMENT; ?>"<?php echo $payment ? ' selected' : ''; ?>><?php echo Text::_('COM_COURSEMANAGER_FINANCE_MODE_PAYMENT'); ?></option>
        </select>
        <noscript><button type="submit" class="btn btn-secondary"><?php echo Text::_('JSUBMIT'); ?></button></noscript>
    </form>

    <div class="row g-3 mb-4">
        <?php foreach ($cards as $label => $card) : ?>
            <div class="col-6 col-md-4 col-xl">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="small text-body-secondary"><?php echo Text::_($label); ?></div>
                        <div class="fs-4 fw-bold"><?php echo $this->escape($card); ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <p class="small text-body-secondary"><?php echo Text::_($payment ? 'COM_COURSEMANAGER_FINANCE_HINT_PAYMENT' : 'COM_COURSEMANAGER_FINANCE_HINT'); ?></p>

    <?php if (!$this->rows) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_COURSEMANAGER_FINANCE_EMPTY'); ?></div>
    <?php else : ?>
        <div class="table-responsive">
            <table class="table table-sm">
                <caption class="visually-hidden"><?php echo Text::sprintf('COM_COURSEMANAGER_FINANCE_TITLE', $this->year); ?></caption>
                <thead>
                    <tr>
                        <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_FINANCE_COL_DATE'); ?></th>
                        <th scope="col"><?php echo Text::_('COM_COURSEMANAGER_FINANCE_COL_COURSE'); ?></th>
                        <th scope="col" class="text-end"><?php echo Text::_('COM_COURSEMANAGER_FINANCE_COL_PRICE'); ?></th>
                        <?php foreach ($columns as [$label]) : ?>
                            <th scope="col" class="text-end"><?php echo Text::_($label); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($this->rows as $row) : ?>
                        <tr>
                            <th scope="row">
                                <a href="<?php echo Route::_('index.php?option=com_coursemanager&view=bookings&filter[date_id]=' . (int) $row->id); ?>"><?php echo $this->escape(Format::dateRange($row->start_at, $row->end_at)); ?></a>
                                <?php if ($row->is_series) : ?>
                                    <span class="badge bg-info text-dark"><?php echo Text::sprintf('COM_COURSEMANAGER_SERIES_BADGE', $row->sessions_active); ?></span>
                                <?php endif; ?>
                                <?php if (!$row->starts_in_year) : ?>
                                    <span class="badge bg-light text-dark"><?php echo Text::_('COM_COURSEMANAGER_FINANCE_OTHER_YEAR'); ?></span>
                                <?php elseif ($row->status !== 'active') : ?>
                                    <span class="badge bg-secondary"><?php echo Text::_('COM_COURSEMANAGER_DATE_STATUS_' . strtoupper($row->status)); ?></span>
                                <?php elseif (!$row->held) : ?>
                                    <span class="badge bg-info text-dark"><?php echo Text::_('COM_COURSEMANAGER_FINANCE_UPCOMING'); ?></span>
                                <?php endif; ?>
                            </th>
                            <td>
                                <a href="<?php echo Route::_('index.php?option=com_coursemanager&task=date.edit&id=' . (int) $row->id); ?>"><?php echo $this->escape($row->course_title); ?></a>
                            </td>
                            <td class="text-end"><?php echo $money($row->price); ?></td>
                            <?php foreach ($columns as $key => [$label, $isMoney]) : ?>
                                <td class="text-end<?php echo $key === 'result' ? ' fw-bold' . ($row->result < 0 ? ' text-danger' : '') : ''; ?>"><?php echo $value($row, $key, $isMoney); ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <th scope="row" colspan="3"><?php echo Text::_('COM_COURSEMANAGER_FINANCE_TOTAL'); ?></th>
                        <?php foreach ($columns as $key => [$label, $isMoney]) : ?>
                            <td class="text-end<?php echo $key === 'result' && $t->result < 0 ? ' text-danger' : ''; ?>"><?php echo $value($t, $key, $isMoney); ?></td>
                        <?php endforeach; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>
