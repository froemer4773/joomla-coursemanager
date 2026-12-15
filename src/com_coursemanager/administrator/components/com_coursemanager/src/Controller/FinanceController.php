<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Helper\Format;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;

/**
 * CSV export of the financial overview (for the bookkeeping).
 */
class FinanceController extends BaseController
{
    public function export(): void
    {
        if (!Session::checkToken('get')) {
            $this->setRedirect('index.php?option=com_coursemanager&view=finance', Text::_('JINVALID_TOKEN_NOTICE'), 'error');

            return;
        }

        /** @var \CourseManager\Component\CourseManager\Administrator\Model\FinanceModel $model */
        $model = $this->getModel('Finance', 'Administrator', ['ignore_request' => true]);
        $year    = $this->input->getInt('year', (int) date('Y'));
        $mode    = $this->input->getCmd('mode') === $model::MODE_PAYMENT ? $model::MODE_PAYMENT : $model::MODE_START;
        $rows    = $model->getRows($year, $mode);
        $sum     = $model->getTotals($rows);
        $columns = $model::columns($mode);

        $money = static fn (float $value): string => number_format($value, 2, ',', '');
        $cell  = static fn (object $row, string $key, bool $isMoney): string => $isMoney ? $money((float) $row->$key) : (string) (int) $row->$key;
        $out   = fopen('php://temp', 'w+');

        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_merge([
            Text::_('COM_COURSEMANAGER_FINANCE_COL_DATE'), Text::_('COM_COURSEMANAGER_FINANCE_COL_COURSE'), Text::_('COM_COURSEMANAGER_FINANCE_COL_STATUS'),
            Text::_('COM_COURSEMANAGER_FINANCE_COL_SESSIONS'), Text::_('COM_COURSEMANAGER_FINANCE_COL_PRICE'),
        ], array_map(static fn (array $column): string => Text::_($column[0]), array_values($columns))), ';', '"', '');

        foreach ($rows as $row) {
            $line = [
                Format::dateTime($row->start_at), $row->course_title, Text::_('COM_COURSEMANAGER_DATE_STATUS_' . strtoupper($row->status)),
                $row->is_series ? $row->sessions_active : 1, $money($row->price),
            ];

            foreach ($columns as $key => [$label, $isMoney]) {
                $line[] = $cell($row, $key, $isMoney);
            }

            fputcsv($out, $line, ';', '"', '');
        }

        $line = [Text::_('COM_COURSEMANAGER_FINANCE_TOTAL'), '', '', '', ''];

        foreach ($columns as $key => [$label, $isMoney]) {
            $line[] = $cell($sum, $key, $isMoney);
        }

        fputcsv($out, $line, ';', '"', '');

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        $this->app->setHeader('Content-Type', 'text/csv; charset=utf-8', true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="coursemanager-finance-' . $year . '-' . $mode . '.csv"', true);
        $this->app->sendHeaders();
        echo $csv;
        $this->app->close();
    }
}
