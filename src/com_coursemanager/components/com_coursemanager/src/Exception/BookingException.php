<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Exception;

\defined('_JEXEC') or die;

/**
 * Expected booking/cancellation failure. The message is a language key that is safe to show publicly.
 */
class BookingException extends \RuntimeException
{
}
