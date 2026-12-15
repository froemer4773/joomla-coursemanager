<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\View\Finance;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Financial overview per calendar year.
 */
class HtmlView extends BaseHtmlView
{
    protected int $year = 0;

    protected string $mode = 'start';

    /**
     * @var list<int>
     */
    protected array $years = [];

    /**
     * @var list<object>
     */
    protected array $rows = [];

    protected ?object $totals = null;

    public function display($tpl = null): void
    {
        /** @var \CourseManager\Component\CourseManager\Administrator\Model\FinanceModel $model */
        $model       = $this->getModel();
        $this->years = $model->getYears();
        $requested   = Factory::getApplication()->getInput()->getInt('year', 0);
        $this->year  = \in_array($requested, $this->years, true) ? $requested : (int) date('Y');
        $this->mode  = Factory::getApplication()->getInput()->getCmd('mode') === $model::MODE_PAYMENT ? $model::MODE_PAYMENT : $model::MODE_START;
        $this->rows  = $model->getRows($this->year, $this->mode);
        $this->totals = $model->getTotals($this->rows);

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        ToolbarHelper::title(Text::sprintf('COM_COURSEMANAGER_FINANCE_TITLE', $this->year), 'chart');

        $toolbar = $this->getDocument()->getToolbar();
        $toolbar->linkButton('export', 'COM_COURSEMANAGER_FINANCE_EXPORT')
            ->url(Route::_('index.php?option=com_coursemanager&task=finance.export&year=' . $this->year . '&mode=' . $this->mode . '&' . Factory::getApplication()->getFormToken() . '=1', false))
            ->icon('icon-download');
    }
}
