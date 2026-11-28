<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\BookSwapModel;
use DomainException;

/**
 * SRS R13: Book Swap Exchange.
 * @see SRS R13
 */
final class BookSwapController extends Controller
{
    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    private function model(): BookSwapModel
    {
        require_once dirname(__DIR__) . '/Models/BookSwapModel.php';
        return new BookSwapModel($this->db);
    }

    public function index(): void
    {
        $this->renderView('swap/index', [
            'title' => 'Book Swap Exchange',
            'swaps' => $this->model()->all(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        $model = $this->model();
        $items = $model->ownedAvailableBooks((int)$_SESSION['user_id']);
        $requestedBooks = $model->availableBooks();
        $error = null;
        $data = $this->formData();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $error = $this->verifyCsrfToken() ? $this->validate($data) : 'Request verification failed. Please try again.';
            if ($error === null) {
                try {
                    $id = $model->create((int)$_SESSION['user_id'], $data);
                    header('Location: /f13/' . $id);
                    exit;
                } catch (DomainException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }
        $this->renderView('swap/create', [
            'title' => 'Create a Book Swap',
            'items' => $items,
            'requestedBooks' => $requestedBooks,
            'data' => $data,
            'error' => $error,
        ]);
    }

    public function detail(int $id): void
    {
        $swap = $this->model()->findById($id);
        if (!$swap) {
            http_response_code(404);
        }
        $this->renderView('swap/detail', ['title' => 'Book Swap', 'swap' => $swap]);
    }

    public function update(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        $note = trim((string)($_POST['note'] ?? ''));
        $status = trim((string)($_POST['status'] ?? 'open'));
        if (strlen($note) > 255) {
            $this->renderView('swap/detail', [
                'title' => 'Book Swap',
                'swap' => $this->model()->findById($id),
                'error' => 'The note must be 255 characters or fewer.',
            ]);
            return;
        }
        if (!in_array($status, ['open', 'accepted', 'rejected', 'completed', 'cancelled'], true)) {
            $this->renderView('swap/detail', [
                'title' => 'Book Swap',
                'swap' => $this->model()->findById($id),
                'error' => 'Choose a valid swap status.',
            ]);
            return;
        }
        if (!$this->model()->updateOwned($id, (int)$_SESSION['user_id'], ['note' => $note, 'status' => $status])) {
            http_response_code(404);
            echo 'Swap not found or you do not own it.';
            return;
        }
        header('Location: /f13/' . $id);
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
            echo 'Swap not found or you do not own it.';
            return;
        }
        header('Location: /f13');
        exit;
    }

    private function formData(): array
    {
        $requestedId = (int)($_POST['requested_item_id'] ?? 0);
        return [
            'offered_item_id' => (int)($_POST['offered_item_id'] ?? 0),
            'requested_item_id' => $requestedId > 0 ? $requestedId : null,
            'note' => trim((string)($_POST['note'] ?? '')),
        ];
    }

    private function validate(array $data): ?string
    {
        if ($data['offered_item_id'] < 1) {
            return 'Choose one of your available books to offer.';
        }
        if (strlen($data['note']) > 255) {
            return 'The note must be 255 characters or fewer.';
        }
        if ($data['requested_item_id'] !== null && $data['requested_item_id'] === $data['offered_item_id']) {
            return 'You cannot request the same book that you are offering.';
        }
        return null;
    }
}
