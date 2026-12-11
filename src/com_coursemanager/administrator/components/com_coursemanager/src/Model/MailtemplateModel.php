<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Model;

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Administrator\Service\BookingMailer;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\MVC\Model\AdminModel;

/**
 * One mail template. A new template is prefilled with the default text of its type.
 */
class MailtemplateModel extends AdminModel
{
    public $typeAlias = 'com_coursemanager.mailtemplate';

    public function getForm($data = [], $loadData = true): Form|false
    {
        $form = $this->loadForm('com_coursemanager.mailtemplate', 'mailtemplate', ['control' => 'jform', 'load_data' => $loadData]);

        if (!$form) {
            return false;
        }

        // The type of a stored template is fixed.
        $id = (int) ($data['id'] ?? $form->getValue('id'));

        if ($id > 0) {
            $form->setFieldAttribute('template_type', 'readonly', 'true');
            $form->setFieldAttribute('template_type', 'filter', 'unset');
        }

        return $form;
    }

    protected function loadFormData(): mixed
    {
        $data = Factory::getApplication()->getUserState('com_coursemanager.edit.mailtemplate.data', []);

        if (!empty($data)) {
            return $data;
        }

        $item = $this->getItem();

        if (empty($item->id)) {
            $type = Factory::getApplication()->getInput()->getCmd('type', BookingMailer::TYPE_PARTICIPANT);
            $type = \in_array($type, BookingMailer::TYPES, true) ? $type : BookingMailer::TYPE_PARTICIPANT;

            [$item->subject, $item->body_html] = BookingMailer::defaultTemplate($type);
            $item->template_type               = $type;
        }

        return $item;
    }

    public function save($data): bool
    {
        if (!empty($data['id'])) {
            unset($data['template_type']);
        }

        return parent::save($data);
    }
}
