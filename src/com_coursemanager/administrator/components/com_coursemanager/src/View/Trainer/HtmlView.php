<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\View\Trainer;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Edit view "trainer".
 */
class HtmlView extends BaseHtmlView
{
    protected ?Form $form = null;

    protected ?object $item = null;

    public function display($tpl = null): void
    {
        $model = $this->getModel();

        $this->form = $model->getForm() ?: null;
        $this->item = $model->getItem() ?: null;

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
            Text::_('COM_COURSEMANAGER_TRAINER_' . ($isNew ? 'NEW' : 'EDIT') . '_TITLE'),
            'calendar'
        );

        if ($user->authorise($isNew ? 'core.create' : 'core.edit', 'com_coursemanager')) {
            $toolbar->apply('trainer.apply');
            $toolbar->save('trainer.save');

            if ($user->authorise('core.create', 'com_coursemanager')) {
                $toolbar->save2new('trainer.save2new');
            }
        }

        $toolbar->cancel('trainer.cancel', $isNew ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
    }
}
