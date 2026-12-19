<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * User Profile controller: view account details (without password)
 * and edit profile information or password.
 */
class Profile extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model(['User_model']);
    }

    /**
     * GET /profile — Show the logged-in user's profile without the password.
     */
    public function index(): void
    {
        $this->requireAuth();
        $userId = $this->currentUserId();
        $user = $this->User_model->findById($userId);

        if (!$user) {
            $this->session->sess_destroy();
            $this->redirectTo('/login');
        }

        $success = $this->session->userdata('profile_success');
        $this->session->unset_userdata('profile_success');

        $this->renderView('profile/index', [
            'title'   => 'My Profile',
            'profile' => $user,
            'success' => $success,
        ]);
    }

    /**
     * GET|POST /profile/edit — Edit profile details and optionally change password.
     */
    public function edit(): void
    {
        $this->requireAuth();
        $userId = $this->currentUserId();
        $user = $this->User_model->findById($userId);

        if (!$user) {
            $this->session->sess_destroy();
            $this->redirectTo('/login');
        }

        $error = null;
        $formData = [
            'full_name'  => $user['full_name'],
            'student_id' => $user['student_id'],
            'department' => $user['department'],
            'email'      => $user['email'],
            'phone'      => $user['phone'],
            'address'    => $user['address'],
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $formData = [
                'full_name'  => trim((string)($_POST['full_name'] ?? '')),
                'student_id' => trim((string)($_POST['student_id'] ?? '')),
                'department' => trim((string)($_POST['department'] ?? '')),
                'email'      => trim((string)($_POST['email'] ?? '')),
                'phone'      => trim((string)($_POST['phone'] ?? '')),
                'address'    => trim((string)($_POST['address'] ?? '')),
            ];

            $currentPassword = (string)($_POST['current_password'] ?? '');
            $newPassword     = (string)($_POST['new_password'] ?? '');
            $confirmPassword = (string)($_POST['new_password_confirmation'] ?? '');
            $wantsPasswordChange = ($currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '');

            if (!$this->verifyCsrfToken()) {
                $error = 'Request verification failed. Please try again.';
            } else {
                $error = $this->validateProfile($formData);
            }

            if ($error === null && $wantsPasswordChange) {
                $currentHash = $this->User_model->findPasswordHashById($userId);
                if ($currentPassword === '' || !$currentHash || !password_verify($currentPassword, $currentHash)) {
                    $error = 'Your current password is incorrect.';
                } elseif (strlen($newPassword) < 8) {
                    $error = 'New password must be at least 8 characters.';
                } elseif ($newPassword !== $confirmPassword) {
                    $error = 'New password confirmation does not match.';
                }
            }

            if ($error === null) {
                try {
                    $this->User_model->updateProfile($userId, $formData);
                    if ($wantsPasswordChange) {
                        $this->User_model->updatePassword(
                            $userId,
                            password_hash($newPassword, PASSWORD_DEFAULT)
                        );
                    }

                    // Keep the displayed user name in session up to date
                    $_SESSION['user_name'] = $formData['full_name'];
                    $message = $wantsPasswordChange
                        ? 'Your profile information and password have been updated.'
                        : 'Your profile information has been updated.';
                    $this->session->set_userdata('profile_success', $message);
                    $this->redirectTo('/profile');
                } catch (PDOException $exception) {
                    if ($exception->getCode() !== '23000') {
                        throw $exception;
                    }
                    $error = 'That email address or student ID is already used by another account.';
                }
            }
        }

        $this->renderView('profile/edit', [
            'title'    => 'Edit Profile',
            'profile'  => $user,
            'formData' => $formData,
            'error'    => $error,
        ]);
    }

    private function validateProfile(array $data): ?string
    {
        foreach (['full_name', 'student_id', 'department', 'email', 'phone', 'address'] as $field) {
            if ($data[$field] === '') {
                return 'All profile fields are required.';
            }
        }

        $limits = [
            'full_name'  => 100,
            'student_id' => 20,
            'department' => 100,
            'email'      => 100,
            'phone'      => 15,
            'address'    => 255,
        ];
        foreach ($limits as $field => $limit) {
            if (strlen($data[$field]) > $limit) {
                return ucfirst(str_replace('_', ' ', $field)) . " must be {$limit} characters or fewer.";
            }
        }

        if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            return 'Enter a valid email address.';
        }

        return null;
    }
}
