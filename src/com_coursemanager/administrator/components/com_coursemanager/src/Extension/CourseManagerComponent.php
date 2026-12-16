<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Component\Router\RouterServiceTrait;
use Joomla\CMS\Extension\MVCComponent;
use CourseManager\Component\CourseManager\Administrator\Service\BookingMailer;

/**
 * Component class for com_coursemanager.
 *
 * The site router is `Site\Service\Router`, created through the RouterFactory (services/provider.php).
 * The mailer is handed over there as well; get it with `$app->bootComponent('com_coursemanager')->getBookingMailer()`
 * (the provider registers into a child container, which `Factory::getContainer()` does not see).
 */
final class CourseManagerComponent extends MVCComponent implements RouterServiceInterface
{
    use RouterServiceTrait;

    private BookingMailer $bookingMailer;

    public function setBookingMailer(BookingMailer $bookingMailer): void
    {
        $this->bookingMailer = $bookingMailer;
    }

    public function getBookingMailer(): BookingMailer
    {
        return $this->bookingMailer;
    }
}
