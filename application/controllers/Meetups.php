<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F8: Campus Meetup Scheduler.
 */
class Meetups extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Site_list_model', 'Meetup_model']);
    }

    private function model(): Meetup_model
    {
        $this->load->model('Meetup_model');
        return $this->Meetup_model;
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['f8_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        if (!isset($_SESSION['f8_flash']) || !is_array($_SESSION['f8_flash'])) {
            return null;
        }
        $flash = $_SESSION['f8_flash'];
        unset($_SESSION['f8_flash']);
        return $flash;
    }

    private function actorName(Meetup_model $model, int $userId): string
    {
        $sessionName = isset($_SESSION['user_name']) && is_string($_SESSION['user_name']) ? trim($_SESSION['user_name']) : '';
        return $sessionName !== '' ? $sessionName : $model->userName($userId);
    }

    private function validDate(string $value): bool
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    private function normaliseTime(string $value): ?string
    {
        foreach (['H:i:s', 'H:i'] as $fmt) {
            $t = \DateTime::createFromFormat('!' . $fmt, $value);
            if ($t !== false && $t->format($fmt) === $value) {
                return $t->format('H:i:s');
            }
        }
        return null;
    }

    public function index(): void
    {
        $this->requireAuth();
        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();

        $activeMeetups = $model->forUser($uid, 'active');
        $pastMeetups = $model->forUser($uid, 'past');

        $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? trim($_GET['tab']) : '';
        if (!in_array($tab, ['active', 'past'], true)) {
            $tab = (empty($activeMeetups) && !empty($pastMeetups)) ? 'past' : 'active';
        }

        $proposeItem = null;
        $proposeBuyer = null;
        $proposeSeller = null;

        $action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
        $itemId = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;
        if (($action === 'propose' || $action === '') && $itemId > 0) {
            $candidate = $model->findItemWithSeller($itemId);
            if ($candidate !== null) {
                $sellerId = (int)$candidate['user_id'];
                $buyerId = ($uid === $sellerId)
                    ? (isset($_GET['buyer_id']) ? (int)$_GET['buyer_id'] : 0)
                    : $uid;
                if ($buyerId > 0 && $buyerId !== $sellerId) {
                    $buyerUser = $model->findUser($buyerId);
                    $sellerUser = $model->findUser($sellerId);
                    if ($buyerUser !== null && $sellerUser !== null) {
                        $proposeItem = $candidate;
                        $proposeBuyer = $buyerUser;
                        $proposeSeller = $sellerUser;
                    }
                }
            }
        }

        $this->renderView('meetups/index', [
            'title' => 'F8 - Campus Meetup Scheduler',
            'uid' => $uid,
            'tab' => $tab,
            'activeMeetups' => $activeMeetups,
            'pastMeetups' => $pastMeetups,
            'pendingCount' => $model->pendingCountForUser($uid),
            'safeLocations' => $this->Site_list_model->names('meetup_spots'),
            'proposeItem' => $proposeItem,
            'proposeBuyer' => $proposeBuyer,
            'proposeSeller' => $proposeSeller,
            'proposableDeals' => $model->proposableDealsForUser($uid),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function propose(): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f8');
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();

        $itemId = (int)($_POST['item_id'] ?? 0);
        $buyerId = (int)($_POST['buyer_id'] ?? 0);
        if (($itemId < 1 || $buyerId < 1) && !empty($_POST['deal_pair']) && is_string($_POST['deal_pair'])) {
            $parts = explode(':', $_POST['deal_pair']);
            if (count($parts) === 2) {
                $itemId = (int)$parts[0];
                $buyerId = (int)$parts[1];
            }
        }

        $location = trim((string)($_POST['location'] ?? ''));
        $meetupDate = trim((string)($_POST['meetup_date'] ?? ''));
        $rawTime = trim((string)($_POST['meetup_time'] ?? ''));
        $meetupTime = $this->normaliseTime($rawTime);
        $note = trim((string)($_POST['note'] ?? ''));

        $item = $itemId > 0 ? $model->findItemWithSeller($itemId) : null;
        if ($item === null) {
            $this->setFlash('danger', 'Item listing not found.');
            $this->redirectTo('/f8');
        }

        $sellerId = (int)$item['user_id'];
        if ($buyerId < 1 || $buyerId === $sellerId || ($uid !== $buyerId && $uid !== $sellerId) || $model->findUser($buyerId) === null) {
            $this->setFlash('danger', 'Invalid buyer/seller selection for meetup.');
            $this->redirectTo('/f8');
        }
        if ($item['moderation'] !== 'visible') {
            $this->setFlash('danger', 'This listing is under moderation and is not available.');
            $this->redirectTo('/f8');
        }
        if ($item['status'] === 'sold') {
            $this->setFlash('danger', 'This item has already been marked as sold.');
            $this->redirectTo('/f8');
        }
        if (!in_array($location, $this->Site_list_model->names('meetup_spots'), true)) {
            $this->setFlash('danger', 'Please choose a designated BRACU campus safe spot.');
            $this->redirectTo('/f8?action=propose&item_id=' . $itemId . '&buyer_id=' . $buyerId);
        }
        if (!$this->validDate($meetupDate) || $meetupDate < date('Y-m-d')) {
            $this->setFlash('danger', 'Meetup date must be today or a future date.');
            $this->redirectTo('/f8?action=propose&item_id=' . $itemId . '&buyer_id=' . $buyerId);
        }
        if ($meetupTime === null) {
            $this->setFlash('danger', 'Please specify a valid meetup time.');
            $this->redirectTo('/f8?action=propose&item_id=' . $itemId . '&buyer_id=' . $buyerId);
        }
        if (strlen($note) > 255) {
            $this->setFlash('danger', 'Handover note must be 255 characters or fewer.');
            $this->redirectTo('/f8?action=propose&item_id=' . $itemId . '&buyer_id=' . $buyerId);
        }
        if ($model->hasActiveMeetup($itemId, $buyerId)) {
            $this->setFlash('info', 'There is already an active or confirmed meetup for this item. You can confirm or reschedule it below.');
            $this->redirectTo('/f8?tab=active');
        }

        $model->propose($itemId, $buyerId, $sellerId, $uid, $location, $meetupDate, $meetupTime, $note);

        $otherId = ($uid === $buyerId) ? $sellerId : $buyerId;
        $actor = $this->actorName($model, $uid);
        $model->notify(
            $otherId,
            $itemId,
            $actor . ' proposed a campus meetup at ' . $location . ' on '
            . date('d M', strtotime($meetupDate)) . ' at ' . date('h:i A', strtotime($meetupTime)) . '.'
        );

        $this->setFlash('success', 'Campus meetup proposal sent! Waiting for confirmation.');
        $this->redirectTo('/f8?tab=active');
    }

    public function confirm(int $meetupId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f8');
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();
        $meetup = $model->findForParticipant($meetupId, $uid);

        if ($meetup === null || $meetup['status'] !== 'proposed') {
            $this->setFlash('danger', 'Proposal not found or no longer awaiting confirmation.');
            $this->redirectTo('/f8');
        }
        if ((int)$meetup['proposed_by'] === $uid) {
            $this->setFlash('danger', 'You cannot confirm a proposal that you sent yourself.');
            $this->redirectTo('/f8?tab=active');
        }

        $model->confirm($meetupId);

        $actor = $this->actorName($model, $uid);
        $model->notify(
            (int)$meetup['proposed_by'],
            (int)$meetup['item_id'],
            'Campus meetup CONFIRMED by ' . $actor . ' at ' . $meetup['location'] . ' on '
            . date('d M', strtotime((string)$meetup['meetup_date'])) . ' at '
            . date('h:i A', strtotime((string)$meetup['meetup_time'])) . '. Please bring cash.'
        );

        $this->setFlash('success', 'Meetup confirmed! See you on campus at ' . $meetup['location'] . '.');
        $this->redirectTo('/f8?tab=active');
    }

    public function reschedule(int $meetupId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f8');
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();
        $meetup = $model->findForParticipant($meetupId, $uid);

        if ($meetup === null || !in_array($meetup['status'], ['proposed', 'confirmed'], true)) {
            $this->setFlash('danger', 'Active meetup not found.');
            $this->redirectTo('/f8');
        }

        $location = trim((string)($_POST['location'] ?? ''));
        $newDate = trim((string)($_POST['meetup_date'] ?? ''));
        $rawTime = trim((string)($_POST['meetup_time'] ?? ''));
        $newTime = $this->normaliseTime($rawTime);
        $note = trim((string)($_POST['note'] ?? ''));

        if (!in_array($location, $this->Site_list_model->names('meetup_spots'), true)) {
            $this->setFlash('danger', 'Please select a designated campus safe spot.');
            $this->redirectTo('/f8?tab=active');
        }
        if (!$this->validDate($newDate) || $newDate < date('Y-m-d')) {
            $this->setFlash('danger', 'Rescheduled date cannot be in the past.');
            $this->redirectTo('/f8?tab=active');
        }
        if ($newTime === null) {
            $this->setFlash('danger', 'Please enter a valid rescheduled time.');
            $this->redirectTo('/f8?tab=active');
        }
        if (strlen($note) > 255) {
            $this->setFlash('danger', 'Note must be 255 characters or fewer.');
            $this->redirectTo('/f8?tab=active');
        }

        $model->reschedule($meetupId, $uid, $location, $newDate, $newTime, $note);

        $otherId = ($uid === (int)$meetup['buyer_id']) ? (int)$meetup['seller_id'] : (int)$meetup['buyer_id'];
        $actor = $this->actorName($model, $uid);
        $model->notify(
            $otherId,
            (int)$meetup['item_id'],
            $actor . ' rescheduled the campus meetup to ' . $location . ' on '
            . date('d M', strtotime($newDate)) . ' at ' . date('h:i A', strtotime($newTime)) . '.'
        );

        $this->setFlash('success', 'Rescheduled meetup proposal sent!');
        $this->redirectTo('/f8?tab=active');
    }

    public function decline(int $meetupId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f8');
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();
        $meetup = $model->findForParticipant($meetupId, $uid);

        if ($meetup === null || $meetup['status'] !== 'proposed') {
            $this->setFlash('danger', 'Meetup proposal is no longer open.');
            $this->redirectTo('/f8');
        }

        $model->setStatus($meetupId, 'declined');
        $actor = $this->actorName($model, $uid);
        $model->notify(
            (int)$meetup['proposed_by'],
            (int)$meetup['item_id'],
            'Campus meetup proposal was declined by ' . $actor . '.'
        );

        $this->setFlash('info', 'Meetup proposal declined.');
        $this->redirectTo('/f8?tab=past');
    }

    public function cancel(int $meetupId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f8');
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();
        $meetup = $model->findForParticipant($meetupId, $uid);

        if ($meetup === null || !in_array($meetup['status'], ['proposed', 'confirmed'], true)) {
            $this->setFlash('danger', 'Meetup cannot be cancelled.');
            $this->redirectTo('/f8');
        }

        $model->setStatus($meetupId, 'cancelled');
        $otherId = ($uid === (int)$meetup['buyer_id']) ? (int)$meetup['seller_id'] : (int)$meetup['buyer_id'];
        $actor = $this->actorName($model, $uid);
        $model->notify($otherId, (int)$meetup['item_id'], 'Campus meetup for \'' . $meetup['item_title'] . '\' was cancelled by ' . $actor . '.');

        $this->setFlash('info', 'Meetup cancelled.');
        $this->redirectTo('/f8?tab=past');
    }
}
