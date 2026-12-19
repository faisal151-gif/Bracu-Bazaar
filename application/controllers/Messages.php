<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F7: Buyer-Seller Messaging.
 */
class Messages extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Conversation_model', 'Message_model']);
    }

    private function conversations(): Conversation_model
    {
        $this->load->model('Conversation_model');
        return $this->Conversation_model;
    }

    private function messages(): Message_model
    {
        $this->load->model('Message_model');
        return $this->Message_model;
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['f7_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        if (!isset($_SESSION['f7_flash']) || !is_array($_SESSION['f7_flash'])) {
            return null;
        }
        $flash = $_SESSION['f7_flash'];
        unset($_SESSION['f7_flash']);
        return $flash;
    }

    public function index(): void
    {
        $this->requireAuth();
        $uid = (int)$_SESSION['user_id'];
        $convs = $this->conversations();
        $msgs = $this->messages();

        $activeConvId = 0;

        if (isset($_GET['item_id'])) {
            $itemId = (int)$_GET['item_id'];
            $item = $itemId > 0 ? $convs->findItem($itemId) : null;
            if ($item !== null) {
                $sellerId = (int)$item['user_id'];
                if ($uid !== $sellerId) {
                    $activeConvId = $convs->findOrCreate($itemId, $uid, $sellerId);
                } else {
                    $buyerId = isset($_GET['buyer_id']) ? (int)$_GET['buyer_id'] : 0;
                    if ($buyerId > 0 && $buyerId !== $sellerId && $convs->userExists($buyerId)) {
                        $activeConvId = $convs->findOrCreate($itemId, $buyerId, $sellerId);
                    } else {
                        $latest = $convs->findLatestForSellerOnItem($itemId, $uid);
                        if ($latest !== null) {
                            $activeConvId = $latest;
                        }
                    }
                }
            }
        } elseif (isset($_GET['conv_id'])) {
            $activeConvId = (int)$_GET['conv_id'];
        }

        $activeConv = null;
        if ($activeConvId > 0) {
            $activeConv = $convs->findForParticipant($activeConvId, $uid);
            if ($activeConv !== null) {
                $msgs->markIncomingAsRead($activeConvId, $uid);
            } else {
                $activeConvId = 0;
            }
        }

        $inbox = $convs->inboxForUser($uid);

        if ($activeConvId === 0 && !empty($inbox)) {
            $activeConvId = (int)$inbox[0]['id'];
            $activeConv = $convs->findForParticipant($activeConvId, $uid);
            if ($activeConv !== null) {
                $msgs->markIncomingAsRead($activeConvId, $uid);
                $inbox[0]['unread_count'] = 0;
            }
        }

        $messages = ($activeConv !== null) ? $msgs->forConversation($activeConvId) : [];

        $this->renderView('chat/index', [
            'title' => 'F7 - Buyer-Seller Messaging',
            'uid' => $uid,
            'inbox' => $inbox,
            'activeConv' => $activeConv,
            'activeConvId' => $activeConvId,
            'messages' => $messages,
            'unreadTotal' => $msgs->unreadCountForUser($uid),
            'availableItems' => $convs->availableItemsForBuyer($uid),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function start(): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f7');
        }

        $uid = (int)$_SESSION['user_id'];
        $itemId = (int)($_POST['item_id'] ?? 0);
        $convs = $this->conversations();
        $item = $itemId > 0 ? $convs->findItem($itemId) : null;

        if ($item === null) {
            $this->setFlash('danger', 'Selected listing was not found.');
            $this->redirectTo('/f7');
        }

        if ($item['moderation'] !== 'visible') {
            $this->setFlash('danger', 'This listing is under moderation and is not available.');
            $this->redirectTo('/f7');
        }
        $sellerId = (int)$item['user_id'];
        if ($sellerId === $uid) {
            $this->setFlash('danger', 'You cannot start a buyer chat with yourself.');
            $this->redirectTo('/f7');
        }

        $convId = $convs->findOrCreate($itemId, $uid, $sellerId);
        $this->redirectTo('/f7?conv_id=' . $convId);
    }

    public function send(int $convId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f7?conv_id=' . $convId);
        }

        $uid = (int)$_SESSION['user_id'];
        $body = trim((string)($_POST['body'] ?? ''));

        if ($body === '') {
            $this->setFlash('danger', 'Message cannot be empty.');
            $this->redirectTo('/f7?conv_id=' . $convId);
        }
        if (strlen($body) > 4000) {
            $this->setFlash('danger', 'Message is too long (maximum 4000 characters).');
            $this->redirectTo('/f7?conv_id=' . $convId);
        }

        $convs = $this->conversations();
        $conv = $convs->findForParticipant($convId, $uid);
        if ($conv === null) {
            $this->setFlash('danger', 'Unauthorized conversation access.');
            $this->redirectTo('/f7');
        }

        $msgs = $this->messages();
        $msgs->send($convId, $uid, $body);

        $recipientId = ($uid === (int)$conv['buyer_id']) ? (int)$conv['seller_id'] : (int)$conv['buyer_id'];
        $senderName = isset($_SESSION['user_name']) && is_string($_SESSION['user_name']) && trim($_SESSION['user_name']) !== ''
            ? trim($_SESSION['user_name'])
            : $msgs->userName($uid);

        $msgs->notify(
            $recipientId,
            (int)$conv['item_id'],
            'New message from ' . $senderName . " regarding '" . $conv['item_title'] . "'."
        );

        $this->redirectTo('/f7?conv_id=' . $convId);
    }
}
