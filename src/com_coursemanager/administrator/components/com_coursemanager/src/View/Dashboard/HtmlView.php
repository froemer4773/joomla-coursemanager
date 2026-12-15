<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\View\Dashboard;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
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

        // Spam protection is Joomla's captcha (Global Configuration → Default Captcha).
        if (!Factory::getApplication()->get('captcha')) {
            Factory::getApplication()->enqueueMessage(Text::_('COM_COURSEMANAGER_DASHBOARD_NO_CAPTCHA'), 'warning');
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_COURSEMANAGER_DASHBOARD_TITLE'), 'calendar');

        $user = $this->getCurrentUser();

        // The mail texts are Joomla mail templates (System → Mail Templates), filtered to this component.
        if ($user->authorise('core.manage', 'com_mails')) {
            $this->getDocument()->getToolbar()->linkButton('mailtemplates', 'COM_COURSEMANAGER_DASHBOARD_MAIL_TEMPLATES')
                ->url(Route::_('index.php?option=com_mails&view=templates&filter[extension]=com_coursemanager', false))
                ->icon('icon-envelope');
        }

        if ($user->authorise('core.admin', 'com_coursemanager') || $user->authorise('core.options', 'com_coursemanager')) {
            $this->getDocument()->getToolbar()->preferences('com_coursemanager');
        }
    }
}
