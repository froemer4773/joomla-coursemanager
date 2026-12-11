<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\View\Dashboard;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use CourseManager\Component\CourseManager\Administrator\Model\DashboardModel;

/**
 * Dashboard view (PRD §5.1).
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var array<string, int|null>
     */
    protected array $stats = [];

    /**
     * @var list<object>
     */
    protected array $recentBookings = [];

    public function display($tpl = null): void
    {
        /** @var DashboardModel $model */
        $model = $this->getModel();

        $this->stats          = $model->getStats();
        $this->recentBookings = $model->getRecentBookings();

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_COURSEMANAGER_DASHBOARD_TITLE'), 'calendar');

        $user = $this->getCurrentUser();

        if ($user->authorise('core.admin', 'com_coursemanager') || $user->authorise('core.options', 'com_coursemanager')) {
            $this->getDocument()->getToolbar()->preferences('com_coursemanager');
        }
    }
}
