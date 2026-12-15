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

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Helper\HelperFactoryAwareInterface;
use Joomla\CMS\Helper\HelperFactoryAwareTrait;

/**
 * Date list with booking at a template position (PRD §7.2). The data comes from the module helper,
 * which uses the component's renderer (see DateListHelper).
 */
class Dispatcher extends AbstractModuleDispatcher implements HelperFactoryAwareInterface
{
    use HelperFactoryAwareTrait;

    protected function getLayoutData(): array|false
    {
        if (!ComponentHelper::isEnabled('com_coursemanager')) {
            return false;
        }

        $data = parent::getLayoutData();

        $data['list'] = $this->getHelperFactory()
            ->getHelper('DateListHelper')
            ->getList($data['params'], $data['app']);

        return $data;
    }
}
