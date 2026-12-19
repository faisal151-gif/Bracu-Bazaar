<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F6: Offer & Bargaining System.
 */
class Offers extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Offer_model']);
    }

    private function model(): Offer_model
    {
        $this->load->model('Offer_model');
        return $this->Offer_model;
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['f6_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        if (!isset($_SESSION['f6_flash']) || !is_array($_SESSION['f6_flash'])) {
            return null;
        }
        $flash = $_SESSION['f6_flash'];
        unset($_SESSION['f6_flash']);
        return $flash;
    }

    private function actorName(Offer_model $model, int $userId): string
    {
        $sessionName = isset($_SESSION['user_name']) && is_string($_SESSION['user_name']) ? trim($_SESSION['user_name']) : '';
        return $sessionName !== '' ? $sessionName : $model->userName($userId);
    }

    public function index(): void
    {
        $this->requireAuth();
        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();

        $received = $model->receivedForSeller($uid);
        $sent = $model->sentByBuyer($uid);

        $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? trim($_GET['tab']) : '';
        if (!in_array($tab, ['received', 'sent'], true)) {
            $tab = (empty($received) && !empty($sent)) ? 'sent' : 'received';
        }

        $viewOfferId = isset($_GET['offer_id']) ? (int)$_GET['offer_id'] : 0;
        $viewOffer = null;
        $offerRounds = [];
        if ($viewOfferId > 0) {
            $viewOffer = $model->findForParticipant($viewOfferId, $uid);
            if ($viewOffer !== null) {
                $offerRounds = $model->roundsForOffer($viewOfferId);
            }
        }

        $makeOfferItem = null;
        $requestedItemId = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;
        $action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
        if ($requestedItemId > 0 && ($action === 'new' || $action === '')) {
            $candidate = $model->findItemWithSeller($requestedItemId);
            if ($candidate !== null) {
                $makeOfferItem = $candidate;
            }
        }

        $this->renderView('offers/index', [
            'title' => 'F6 - Offer & Bargaining System',
            'uid' => $uid,
            'tab' => $tab,
            'received' => $received,
            'sent' => $sent,
            'pendingCount' => $model->pendingCountForUser($uid),
            'viewOffer' => $viewOffer,
            'offerRounds' => $offerRounds,
            'makeOfferItem' => $makeOfferItem,
            'availableItems' => $model->availableSellItemsForBuyer($uid),
            'maxRounds' => Offer_model::MAX_OFFER_ROUNDS,
            'flash' => $this->pullFlash(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f6');
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();
        $itemId = (int)($_POST['item_id'] ?? 0);
        $rawPrice = trim((string)($_POST['price'] ?? ''));
        $note = trim((string)($_POST['note'] ?? ''));

        $item = $itemId > 0 ? $model->findItemWithSeller($itemId) : null;
        if ($item === null) {
            $this->setFlash('danger', 'Item not found.');
            $this->redirectTo('/f6');
        }
        if ((int)$item['user_id'] === $uid) {
            $this->setFlash('danger', 'You cannot make an offer on your own listing.');
            $this->redirectTo('/f6');
        }
        if ($item['moderation'] !== 'visible') {
            $this->setFlash('danger', 'This listing is under moderation and is not available.');
            $this->redirectTo('/f6');
        }
        if ($item['status'] !== 'available' || $item['listing_type'] !== 'sell') {
            $this->setFlash('danger', 'This item is not currently available for price offers.');
            $this->redirectTo('/f6');
        }
        if (!is_numeric($rawPrice) || (float)$rawPrice <= 0 || (float)$rawPrice > 99999999) {
            $this->setFlash('danger', 'Please enter a valid offer price in Taka.');
            $this->redirectTo('/f6?action=new&item_id=' . $itemId);
        }
        if (strlen($note) > 255) {
            $this->setFlash('danger', 'Note must be 255 characters or fewer.');
            $this->redirectTo('/f6?action=new&item_id=' . $itemId);
        }

        $existing = $model->findOpenOffer($itemId, $uid);
        if ($existing !== null) {
            $this->setFlash('info', 'You already have an open offer for this item. Opening your negotiation thread.');
            $this->redirectTo('/f6?offer_id=' . (int)$existing['id']);
        }

        $price = round((float)$rawPrice, 2);
        $sellerId = (int)$item['user_id'];
        $offerId = $model->createOffer($itemId, $uid, $sellerId, $price, $note);

        $actor = $this->actorName($model, $uid);
        $model->notify(
            $sellerId,
            $itemId,
            'New offer of Tk ' . number_format($price, 0) . " on '" . $item['title'] . "' from " . $actor . '.'
        );

        $this->setFlash('success', 'Your offer of Tk ' . number_format($price, 0) . ' was sent to the seller!');
        $this->redirectTo('/f6?offer_id=' . $offerId);
    }

    public function accept(int $offerId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f6?offer_id=' . $offerId);
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();
        $offer = $model->findForParticipant($offerId, $uid);

        if ($offer === null || $offer['status'] !== 'open') {
            $this->setFlash('danger', 'Offer not found or no longer open.');
            $this->redirectTo('/f6');
        }

        $canAccept = ($offer['last_offer_by'] === 'buyer' && (int)$offer['seller_id'] === $uid)
                  || ($offer['last_offer_by'] === 'seller' && (int)$offer['buyer_id'] === $uid);

        if (!$canAccept) {
            $this->setFlash('danger', 'It is not your turn to accept this offer.');
            $this->redirectTo('/f6?offer_id=' . $offerId);
        }

        $agreedPrice = (float)$offer['current_price'];
        $itemId = (int)$offer['item_id'];
        $item = $model->findItemWithSeller($itemId);
        if ($item['moderation'] !== 'visible') {
            $this->setFlash('danger', 'This listing is under moderation and is not available.');
            $this->redirectTo('/f6');
        }
        $model->acceptOffer($offerId, $uid, $itemId, $agreedPrice);

        $otherId = ($uid === (int)$offer['seller_id']) ? (int)$offer['buyer_id'] : (int)$offer['seller_id'];
        $model->notify(
            $otherId,
            $itemId,
            'Your negotiated price of Tk ' . number_format($agreedPrice, 0) . " for '" . $offer['title'] . "' was ACCEPTED! Please schedule a campus meetup.",
            true
        );

        $this->setFlash('success', 'Offer accepted! Item is now reserved. You can now schedule a campus meetup to complete the deal.');
        $this->redirectTo('/f6?offer_id=' . $offerId);
    }

    public function counter(int $offerId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f6?offer_id=' . $offerId);
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();
        $offer = $model->findForParticipant($offerId, $uid);

        if ($offer === null || $offer['status'] !== 'open') {
            $this->setFlash('danger', 'Offer not found or not open.');
            $this->redirectTo('/f6');
        }

        $isMyTurn = ($offer['last_offer_by'] === 'buyer' && (int)$offer['seller_id'] === $uid)
                 || ($offer['last_offer_by'] === 'seller' && (int)$offer['buyer_id'] === $uid);
        if (!$isMyTurn) {
            $this->setFlash('danger', 'Please wait for the other party to respond before sending another counter-offer.');
            $this->redirectTo('/f6?offer_id=' . $offerId);
        }

        if ($model->roundCount($offerId) >= Offer_model::MAX_OFFER_ROUNDS) {
            $this->setFlash('danger', 'Maximum bargaining moves (' . Offer_model::MAX_OFFER_ROUNDS . ') reached. Please accept, reject, or chat directly.');
            $this->redirectTo('/f6?offer_id=' . $offerId);
        }

        $rawPrice = trim((string)($_POST['counter_price'] ?? ''));
        $note = trim((string)($_POST['note'] ?? ''));

        if (!is_numeric($rawPrice) || (float)$rawPrice <= 0 || (float)$rawPrice > 99999999) {
            $this->setFlash('danger', 'Please enter a valid counter-offer price in Taka.');
            $this->redirectTo('/f6?offer_id=' . $offerId);
        }
        if (strlen($note) > 255) {
            $this->setFlash('danger', 'Note must be 255 characters or fewer.');
            $this->redirectTo('/f6?offer_id=' . $offerId);
        }

        $counterPrice = round((float)$rawPrice, 2);
        $isSeller = ($uid === (int)$offer['seller_id']);
        $newLastBy = $isSeller ? 'seller' : 'buyer';
        $otherId = $isSeller ? (int)$offer['buyer_id'] : (int)$offer['seller_id'];

        $model->counterOffer($offerId, $uid, $counterPrice, $note, $newLastBy);

        $actor = $this->actorName($model, $uid);
        $model->notify(
            $otherId,
            (int)$offer['item_id'],
            'Counter-offer of Tk ' . number_format($counterPrice, 0) . " received on '" . $offer['title'] . "' from " . $actor . '.'
        );

        $this->setFlash('success', 'Counter-offer of Tk ' . number_format($counterPrice, 0) . ' submitted!');
        $this->redirectTo('/f6?offer_id=' . $offerId);
    }

    public function reject(int $offerId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f6?offer_id=' . $offerId);
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();
        $offer = $model->findForParticipant($offerId, $uid);

        if ($offer === null || $offer['status'] !== 'open') {
            $this->setFlash('danger', 'Offer not found or already closed.');
            $this->redirectTo('/f6');
        }

        $note = trim((string)($_POST['note'] ?? 'Offer declined.'));
        $model->rejectOffer($offerId, $uid, (float)$offer['current_price'], $note);

        $otherId = ($uid === (int)$offer['seller_id']) ? (int)$offer['buyer_id'] : (int)$offer['seller_id'];
        $model->notify($otherId, (int)$offer['item_id'], "Offer on '" . $offer['title'] . "' was declined.");

        $this->setFlash('info', 'Offer marked as rejected.');
        $this->redirectTo('/f6?offer_id=' . $offerId);
    }

    public function withdraw(int $offerId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f6?offer_id=' . $offerId);
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();
        $offer = $model->findForParticipant($offerId, $uid);

        if ($offer === null || (int)$offer['buyer_id'] !== $uid || $offer['status'] !== 'open') {
            $this->setFlash('danger', 'Offer cannot be withdrawn.');
            $this->redirectTo('/f6');
        }

        $model->withdrawOffer($offerId, $uid, (float)$offer['current_price']);
        $this->setFlash('info', 'You withdrew your offer.');
        $this->redirectTo('/f6?tab=sent');
    }
}
