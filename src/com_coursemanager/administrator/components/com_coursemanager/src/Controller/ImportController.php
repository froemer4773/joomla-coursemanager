<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use CourseManager\Component\CourseManager\Administrator\Service\Importer;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\MediaHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;

/**
 * Upload and run of an import file (JSON format "coursemanager-import").
 */
class ImportController extends BaseController
{
    private const MAX_BYTES = 20 * 1024 * 1024;

    public function run(): void
    {
        $back = 'index.php?option=com_coursemanager&view=import';

        if (!Session::checkToken()) {
            $this->setRedirect($back, Text::_('JINVALID_TOKEN_NOTICE'), 'error');

            return;
        }

        if (!$this->app->getIdentity()->authorise('core.options', 'com_coursemanager')) {
            $this->setRedirect($back, Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }

        $file = $this->input->files->get('importfile', [], 'raw');

        if (!\is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
            $this->setRedirect($back, Text::_('COM_COURSEMANAGER_IMPORT_ERROR_UPLOAD'), 'error');

            return;
        }

        // Joomla's upload check (file name, extension, size, MIME type). The accepted type is set for this
        // component only, in memory; nothing is stored in the configuration.
        $params = ComponentHelper::getParams('com_coursemanager');
        $params->set('restrict_uploads', 1);
        $params->set('restrict_uploads_extensions', 'json');
        $params->set('check_mime', 1);
        $params->set('upload_mime', 'application/json,text/plain');
        $params->set('upload_maxsize', self::MAX_BYTES / 1048576);

        if (!(new MediaHelper())->canUpload($file, 'com_coursemanager')) {
            $this->setRedirect($back, Text::_('COM_COURSEMANAGER_IMPORT_ERROR_UPLOAD'), 'error');

            return;
        }

        try {
            $data = json_decode((string) file_get_contents($file['tmp_name']), true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $data = null;
        }

        if (!\is_array($data)) {
            $this->setRedirect($back, Text::_('COM_COURSEMANAGER_IMPORT_ERROR_JSON'), 'error');

            return;
        }

        $dryRun = $this->input->post->getInt('dry_run', 0) === 1;
        $open   = $this->input->post->getInt('open_as_confirmed', 0) === 1;

        $importer = new Importer(Factory::getContainer()->get(DatabaseInterface::class));
        $report   = $importer->run($data, $dryRun, $open);
        $report['file']              = basename((string) ($file['name'] ?? ''));
        $report['open_as_confirmed'] = $open;

        $this->app->setUserState('com_coursemanager.import.report', $report);

        if ($report['errors']) {
            $this->setRedirect($back, Text::_('COM_COURSEMANAGER_IMPORT_FAILED'), 'error');
        } elseif ($dryRun) {
            $this->setRedirect($back, Text::_('COM_COURSEMANAGER_IMPORT_DRY_RUN_OK'), 'info');
        } else {
            $this->setRedirect($back, Text::_('COM_COURSEMANAGER_IMPORT_DONE'), 'success');
        }
    }
}
