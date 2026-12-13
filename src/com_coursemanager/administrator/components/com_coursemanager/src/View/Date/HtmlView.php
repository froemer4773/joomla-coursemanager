<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\View\Date;

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Service\BookingMailer;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Edit view "date".
 */
class HtmlView extends BaseHtmlView
{
    protected ?Form $form = null;

    protected ?object $item = null;

    /**
     * Number of participants that would be informed about a cancellation (FR-001).
     */
    protected int $recipients = 0;

    public function display($tpl = null): void
    {
        $model = $this->getModel();

        $this->form = $model->getForm() ?: null;
        $this->item = $model->getItem() ?: null;

        if (!empty($this->item->id) && $this->item->status !== 'cancelled'
            && Factory::getDate((string) $this->item->start_at)->toUnix() > Factory::getDate()->toUnix()
        ) {
            $this->recipients = \count(BookingMailer::create()->dateRecipientIds((int) $this->item->id));
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);

        $isNew   = empty($this->item->id);
        $user    = $this->getCurrentUser();
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(
            Text::_('COM_COURSEMANAGER_DATE_' . ($isNew ? 'NEW' : 'EDIT') . '_TITLE'),
            'calendar'
        );

        if ($user->authorise($isNew ? 'core.create' : 'core.edit', 'com_coursemanager')) {
            $toolbar->apply('date.apply');
            $toolbar->save('date.save');

            if ($user->authorise('core.create', 'com_coursemanager')) {
                $toolbar->save2new('date.save2new');
            }
        }

        $toolbar->cancel('date.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
