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

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;

/**
 * Shared behaviour of the component tables: audit columns and empty strings → NULL.
 */
abstract class AbstractTable extends Table
{
    /**
     * Columns that must be stored as NULL when empty.
     *
     * @var list<string>
     */
    protected array $nullableColumns = [];

    public function check(): bool
    {
        foreach ($this->nullableColumns as $column) {
            if (property_exists($this, $column) && ($this->$column === '' || $this->$column === null)) {
                $this->$column = null;
            }
        }

        return parent::check();
    }

    public function store($updateNulls = true): bool
    {
        $now    = Factory::getDate()->toSql();
        $userId = (int) Factory::getApplication()->getIdentity()?->id;

        if (empty($this->id)) {
            if (property_exists($this, 'created') && empty($this->created)) {
                $this->created = $now;
            }

            if (property_exists($this, 'created_by') && empty($this->created_by)) {
                $this->created_by = $userId;
            }
        } else {
            if (property_exists($this, 'modified')) {
                $this->modified = $now;
            }

            if (property_exists($this, 'modified_by')) {
                $this->modified_by = $userId;
            }
        }

        return parent::store($updateNulls);
    }
}
