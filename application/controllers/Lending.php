<?php
defined('BASEPATH') OR exit('No direct script access allowed');


/**
 * SRS R12: Item Lending & Borrowing.
 * @see SRS R12
 */
class Lending extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Lending_model']);
    }

    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    private function model(): Lending_model
    {
        $this->load->model('Lending_model');
        return $this->Lending_model;
    }

    public function index(): void
    {
        $this->renderView('lending/index', [
            'title' => 'Item Lending & Borrowing',
            'records' => $this->model()->all(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        $model = $this->model();
        $items = $model->availableItems((int)$_SESSION['user_id']);
        $error = null;
        $data = $this->formData();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $error = $this->verifyCsrfToken() ? $this->validate($data) : 'Request verification failed. Please try again.';
            if ($error === null) {
                try {
                    $id = $model->create((int)$_SESSION['user_id'], $data);
                    $this->redirectTo('/f12/' . $id);
                } catch (DomainException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }
        $this->renderView('lending/create', [
            'title' => 'Offer an Item for Lending',
            'items' => $items,
            'form' => $data,
            'error' => $error,
        ]);
    }

    public function detail(int $id): void
    {
        $record = $this->model()->findById($id);
        if (!$record) {
            http_response_code(404);
        }
        $this->renderView('lending/detail', ['title' => 'Lending Offer', 'record' => $record]);
    }

    public function update(int $id): void
    {
        $this->requireAuth();
        $data = $this->formData();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        $error = $this->validate($data, true);
        if ($error !== null) {
            $this->renderView('lending/detail', [
                'title' => 'Lending Offer',
                'record' => $this->model()->findById($id),
                'error' => $error,
            ]);
            return;
        }
        if (!$this->model()->updateOwned($id, (int)$_SESSION['user_id'], $data)) {
            http_response_code(404);
            echo 'Lending offer not found or you do not own it.';
            return;
        }
        $this->redirectTo('/f12/' . $id);
    }

    public function delete(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        if (!$this->model()->deleteOwned($id, (int)$_SESSION['user_id'])) {
            http_response_code(404);
            echo 'Lending offer not found or you do not own it.';
            return;
        }
        $this->redirectTo('/f12');
    }

    private function formData(): array
    {
        return [
            'item_id' => (int)($_POST['item_id'] ?? 0),
            'available_from' => trim((string)($_POST['available_from'] ?? '')),
            'available_until' => trim((string)($_POST['available_until'] ?? '')),
            'lending_terms' => trim((string)($_POST['lending_terms'] ?? '')),
            'status' => trim((string)($_POST['status'] ?? 'available')),
        ];
    }

    private function validate(array $data, bool $updating = false): ?string
    {
        if (!$updating && $data['item_id'] < 1) {
            return 'Choose one of your available listings.';
        }
        if (strlen($data['lending_terms']) > 255) {
            return 'Lending terms must be 255 characters or fewer.';
        }
        if (!$this->validOptionalDate($data['available_from']) || !$this->validOptionalDate($data['available_until'])) {
            return 'Enter valid availability dates.';
        }
        if ($data['available_from'] !== '' && $data['available_until'] !== ''
            && $data['available_from'] > $data['available_until']) {
            return 'The end date must be on or after the start date.';
        }
        if ($updating && !in_array($data['status'], ['available', 'requested', 'borrowed', 'returned', 'closed'], true)) {
            return 'Choose a valid lending status.';
        }
        return null;
    }

    private function validOptionalDate(string $value): bool
    {
        if ($value === '') {
            return true;
        }
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
