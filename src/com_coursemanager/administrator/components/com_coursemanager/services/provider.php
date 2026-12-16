<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterFactoryInterface;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use CourseManager\Component\CourseManager\Administrator\Extension\CourseManagerComponent;
use CourseManager\Component\CourseManager\Administrator\Service\BookingMailer;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Database\DatabaseInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $namespace = '\\CourseManager\\Component\\CourseManager';

        $container->registerServiceProvider(new MVCFactory($namespace));
        $container->registerServiceProvider(new ComponentDispatcherFactory($namespace));
        $container->registerServiceProvider(new RouterFactory($namespace));

        // Mails of the component (booking, cancellation, date cancelled); callers get it with
        // $app->bootComponent('com_coursemanager')->getBookingMailer().
        $container->set(
            BookingMailer::class,
            static fn (Container $container): BookingMailer => new BookingMailer(
                $container->get(DatabaseInterface::class),
                ComponentHelper::getParams('com_coursemanager')
            )
        );

        $container->set(
            ComponentInterface::class,
            static function (Container $container): CourseManagerComponent {
                $component = new CourseManagerComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $component->setMVCFactory($container->get(MVCFactoryInterface::class));
                $component->setRouterFactory($container->get(RouterFactoryInterface::class));
                $component->setBookingMailer($container->get(BookingMailer::class));

                return $component;
            }
        );
    }
};
