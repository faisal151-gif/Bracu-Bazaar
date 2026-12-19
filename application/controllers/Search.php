<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F3: Advanced Search & Filtering.
 */
class Search extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Listing_model', 'Course_book_model', 'Site_list_model']);
    }

    private function param(string $key, string $default = ''): string
    {
        return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default;
    }

    public function index(): void
    {
        $this->load->model('Listing_model');
        $model = $this->Listing_model;

        $filters = [
            'q' => $this->param('q'),
            'category' => $this->param('category'),
            'course' => $this->param('course'),
            'condition' => $this->param('condition'),
            'type' => $this->param('type'),
            // first visit: show available items; "Any" sends an empty status
            'status' => $this->param('status', 'available'),
            'min' => $this->param('min'),
            'max' => $this->param('max'),
            'sort' => $this->param('sort', 'newest'),
        ];

        $this->renderView('search/index', [
            'title' => 'Search Items',
            'f' => $filters,
            'items' => $model->search($filters),
            'courses' => $model->courses(),
            'categories' => $this->Site_list_model->names('categories'),
            'conditions' => Listing_model::CONDITIONS,
            'types' => Listing_model::TYPES,
            'statuses' => Listing_model::STATUSES,
        ]);
    }
}
