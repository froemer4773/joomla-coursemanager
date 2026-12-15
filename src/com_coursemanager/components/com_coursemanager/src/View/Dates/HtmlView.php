<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\View\Dates;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Registry\Registry;

/**
 * Menu item "date list with booking" (PRD §7.1).
 */
class HtmlView extends BaseHtmlView
{
    protected string $list = '';

    protected ?Registry $params = null;

    public function display($tpl = null): void
    {
        $app          = Factory::getApplication();
        $this->params = $app->getParams();

        // ?search=… pre-fills the live search (also used by the redirect of old iFrame URLs).
        $search = $app->getInput()->getString('search', '') ?: (string) $this->params->get('search', '');

        $this->list = DateListRenderer::render([
            'course_ids'    => (array) $this->params->get('course_ids', []),
            'limit'         => (int) $this->params->get('limit', 0),
            'search'        => $search,
            'embed'         => (bool) $this->params->get('embed', 0) || $app->getInput()->getBool('embed', false),
            'book_label'    => (string) $this->params->get('book_label', ''),
            'waitlist_label' => (string) $this->params->get('waitlist_label', ''),
        ]);

        $this->setDocumentTitle($this->params->get('page_title', ''));

        if ($this->params->get('menu-meta_description')) {
            $this->getDocument()->setDescription($this->params->get('menu-meta_description'));
        }

        parent::display($tpl);
    }
}
