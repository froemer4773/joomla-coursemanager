<?php

/**
 * @package     mod_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Override in templates/<template>/html/mod_coursemanager/default.php; the list itself is the
 * shared layout com_coursemanager/datelist (override in html/layouts/com_coursemanager/datelist.php).
 */

\defined('_JEXEC') or die;

/** @var string $list */
/** @var \Joomla\Registry\Registry $params */
?>
<div class="mod-coursemanager<?php echo $params->get('moduleclass_sfx') ? ' ' . htmlspecialchars($params->get('moduleclass_sfx'), ENT_QUOTES, 'UTF-8') : ''; ?>">
    <?php echo $list; ?>
</div>
