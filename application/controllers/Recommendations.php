<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F19: Personalized Recommendations & Trending.
 */
class Recommendations extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Recommendation_model', 'Item_view_model']);
    }

    /** Open to guests, who only see the trending part. */
    public function index(): void
    {
        $userId = $this->currentUserId();
        $this->renderView('recommendations/index', [
            'title' => 'F19 - Personalized Recommendations & Trending',
            'recommended' => $userId > 0 ? $this->Recommendation_model->personalized($userId, 8) : [],
            'trending' => $this->Recommendation_model->trending(8),
            'recent' => $userId > 0 ? $this->Item_view_model->recent($userId, 8) : [],
            'flash' => $this->takeFlash(),
        ]);
    }

    public function clearHistory(): void
    {
        $this->requireAuth();
        $this->Item_view_model->forget($this->currentUserId());
        $this->backTo('f19', 'success', 'Your viewing history was cleared.');
    }
}
