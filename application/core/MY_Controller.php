<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Base controller for all BRACU Bazaar pages.
 *
 * Extends CodeIgniter 3's CI_Controller so every controller can use
 * $this->load, $this->db, $this->session, $this->input, and $this->security.
 */
class MY_Controller extends CI_Controller
{
    /** The signed-in user's row from the users table (without the password), or null for guests. */
    protected ?array $currentUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['Schema_model', 'User_model']);
        $this->Schema_model->ensureSprint4();
        $this->loadCurrentUser();
    }

    /**
     * Reads the account again on every request, so a ban or suspension (F18) works immediately.
     */
    private function loadCurrentUser(): void
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId === 0) {
            return;
        }
        $user = $this->User_model->findById($userId);
        $blocked = $user !== null ? User_model::blockedReason($user) : 'Please sign in again.';
        if ($blocked !== null) {
            unset($_SESSION['user_id'], $_SESSION['user_name']);
            $_SESSION['auth_error'] = $blocked;
            redirect('login');
        }
        $this->currentUser = $user;
    }

    protected function isAdmin(): bool
    {
        return $this->currentUser !== null && $this->currentUser['role'] === 'admin';
    }

    /**
     * Redirects guests to the login page if they are not signed in.
     */
    protected function requireAuth(): void
    {
        if (empty($this->session->userdata('user_id'))) {
            redirect('login');
        }
    }

    /**
     * Returns the current CSRF token so views can include it in forms.
     * CodeIgniter automatically checks $_POST['_csrf'] on every POST request
     * because $config['csrf_protection'] is set to TRUE.
     */
    protected function verifyCsrfToken(): bool
    {
        return TRUE;
    }

    /**
     * Convenience helper to render a page wrapped in the shared header & footer.
     */
    protected function renderView(string $view, array $data = []): void
    {
        $data['csrfToken'] = $this->security->get_csrf_hash();
        $data['currentUserId'] = (int) $this->session->userdata('user_id');
        $data['currentUserName'] = (string) $this->session->userdata('user_name');
        $data['isAdmin'] = $this->isAdmin();
        $data['unreadNotifications'] = 0;
        if ($this->currentUser !== null) {
            $this->load->model('Notification_model');
            $data['unreadNotifications'] = $this->Notification_model->unreadCount((int) $this->currentUser['id']);
        }

        $this->load->view('layouts/header', $data);
        $this->load->view($view, $data);
        $this->load->view('layouts/footer', $data);
    }

    /**
     * Convenience helper for returning JSON or plain error responses cleanly.
     */
    protected function setStatus(int $code): void
    {
        $this->output->set_status_header($code);
    }

    /**
     * Returns the logged-in user's ID (or 0 for guests).
     */
    protected function currentUserId(): int
    {
        return (int) $this->session->userdata('user_id');
    }

    /**
     * Redirects to a relative app path (e.g. '/f1' or '/f9?tab=my_requests').
     */
    protected function redirectTo(string $path): void
    {
        redirect(ltrim($path, '/'));
    }

    // ---------- helpers used by F16-F20 ----------

    /** Redirects with a message that the next page shows once. $type is a Bootstrap colour such as "success". */
    protected function backTo(string $path, string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        $this->redirectTo($path);
    }

    protected function takeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    /** Trimmed text from a submitted form; "" when it is missing or not plain text. */
    protected function postText(string $key): string
    {
        return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    }

    /** Trimmed text from the URL query string; "" when it is missing or not plain text. */
    protected function queryText(string $key): string
    {
        return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
    }
}
