<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

/**
 * Default controller of the administrator part.
 */
class DisplayController extends BaseController
{
    /**
     * @var string
     */
    protected $default_view = 'dashboard';

    /**
     * Edit views that may only be opened after the record was held by the matching form controller
     * (same pattern as com_content: the edit ID has to be in the session).
     *
     * @var string[]
     */
    private const EDIT_VIEWS = ['booking', 'course', 'date', 'trainer'];

    /**
     * Displays a view; edit forms are only reachable through the edit task of the form controller.
     *
     * @param   boolean  $cachable   If true, the view output will be cached
     * @param   array    $urlparams  An array of safe URL parameters and their variable types
     *
     * @return  BaseController|boolean
     */
    public function display($cachable = false, $urlparams = [])
    {
        $view   = $this->input->get('view', $this->default_view);
        $layout = $this->input->get('layout', 'default');
        $id     = $this->input->getInt('id');

        if (
            $layout === 'edit'
            && \in_array($view, self::EDIT_VIEWS, true)
            && !$this->checkEditId('com_coursemanager.edit.' . $view, $id)
        ) {
            // Somehow the person just went to the form - we do not allow that.
            if (!\count($this->app->getMessageQueue())) {
                $this->setMessage(Text::sprintf('JLIB_APPLICATION_ERROR_UNHELD_ID', $id), 'error');
            }

            $this->setRedirect(Route::_('index.php?option=com_coursemanager&view=' . $view . 's', false));

            return false;
        }

        return parent::display($cachable, $urlparams);
    }
}
