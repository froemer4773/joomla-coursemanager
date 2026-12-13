<?php

/**
 * @package     pkg_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Usergroup;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\DI\Container;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            InstallerScriptInterface::class,
            new class ($container->get(AdministratorApplication::class), $container->get(DatabaseInterface::class)) implements InstallerScriptInterface {
                private const MIN_PHP     = '8.3.0';
                private const MIN_JOOMLA  = '6.2.0';
                private const GROUP_TITLE = 'Course Managers';

                /**
                 * Actions granted to the group on com_coursemanager (PRD §14.7). Without core.options:
                 * options, permissions and import stay with the administrator.
                 */
                private const COMPONENT_ACTIONS = [
                    'core.manage', 'core.create', 'core.edit', 'core.edit.state', 'core.delete',
                ];

                /**
                 * Files and folders of earlier versions that no longer exist (relative to the component's
                 * administrator folder). The installer only copies files, it does not remove old ones.
                 * 1.4.0: separate participant administration removed (PRD §14).
                 */
                private const OBSOLETE_FILES = [
                    'forms/participant.xml',
                    'forms/filter_participants.xml',
                    'src/Controller/ParticipantController.php',
                    'src/Controller/ParticipantsController.php',
                    'src/Model/ParticipantModel.php',
                    'src/Model/ParticipantsModel.php',
                ];

                private const OBSOLETE_FOLDERS = [
                    'src/View/Participant',
                    'src/View/Participants',
                    'tmpl/participant',
                    'tmpl/participants',
                ];

                /**
                 * Whether the content plugin existed before this run (set in preflight).
                 */
                private bool $pluginExisted = true;

                public function __construct(
                    private readonly AdministratorApplication $app,
                    private readonly DatabaseInterface $db
                ) {
                }

                public function install(InstallerAdapter $adapter): bool
                {
                    return true;
                }

                public function update(InstallerAdapter $adapter): bool
                {
                    return true;
                }

                public function uninstall(InstallerAdapter $adapter): bool
                {
                    return true;
                }

                public function preflight(string $type, InstallerAdapter $adapter): bool
                {
                    if ($type === 'uninstall') {
                        return true;
                    }

                    if (version_compare(PHP_VERSION, self::MIN_PHP, '<')) {
                        $this->app->enqueueMessage(Text::sprintf('PKG_COURSEMANAGER_REQUIRES_PHP', self::MIN_PHP), 'error');

                        return false;
                    }

                    if (!(new Version())->isCompatible(self::MIN_JOOMLA)) {
                        $this->app->enqueueMessage(Text::sprintf('PKG_COURSEMANAGER_REQUIRES_JOOMLA', self::MIN_JOOMLA), 'error');

                        return false;
                    }

                    $this->pluginExisted = $this->pluginExists('content', 'coursemanager');

                    return true;
                }

                public function postflight(string $type, InstallerAdapter $adapter): bool
                {
                    // The content plugin is enabled when it is installed for the first time (also on an update
                    // that adds it); an admin who disabled it later keeps it disabled.
                    if (!$this->pluginExisted) {
                        $this->enablePlugin('content', 'coursemanager');
                    }

                    // Only on first installation: later changes by the site admin (rights) are kept.
                    if ($type !== 'install' && $type !== 'discover_install') {
                        if ($type === 'update') {
                            $this->removeObsoleteFiles();
                        }

                        return true;
                    }

                    $groupId = $this->ensureGroup();
                    $this->grantPermissions($groupId);
                    $this->rememberGroup($groupId);

                    return true;
                }

                /**
                 * Creates the user group "Course Managers" below "Registered" if it does not exist yet.
                 */
                private function ensureGroup(): int
                {
                    $title = self::GROUP_TITLE;
                    $query = $this->db->createQuery()
                        ->select($this->db->quoteName('id'))
                        ->from($this->db->quoteName('#__usergroups'))
                        ->where($this->db->quoteName('title') . ' = :title')
                        ->bind(':title', $title);

                    $id = (int) $this->db->setQuery($query)->loadResult();

                    if ($id > 0) {
                        return $id;
                    }

                    $table = new Usergroup($this->db);
                    $table->bind(['parent_id' => 2, 'title' => self::GROUP_TITLE]);

                    if (!$table->check() || !$table->store()) {
                        throw new \RuntimeException(Text::sprintf('PKG_COURSEMANAGER_GROUP_CREATE_FAILED', self::GROUP_TITLE));
                    }

                    $table->rebuild();
                    $this->app->enqueueMessage(Text::sprintf('PKG_COURSEMANAGER_GROUP_CREATED', self::GROUP_TITLE));

                    return (int) $table->id;
                }

                /**
                 * Backend login (global) plus all component actions for the group. Existing rules are kept.
                 */
                private function grantPermissions(int $groupId): void
                {
                    $this->mergeAssetRules('root.1', ['core.login.admin'], $groupId);
                    $this->mergeAssetRules('com_coursemanager', self::COMPONENT_ACTIONS, $groupId);
                }

                /**
                 * @param list<string> $actions
                 */
                private function mergeAssetRules(string $assetName, array $actions, int $groupId): void
                {
                    $asset = new Asset($this->db);

                    if (!$asset->loadByName($assetName)) {
                        return;
                    }

                    $rules = new Rules($asset->rules);

                    foreach ($actions as $action) {
                        $rules->mergeAction($action, [$groupId => 1]);
                    }

                    $asset->rules = (string) $rules;
                    $asset->store();
                }

                /**
                 * Stores the group in the component options: its active members receive the manager mails.
                 */
                private function rememberGroup(int $groupId): void
                {
                    $type    = 'component';
                    $element = 'com_coursemanager';
                    $query   = $this->db->createQuery()
                        ->select($this->db->quoteName('params'))
                        ->from($this->db->quoteName('#__extensions'))
                        ->where($this->db->quoteName('type') . ' = :type')
                        ->where($this->db->quoteName('element') . ' = :element')
                        ->bind(':type', $type)
                        ->bind(':element', $element);

                    $params = json_decode((string) $this->db->setQuery($query)->loadResult(), true) ?: [];

                    if (!empty($params['manager_group'])) {
                        return;
                    }

                    $params['manager_group']        = $groupId;
                    $params['rate_limit_per_hour'] ??= 10;
                    $json                           = json_encode($params);

                    $query = $this->db->createQuery()
                        ->update($this->db->quoteName('#__extensions'))
                        ->set($this->db->quoteName('params') . ' = :params')
                        ->where($this->db->quoteName('type') . ' = :type')
                        ->where($this->db->quoteName('element') . ' = :element')
                        ->bind(':params', $json)
                        ->bind(':type', $type)
                        ->bind(':element', $element);

                    $this->db->setQuery($query)->execute();
                }

                private function removeObsoleteFiles(): void
                {
                    $base = JPATH_ADMINISTRATOR . '/components/com_coursemanager/';

                    foreach (self::OBSOLETE_FILES as $file) {
                        if (is_file($base . $file)) {
                            File::delete($base . $file);
                        }
                    }

                    foreach (self::OBSOLETE_FOLDERS as $folder) {
                        if (is_dir($base . $folder)) {
                            Folder::delete($base . $folder);
                        }
                    }
                }

                private function pluginExists(string $folder, string $element): bool
                {
                    $type  = 'plugin';
                    $query = $this->db->createQuery()
                        ->select('COUNT(*)')
                        ->from($this->db->quoteName('#__extensions'))
                        ->where($this->db->quoteName('type') . ' = :type')
                        ->where($this->db->quoteName('folder') . ' = :folder')
                        ->where($this->db->quoteName('element') . ' = :element')
                        ->bind(':type', $type, ParameterType::STRING)
                        ->bind(':folder', $folder, ParameterType::STRING)
                        ->bind(':element', $element, ParameterType::STRING);

                    return (int) $this->db->setQuery($query)->loadResult() > 0;
                }

                private function enablePlugin(string $folder, string $element): void
                {
                    $type  = 'plugin';
                    $query = $this->db->createQuery()
                        ->update($this->db->quoteName('#__extensions'))
                        ->set($this->db->quoteName('enabled') . ' = 1')
                        ->where($this->db->quoteName('type') . ' = :type')
                        ->where($this->db->quoteName('folder') . ' = :folder')
                        ->where($this->db->quoteName('element') . ' = :element')
                        ->bind(':type', $type, ParameterType::STRING)
                        ->bind(':folder', $folder, ParameterType::STRING)
                        ->bind(':element', $element, ParameterType::STRING);

                    $this->db->setQuery($query)->execute();
                }
            }
        );
    }
};
