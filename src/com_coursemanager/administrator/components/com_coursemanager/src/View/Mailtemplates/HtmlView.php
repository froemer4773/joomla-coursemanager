<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\View\Mailtemplates;

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Service\BookingMailer;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Overview of the three mail types: stored template or default text.
 */
class HtmlView extends BaseHtmlView
{
    /**
     * One row per type; id = 0 means the default text is used.
     *
     * @var list<object>
     */
    protected array $rows = [];

    public function display($tpl = null): void
    {
        $stored = [];

        foreach ($this->getModel()->getItems() ?: [] as $item) {
            $stored[$item->template_type] = $item;
        }

        foreach (BookingMailer::TYPES as $type) {
            $this->rows[] = $stored[$type] ?? (object) ['id' => 0, 'template_type' => $type, 'subject' => '', 'modified' => null, 'created' => null];
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        $user    = $this->getCurrentUser();
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_COURSEMANAGER_MAILTEMPLATES_TITLE'), 'envelope');

        if ($user->authorise('core.delete', 'com_coursemanager')) {
            $toolbar->delete('mailtemplates.delete', 'COM_COURSEMANAGER_MAILTEMPLATES_RESET')
                ->message('COM_COURSEMANAGER_MAILTEMPLATES_RESET_CONFIRM')
                ->listCheck(true);
        }

        if ($user->authorise('core.admin', 'com_coursemanager') || $user->authorise('core.options', 'com_coursemanager')) {
            $toolbar->preferences('com_coursemanager');
        }
    }
}
