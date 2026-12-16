<?php

/**
 * @package     mod_coursemanager_dashboard
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Module\CourseManagerDashboard\Administrator\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Model\DashboardModel;
use Joomla\CMS\Application\CMSApplicationInterface;

/**
 * Helper of the module, created through the HelperFactory of the service provider.
 *
 * No own logic: every figure comes from the dashboard model of the component.
 */
class DashboardHelper
{
    /**
     * The cards a module can show (values of the module parameter "card").
     */
    public const CARDS = ['tasks', 'upcoming', 'attention', 'weekly', 'money', 'top', 'activities', 'totals'];

    /**
     * Data of one card, false for an unknown card or if the model is not available.
     *
     * @return array<string, mixed>|false
     */
    public function getData(string $card, CMSApplicationInterface $app): array|false
    {
        if (!\in_array($card, self::CARDS, true)) {
            return false;
        }

        $model = $app->bootComponent('com_coursemanager')->getMVCFactory()->createModel('Dashboard', 'Administrator', ['ignore_request' => true]);

        if (!$model instanceof DashboardModel) {
            return false;
        }

        return match ($card) {
            'tasks'      => ['tasks' => $model->getTasks(), 'days' => $model->getUnconfirmedDays()],
            'upcoming'   => ['dates' => $model->getUpcomingDates(), 'stats' => $model->getStats()],
            'attention'  => ['items' => $model->getAttention()],
            'weekly'     => $model->getTrends(),
            'top'        => $model->getTrends(),
            'money'      => ['money' => $model->getMoney()],
            'activities' => ['events' => $model->getActivities()],
            'totals'     => ['stats' => $model->getStats()],
        };
    }
}
