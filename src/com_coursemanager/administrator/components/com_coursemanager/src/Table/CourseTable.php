<?php

/**
 * @package     com_coursemanager
 * @copyright   (C) 2026 CourseManager Contributors
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace CourseManager\Component\CourseManager\Administrator\Table;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

/**
 * Course table (#__coursemanager_courses).
 */
class CourseTable extends AbstractTable
{
    protected array $nullableColumns = ['description', 'article_id', 'modified', 'modified_by', 'checked_out', 'checked_out_time'];

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__coursemanager_courses', 'id', $db, $dispatcher);

        $this->setColumnAlias('published', 'state');
    }

    public function check(): bool
    {
        $this->title = trim((string) $this->title);

        if ($this->title === '') {
            $this->setError(Text::_('COM_COURSEMANAGER_ERROR_TITLE_REQUIRED'));

            return false;
        }

        // The article picker sends an empty value or 0 for "none".
        $this->article_id = (int) ($this->article_id ?? 0) ?: null;

        return parent::check();
    }
}
