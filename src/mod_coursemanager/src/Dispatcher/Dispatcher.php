<?php

/**
 * @package     mod_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Module\CourseManager\Site\Dispatcher;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;

/**
 * Date list with booking at a template position (PRD §7.2). No own booking logic: list and form
 * come from the component (DateListRenderer), so module, menu item and content plugin behave alike
 * and several instances with different filters can be on one page.
 */
class Dispatcher extends AbstractModuleDispatcher
{
    protected function getLayoutData(): array|false
    {
        if (!ComponentHelper::isEnabled('com_coursemanager')) {
            return false;
        }

        $data   = parent::getLayoutData();
        $params = $data['params'];

        // Registers the component namespaces before the renderer is used.
        $data['app']->bootComponent('com_coursemanager');

        $data['list'] = DateListRenderer::render([
            'course_ids'     => array_map('intval', (array) $params->get('course_ids', [])),
            'limit'          => (int) $params->get('limit', 0),
            'search'         => (string) $params->get('search', ''),
            'book_label'     => (string) $params->get('book_label', ''),
            'waitlist_label' => (string) $params->get('waitlist_label', ''),
        ]);

        return $data;
    }
}
