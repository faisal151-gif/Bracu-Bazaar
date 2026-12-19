<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F18: audit trail of everything administrators do.
 */
class Admin_log_model extends Table_model
{
    protected const TABLE = 'admin_logs';

    public function record(int $adminId, string $action, string $details, ?int $reportId = null): void
    {
        $this->db->insert('admin_logs', [
            'admin_id' => $adminId,
            'report_id' => $reportId,
            'action' => $action,
            'details' => $details,
        ]);
    }

    public function latest(int $limit = 100): array
    {
        return $this->db->select('admin_logs.*, users.full_name AS admin_name')
            ->join('users', 'users.id = admin_logs.admin_id')
            ->order_by('admin_logs.id', 'DESC')
            ->limit($limit)
            ->get('admin_logs')->result_array();
    }
}
