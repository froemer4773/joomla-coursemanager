<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Service;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\Router\RouterView;
use Joomla\CMS\Component\Router\RouterViewConfiguration;
use Joomla\CMS\Component\Router\Rules\MenuRules;
use Joomla\CMS\Component\Router\Rules\NomenuRules;
use Joomla\CMS\Component\Router\Rules\StandardRules;
use Joomla\CMS\Menu\AbstractMenu;

/**
 * Site router (RouterView, see "RouterView" in the Joomla Programmers Manual, pattern of com_contact).
 *
 * - dates:  menu item "date list", no segments.
 * - cancel: child of "dates", key is the cancel token from the participant mail: /dates-menu-alias/<token>.
 *           Without a date list menu item Joomla falls back to /component/coursemanager/cancel/<token>.
 * - manage: menu item "manager area". Its layouts (date, bookings) and the date id stay query parameters.
 */
class Router extends RouterView
{
    /**
     * @param SiteApplication $app  The application object
     * @param AbstractMenu    $menu The menu object to work with
     */
    public function __construct(SiteApplication $app, AbstractMenu $menu)
    {
        $dates = new RouterViewConfiguration('dates');
        $this->registerView($dates);

        $cancel = new RouterViewConfiguration('cancel');
        $cancel->setKey('token')->setParent($dates);
        $this->registerView($cancel);

        $this->registerView(new RouterViewConfiguration('manage'));

        parent::__construct($app, $menu);

        $this->attachRule(new MenuRules($this));
        $this->attachRule(new StandardRules($this));
        $this->attachRule(new NomenuRules($this));
    }

    /**
     * Segment of a cancel token (the token itself).
     *
     * @param string               $id    Token
     * @param array<string, mixed> $query The request that is built right now
     *
     * @return array<string, string>
     */
    public function getCancelSegment($id, $query): array
    {
        $token = strtolower((string) $id);

        return [$token => $token];
    }

    /**
     * Token for a URL segment; false if the segment is not a token, so Joomla answers 404.
     *
     * @param string               $segment URL segment
     * @param array<string, mixed> $query   The request that is parsed right now
     *
     * @return string|false
     */
    public function getCancelId($segment, $query)
    {
        $token = strtolower((string) $segment);

        return preg_match('/^[a-f0-9]{64}$/', $token) === 1 ? $token : false;
    }
}
