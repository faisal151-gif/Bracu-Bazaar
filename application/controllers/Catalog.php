<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F2: Course-Based Book Catalogue.
 */
class Catalog extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Course_book_model']);
    }

    private function model(): Course_book_model
    {
        $this->load->model('Course_book_model');
        return $this->Course_book_model;
    }

    private function param(string $key): string
    {
        return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : '';
    }

    public function index(): void
    {
        $this->show(null, ['code' => '', 'name' => '']);
    }

    // add a new course code so students can link items to it
    public function addCourse(): void
    {
        $this->requireAuth();
        $code = isset($_POST['code']) && is_string($_POST['code']) ? strtoupper(trim($_POST['code'])) : '';
        $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
        $error = null;

        if (!$this->verifyCsrfToken()) {
            $error = 'Request verification failed. Please try again.';
        } elseif ($code === '' || $name === '') {
            $error = 'Course code and course name are both required.';
        } elseif (!preg_match('/^[A-Z]{2,4}[0-9]{3}[A-Z]?$/', $code)) {
            $error = 'Course code should look like CSE110 or MAT120.';
        } elseif (strlen($name) > 100) {
            $error = 'Course name must be 100 characters or fewer.';
        } elseif ($this->model()->find($code)) {
            $error = 'That course code already exists.';
        }

        if ($error !== null) {
            $this->show($error, ['code' => $code, 'name' => $name]);
            return;
        }

        $this->model()->addCourse($code, $name);
        $this->redirectTo('/f2?course=' . urlencode($code));
    }

    private function show(?string $error, array $newCourse): void
    {
        $model = $this->model();
        $course = $this->param('course');
        $category = $this->param('category');
        $materials = ['Book', 'Notes', 'Lab Materials'];

        if (!in_array($category, $materials, true)) {
            $category = '';
        }
        $selected = $course !== '' ? $model->find($course) : null;
        if ($course !== '' && $selected === null) {
            $course = '';
        }

        $this->renderView('catalog/index', [
            'title' => 'Course Book Catalogue',
            'courses' => $model->courses(),
            'items' => $model->items($course, $category),
            'course' => $course,
            'selected' => $selected,
            'category' => $category,
            'materials' => $materials,
            'error' => $error,
            'newCourse' => $newCourse,
        ]);
    }
}
