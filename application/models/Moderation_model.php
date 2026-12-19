<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F17/F18: every moderation decision goes through this class, so each one
 * changes the record, writes the audit log and tells the affected student.
 */
class Moderation_model extends MY_Model
{
    public const SUSPENSION_DAYS = [3, 7, 14, 30];
    public const STATES = ['visible' => 'restored', 'hidden' => 'hidden', 'removed' => 'removed'];

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Admin_log_model', 'Notification_model', 'Report_model', 'User_model']);
    }

    // ---------- listings ----------

    public function findItem(int $itemId): ?array
    {
        return $this->db->get_where('items', ['id' => $itemId])->row_array();
    }

    public function listings(string $state, string $keyword): array
    {
        $this->db->select('items.*, users.full_name AS seller_name')
            ->join('users', 'users.id = items.user_id')
            ->where('items.moderation', $state);
        if ($keyword !== '') {
            $this->db->like('items.title', $keyword);
        }
        return $this->db->order_by('items.id', 'DESC')->limit(200)->get('items')->result_array();
    }

    /** Called after a new report; hides the listing once enough students have reported it. */
    public function autoHide(int $itemId): void
    {
        $item = $this->findItem($itemId);
        if ($item === null || $item['moderation'] !== 'visible'
            || $this->Report_model->activeReporterCount($itemId) < Report_model::AUTO_HIDE_COUNT) {
            return;
        }
        $this->setModeration($itemId, 'hidden');
        $this->tell((int)$item['user_id'], "Your listing '{$item['title']}' was hidden after several reports. An administrator will review it.", $itemId);
    }

    /** $state is a key of STATES. */
    public function moderateListing(int $adminId, array $item, string $state, ?int $reportId = null): void
    {
        if ($item['moderation'] === $state) {
            return;
        }
        $text = self::STATES[$state];
        $this->setModeration((int)$item['id'], $state);
        $this->Admin_log_model->record($adminId, "Listing {$text}", "#{$item['id']} {$item['title']}", $reportId);
        $this->tell((int)$item['user_id'], "Your listing '{$item['title']}' was {$text} by an administrator.", (int)$item['id']);
    }

    private function setModeration(int $itemId, string $state): void
    {
        $this->db->update('items', ['moderation' => $state], ['id' => $itemId]);
    }

    // ---------- accounts ----------

    public function warn(int $adminId, array $user, string $note, ?int $reportId = null): void
    {
        $this->updateAccount($user, ['warning_count' => $user['warning_count'] + 1]);
        $this->Admin_log_model->record($adminId, 'User warned', $user['full_name'] . ($note !== '' ? ": {$note}" : ''), $reportId);
        $this->tell((int)$user['id'], 'You received a warning from an administrator.' . ($note !== '' ? " Reason: {$note}" : ''));
    }

    public function suspend(int $adminId, array $user, int $days, string $note, ?int $reportId = null): void
    {
        $until = date('Y-m-d H:i:s', strtotime("+{$days} days"));
        $this->updateAccount($user, ['account_status' => 'suspended', 'suspended_until' => $until]);
        $this->Admin_log_model->record($adminId, 'User suspended', "{$user['full_name']} for {$days} days" . ($note !== '' ? ": {$note}" : ''), $reportId);
        $this->tell((int)$user['id'], "Your account was suspended for {$days} days." . ($note !== '' ? " Reason: {$note}" : ''));
    }

    /** A banned user's visible listings are hidden as well. */
    public function ban(int $adminId, array $user, string $note, ?int $reportId = null): void
    {
        $this->updateAccount($user, ['account_status' => 'banned', 'suspended_until' => null]);
        $this->db->update('items', ['moderation' => 'hidden'], ['user_id' => $user['id'], 'moderation' => 'visible']);
        $this->Admin_log_model->record($adminId, 'User banned', $user['full_name'] . ($note !== '' ? ": {$note}" : ''), $reportId);
    }

    /** Lifts a suspension or ban. After a ban, listings without enough active reports become visible again. */
    public function reinstate(int $adminId, array $user): void
    {
        $this->updateAccount($user, ['account_status' => 'active', 'suspended_until' => null]);
        if ($user['account_status'] === 'banned') {
            $hidden = $this->db->get_where('items', ['user_id' => $user['id'], 'moderation' => 'hidden'])->result_array();
            foreach ($hidden as $item) {
                if ($this->Report_model->activeReporterCount((int)$item['id']) < Report_model::AUTO_HIDE_COUNT) {
                    $this->setModeration((int)$item['id'], 'visible');
                }
            }
        }
        $this->Admin_log_model->record($adminId, 'User reinstated', $user['full_name']);
        $this->tell((int)$user['id'], 'Your account is active again.');
    }

    private function updateAccount(array $user, array $values): void
    {
        $this->db->update('users', $values, ['id' => $user['id']]);
    }

    // ---------- reports ----------

    /** Closes a report and tells the student who sent it. $status: resolved or dismissed. */
    public function closeReport(int $adminId, array $report, string $status): void
    {
        $this->Report_model->setStatus((int)$report['id'], $status);
        $this->Admin_log_model->record($adminId, "Report {$status}", $report['reason'], (int)$report['id']);
        $outcome = $status === 'resolved' ? 'was reviewed and action was taken' : 'was reviewed and no action was needed';
        $this->Notification_model->send((int)$report['reporter_id'], 'report', "Your report #{$report['id']} ({$report['reason']}) {$outcome}.");
    }

    /** Numbers at the top of the moderation panel. */
    public function stats(): array
    {
        return [
            'Active reports' => $this->db->where_in('status', Report_model::ACTIVE)->count_all_results('reports'),
            'Hidden listings' => $this->db->where('moderation', 'hidden')->count_all_results('items'),
            'Suspended or banned' => $this->db->where('account_status !=', 'active')->count_all_results('users'),
            'Students' => $this->db->where('role', 'student')->count_all_results('users'),
        ];
    }

    private function tell(int $userId, string $message, ?int $itemId = null): void
    {
        $this->Notification_model->send($userId, 'account', $message, $itemId);
    }
}
