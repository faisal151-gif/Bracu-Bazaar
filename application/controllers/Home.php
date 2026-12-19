<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Home extends MY_Controller
{
    public function index(): void
    {
        $this->load->model(['Recommendation_model', 'Item_view_model', 'Notification_model']);
        $userId = $this->currentUserId();
        if ($userId > 0) {
            $this->Notification_model->sendOverdueReminders($userId);
        }

        $this->renderView('home/index', [
            'title' => 'BRACU Bazaar',
            'recommended' => $userId > 0 ? $this->Recommendation_model->personalized($userId, 4) : [],
            'trending' => $this->Recommendation_model->trending(4),
            'recent' => $userId > 0 ? $this->Item_view_model->recent($userId, 4) : [],
        ]);
    }

    /** Every address that has no route in config/routes.php ends up here. */
    public function notFound(): void
    {
        show_404();
    }
}
