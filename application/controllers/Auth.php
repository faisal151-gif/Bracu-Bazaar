<?php
defined('BASEPATH') OR exit('No direct script access allowed');


class Auth extends MY_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model(['User_model']);
    }

    public function login(): void
    {
        // set by MY_Controller when a banned or suspended user is signed out
        $error = $_SESSION['auth_error'] ?? null;
        unset($_SESSION['auth_error']);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $email = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
        $this->load->model('User_model');
        $user = $this->User_model->findByEmail($email);

            if ($user && password_verify($password, $user['password'])) {
                $error = User_model::blockedReason($user);
                if ($error === null) {
                    $this->session->sess_regenerate(TRUE);
                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $this->redirectTo('/');
                }
            } else {
                $error = 'Email or password is incorrect.';
            }
        }

        $this->renderView('auth/login', ['title' => 'Sign in', 'error' => $error, 'isAuthPage' => true]);
    }

    public function register(): void
    {
        $error = null;
        $data = [
            'full_name' => trim((string)($_POST['full_name'] ?? '')),
            'student_id' => trim((string)($_POST['student_id'] ?? '')),
            'department' => trim((string)($_POST['department'] ?? '')),
            'email' => trim((string)($_POST['email'] ?? '')),
            'phone' => trim((string)($_POST['phone'] ?? '')),
            'address' => trim((string)($_POST['address'] ?? '')),
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!$this->verifyCsrfToken()) {
                $error = 'Request verification failed. Please try again.';
            } elseif (($error = $this->validateRegistration($data, (string)($_POST['password'] ?? ''), (string)($_POST['password_confirmation'] ?? ''))) === null) {
        
        try {
                    $id = $this->User_model->create([
                        'full_name' => $data['full_name'],
                        'student_id' => $data['student_id'],
                        'department' => $data['department'],
                        'email' => $data['email'],
                        'phone' => $data['phone'],
                        'address' => $data['address'],
                        'password' => password_hash((string)$_POST['password'], PASSWORD_DEFAULT),
                    ]);
                    $this->session->sess_regenerate(TRUE);
                    $_SESSION['user_id'] = $id;
                    $_SESSION['user_name'] = $data['full_name'];
                    $this->redirectTo('/');
                } catch (PDOException $exception) {
                    if ($exception->getCode() !== '23000') {
                        throw $exception;
                    }
                    $error = 'That email or student ID is already registered.';
                }
            }
        }

        $this->renderView('auth/register', [
            'title' => 'Create account',
            'error' => $error,
            'registrationData' => $data,
            'isAuthPage' => true,
        ]);
    }

    private function validateRegistration(array $data, string $password, string $confirmation): ?string
    {
        foreach (['full_name', 'student_id', 'department', 'email', 'phone', 'address'] as $field) {
            if ($data[$field] === '') {
                return 'All fields are required.';
            }
        }
        $limits = [
            'full_name' => 100,
            'student_id' => 20,
            'department' => 100,
            'email' => 100,
            'phone' => 15,
            'address' => 255,
        ];
        foreach ($limits as $field => $limit) {
            if (strlen($data[$field]) > $limit) {
                return ucfirst(str_replace('_', ' ', $field)) . " must be {$limit} characters or fewer.";
            }
        }
        if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            return 'Enter a valid email address.';
        }
        if (strlen($password) < 8) {
            return 'Password must be at least 8 characters.';
        }
        if ($password !== $confirmation) {
            return 'Password confirmation does not match.';
        }
        return null;
    }

    public function logout(): void
    {
        $this->session->sess_destroy();
        $this->redirectTo('/login');
    }
}
