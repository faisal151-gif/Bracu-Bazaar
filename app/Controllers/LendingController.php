<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\LendingModel;
use DomainException;

/**
 * SRS R12: Item Lending & Borrowing.
 * @see SRS R12
 */
final class LendingController extends Controller
{
    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    private function model(): LendingModel
    {
        require_once dirname(__DIR__) . '/Models/LendingModel.php';
        return new LendingModel($this->db);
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
                    header('Location: /f12/' . $id);
                    exit;
                } catch (DomainException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }
        $this->renderView('lending/create', [
            'title' => 'Offer an Item for Lending',
            'items' => $items,
            'data' => $data,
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
        header('Location: /f12/' . $id);
        exit;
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
        header('Location: /f12');
        exit;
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
