<?php

/**
 * @package     mod_coursemanager_dashboard
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Module\CourseManagerDashboard\Administrator\Dispatcher;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

/**
 * One card of the Course Manager overview. Which card is chosen in the module parameter "card"; the figures
 * come from the component's dashboard model (see DashboardHelper), the module has no own logic.
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    protected function getLayoutData(): array|false
    {
        if (!ComponentHelper::isEnabled('com_coursemanager') || !$this->app->getIdentity()->authorise('core.manage', 'com_coursemanager')) {
            return false;
        }

        $data = parent::getLayoutData();
        $card = (string) $data['params']->get('card', 'tasks');

        // The card texts are language constants of the component.
        $this->app->getLanguage()->load('com_coursemanager', JPATH_ADMINISTRATOR . '/components/com_coursemanager');

        $cardData = $this->getHelperFactory()->getHelper('DashboardHelper')->getData($card, $this->app);

        if ($cardData === false) {
            return false;
        }

        $data['card']     = $card;
        $data['cardData'] = $cardData;

        return $data;
    }
}
