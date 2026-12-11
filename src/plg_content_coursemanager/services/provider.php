<?php

/**
 * @package     plg_content_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use CourseManager\Plugin\Content\CourseManager\Extension\CourseManager;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            $container->lazy(CourseManager::class, function (Container $container) {
                $plugin = new CourseManager((array) PluginHelper::getPlugin('content', 'coursemanager'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            })
        );
    }
};
