<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Service;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Mail texts of the import format (and of versions before 1.14) use {{placeholder}}; Joomla mail templates use
 * {PLACEHOLDER}. The package installer (pkg_coursemanager/script.php) contains the same conversion for the update.
 */
final class MailPlaceholderConverter
{
    public static function toJoomlaTags(string $text): string
    {
        // WYSIWYG editors may have stored href="{{cancel_link}}" URL-encoded or with a path in front.
        $text = str_ireplace(['%7B%7B', '%7D%7D'], ['{{', '}}'], $text);
        $text = (string) preg_replace('~(href=")[^"]*?(\{\{\w+\}\})"~i', '$1$2"', $text);

        return (string) preg_replace_callback('~\{\{(\w+)\}\}~', static fn (array $m): string => '{' . strtoupper($m[1]) . '}', $text);
    }
}
