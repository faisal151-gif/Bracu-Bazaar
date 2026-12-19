<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F4: Smart Price Suggestion.
 * (The same suggestion also appears on the "Post an item" form in F1.)
 */
class Price_suggestion extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Listing_model', 'Site_list_model']);
    }

    private function param(string $key): string
    {
        return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : '';
    }

    public function index(): void
    {
        $this->load->model('Listing_model');
        $model = $this->Listing_model;

        $category = $this->param('category');
        $course = $this->param('course');
        $condition = $this->param('condition');
        $submitted = isset($_GET['category']);

        $suggestion = null;
        if ($submitted) {
            $suggestion = $model->suggestPrice($category, $course, $condition);
        }

        $this->renderView('price-suggestion/index', [
            'title' => 'Price Suggestion',
            'category' => $category,
            'course' => $course,
            'condition' => $condition,
            'submitted' => $submitted,
            'suggestion' => $suggestion,
            'courses' => $model->courses(),
            'categories' => $this->Site_list_model->names('categories'),
            'conditions' => Listing_model::CONDITIONS,
        ]);
    }
}
