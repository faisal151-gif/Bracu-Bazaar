<?php
defined('BASEPATH') OR exit('No direct script access allowed');


/**
 * SRS R13: Book Swap Exchange.
 * @see SRS R13
 */
class Book_swaps extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Book_swap_model']);
    }

    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    private function model(): Book_swap_model
    {
        $this->load->model('Book_swap_model');
        return $this->Book_swap_model;
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['f13_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        if (!isset($_SESSION['f13_flash']) || !is_array($_SESSION['f13_flash'])) {
            return null;
        }
        $flash = $_SESSION['f13_flash'];
        unset($_SESSION['f13_flash']);
        return $flash;
    }

    public function index(): void
    {
        $this->renderView('swap/index', [
            'title' => 'Book Swap Exchange',
            'swaps' => $this->model()->all(),
            'flash' => $this->pullFlash(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        $model = $this->model();
        $items = $model->ownedAvailableBooks((int)$_SESSION['user_id']);
        $requestedBooks = $model->availableBooks((int)$_SESSION['user_id']);
        $error = null;
        $data = $this->formData();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $error = $this->verifyCsrfToken() ? $this->validate($data) : 'Request verification failed. Please try again.';
            if ($error === null) {
                try {
                    $id = $model->create((int)$_SESSION['user_id'], $data);
                    $this->redirectTo('/f13/' . $id);
                } catch (DomainException $exception) {
                    $error = $exception->getMessage();
                }
            }
        }
        $this->renderView('swap/create', [
            'title' => 'Create a Book Swap',
            'items' => $items,
            'requestedBooks' => $requestedBooks,
            'form' => $data,
            'error' => $error,
        ]);
    }

    public function detail(int $id): void
    {
        $model = $this->model();
        $swap = $model->findById($id);
        if (!$swap) {
            http_response_code(404);
        }
        $userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
        $isProposer = $swap && (int)$swap['proposer_id'] === $userId;
        $isRequestedOwner = $swap && $swap['requested_item_id'] !== null
            && (int)$swap['requested_owner_id'] === $userId;
        $this->renderView('swap/detail', [
            'title' => 'Book Swap',
            'swap' => $swap,
            'isProposer' => $isProposer,
            'isRequestedOwner' => $isRequestedOwner,
            'responseBooks' => $swap && $swap['status'] === 'open'
                && $swap['requested_item_id'] === null && $userId > 0 && !$isProposer
                ? $model->ownedAvailableBooks($userId)
                : [],
            'responses' => $isProposer && $swap['status'] === 'open'
                ? $model->pendingResponses($id, $userId)
                : [],
            'flash' => $this->pullFlash(),
        ]);
    }

    public function respond(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f13/' . $id);
        }
        $decision = trim((string)($_POST['decision'] ?? ''));
        if (!in_array($decision, ['accept', 'reject'], true)) {
            $this->setFlash('danger', 'Choose whether to accept or reject the swap.');
            $this->redirectTo('/f13/' . $id);
        }
        try {
            $this->model()->respondToRequestedSwap($id, (int)$_SESSION['user_id'], $decision);
            $this->setFlash(
                $decision === 'accept' ? 'success' : 'info',
                $decision === 'accept'
                    ? 'Swap accepted. Both students must confirm the exchange.'
                    : 'Swap request rejected.'
            );
        } catch (DomainException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        }
        $this->redirectTo('/f13/' . $id);
    }

    public function createResponse(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f13/' . $id);
        }
        try {
            $this->model()->createResponse(
                $id,
                (int)$_SESSION['user_id'],
                (int)($_POST['offered_item_id'] ?? 0)
            );
            $this->setFlash('success', 'Your book offer was sent to the swap creator.');
        } catch (DomainException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        }
        $this->redirectTo('/f13/' . $id);
    }

    public function decideResponse(int $id, int $responseId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f13/' . $id);
        }
        $decision = trim((string)($_POST['decision'] ?? ''));
        if (!in_array($decision, ['accept', 'reject'], true)) {
            $this->setFlash('danger', 'Choose whether to accept or reject the book offer.');
            $this->redirectTo('/f13/' . $id);
        }
        try {
            $this->model()->decideResponse($id, $responseId, (int)$_SESSION['user_id'], $decision);
            $this->setFlash(
                $decision === 'accept' ? 'success' : 'info',
                $decision === 'accept'
                    ? 'Book offer accepted. Both students must confirm the exchange.'
                    : 'Book offer rejected.'
            );
        } catch (DomainException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        }
        $this->redirectTo('/f13/' . $id);
    }

    public function confirmCompletion(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f13/' . $id);
        }
        try {
            $complete = $this->model()->confirmCompletion($id, (int)$_SESSION['user_id']);
            $this->setFlash(
                $complete ? 'success' : 'info',
                $complete
                    ? 'Both students confirmed. The books have been exchanged.'
                    : 'Your confirmation is recorded; the other student must confirm to finish the exchange.'
            );
        } catch (DomainException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        }
        $this->redirectTo('/f13/' . $id);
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
        if (strlen($note) > 255) {
            $this->setFlash('danger', 'The note must be 255 characters or fewer.');
            $this->redirectTo('/f13/' . $id);
        }
        if (!$this->model()->updateOwned($id, (int)$_SESSION['user_id'], ['note' => $note])) {
            http_response_code(404);
            echo 'Open swap not found or you do not own it.';
            return;
        }
        $this->setFlash('success', 'Swap note updated.');
        $this->redirectTo('/f13/' . $id);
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
            echo 'Open swap not found or you do not own it.';
            return;
        }
        $this->setFlash('info', 'Your open swap was deleted.');
        $this->redirectTo('/f13');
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
