<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\View\Bookings;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Registry\Registry;

/**
 * List view "bookings".
 */
class HtmlView extends BaseHtmlView
{
    /**
     * @var list<object>
     */
    protected array $items = [];

    protected ?Pagination $pagination = null;

    protected ?Registry $state = null;

    public ?Form $filterForm = null;

    /**
     * @var array<string, mixed>
     */
    public array $activeFilters = [];

    public function display($tpl = null): void
    {
        $model = $this->getModel();

        $this->items         = $model->getItems() ?: [];
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        ToolbarHelper::title(Text::_('COM_COURSEMANAGER_BOOKINGS_TITLE'), 'calendar');

        $user    = $this->getCurrentUser();
        $toolbar = $this->getDocument()->getToolbar();

        if ($user->authorise('core.create', 'com_coursemanager')) {
            $toolbar->addNew('booking.add');
        }

        if ($user->authorise('core.edit', 'com_coursemanager')) {
            $toolbar->standardButton('paid', 'COM_COURSEMANAGER_TOOLBAR_PAID', 'bookings.paid')->icon('icon-check')->listCheck(true);
            $toolbar->standardButton('unpaid', 'COM_COURSEMANAGER_TOOLBAR_UNPAID', 'bookings.unpaid')->icon('icon-times')->listCheck(true);
            $toolbar->confirmButton('anonymize', 'COM_COURSEMANAGER_TOOLBAR_ANONYMIZE', 'bookings.anonymize')
                ->icon('icon-user')->listCheck(true)->message('COM_COURSEMANAGER_BOOKING_ANONYMIZE_CONFIRM');
        }

        if ($user->authorise('core.delete', 'com_coursemanager')) {
            $toolbar->delete('bookings.delete')->message('COM_COURSEMANAGER_BOOKING_DELETE_CONFIRM')->listCheck(true);
        }

        if ($user->authorise('core.admin', 'com_coursemanager') || $user->authorise('core.options', 'com_coursemanager')) {
            $toolbar->preferences('com_coursemanager');
        }
    }
}
