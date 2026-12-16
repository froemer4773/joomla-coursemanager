<?php

/**
 * @package     pkg_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Cache\CacheControllerFactoryInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Mail\MailTemplate;
use Joomla\CMS\Version;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $app = $container->get(AdministratorApplication::class);
        $db  = $container->get(DatabaseInterface::class);

        // Everything that only exists to bring an installation of an earlier version up to date.
        // It lives in this file because a package copies no further files next to its installer script.
        $migration = new class ($db) {
            /**
             * Files and folders of earlier versions that no longer exist (relative to the component's
             * administrator folder). The installer only copies files, it does not remove old ones.
             */
            private const OBSOLETE_FILES = [
                // Separate participant administration.
                'forms/participant.xml',
                'forms/filter_participants.xml',
                'src/Controller/ParticipantController.php',
                'src/Controller/ParticipantsController.php',
                'src/Model/ParticipantModel.php',
                'src/Model/ParticipantsModel.php',
                // Own mail template editor (replaced by Joomla mail templates).
                'forms/mailtemplate.xml',
                'src/Controller/MailtemplateController.php',
                'src/Controller/MailtemplatesController.php',
                'src/Model/MailtemplateModel.php',
                'src/Model/MailtemplatesModel.php',
                'src/Table/MailtemplateTable.php',
            ];

            private const OBSOLETE_FOLDERS = [
                'src/View/Participant',
                'src/View/Participants',
                'tmpl/participant',
                'tmpl/participants',
                'src/View/Mailtemplate',
                'src/View/Mailtemplates',
                'tmpl/mailtemplate',
                'tmpl/mailtemplates',
            ];

            /**
             * Name of the flag in the component options that marks the mail text migration as done. The name is kept
             * as stored by earlier versions.
             */
            private const MIGRATED_FLAG = 'legacy_mail_migrated';

            public function __construct(private readonly DatabaseInterface $db)
            {
            }

            public function removeObsoleteFiles(): void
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

            /**
             * Versions before 1.14 kept their own mail texts (#__coursemanager_mail_templates, placeholders {{name}})
             * and mail options. Texts that were edited are copied once into the Joomla mail templates for the site
             * language ({NAME}); the options for sender, reply-to and closing text become per-template mail settings.
             * The old table stays untouched.
             *
             * @param   list<string>  $types   Mail template types of the component
             * @param   list<string>  $tags    Tags of the mail templates
             * @param   callable      $exists  Tells whether a template row exists for a key and language
             */
            public function migrateMailTemplates(array $types, array $tags, callable $exists): void
            {
                $params = $this->componentParams();

                if (!empty($params[self::MIGRATED_FLAG])) {
                    return;
                }

                $language = (string) ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
                $previous = [];

                if (\in_array($this->db->getPrefix() . 'coursemanager_mail_templates', $this->db->getTableList(), true)) {
                    $rows = $this->db->setQuery(
                        $this->db->createQuery()
                            ->select($this->db->quoteName(['template_type', 'subject', 'body_html']))
                            ->from($this->db->quoteName('#__coursemanager_mail_templates'))
                    )->loadObjectList() ?: [];

                    foreach ($rows as $row) {
                        $previous[(string) $row->template_type] = $row;
                    }
                }

                // Options of earlier versions (removed): moved to Joomla's own mechanisms.
                $footer     = trim((string) ($params['mail_default_footer'] ?? ''));
                $fromEmail  = trim((string) ($params['mail_from_email'] ?? ''));
                $replyTo    = trim((string) ($params['mail_reply_to'] ?? ''));
                $mailParams = ['tags' => $tags];

                if ($fromEmail !== '' || $replyTo !== '') {
                    // Per-template mail settings; Joomla applies them only while "Per Template Mail Settings"
                    // is enabled in the Mail Templates options.
                    $mailParams += [
                        'alternative_mailconfig' => '1',
                        'mailfrom'               => $fromEmail,
                        'fromname'               => trim((string) ($params['mail_from_name'] ?? '')),
                        'replyto'                => $replyTo,
                        'replytoname'            => '',
                    ];
                }

                $hasSettings = isset($mailParams['alternative_mailconfig']);
                $translator  = null;

                foreach ($types as $type) {
                    $key = 'com_coursemanager.' . $type;

                    if ($exists($key, $language)) {
                        continue;
                    }

                    $name = 'COM_COURSEMANAGER_MAIL_TPL_' . strtoupper($type);

                    if (isset($previous[$type])) {
                        $subject  = $this->toJoomlaTags((string) $previous[$type]->subject);
                        $htmlBody = $this->toJoomlaTags(str_ireplace('{{footer}}', $footer, (string) $previous[$type]->body_html));
                    } elseif ($hasSettings || ($footer !== '' && \in_array($type, ['participant', 'date_cancelled'], true))) {
                        // No edited text: a copy of the default text in the site language (the default row
                        // cannot carry the sender settings), with the former closing text appended.
                        $translator ??= $this->siteTranslator($language);
                        $subject  = $translator->_($name . '_SUBJECT');
                        $htmlBody = $translator->_($name . '_HTMLBODY');

                        if ($footer !== '' && \in_array($type, ['participant', 'date_cancelled'], true) && $htmlBody !== $name . '_HTMLBODY') {
                            $htmlBody .= '<p>' . $footer . '</p>';
                        }
                    } else {
                        continue;
                    }

                    $record = (object) [
                        'template_id' => $key,
                        'extension'   => 'com_coursemanager',
                        'language'    => $language,
                        'subject'     => $subject,
                        // Empty plain text body: Joomla derives it from the HTML body.
                        'body'        => '',
                        'htmlbody'    => $htmlBody,
                        'attachments' => '',
                        'params'      => json_encode($mailParams),
                    ];

                    $this->db->insertObject('#__mail_templates', $record);
                }

                $params[self::MIGRATED_FLAG] = 1;
                $this->saveComponentParams($params);
            }

            /**
             * Language object of the site language with the component's texts (the installer runs in the backend language).
             */
            private function siteTranslator(string $tag): Language
            {
                $language = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag, false);
                $language->load('com_coursemanager', JPATH_SITE . '/components/com_coursemanager');

                return $language;
            }

            /**
             * {{placeholder}} → {PLACEHOLDER} (same conversion as Service\MailPlaceholderConverter of the component).
             */
            private function toJoomlaTags(string $text): string
            {
                $text = str_ireplace(['%7B%7B', '%7D%7D'], ['{{', '}}'], $text);
                $text = (string) preg_replace('~(href=")[^"]*?(\{\{\w+\}\})"~i', '$1$2"', $text);

                return (string) preg_replace_callback('~\{\{(\w+)\}\}~', static fn (array $m): string => '{' . strtoupper($m[1]) . '}', $text);
            }

            /**
             * @return array<string, mixed>
             */
            private function componentParams(): array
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

                return json_decode((string) $this->db->setQuery($query)->loadResult(), true) ?: [];
            }

            /**
             * @param array<string, mixed> $params
             */
            private function saveComponentParams(array $params): void
            {
                $type    = 'component';
                $element = 'com_coursemanager';
                $json    = json_encode($params);
                $query   = $this->db->createQuery()
                    ->update($this->db->quoteName('#__extensions'))
                    ->set($this->db->quoteName('params') . ' = :params')
                    ->where($this->db->quoteName('type') . ' = :type')
                    ->where($this->db->quoteName('element') . ' = :element')
                    ->bind(':params', $json)
                    ->bind(':type', $type)
                    ->bind(':element', $element);

                $this->db->setQuery($query)->execute();
            }
        };

        $container->set(
            InstallerScriptInterface::class,
            new class ($app, $db, $migration, $container->get(CacheControllerFactoryInterface::class)) implements InstallerScriptInterface {
                private const MIN_PHP    = '8.3.0';
                private const MIN_JOOMLA = '6.2.0';

                /**
                 * Joomla mail templates of the component: id "com_coursemanager.<type>" (System → Mail Templates).
                 * The texts are language constants (COM_COURSEMANAGER_MAIL_TPL_<TYPE>_SUBJECT / _BODY / _HTMLBODY).
                 */
                private const MAIL_TEMPLATES = ['participant', 'admin', 'slot_freed', 'date_cancelled', 'cancel_confirmed'];

                private const MAIL_TAGS = [
                    'participant_name', 'participant_email', 'participant_phone', 'course_title', 'course_location',
                    'trainer_name', 'start_at', 'end_at', 'price', 'status_label', 'sessions', 'sessions_row',
                    'cancel_link', 'cancel_until', 'open_requests',
                ];

                /**
                 * Administrator module of the overview cards, its position (the dashboard "coursemanager" of
                 * com_cpanel, declared in the component manifest) and the default cards: name of the card =>
                 * [published, header icon]. Version 1.18.0 used the position "cpanel-com-coursemanager".
                 */
                private const DASHBOARD_MODULE       = 'mod_coursemanager_dashboard';
                private const DASHBOARD_POSITION     = 'cpanel-coursemanager';
                private const DASHBOARD_POSITION_OLD = 'cpanel-com-coursemanager';
                private const DASHBOARD_CARDS    = [
                    'tasks'      => [1, 'icon-bell'],
                    'upcoming'   => [1, 'icon-calendar'],
                    'attention'  => [1, 'icon-warning'],
                    'weekly'     => [1, 'icon-bars'],
                    'money'      => [1, 'icon-credit'],
                    'top'        => [1, 'icon-star'],
                    'activities' => [1, 'icon-clock'],
                    'totals'     => [0, 'icon-list'],
                ];

                /**
                 * Whether the content plugin existed before this run (set in preflight).
                 */
                private bool $pluginExisted = true;

                public function __construct(
                    private readonly AdministratorApplication $app,
                    private readonly DatabaseInterface $db,
                    private readonly object $migration,
                    private readonly CacheControllerFactoryInterface $cacheFactory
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
                    foreach (self::MAIL_TEMPLATES as $type) {
                        MailTemplate::deleteTemplate('com_coursemanager.' . $type);
                    }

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
                    if ($type === 'uninstall') {
                        return true;
                    }

                    try {
                        $this->installMailTemplates();
                        $this->migration->migrateMailTemplates(self::MAIL_TEMPLATES, self::MAIL_TAGS, $this->mailTemplateExists(...));
                    } catch (\Throwable $e) {
                        $this->app->enqueueMessage(Text::sprintf('PKG_COURSEMANAGER_MAIL_TEMPLATES_FAILED', $e->getMessage()), 'warning');
                    }

                    try {
                        $this->installDashboardModules();
                    } catch (\Throwable $e) {
                        $this->app->enqueueMessage(Text::sprintf('PKG_COURSEMANAGER_DASHBOARD_MODULES_FAILED', $e->getMessage()), 'warning');
                    }

                    // The content plugin is enabled when it is installed for the first time (also on an update
                    // that adds it); an admin who disabled it later keeps it disabled.
                    if (!$this->pluginExisted) {
                        $this->enablePlugin('content', 'coursemanager');
                    }

                    if ($type === 'update') {
                        $this->migration->removeObsoleteFiles();
                    }

                    return true;
                }

                /**
                 * Creates the default cards of the overview as instances of the administrator module, as long as the
                 * position has no module of this type at all (a fresh install or the first update that brings the
                 * overview cards). Cards that still sit in the position of version 1.18.0 are moved to the position
                 * of the Joomla dashboard first. Afterwards the cards belong to the administrator: order, titles,
                 * publishing and access are set in System → Administrator Modules, and nothing here touches them
                 * again. New cards are saved through the module model of com_modules, as Joomla does in
                 * InstallerScript::addDashboardMenu().
                 */
                private function installDashboardModules(): void
                {
                    $module   = self::DASHBOARD_MODULE;
                    $position = self::DASHBOARD_POSITION;
                    $old      = self::DASHBOARD_POSITION_OLD;
                    $move     = $this->db->createQuery()
                        ->update($this->db->quoteName('#__modules'))
                        ->set($this->db->quoteName('position') . ' = :position')
                        ->where($this->db->quoteName('module') . ' = :module')
                        ->where($this->db->quoteName('position') . ' = :old')
                        ->where($this->db->quoteName('client_id') . ' = 1')
                        ->bind(':position', $position)
                        ->bind(':module', $module)
                        ->bind(':old', $old);

                    $this->db->setQuery($move)->execute();

                    $moved = $this->db->getAffectedRows();
                    $query = $this->db->createQuery()
                        ->select('COUNT(*)')
                        ->from($this->db->quoteName('#__modules'))
                        ->where($this->db->quoteName('module') . ' = :module')
                        ->where($this->db->quoteName('position') . ' = :position')
                        ->where($this->db->quoteName('client_id') . ' = 1')
                        ->bind(':module', $module)
                        ->bind(':position', $position);

                    if ((int) $this->db->setQuery($query)->loadResult() > 0) {
                        if ($moved > 0) {
                            $this->cleanModuleCache();
                        }

                        return;
                    }

                    // Card titles are stored as text in the language of the installing administrator (like the
                    // modules of Joomla itself). The module language files were copied before this script runs.
                    $language = $this->app->getLanguage();
                    $language->load($module, JPATH_ADMINISTRATOR, null, true);

                    // Like InstallerScript::addDashboardMenu() of Joomla: the cards are saved through the model of
                    // com_modules, which also writes the menu assignment (0 = all pages), triggers the save events
                    // and cleans the module cache. The access level is "Public" (1) like the dashboard modules in
                    // Joomla's base.sql, not the site default: a default of "Special" would hide the cards from
                    // groups below Registered. The dispatcher still shows a card only with core.manage on the component.
                    $model = $this->app->bootComponent('com_modules')->getMVCFactory()
                        ->createModel('Module', 'Administrator', ['ignore_request' => true]);
                    $ordering = 0;

                    foreach (self::DASHBOARD_CARDS as $card => [$published, $icon]) {
                        $key = 'MOD_COURSEMANAGER_DASHBOARD_CARD_' . strtoupper($card);

                        $data = [
                            'id'         => 0,
                            'asset_id'   => 0,
                            'title'      => $language->hasKey($key) ? $language->_($key) : $card,
                            'note'       => '',
                            'content'    => '',
                            'ordering'   => ++$ordering,
                            'position'   => $position,
                            'published'  => $published,
                            'module'     => $module,
                            'access'     => 1,
                            'showtitle'  => 1,
                            'params'     => ['card' => $card, 'header_icon' => $icon, 'cache' => 0],
                            'client_id'  => 1,
                            'language'   => '*',
                            'assignment' => 0,
                        ];

                        if (!$model->save($data)) {
                            throw new \RuntimeException('Module "' . $card . '" could not be saved: ' . $model->getError());
                        }
                    }
                }

                /**
                 * The module list is cached per group; make new or moved cards visible at once.
                 */
                private function cleanModuleCache(): void
                {
                    $this->cacheFactory->createCacheController('callback', ['defaultgroup' => 'com_modules'])->clean();
                }

                /**
                 * Creates or refreshes the default rows (language "") of the Joomla mail templates. Texts that an
                 * administrator saved for a language are separate rows and stay untouched.
                 */
                private function installMailTemplates(): void
                {
                    foreach (self::MAIL_TEMPLATES as $type) {
                        $key  = 'com_coursemanager.' . $type;
                        $name = 'COM_COURSEMANAGER_MAIL_TPL_' . strtoupper($type);
                        $args = [$key, $name . '_SUBJECT', $name . '_BODY', self::MAIL_TAGS, $name . '_HTMLBODY'];

                        if ($this->mailTemplateExists($key, '')) {
                            MailTemplate::updateTemplate(...$args);
                        } else {
                            MailTemplate::createTemplate(...$args);
                        }
                    }
                }

                private function mailTemplateExists(string $key, string $language): bool
                {
                    $query = $this->db->createQuery()
                        ->select('COUNT(*)')
                        ->from($this->db->quoteName('#__mail_templates'))
                        ->where($this->db->quoteName('template_id') . ' = :key')
                        ->where($this->db->quoteName('language') . ' = :language')
                        ->bind(':key', $key)
                        ->bind(':language', $language);

                    return (int) $this->db->setQuery($query)->loadResult() > 0;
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
