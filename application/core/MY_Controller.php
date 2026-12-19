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
    public function __construct()
    {
        parent::__construct();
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
}

/**
 * Simple base controller for placeholder feature overview pages (F16-F20).
 */
abstract class Feature_page_controller extends MY_Controller
{
    abstract protected function feature(): array;

    public function index(): void
    {
        $feature = $this->feature();
        $this->renderView($feature['view'] . '/index', [
            'title'   => 'F' . $feature['id'] . ' - ' . $feature['title'],
            'feature' => $feature,
        ]);
    }
}
