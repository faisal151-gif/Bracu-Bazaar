<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * SRS R11: Lost & Found Board.
 * @see SRS R11
 */
class Lost_found extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Lost_found_model']);
    }

    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    private function model(): Lost_found_model
    {
        $this->load->model('Lost_found_model');
        return $this->Lost_found_model;
    }

    private function setFlash(string $type, string $message): void
    {
        $_SESSION['f11_flash'] = ['type' => $type, 'message' => $message];
    }

    private function pullFlash(): ?array
    {
        if (!isset($_SESSION['f11_flash']) || !is_array($_SESSION['f11_flash'])) {
            return null;
        }
        $flash = $_SESSION['f11_flash'];
        unset($_SESSION['f11_flash']);
        return $flash;
    }

    public function index(): void
    {
        $this->renderView('lostfound/index', [
            'title' => 'Lost & Found Board',
            'reports' => $this->model()->all(),
            'flash' => $this->pullFlash(),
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
                $this->redirectTo('/f11');
            }
        }
        $this->renderView('lostfound/create', ['title' => 'Report Lost or Found Item', 'form' => $data, 'error' => $error]);
    }

    public function detail(int $id): void
    {
        $model = $this->model();
        $report = $model->findById($id);
        if (!$report) {
            http_response_code(404);
        }
        $userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
        $isOwner = $report && (int)$report['user_id'] === $userId;
        $this->renderView('lostfound/detail', [
            'title' => 'Lost & Found Report',
            'report' => $report,
            'matchCandidates' => $isOwner && $report['status'] === 'open'
                ? $model->matchCandidates($id, $userId)
                : [],
            'incomingMatches' => $isOwner ? $model->incomingMatches($id, $userId) : [],
            'outgoingMatches' => $isOwner ? $model->outgoingMatches($id, $userId) : [],
            'flash' => $this->pullFlash(),
        ]);
    }

    public function proposeMatch(int $id): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f11/' . $id);
        }

        try {
            $this->model()->proposeMatch(
                $id,
                (int)($_POST['target_report_id'] ?? 0),
                (int)$_SESSION['user_id']
            );
            $this->setFlash('success', 'Match proposal sent. The other reporter must confirm it.');
        } catch (DomainException $exception) {
            $this->setFlash('danger', $exception->getMessage());
        }
        $this->redirectTo('/f11/' . $id);
    }

    public function respondMatch(int $matchId): void
    {
        $this->requireAuth();
        if (!$this->verifyCsrfToken()) {
            $this->setFlash('danger', 'Request verification failed. Please try again.');
            $this->redirectTo('/f11');
        }
        $decision = trim((string)($_POST['decision'] ?? ''));
        if (!in_array($decision, ['accept', 'decline'], true)) {
            $this->setFlash('danger', 'Choose whether to accept or decline the match.');
            $this->redirectTo('/f11');
        }

        try {
            $reportId = $this->model()->respondToMatch($matchId, (int)$_SESSION['user_id'], $decision);
            $this->setFlash(
                $decision === 'accept' ? 'success' : 'info',
                $decision === 'accept'
                    ? 'The match was confirmed and both reports are resolved.'
                    : 'The match proposal was declined.'
            );
            $this->redirectTo('/f11/' . $reportId);
        } catch (DomainException $exception) {
            $this->setFlash('danger', $exception->getMessage());
            $this->redirectTo('/f11');
        }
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
            $this->setFlash('danger', $error);
            $this->redirectTo('/f11/' . $id);
        }

        if (!$this->model()->updateOwned($id, (int)$_SESSION['user_id'], $data)) {
            http_response_code(404);
            echo 'Report not found or you do not own it.';
            return;
        }
        $this->redirectTo('/f11/' . $id);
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
        $this->redirectTo('/f11');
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
        return null;
    }

    private function validDate(string $value): bool
    {
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }
}
