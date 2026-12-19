<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F17: Report & Flag System.
 */
class Report_model extends Table_model
{
    protected const TABLE = 'reports';

    public const REASONS = [
        'Scam or fraud', 'Prohibited item', 'Fake listing', 'Misleading information', 'Harassment or abuse', 'Other',
    ];

    /** A listing is hidden automatically once this many different students have an active report on it. */
    public const AUTO_HIDE_COUNT = 3;

    /** Reports an administrator has not decided yet. */
    public const ACTIVE = ['open', 'reviewing'];

    public function find(int $id): ?array
    {
        return $this->db->get_where('reports', ['id' => $id])->row_array();
    }

    public function create(int $reporterId, ?int $itemId, int $reportedUserId, string $reason, string $details): void
    {
        $this->db->insert('reports', [
            'reporter_id' => $reporterId,
            'item_id' => $itemId,
            'reported_user_id' => $reportedUserId,
            'reason' => $reason,
            'details' => $details !== '' ? $details : null,
        ]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->db->update('reports', ['status' => $status], ['id' => $id]);
    }

    public function hasActiveReport(int $reporterId, ?int $itemId, int $reportedUserId): bool
    {
        $target = $itemId !== null
            ? ['item_id' => $itemId]
            : ['reported_user_id' => $reportedUserId, 'item_id' => null];
        return $this->db->where('reporter_id', $reporterId)
            ->where($target)
            ->where_in('status', self::ACTIVE)
            ->count_all_results('reports') > 0;
    }

    /** Number of different students with an active report on this listing. */
    public function activeReporterCount(int $itemId): int
    {
        $row = $this->query(
            "SELECT COUNT(DISTINCT reporter_id) AS c FROM reports
             WHERE item_id = :item_id AND status IN ('open', 'reviewing')",
            ['item_id' => $itemId]
        )->fetch();
        return (int)$row['c'];
    }

    /** Active reports about one listing. */
    public function activeForItem(int $itemId): array
    {
        return $this->db->where('item_id', $itemId)->where_in('status', self::ACTIVE)->get('reports')->result_array();
    }

    public function submittedBy(int $userId): array
    {
        return $this->query(
            'SELECT r.*, i.title AS item_title, u.full_name AS reported_name
             FROM reports r
             LEFT JOIN items i ON i.id = r.item_id
             LEFT JOIN users u ON u.id = r.reported_user_id
             WHERE r.reporter_id = :user_id
             ORDER BY r.created_at DESC, r.id DESC',
            ['user_id' => $userId]
        )->fetchAll();
    }

    /** F18: the moderation queue. $status is "active" or one report status. */
    public function queue(string $status): array
    {
        return $this->db
            ->select('r.*, reporter.full_name AS reporter_name, i.title AS item_title, i.moderation')
            ->select('target.full_name AS reported_name, target.account_status, target.warning_count, target.role AS reported_role')
            ->from('reports r')
            ->join('users reporter', 'reporter.id = r.reporter_id')
            ->join('items i', 'i.id = r.item_id', 'left')
            ->join('users target', 'target.id = r.reported_user_id', 'left')
            ->where_in('r.status', $status === 'active' ? self::ACTIVE : [$status])
            ->order_by('r.created_at DESC, r.id DESC')
            ->get()->result_array();
    }
}
