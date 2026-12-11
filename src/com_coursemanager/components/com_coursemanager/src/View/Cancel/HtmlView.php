<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\View\Cancel;

\defined('_JEXEC') or die;

use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

/**
 * Cancellation page reached via the link in the participant mail (PRD §14.5).
 */
class HtmlView extends BaseHtmlView
{
    protected ?object $info = null;

    protected string $token = '';

    public function display($tpl = null): void
    {
        DateListRenderer::loadLanguage();

        $app         = Factory::getApplication();
        $this->token = strtolower($app->getInput()->getAlnum('token', ''));

        /** @var \CourseManager\Component\CourseManager\Site\Model\BookingModel $model */
        $model      = $app->bootComponent('com_coursemanager')->getMVCFactory()->createModel('Booking', 'Site', ['ignore_request' => true]);
        $this->info = $model->getCancelInfo($this->token);

        // Token links must not end up in search engines.
        $this->getDocument()->setMetaData('robots', 'noindex, nofollow');
        $this->setDocumentTitle(Text::_('COM_COURSEMANAGER_CANCEL_TITLE'));

        parent::display($tpl);
    }
}
