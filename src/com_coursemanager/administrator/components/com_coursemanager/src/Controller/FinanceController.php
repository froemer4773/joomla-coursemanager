<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Controller;

\defined('_JEXEC') or die;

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
        $year  = $this->input->getInt('year', (int) date('Y'));
        $rows  = $model->getRows($year);
        $sum   = $model->getTotals($rows);

        $money = static fn (float $value): string => number_format($value, 2, ',', '');
        $out   = fopen('php://temp', 'w+');

        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            Text::_('COM_COURSEMANAGER_FINANCE_COL_DATE'), Text::_('COM_COURSEMANAGER_FINANCE_COL_COURSE'), Text::_('COM_COURSEMANAGER_FINANCE_COL_STATUS'),
            Text::_('COM_COURSEMANAGER_FINANCE_COL_PRICE'), Text::_('COM_COURSEMANAGER_FINANCE_COL_CONFIRMED'), Text::_('COM_COURSEMANAGER_FINANCE_COL_PAID'),
            Text::_('COM_COURSEMANAGER_FINANCE_COL_EXPECTED'), Text::_('COM_COURSEMANAGER_FINANCE_COL_INCOME_PAID'), Text::_('COM_COURSEMANAGER_FINANCE_COL_OPEN'),
            Text::_('COM_COURSEMANAGER_FINANCE_COL_COSTS'), Text::_('COM_COURSEMANAGER_FINANCE_COL_RESULT'),
        ], ';', '"', '');

        foreach ($rows as $row) {
            fputcsv($out, [
                Format::dateTime($row->start_at), $row->course_title, Text::_('COM_COURSEMANAGER_DATE_STATUS_' . strtoupper($row->status)),
                $money($row->price), $row->confirmed, $row->paid,
                $money($row->income_expected), $money($row->income_paid), $money($row->income_open),
                $money($row->costs), $money($row->result),
            ], ';', '"', '');
        }

        fputcsv($out, [
            Text::_('COM_COURSEMANAGER_FINANCE_TOTAL'), '', '', '', $sum->confirmed, $sum->paid,
            $money($sum->income_expected), $money($sum->income_paid), $money($sum->income_open), $money($sum->costs), $money($sum->result),
        ], ';', '"', '');

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        $this->app->setHeader('Content-Type', 'text/csv; charset=utf-8', true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="coursemanager-finance-' . $year . '.csv"', true);
        $this->app->sendHeaders();
        echo $csv;
        $this->app->close();
    }
}
