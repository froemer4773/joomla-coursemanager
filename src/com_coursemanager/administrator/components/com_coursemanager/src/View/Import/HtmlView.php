<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\View\Import;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

/**
 * Import page: upload form and the report of the last run.
 */
class HtmlView extends BaseHtmlView
{
    /** @var array<string, mixed>|null */
    protected ?array $report = null;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        if (!$app->getIdentity()->authorise('core.options', 'com_coursemanager')) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $report       = $app->getUserState('com_coursemanager.import.report');
        $this->report = \is_array($report) ? $report : null;
        $app->setUserState('com_coursemanager.import.report', null);

        ToolbarHelper::title(Text::_('COM_COURSEMANAGER_IMPORT_TITLE'), 'upload');

        parent::display($tpl);
    }
}
