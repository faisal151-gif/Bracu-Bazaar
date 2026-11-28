<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\SaleEventModel;

/**
 * SRS R15: Semester-End Sale Events.
 * @see SRS R15
 */
final class SaleEventController extends Controller
{
    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    private function model(): SaleEventModel
    {
        require_once dirname(__DIR__) . '/Models/SaleEventModel.php';
        return new SaleEventModel($this->db);
    }

    public function index(): void
    {
        $this->renderView('events/index', [
            'title' => 'Semester-End Sale Events',
            'events' => $this->model()->all(),
        ]);
    }

    public function create(): void
    {
        $this->requireAuth();
        $error = null;
        $data = $this->formData();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $error = $this->verifyCsrfToken() ? $this->validate($data) : 'Request verification failed. Please try again.';
            if ($error === null) {
                $data['starts_at'] = $this->validDateTime($data['starts_at']);
                $data['ends_at'] = $this->validDateTime($data['ends_at']);
                $id = $this->model()->create((int)$_SESSION['user_id'], $data);
                header('Location: /f15/' . $id);
                exit;
            }
        }
        $this->renderView('events/create', ['title' => 'Create a Sale Event', 'data' => $data, 'error' => $error]);
    }

    public function detail(int $id): void
    {
        $model = $this->model();
        $event = $model->findById($id);
        if (!$event) {
            http_response_code(404);
        }
        $this->renderView('events/detail', [
            'title' => 'Sale Event',
            'event' => $event,
            'items' => $event ? $model->itemsInEvent($id) : [],
        ]);
    }

    public function update(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            http_response_code(400);
            echo 'Request verification failed. Please try again.';
            return;
        }
        $data = $this->formData();
        $data['status'] = trim((string)($_POST['status'] ?? 'scheduled'));
        $error = $this->validate($data, true);
        if ($error !== null) {
            $this->renderView('events/detail', [
                'title' => 'Sale Event',
                'event' => $this->model()->findById($id),
                'items' => [],
                'error' => $error,
            ]);
            return;
        }
        $data['starts_at'] = $this->validDateTime($data['starts_at']);
        $data['ends_at'] = $this->validDateTime($data['ends_at']);
        if (!$this->model()->updateOwned($id, (int)$_SESSION['user_id'], $data)) {
            http_response_code(404);
            echo 'Event not found or you do not own it.';
            return;
        }
        header('Location: /f15/' . $id);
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
            echo 'Event not found or you do not own it.';
            return;
        }
        header('Location: /f15');
        exit;
    }

    private function formData(): array
    {
        return [
            'title' => trim((string)($_POST['title'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'location' => trim((string)($_POST['location'] ?? '')),
            'starts_at' => trim((string)($_POST['starts_at'] ?? '')),
            'ends_at' => trim((string)($_POST['ends_at'] ?? '')),
        ];
    }

    private function validate(array $data, bool $updating = false): ?string
    {
        if ($data['title'] === '' || $data['location'] === '') {
            return 'Event title and campus location are required.';
        }
        if (strlen($data['title']) > 150 || strlen($data['location']) > 150) {
            return 'Event title and location must be 150 characters or fewer.';
        }
        $starts = $this->validDateTime($data['starts_at']);
        $ends = $this->validDateTime($data['ends_at']);
        if ($starts === null || $ends === null) {
            return 'Enter valid event start and end times.';
        }
        if ($ends <= $starts) {
            return 'The event end time must be after its start time.';
        }
        if ($updating && !in_array($data['status'] ?? '', ['scheduled', 'active', 'ended', 'cancelled'], true)) {
            return 'Choose a valid event status.';
        }
        return null;
    }

    private function validDateTime(string $value): ?string
    {
        $date = \DateTime::createFromFormat('!Y-m-d\TH:i', $value);
        return $date !== false && $date->format('Y-m-d\TH:i') === $value
            ? $date->format('Y-m-d H:i:s')
            : null;
    }
}
