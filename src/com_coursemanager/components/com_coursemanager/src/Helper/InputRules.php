<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Site\Helper;

\defined('_JEXEC') or die;

/**
 * Rules for the public booking form. Name and phone are repeated in mails that the site sends to the
 * address given by the visitor, so they must not carry links (no spam or phishing relay).
 */
final class InputRules
{
    public const NAME_MAX_LENGTH = 80;

    public static function isValidName(string $name): bool
    {
        if (mb_strlen($name) > self::NAME_MAX_LENGTH || preg_match('~\p{Cc}|://|www[.。．｡]~iu', $name) !== 0) {
            return false;
        }

        // Titles written without a following space ("Dr.Smith") are not domains.
        $rest = preg_replace('~\b(?:Dr|Prof|Mag|Dipl|Ing|St|Mr|Mrs|Ms|Jr|Sr)\.~iu', '$0 ', $name);

        // "example.com" or "192.168.0.1": mail programs turn these into links.
        return preg_match('~[\p{L}\p{N}-]{2,}[.。．｡]\p{L}{2,}|\d{1,3}(?:\.\d{1,3}){3}~u', (string) $rest) === 0;
    }

    public static function isValidPhone(string $phone): bool
    {
        return preg_match('~^[0-9 +/()\-]*$~D', $phone) === 1;
    }
}
