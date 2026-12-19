<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F5: Wishlist & Price-Drop Alerts.
 */
class Wishlist extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Wishlist_model', 'Listing_model']);
    }

    private function wishlist(): Wishlist_model
    {
        $this->load->model('Wishlist_model');
        return $this->Wishlist_model;
    }

    public function index(): void
    {
        $this->requireAuth();
        $userId = (int)$_SESSION['user_id'];
        $this->renderView('wishlist/index', [
            'title' => 'My Wishlist',
            'rows' => $this->wishlist()->forUser($userId),
            'alerts' => $this->wishlist()->alerts($userId),
        ]);
    }

    public function add(int $itemId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        $this->load->model('Listing_model');
        $item = $this->Listing_model->find($itemId);
        if (!$item || $item['moderation'] !== 'visible') {
            http_response_code(404);
            echo 'Listing not found.';
            return;
        }
        if ((int)$item['user_id'] === (int)$_SESSION['user_id']) {
            http_response_code(400);
            echo 'You cannot save your own listing to your wishlist.';
            return;
        }
        $this->wishlist()->add((int)$_SESSION['user_id'], $itemId, (float)$item['price']);
        $this->redirectTo('/f5');
    }

    public function remove(int $itemId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        $this->wishlist()->remove((int)$_SESSION['user_id'], $itemId);
        $this->redirectTo('/f5');
    }

    public function dismiss(int $notificationId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        $this->wishlist()->dismissAlert((int)$_SESSION['user_id'], $notificationId);
        $this->redirectTo('/f5');
    }
}
