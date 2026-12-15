<?php

/**
 * @package     pkg_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Application\AdministratorApplication;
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

                /**
                 * Joomla mail templates of the component: id "com_coursemanager.<type>" (System → Mail Templates).
                 * The texts are language constants (COM_COURSEMANAGER_MAIL_TPL_<TYPE>_SUBJECT / _BODY / _HTMLBODY).
                 */
                private const MAIL_TEMPLATES = ['participant', 'admin', 'slot_freed', 'date_cancelled'];

                private const MAIL_TAGS = [
                    'participant_name', 'participant_email', 'participant_phone', 'course_title', 'course_location',
                    'trainer_name', 'start_at', 'end_at', 'price', 'status_label', 'sessions', 'sessions_row',
                    'cancel_link', 'open_requests',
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
                    // 1.14.0: own mail template editor replaced by Joomla mail templates.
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
                        $this->migrateLegacyMailTemplates();
                    } catch (\Throwable $e) {
                        $this->app->enqueueMessage(Text::sprintf('PKG_COURSEMANAGER_MAIL_TEMPLATES_FAILED', $e->getMessage()), 'warning');
                    }

                    // The content plugin is enabled when it is installed for the first time (also on an update
                    // that adds it); an admin who disabled it later keeps it disabled.
                    if (!$this->pluginExisted) {
                        $this->enablePlugin('content', 'coursemanager');
                    }

                    if ($type === 'update') {
                        $this->removeObsoleteFiles();
                    }

                    return true;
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

                /**
                 * Until 1.13 the component kept its own mail texts (#__coursemanager_mail_templates, placeholders
                 * {{name}}). Texts that were edited are copied once into the Joomla mail templates for the site
                 * language ({NAME}). The old table stays untouched.
                 */
                private function migrateLegacyMailTemplates(): void
                {
                    $params = $this->componentParams();

                    if (!empty($params['legacy_mail_migrated'])) {
                        return;
                    }

                    $language = (string) ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
                    $legacy   = [];

                    if (\in_array($this->db->getPrefix() . 'coursemanager_mail_templates', $this->db->getTableList(), true)) {
                        $rows = $this->db->setQuery(
                            $this->db->createQuery()
                                ->select($this->db->quoteName(['template_type', 'subject', 'body_html']))
                                ->from($this->db->quoteName('#__coursemanager_mail_templates'))
                        )->loadObjectList() ?: [];

                        foreach ($rows as $row) {
                            $legacy[(string) $row->template_type] = $row;
                        }
                    }

                    // Options of earlier versions (removed): moved to Joomla's own mechanisms.
                    $footer     = trim((string) ($params['mail_default_footer'] ?? ''));
                    $fromEmail  = trim((string) ($params['mail_from_email'] ?? ''));
                    $replyTo    = trim((string) ($params['mail_reply_to'] ?? ''));
                    $mailParams = ['tags' => self::MAIL_TAGS];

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

                    foreach (self::MAIL_TEMPLATES as $type) {
                        $key = 'com_coursemanager.' . $type;

                        if ($this->mailTemplateExists($key, $language)) {
                            continue;
                        }

                        $name = 'COM_COURSEMANAGER_MAIL_TPL_' . strtoupper($type);

                        if (isset($legacy[$type])) {
                            $subject  = $this->toJoomlaTags((string) $legacy[$type]->subject);
                            $htmlBody = $this->toJoomlaTags(str_ireplace('{{footer}}', $footer, (string) $legacy[$type]->body_html));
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

                        $this->db->insertObject('#__mail_templates', (object) [
                            'template_id' => $key,
                            'extension'   => 'com_coursemanager',
                            'language'    => $language,
                            'subject'     => $subject,
                            // Empty plain text body: Joomla derives it from the HTML body.
                            'body'        => '',
                            'htmlbody'    => $htmlBody,
                            'attachments' => '',
                            'params'      => json_encode($mailParams),
                        ]);
                    }

                    $params['legacy_mail_migrated'] = 1;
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
                 * {{placeholder}} → {PLACEHOLDER} (same conversion as Service\LegacyMailText of the component).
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
