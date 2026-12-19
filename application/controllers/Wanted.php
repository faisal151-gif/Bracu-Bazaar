<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F9: Wanted Item Board.
 */
class Wanted extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Site_list_model', 'Wanted_item_model']);
    }

    private function model(): Wanted_item_model
    {
        $this->load->model('Wanted_item_model');
        return $this->Wanted_item_model;
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['f9_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        if (!isset($_SESSION['f9_flash']) || !is_array($_SESSION['f9_flash'])) {
            return null;
        }
        $flash = $_SESSION['f9_flash'];
        unset($_SESSION['f9_flash']);
        return $flash;
    }

    private function validDate(string $value): bool
    {
        $d = \DateTime::createFromFormat('!Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    public function index(): void
    {
        $model = $this->model();
        $uid = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

        $tab = isset($_GET['tab']) && is_string($_GET['tab']) ? trim($_GET['tab']) : 'board';
        if (!in_array($tab, ['board', 'my_requests'], true)) {
            $tab = 'board';
        }
        if ($tab === 'my_requests') {
            $this->requireAuth();
            $uid = (int)$_SESSION['user_id'];
        }

        $keyword = isset($_GET['k']) && is_string($_GET['k']) ? trim($_GET['k']) : '';
        $category = isset($_GET['cat']) && is_string($_GET['cat']) ? trim($_GET['cat']) : '';
        if ($category !== '' && !in_array($category, $this->Site_list_model->names('categories'), true)) {
            $category = '';
        }
        $course = isset($_GET['course']) && is_string($_GET['course']) ? strtoupper(trim($_GET['course'])) : '';

        $openRequests = $model->openRequests($keyword, $category, $course);
        $myRequests = $uid > 0 ? $model->myRequests($uid) : [];
        $myItems = $uid > 0 ? $model->ownedAvailableItems($uid) : [];

        $this->renderView('wanted/index', [
            'title' => 'F9 - Wanted Item Board',
            'uid' => $uid,
            'tab' => $tab,
            'keyword' => $keyword,
            'category' => $category,
            'course' => $course,
            'categories' => $this->Site_list_model->names('categories'),
            'courses' => $model->courses(),
            'openRequests' => $openRequests,
            'myRequests' => $myRequests,
            'myItems' => $myItems,
            'flash' => $this->pullFlash(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f9');
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();

        $data = [
            'title' => trim((string)($_POST['title'] ?? '')),
            'category' => trim((string)($_POST['category'] ?? 'Book')),
            'course_code' => strtoupper(trim((string)($_POST['course_code'] ?? ''))),
            'max_budget' => trim((string)($_POST['max_budget'] ?? '0')),
            'needed_by' => trim((string)($_POST['needed_by'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
        ];

        if ($data['title'] === '' || strlen($data['title']) > 150) {
            $this->setFlash('danger', 'Please provide a request title (1–150 characters).');
            $this->redirectTo('/f9');
        }
        if (!in_array($data['category'], $this->Site_list_model->names('categories'), true)) {
            $this->setFlash('danger', 'Please choose a valid item category.');
            $this->redirectTo('/f9');
        }
        if ($data['course_code'] !== '' && !$model->courseExists($data['course_code'])) {
            $this->setFlash('danger', 'Please choose a valid registered BRACU course code (or leave it blank).');
            $this->redirectTo('/f9');
        }
        if ($data['max_budget'] === '') {
            $data['max_budget'] = '0';
        }
        if (!is_numeric($data['max_budget']) || (float)$data['max_budget'] < 0 || (float)$data['max_budget'] > 99999999) {
            $this->setFlash('danger', 'Enter a valid maximum budget (0 for negotiable).');
            $this->redirectTo('/f9');
        }
        if ($data['needed_by'] !== '' && (!$this->validDate($data['needed_by']) || $data['needed_by'] < date('Y-m-d'))) {
            $this->setFlash('danger', 'Needed-by date must be today or a future date.');
            $this->redirectTo('/f9');
        }

        $model->create($uid, $data);
        $this->setFlash('success', 'Your wanted request has been posted on the board!');
        $this->redirectTo('/f9');
    }

    public function respond(int $wantedId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f9');
        }

        $uid = (int)$_SESSION['user_id'];
        $model = $this->model();

        $wanted = $model->findOpen($wantedId);
        if ($wanted === null) {
            $this->setFlash('danger', 'This wanted request is no longer open.');
            $this->redirectTo('/f9');
        }
        if ((int)$wanted['user_id'] === $uid) {
            $this->setFlash('danger', 'You cannot respond to your own wanted request.');
            $this->redirectTo('/f9');
        }

        $itemId = (int)($_POST['item_id'] ?? 0);
        $message = trim((string)($_POST['message'] ?? ''));
        if (strlen($message) > 255) {
            $this->setFlash('danger', 'Response note must be 255 characters or fewer.');
            $this->redirectTo('/f9');
        }

        $item = $itemId > 0 ? $model->findOwnedAvailableItem($itemId, $uid) : null;
        if ($item === null) {
            $this->setFlash('danger', 'Please select an available listing from your account.');
            $this->redirectTo('/f9');
        }
        if ($model->hasResponse($wantedId, $itemId)) {
            $this->setFlash('info', 'You have already responded to this request with that listing.');
            $this->redirectTo('/f9');
        }

        $model->addResponse($wantedId, $uid, $itemId, $message);

        $actor = isset($_SESSION['user_name']) && is_string($_SESSION['user_name']) && trim($_SESSION['user_name']) !== ''
            ? trim($_SESSION['user_name'])
            : $model->userName($uid);

        $model->notify(
            (int)$wanted['user_id'],
            $itemId,
            $actor . " responded to your request '" . $wanted['title'] . "' with their item '" . $item['title'] . "'."
        );

        $this->setFlash('success', 'Response sent! The requester has been notified about your item.');
        $this->redirectTo('/f9');
    }

    public function setStatus(int $wantedId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f9?tab=my_requests');
        }

        $uid = (int)$_SESSION['user_id'];
        $status = trim((string)($_POST['status'] ?? ''));

        if (!in_array($status, Wanted_item_model::STATUSES, true)) {
            $this->setFlash('danger', 'Invalid wanted request status.');
            $this->redirectTo('/f9?tab=my_requests');
        }

        $model = $this->model();
        if (!$model->updateStatus($wantedId, $uid, $status)) {
            $this->setFlash('danger', 'Wanted request not found or you do not own it.');
            $this->redirectTo('/f9?tab=my_requests');
        }

        $this->setFlash('info', 'Request marked as ' . $status . '.');
        $this->redirectTo('/f9?tab=my_requests');
    }
}
