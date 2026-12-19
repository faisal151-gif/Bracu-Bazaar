<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F18: Admin Moderation Panel. The constructor lets only administrators in.
 */
class Admin extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireAuth();
        if (!$this->isAdmin()) {
            $this->setStatus(403);
            $this->renderView('admin/denied', ['title' => 'Administrator access required']);
            $this->output->_display();
            exit;
        }
        $this->load->model(['Moderation_model', 'Report_model', 'Admin_log_model', 'User_model', 'Site_list_model']);
    }

    // ---------- reports ----------

    public function index(): void
    {
        $status = $this->queryText('status');
        if (!in_array($status, ['resolved', 'dismissed'], true)) {
            $status = 'active';
        }
        $this->renderView('admin/reports', [
            'title' => 'F18 - Admin Moderation Panel',
            'status' => $status,
            'reports' => $this->Report_model->queue($status),
            'days' => Moderation_model::SUSPENSION_DAYS,
            'stats' => $this->Moderation_model->stats(),
            'flash' => $this->takeFlash(),
        ]);
    }

    public function decideReport(int $reportId): void
    {
        $report = $this->Report_model->find($reportId);
        if ($report === null || !in_array($report['status'], Report_model::ACTIVE, true)) {
            $this->backTo('f18', 'danger', 'That report is already closed.');
        }

        $adminId = $this->currentUserId();
        $decision = $this->postText('decision');
        $item = $report['item_id'] ? $this->Moderation_model->findItem((int)$report['item_id']) : null;
        $user = $report['reported_user_id'] ? $this->User_model->findById((int)$report['reported_user_id']) : null;

        if ($decision === 'reviewing') {
            $this->Report_model->setStatus($reportId, 'reviewing');
            $this->Admin_log_model->record($adminId, 'Review started', $report['reason'], $reportId);
            $this->backTo('f18', 'info', "Report #{$reportId} is now under review.");
        }

        if ($decision === 'dismiss') {
            $this->Moderation_model->closeReport($adminId, $report, 'dismissed');
            // the listing comes back once too few active reports are left
            $ownerBanned = $user !== null && $user['account_status'] === 'banned';
            if ($item !== null && $item['moderation'] === 'hidden' && !$ownerBanned
                && $this->Report_model->activeReporterCount((int)$item['id']) < Report_model::AUTO_HIDE_COUNT) {
                $this->Moderation_model->moderateListing($adminId, $item, 'visible', $reportId);
            }
            $this->backTo('f18', 'success', "Report #{$reportId} was dismissed.");
        }

        if ($decision === 'remove_listing') {
            if ($item === null) {
                $this->backTo('f18', 'danger', 'This report is not about an existing listing.');
            }
            $this->Moderation_model->moderateListing($adminId, $item, 'removed', $reportId);
            // one removal settles every active report on the same listing
            foreach ($this->Report_model->activeForItem((int)$item['id']) as $same) {
                $this->Moderation_model->closeReport($adminId, $same, 'resolved');
            }
            $this->backTo('f18', 'success', 'The listing was removed and its reports were resolved.');
        }

        $error = $this->moderateAccount($user, $decision, $reportId);
        if ($error !== null) {
            $this->backTo('f18', 'danger', $error);
        }
        $this->Moderation_model->closeReport($adminId, $report, 'resolved');
        $this->backTo('f18', 'success', "Report #{$reportId} was resolved.");
    }

    // ---------- listings ----------

    public function listings(): void
    {
        $state = $this->queryText('state');
        if (!isset(Moderation_model::STATES[$state])) {
            $state = 'hidden';
        }
        $keyword = $this->queryText('q');
        $this->renderView('admin/listings', [
            'title' => 'F18 - Moderate Listings',
            'state' => $state,
            'keyword' => $keyword,
            'items' => $this->Moderation_model->listings($state, $keyword),
            'flash' => $this->takeFlash(),
        ]);
    }

    public function moderateListing(int $itemId): void
    {
        $item = $this->Moderation_model->findItem($itemId);
        $state = $this->postText('state');
        if ($item === null || !isset(Moderation_model::STATES[$state])) {
            $this->backTo('f18/listings', 'danger', 'Listing not found.');
        }
        $this->Moderation_model->moderateListing($this->currentUserId(), $item, $state);
        $this->backTo('f18/listings?state=' . $state, 'success', "'{$item['title']}' is now {$state}.");
    }

    // ---------- users ----------

    public function users(): void
    {
        $keyword = $this->queryText('q');
        $this->renderView('admin/users', [
            'title' => 'F18 - Moderate Users',
            'keyword' => $keyword,
            'users' => $this->User_model->searchForAdmin($keyword),
            'days' => Moderation_model::SUSPENSION_DAYS,
            'flash' => $this->takeFlash(),
        ]);
    }

    public function moderateUser(int $userId): void
    {
        $user = $this->User_model->findById($userId);
        $error = $this->moderateAccount($user, $this->postText('decision'));
        if ($error !== null) {
            $this->backTo('f18/users', 'danger', $error);
        }
        $this->backTo('f18/users', 'success', "{$user['full_name']}'s account was updated.");
    }

    /** Applies warn, suspend, ban or reinstate. Returns an error message or null. */
    private function moderateAccount(?array $user, string $decision, ?int $reportId = null): ?string
    {
        if ($user === null) {
            return 'That account no longer exists.';
        }
        if ($user['role'] === 'admin') {
            return 'Administrator accounts cannot be moderated here.';
        }

        $adminId = $this->currentUserId();
        $note = mb_substr($this->postText('note'), 0, 150);
        switch ($decision) {
            case 'warn':
                $this->Moderation_model->warn($adminId, $user, $note, $reportId);
                return null;
            case 'suspend':
                $days = (int)$this->postText('days');
                if (!in_array($days, Moderation_model::SUSPENSION_DAYS, true)) {
                    return 'Choose how long the suspension lasts.';
                }
                $this->Moderation_model->suspend($adminId, $user, $days, $note, $reportId);
                return null;
            case 'ban':
                $this->Moderation_model->ban($adminId, $user, $note, $reportId);
                return null;
            case 'reinstate':
                $this->Moderation_model->reinstate($adminId, $user);
                return null;
        }
        return 'Choose an action.';
    }

    // ---------- categories and meetup spots ----------

    public function settings(): void
    {
        $this->renderView('admin/settings', [
            'title' => 'F18 - Categories & Meetup Spots',
            'lists' => [
                'categories' => ['Item categories', $this->Site_list_model->entries('categories')],
                'meetup_spots' => ['Campus meetup spots', $this->Site_list_model->entries('meetup_spots')],
            ],
            'flash' => $this->takeFlash(),
        ]);
    }

    public function addSetting(string $list): void
    {
        $maxLength = $this->maxLength($list);
        $name = $this->postText('name');
        if ($name === '' || mb_strlen($name) > $maxLength) {
            $this->backTo('f18/settings', 'danger', "Enter a name of 1 to {$maxLength} characters.");
        }
        if (!$this->Site_list_model->add($list, $name)) {
            $this->backTo('f18/settings', 'danger', "'{$name}' already exists.");
        }
        $this->Admin_log_model->record($this->currentUserId(), 'Added to ' . $list, $name);
        $this->backTo('f18/settings', 'success', "'{$name}' was added.");
    }

    public function toggleSetting(string $list, int $id): void
    {
        $this->maxLength($list);
        $entry = $this->Site_list_model->find($list, $id);
        if ($entry === null) {
            $this->backTo('f18/settings', 'danger', 'Entry not found.');
        }
        if ($entry['is_active'] && count($this->Site_list_model->names($list)) === 1) {
            $this->backTo('f18/settings', 'danger', 'At least one entry must stay active.');
        }
        $this->Site_list_model->setActive($list, $id, !$entry['is_active']);
        $text = $entry['is_active'] ? 'switched off' : 'switched on';
        $this->Admin_log_model->record($this->currentUserId(), ucfirst($text) . ' in ' . $list, $entry['name']);
        $this->backTo('f18/settings', 'success', "'{$entry['name']}' was {$text}.");
    }

    /** Longest name allowed in this list; unknown lists (edited URLs) are a 404. */
    private function maxLength(string $list): int
    {
        if (!isset(Site_list_model::LISTS[$list])) {
            show_404();
        }
        return Site_list_model::LISTS[$list];
    }

    // ---------- audit log and raw data ----------

    public function logs(): void
    {
        $this->renderView('admin/logs', [
            'title' => 'F18 - Audit Log',
            'logs' => $this->Admin_log_model->latest(),
        ]);
    }

    /** Read-only view of every table. Password hashes are masked in the view. */
    public function data(): void
    {
        $tables = [];
        foreach ($this->db->list_tables() as $table) {
            $tables[$table] = $this->db->get($table)->result_array();
        }
        $this->renderView('admin/dashboard', ['title' => 'Admin Data Dashboard', 'tables' => $tables]);
    }
}
