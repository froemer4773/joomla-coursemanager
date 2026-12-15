<?php

/**
 * @package     mod_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Module\CourseManager\Site\Helper;

use CourseManager\Component\CourseManager\Site\Helper\DateListRenderer;
use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Helper of the module, created through the HelperFactory of the service provider.
 *
 * No own booking logic: list and form come from the component (DateListRenderer), so module, menu item
 * and content plugin behave alike and several instances with different filters can be on one page.
 */
class DateListHelper
{
    /**
     * Renders the date list for the module parameters.
     *
     * @param   Registry                $params  The module parameters
     * @param   CMSApplicationInterface $app     The application
     *
     * @return  string
     */
    public function getList(Registry $params, CMSApplicationInterface $app): string
    {
        // Registers the component namespaces before the renderer is used.
        $app->bootComponent('com_coursemanager');

        return DateListRenderer::render([
            'course_ids'     => array_map('intval', (array) $params->get('course_ids', [])),
            'limit'          => (int) $params->get('limit', 0),
            'search'         => (string) $params->get('search', ''),
            'book_label'     => (string) $params->get('book_label', ''),
            'waitlist_label' => (string) $params->get('waitlist_label', ''),
        ]);
    }
}
