<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\LostFoundModel;

/**
 * SRS R11: Lost & Found Board.
 * @see SRS R11
 */
final class LostFoundController extends Controller
{
    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    private function model(): LostFoundModel
    {
        require_once dirname(__DIR__) . '/Models/LostFoundModel.php';
        return new LostFoundModel($this->db);
    }

    public function index(): void
    {
        $this->renderView('lostfound/index', [
            'title' => 'Lost & Found Board',
            'reports' => $this->model()->all(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        $error = null;
        $data = $this->formData();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $error = $this->verifyCsrfToken() ? $this->validate($data, false) : 'Request verification failed. Please try again.';
            if ($error === null) {
                $this->model()->create((int)$_SESSION['user_id'], $data);
                header('Location: /f11');
                exit;
            }
        }
        $this->renderView('lostfound/create', ['title' => 'Report Lost or Found Item', 'data' => $data, 'error' => $error]);
    }

    public function detail(int $id): void
    {
        $report = $this->model()->findById($id);
        if (!$report) {
            http_response_code(404);
        }
        $this->renderView('lostfound/detail', ['title' => 'Lost & Found Report', 'report' => $report]);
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
            $this->renderView('lostfound/detail', [
                'title' => 'Lost & Found Report',
                'report' => $this->model()->findById($id),
                'error' => $error,
            ]);
            return;
        }

        if (!$this->model()->updateOwned($id, (int)$_SESSION['user_id'], $data)) {
            http_response_code(404);
            echo 'Report not found or you do not own it.';
            return;
        }
        header('Location: /f11/' . $id);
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
            echo 'Report not found or you do not own it.';
            return;
        }
        header('Location: /f11');
        exit;
    }

    private function formData(): array
    {
        return [
            'report_type' => trim((string)($_POST['report_type'] ?? 'lost')),
            'title' => trim((string)($_POST['title'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'location' => trim((string)($_POST['location'] ?? '')),
            'event_date' => trim((string)($_POST['event_date'] ?? '')),
            'image' => trim((string)($_POST['image'] ?? '')),
            'status' => trim((string)($_POST['status'] ?? 'open')),
        ];
    }

    private function validate(array $data, bool $updating): ?string
    {
        if (!in_array($data['report_type'], ['lost', 'found'], true)) {
            return 'Choose whether the item was lost or found.';
        }
        if ($data['title'] === '' || $data['location'] === '') {
            return 'Title and campus location are required.';
        }
        if (strlen($data['title']) > 150 || strlen($data['location']) > 150 || strlen($data['image']) > 255) {
            return 'Title, location, or image URL exceeds its maximum length.';
        }
        if ($data['event_date'] !== '' && !$this->validDate($data['event_date'])) {
            return 'Enter a valid event date.';
        }
        if ($data['image'] !== '' && filter_var($data['image'], FILTER_VALIDATE_URL) === false) {
            return 'Image must be a valid URL.';
        }
        if ($updating && !in_array($data['status'], ['open', 'matched', 'resolved', 'closed'], true)) {
            return 'Choose a valid report status.';
        }
        return null;
    }

    private function validDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
