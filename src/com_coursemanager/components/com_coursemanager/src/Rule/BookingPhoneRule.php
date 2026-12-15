<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Rule;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Form\FormRule;

/**
 * Phone field of the public booking form: digits, spaces and + - / ( ) only (the value ends up in mails).
 */
final class BookingPhoneRule extends FormRule
{
    protected $regex = '^[0-9 +/()\-]*$';

    protected $modifiers = 'D';
}
