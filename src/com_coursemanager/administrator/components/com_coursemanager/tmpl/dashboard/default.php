<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \CourseManager\Component\CourseManager\Administrator\View\Dashboard\HtmlView $this */

// Same page structure and scripts as the Joomla home dashboard (com_cpanel, tmpl/cpanel/default.php).
Text::script('COM_CPANEL_UNPUBLISH_MODULE_SUCCESS');
Text::script('COM_CPANEL_UNPUBLISH_MODULE_ERROR');

/** @var Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa = $this->getDocument()->getWebAssetManager();

// The assets of com_cpanel are only registered while com_cpanel is the current component.
$wa->getRegistry()->addExtensionRegistryFile('com_cpanel');
$wa->useStyle('com_coursemanager.dashboard')
    ->useScript('com_cpanel.admin-cpanel')
    ->useScript('joomla.dialog-autocreate');

$user = $this->getCurrentUser();

// Modal that lets the user pick a module type for this position.
$popupOptions = [
    'popupType'  => 'iframe',
    'src'        => Route::_('index.php?option=com_cpanel&task=addModule&position=' . $this->position, false),
    'textHeader' => Text::_('COM_CPANEL_ADD_MODULE_MODAL_TITLE'),
];
?>
<div id="cpanel-modules">
    <div class="cpanel-modules <?php echo $this->position; ?>">
        <div class="card-columns">
            <?php foreach ($this->modules as $module) : ?>
                <?php echo ModuleHelper::renderModule($module, ['style' => 'well']); ?>
            <?php endforeach; ?>
        </div>
        <?php if ($user->authorise('core.admin', 'com_modules') && $user->authorise('core.create', 'com_modules')) : ?>
            <p class="mt-3">
                <button type="button" class="btn btn-outline-primary"
                        data-joomla-dialog="<?php echo htmlspecialchars(json_encode($popupOptions, JSON_UNESCAPED_SLASHES)); ?>"
                        data-close-on-message data-reload-on-close>
                    <span class="icon-plus-square" aria-hidden="true"></span>
                    <?php echo Text::_('COM_CPANEL_ADD_DASHBOARD_MODULE'); ?>
                </button>
            </p>
        <?php endif; ?>
    </div>
</div>
