<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;

/**
 * Course date edit actions (add, edit, save, apply, cancel).
 */
class DateController extends FormController
{
    protected $text_prefix = 'COM_COURSEMANAGER_DATE';
}
