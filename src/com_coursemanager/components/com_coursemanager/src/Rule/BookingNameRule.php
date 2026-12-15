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

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\Registry\Registry;

/**
 * Name field of the public booking form. The name is repeated in mails that the site sends to the address
 * given by the visitor, so it must not carry links (no spam or phishing relay).
 */
final class BookingNameRule extends FormRule
{
    public function test(\SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        $name = (string) $value;

        if (mb_strlen($name) > 80 || preg_match('~\p{Cc}|://|www[.。．｡]~iu', $name) !== 0) {
            return false;
        }

        // Titles written without a following space ("Dr.Smith") are not domains.
        $rest = preg_replace('~\b(?:Dr|Prof|Mag|Dipl|Ing|St|Mr|Mrs|Ms|Jr|Sr)\.~iu', '$0 ', $name);

        // "example.com" or "192.168.0.1": mail programs turn these into links.
        return preg_match('~[\p{L}\p{N}-]{2,}[.。．｡]\p{L}{2,}|\d{1,3}(?:\.\d{1,3}){3}~u', (string) $rest) === 0;
    }
}
