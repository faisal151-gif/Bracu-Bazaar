<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F10: Transaction History & Official Digital Receipts.
 */
class Transactions extends MY_Controller
{
    private const NOT_AGREED = 'This deal is not agreed yet. The buyer and the seller need an accepted offer or a confirmed meetup first.';

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Transaction_model']);
    }

    private function model(): Transaction_model
    {
        $this->load->model('Transaction_model');
        return $this->Transaction_model;
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['f10_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        if (!isset($_SESSION['f10_flash']) || !is_array($_SESSION['f10_flash'])) {
            return null;
        }
        $flash = $_SESSION['f10_flash'];
        unset($_SESSION['f10_flash']);
        return $flash;
    }

    public function index(): void
    {
        $this->requireAuth();
        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();

        $purchases = $model->purchasesForBuyer($uid);
        $sales = $model->salesForSeller($uid);
        $stats = $model->statsForUser($uid);

        $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? trim($_GET['tab']) : '';
        if (!in_array($tab, ['purchases', 'sales'], true)) {
            $tab = (empty($purchases) && !empty($sales)) ? 'sales' : 'purchases';
        }

        $dealItem = null;
        $dealBuyer = null;
        $dealSeller = null;
        $prePrice = 0.0;
        $preLocation = 'UB2 Ground Floor Plaza';
        $flash = $this->pullFlash();

        $action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
        $itemId = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;
        if ($action === 'create' && $itemId > 0) {
            $candidate = $model->findItem($itemId);
            if ($candidate !== null) {
                $sellerId = (int)$candidate['user_id'];
                $buyerId = isset($_GET['buyer_id']) ? (int)$_GET['buyer_id'] : 0;
                if ($buyerId === 0 && $uid !== $sellerId) {
                    $buyerId = $uid;
                }
                if ($buyerId > 0 && $buyerId !== $sellerId && ($uid === $sellerId || $uid === $buyerId)) {
                    $seller = $model->findUser($sellerId);
                    $buyer = $model->findUser($buyerId);
                    $agreement = $model->agreement($itemId, $buyerId, $sellerId);
                    if ($agreement === null) {
                        $flash = $flash ?? ['type' => 'warning', 'message' => self::NOT_AGREED];
                    } elseif ($seller !== null && $buyer !== null) {
                        $dealItem = $candidate;
                        $dealSeller = $seller;
                        $dealBuyer = $buyer;
                        $prePrice = $agreement['price'] ?? (float)$candidate['price'];
                        if (isset($_GET['location']) && is_string($_GET['location']) && trim($_GET['location']) !== '') {
                            $preLocation = substr(trim($_GET['location']), 0, 120);
                        }
                    }
                }
            }
        }

        $this->renderView('transactions/index', [
            'title' => 'F10 - Transaction History & Digital Receipts',
            'uid' => $uid,
            'tab' => $tab,
            'purchases' => $purchases,
            'sales' => $sales,
            'stats' => $stats,
            'dealItem' => $dealItem,
            'dealBuyer' => $dealBuyer,
            'dealSeller' => $dealSeller,
            'prePrice' => $prePrice,
            'preLocation' => $preLocation,
            'completableDeals' => $model->completableDealsForUser($uid),
            'flash' => $flash,
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f10');
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();

        $itemId = (int)($_POST['item_id'] ?? 0);
        $buyerId = (int)($_POST['buyer_id'] ?? 0);
        $rawPrice = trim((string)($_POST['final_price'] ?? '0'));
        $location = trim((string)($_POST['location'] ?? 'BRACU Campus Safe Spot'));
        $note = trim((string)($_POST['note'] ?? ''));

        $item = $itemId > 0 ? $model->findItem($itemId) : null;
        if ($item === null) {
            $this->setFlash('danger', 'Item not found.');
            $this->redirectTo('/f10');
        }
        if ($item['moderation'] !== 'visible') {
            $this->setFlash('danger', 'This listing is under moderation and is not available.');
            $this->redirectTo('/f10');
        }

        $sellerId = (int)$item['user_id'];
        if (($uid !== $sellerId && $uid !== $buyerId) || $buyerId < 1 || $buyerId === $sellerId || $model->findUser($buyerId) === null) {
            $this->setFlash('danger', 'Unauthorized deal completion.');
            $this->redirectTo('/f10');
        }

        $existing = $model->findByItemId($itemId);
        if ($existing !== null) {
            $this->setFlash('info', 'A verified digital receipt has already been issued for this item.');
            $this->redirectTo('/f10/receipt?receipt_no=' . urlencode((string)$existing['receipt_no']));
        }

        $agreement = $model->agreement($itemId, $buyerId, $sellerId);
        if ($agreement === null) {
            $this->setFlash('danger', self::NOT_AGREED);
            $this->redirectTo('/f10');
        }
        if ($uid === $buyerId) {
            // only the seller may record a different amount than the agreed or listed price
            $rawPrice = (string)($agreement['price'] ?? $item['price']);
        }
        if (!is_numeric($rawPrice) || (float)$rawPrice < 0 || (float)$rawPrice > 99999999) {
            $this->setFlash('danger', 'Please enter a valid final cash amount.');
            $this->redirectTo('/f10?action=create&item_id=' . $itemId . '&buyer_id=' . $buyerId);
        }
        if ($location === '' || strlen($location) > 120) {
            $this->setFlash('danger', 'Campus handover location is required (max 120 characters).');
            $this->redirectTo('/f10?action=create&item_id=' . $itemId . '&buyer_id=' . $buyerId);
        }
        if (strlen($note) > 255) {
            $this->setFlash('danger', 'Handover note must be 255 characters or fewer.');
            $this->redirectTo('/f10?action=create&item_id=' . $itemId . '&buyer_id=' . $buyerId);
        }

        $finalPrice = round((float)$rawPrice, 2);
        $receiptNo = $model->recordTransaction($item, $buyerId, $finalPrice, $location, $note, $agreement['offer_id'], $agreement['meetup_id']);

        $msg = "Deal completed for '" . $item['title'] . "'! Digital Receipt #" . $receiptNo . ' issued.';
        $model->notify($sellerId, $itemId, $msg);
        $model->notify($buyerId, $itemId, $msg);

        $this->setFlash('success', 'Deal recorded successfully! Official digital receipt generated.');
        $this->redirectTo('/f10/receipt?receipt_no=' . urlencode($receiptNo));
    }

    public function receipt(): void
    {
        $receiptNo = isset($_GET['receipt_no']) && is_string($_GET['receipt_no']) ? trim($_GET['receipt_no']) : '';
        $this->renderReceipt($receiptNo);
    }

    public function receiptByNo(string $receiptNo): void
    {
        $this->renderReceipt(trim($receiptNo));
    }

    private function renderReceipt(string $receiptNo): void
    {
        $this->requireAuth();
        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();

        $tx = $receiptNo !== '' ? $model->findByReceiptNo($receiptNo) : null;
        if ($tx === null) {
            http_response_code(404);
            $this->renderView('transactions/receipt', [
                'title' => 'Receipt Not Found',
                'tx' => null,
                'receiptNo' => $receiptNo,
                'accessDenied' => false,
                'typeLabels' => Transaction_model::LISTING_TYPE_LABELS,
                'flash' => $this->pullFlash(),
            ]);
            return;
        }

        $viewer = $model->findUser($uid);
        $isParty = ($uid === (int)$tx['buyer_id'] || $uid === (int)$tx['seller_id']);
        $isAdmin = ($viewer !== null && ($viewer['role'] ?? '') === 'admin');

        if (!$isParty && !$isAdmin) {
            http_response_code(403);
            $this->renderView('transactions/receipt', [
                'title' => 'Receipt Access Restricted',
                'tx' => null,
                'receiptNo' => $receiptNo,
                'accessDenied' => true,
                'typeLabels' => Transaction_model::LISTING_TYPE_LABELS,
                'flash' => $this->pullFlash(),
            ]);
            return;
        }

        $this->renderView('transactions/receipt', [
            'title' => 'Receipt ' . $tx['receipt_no'],
            'tx' => $tx,
            'receiptNo' => $receiptNo,
            'accessDenied' => false,
            'typeLabels' => Transaction_model::LISTING_TYPE_LABELS,
            'flash' => $this->pullFlash(),
        ]);
    }
}
