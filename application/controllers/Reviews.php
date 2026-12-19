<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F16: Ratings & Seller Reputation.
 */
class Reviews extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Review_model', 'User_model', 'Notification_model']);
    }

    /** My reputation, deals I still have to rate, and ratings I received and gave. */
    public function index(): void
    {
        $this->requireAuth();
        $userId = $this->currentUserId();
        $this->renderView('reviews/index', [
            'title' => 'F16 - Ratings & Seller Reputation',
            'reputation' => $this->Review_model->reputation($userId),
            'pending' => $this->Review_model->pendingFor($userId),
            'received' => $this->Review_model->receivedBy($userId),
            'given' => $this->Review_model->givenBy($userId),
            'flash' => $this->takeFlash(),
        ]);
    }

    /** Public reputation page of one student. */
    public function profile(int $id): void
    {
        $user = $this->User_model->findById($id);
        if ($user === null) {
            $this->setStatus(404);
        }
        $this->renderView('reviews/profile', [
            'title' => $user ? $user['full_name'] : 'Student not found',
            'user' => $user,
            'reputation' => $user ? $this->Review_model->reputation($id) : null,
            'received' => $user ? $this->Review_model->receivedBy($id) : [],
        ]);
    }

    /** Rate the other person of a completed deal. */
    public function create(int $transactionId): void
    {
        $this->requireAuth();
        $userId = $this->currentUserId();
        $deal = $this->Review_model->reviewableDeal($transactionId, $userId);
        $rating = (int)$this->postText('rating');
        $comment = $this->postText('comment');

        $error = null;
        if ($deal === null) {
            $error = 'You can only rate your own completed deals, once each.';
        } elseif ($rating < 1 || $rating > 5) {
            $error = 'Choose a rating from 1 to 5.';
        } elseif (mb_strlen($comment) > 1000) {
            $error = 'The review must be 1000 characters or fewer.';
        }
        if ($error !== null) {
            $this->backTo('f16', 'danger', $error);
        }

        $revieweeId = (int)($userId === (int)$deal['seller_id'] ? $deal['buyer_id'] : $deal['seller_id']);
        $this->Review_model->create($transactionId, $userId, $revieweeId, $rating, $comment);
        $this->Notification_model->send(
            $revieweeId,
            'review',
            $this->currentUser['full_name'] . " rated your deal for '{$deal['item_title']}' {$rating}/5."
        );
        $this->backTo('f16', 'success', 'Thank you. Your rating was saved.');
    }
}
