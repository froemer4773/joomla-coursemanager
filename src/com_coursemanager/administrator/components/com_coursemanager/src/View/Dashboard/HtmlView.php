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
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Dashboard view. Like the Joomla home dashboard (com_cpanel) it shows the administrator modules of a module
 * position; every card is an instance of mod_coursemanager_dashboard. Order, titles, publishing and access are
 * set in System → Administrator Modules.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * Module position of the overview. It is the position Joomla itself derives for the dashboard
     * "com_coursemanager" (com_cpanel, view=cpanel&dashboard=com_coursemanager).
     */
    public const POSITION = 'cpanel-com-coursemanager';

    /**
     * @var list<object>
     */
    protected array $modules = [];

    protected string $position = self::POSITION;

    public function display($tpl = null): void
    {
        // Texts of the cpanel scripts (unpublish a card) and of the "add module" button are Joomla's own.
        $this->getLanguage()->load('com_cpanel', JPATH_ADMINISTRATOR);

        $this->modules = ModuleHelper::getModules(self::POSITION);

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
