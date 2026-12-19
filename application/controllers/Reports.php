<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F17: Report & Flag System.
 */
class Reports extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->requireAuth();
        $this->load->model(['Report_model', 'Moderation_model', 'User_model']);
    }

    /** My reports, plus the report form when opened with ?item_id= or ?user_id=. */
    public function index(): void
    {
        $this->renderView('reports/index', [
            'title' => 'F17 - Report & Flag System',
            'target' => $this->target((int)$this->queryText('item_id'), (int)$this->queryText('user_id')),
            'reasons' => Report_model::REASONS,
            'reports' => $this->Report_model->submittedBy($this->currentUserId()),
            'flash' => $this->takeFlash(),
        ]);
    }

    public function create(): void
    {
        $userId = $this->currentUserId();
        $target = $this->target((int)$this->postText('item_id'), (int)$this->postText('user_id'));
        $reason = $this->postText('reason');
        $details = $this->postText('details');

        $error = null;
        if ($target === null) {
            $error = 'That listing or student was not found.';
        } elseif ($target['user_id'] === $userId) {
            $error = 'You cannot report yourself or your own listing.';
        } elseif (!in_array($reason, Report_model::REASONS, true)) {
            $error = 'Choose a reason.';
        } elseif ($reason === 'Other' && $details === '') {
            $error = 'Describe the problem when you choose "Other".';
        } elseif (mb_strlen($details) > 2000) {
            $error = 'Details must be 2000 characters or fewer.';
        } elseif ($this->Report_model->hasActiveReport($userId, $target['item_id'], $target['user_id'])) {
            $error = 'You already reported this. An administrator will review it.';
        }
        if ($error !== null) {
            $this->backTo('f17', 'danger', $error);
        }

        $this->Report_model->create($userId, $target['item_id'], $target['user_id'], $reason, $details);
        if ($target['item_id'] !== null) {
            $this->Moderation_model->autoHide($target['item_id']);
        }
        $this->backTo('f17', 'success', 'Report sent. You can follow its status below.');
    }

    /** What is being reported: a visible listing (and its owner) or a student. Null when it does not exist. */
    private function target(int $itemId, int $userId): ?array
    {
        if ($itemId > 0) {
            $item = $this->Moderation_model->findItem($itemId);
            return $item !== null && $item['moderation'] === 'visible'
                ? ['item_id' => $itemId, 'user_id' => (int)$item['user_id'], 'label' => 'Listing: ' . $item['title']]
                : null;
        }
        $user = $userId > 0 ? $this->User_model->findById($userId) : null;
        return $user !== null
            ? ['item_id' => null, 'user_id' => $userId, 'label' => 'Student: ' . $user['full_name']]
            : null;
    }
}
