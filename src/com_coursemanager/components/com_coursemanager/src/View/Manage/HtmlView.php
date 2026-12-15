<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\View\Manage;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use CourseManager\Component\CourseManager\Site\Helper\ManagerAccess;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

/**
 * Frontend manager area (PRD §14): overview with key figures and dates (layout "default"),
 * participant list of one date (layout "date", mobile and printable).
 */
class HtmlView extends BaseHtmlView
{
    /** @var array<string, int|null> */
    protected array $stats = [];

    /** @var list<object> */
    protected array $dates = [];

    protected bool $past = false;

    protected ?object $date = null;

    /** @var list<object> */
    protected array $bookings = [];

    protected bool $canEdit = false;

    protected int $itemId = 0;

    protected string $search = '';

    protected string $status = '';

    protected bool $canBackend = false;

    public function display($tpl = null): void
    {
        DateListRenderer::loadLanguage();

        $app = Factory::getApplication();

        if (!ManagerAccess::canView()) {
            if ($app->getIdentity()->guest) {
                $return = base64_encode(Uri::getInstance()->toString());
                $app->enqueueMessage(Text::_('COM_COURSEMANAGER_MANAGE_LOGIN_REQUIRED'), 'notice');
                $app->redirect(Route::_('index.php?option=com_users&view=login&return=' . $return, false));
            }

            throw new \Exception(Text::_('COM_COURSEMANAGER_MANAGE_NO_ACCESS'), 403);
        }

        $input = $app->getInput();

        /** @var \CourseManager\Component\CourseManager\Site\Model\ManageModel $model */
        $model         = $this->getModel();
        $this->canEdit = ManagerAccess::canEdit();
        $this->itemId  = $input->getInt('Itemid', 0);

        // Personal data: never cache, never index.
        $this->getDocument()->setMetaData('robots', 'noindex, nofollow');
        $app->setHeader('Cache-Control', 'no-store, private', true);

        $wa = $this->getDocument()->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('com_coursemanager');
        $wa->useStyle('com_coursemanager.manage')->useScript('com_coursemanager.manage');

        if ($this->getLayout() === 'date') {
            $this->date = $model->getDate($input->getInt('id', 0));

            if ($this->date === null) {
                throw new \Exception(Text::_('COM_COURSEMANAGER_MANAGE_NOT_FOUND'), 404);
            }

            $this->bookings = $model->getBookings((int) $this->date->id);
            $this->setDocumentTitle($this->date->course_title);
        } elseif ($this->getLayout() === 'bookings') {
            $this->search   = trim($input->getString('q', ''));
            $this->status   = $input->getCmd('status', '');
            $this->bookings = $model->getAllBookings($this->search, $this->status);
            $this->setDocumentTitle(Text::_('COM_COURSEMANAGER_MANAGE_ALL_BOOKINGS'));
        } else {
            $this->canBackend = (bool) $app->getIdentity()->authorise('core.login.admin');
            $this->past  = $input->getBool('past', false);
            $this->stats = $model->getStats();
            $this->dates = $model->getDates($this->past);
            $this->setDocumentTitle(Text::_('COM_COURSEMANAGER_MANAGE_TITLE'));
        }

        parent::display($tpl);
    }

    /**
     * Link inside the manager area that keeps the menu item.
     */
    public function link(string $query): string
    {
        return Route::_('index.php?option=com_coursemanager&view=manage' . $query . ($this->itemId ? '&Itemid=' . $this->itemId : ''));
    }
}
