<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * SRS R15: Semester-End Sale Events.
 * @see SRS R15
 */
class Sale_events extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Sale_event_model', 'Sale_event_item_model']);
    }

    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    private function model(): Sale_event_model
    {
        $this->load->model('Sale_event_model');
        return $this->Sale_event_model;
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['f15_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        if (!isset($_SESSION['f15_flash']) || !is_array($_SESSION['f15_flash'])) {
            return null;
        }
        $flash = $_SESSION['f15_flash'];
        unset($_SESSION['f15_flash']);
        return $flash;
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
                $this->redirectTo('/f15/' . $id);
            }
        }
        $this->renderView('events/create', ['title' => 'Create a Sale Event', 'form' => $data, 'error' => $error]);
    }

    public function detail(int $id): void
    {
        $model = $this->model();
        $event = $model->findById($id);
        if (!$event) {
            http_response_code(404);
        }
        $userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
        $isOrganizer = $event && (int)$event['user_id'] === $userId;
        $this->renderView('events/detail', [
            'title' => 'Sale Event',
            'event' => $event,
            'items' => $event ? $model->itemsInEvent($id) : [],
            'availableItems' => $isOrganizer ? $model->availableSaleItems($id, $userId) : [],
            'flash' => $this->pullFlash(),
        ]);
    }

    public function addItem(int $eventId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f15/' . $eventId);
        }
        $itemId = (int)($_POST['item_id'] ?? 0);
        try {
            if ($itemId < 1) {
                throw new DomainException('Choose a sale listing to add.');
            }
            $this->model()->addItem($eventId, (int)$_SESSION['user_id'], $itemId);
            $this->setFlash('success', 'Your sale listing was linked to the event.');
        } catch (DomainException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        }
        $this->redirectTo('/f15/' . $eventId);
    }

    public function removeItem(int $eventId, int $itemId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f15/' . $eventId);
        }
        if (!$this->model()->removeItem($eventId, (int)$_SESSION['user_id'], $itemId)) {
            $this->setFlash('danger', 'Event listing not found or you do not own this event.');
        } else {
            $this->setFlash('info', 'The listing was removed from the event. The marketplace listing is unchanged.');
        }
        $this->redirectTo('/f15/' . $eventId);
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
            $model = $this->model();
            $event = $model->findById($id);
            $userId = (int)$_SESSION['user_id'];
            $this->renderView('events/detail', [
                'title' => 'Sale Event',
                'event' => $event,
                'items' => $event ? $model->itemsInEvent($id) : [],
                'availableItems' => $event && (int)$event['user_id'] === $userId
                    ? $model->availableSaleItems($id, $userId)
                    : [],
                'error' => $error,
                'flash' => null,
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
        $this->redirectTo('/f15/' . $id);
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
        $this->redirectTo('/f15');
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
        foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s'] as $format) {
            $date = \DateTime::createFromFormat('!' . $format, $value);
            if ($date !== false && $date->format($format) === $value) {
                return $date->format('Y-m-d H:i:s');
            }
        }
        return null;
    }
}
