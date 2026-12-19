<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Adds the Sprint 4 columns and tables to databases created from an older database.sql,
 * so teammates do not have to re-import anything after pulling the new code.
 */
class Schema_model extends MY_Model
{
    public function ensureSprint4(): void
    {
        if ($this->query("SHOW COLUMNS FROM items LIKE 'moderation'")->fetch()) {
            return;
        }
        $sql = preg_replace('/^--.*$/m', '', (string)file_get_contents(FCPATH . 'sprint4_upgrade.sql'));
        foreach (explode(';', $sql) as $statement) {
            if (trim($statement) !== '') {
                $this->pdo->exec($statement);
            }
        }
    }
}
