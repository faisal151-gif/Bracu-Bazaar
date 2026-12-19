<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends Table_model
{
    protected const TABLE = 'users';

    public function create(array $data): int
    {
        $this->query(
            'INSERT INTO users (full_name, student_id, department, email, phone, address, password)
             VALUES (:full_name, :student_id, :department, :email, :phone, :address, :password)',
            [
                'full_name' => $data['full_name'],
                'student_id' => $data['student_id'],
                'department' => $data['department'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'password' => $data['password'],
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function findByEmail(string $email): ?array
    {
        $row = $this->query('SELECT * FROM users WHERE email = :email LIMIT 1', [
            'email' => $email,
        ])->fetch();
        return $row ?: null;
    }

    /**
     * Fetch user profile details WITHOUT returning the password hash.
     */
    public function findById(int $id): ?array
    {
        $row = $this->query(
            'SELECT id, full_name, student_id, department, email, phone, address, role, created_at,
                    account_status, suspended_until, warning_count, email_notifications
             FROM users
             WHERE id = :id
             LIMIT 1',
            ['id' => $id]
        )->fetch();
        return $row ?: null;
    }

    /**
     * Fetch only the hashed password for verifying current password during updates.
     */
    public function findPasswordHashById(int $id): ?string
    {
        $row = $this->query(
            'SELECT password FROM users WHERE id = :id LIMIT 1',
            ['id' => $id]
        )->fetch();
        return $row ? (string)$row['password'] : null;
    }

    /**
     * Update editable profile information (never touches password).
     */
    public function updateProfile(int $id, array $data): void
    {
        $this->query(
            'UPDATE users
             SET full_name = :full_name,
                 student_id = :student_id,
                 department = :department,
                 email = :email,
                 phone = :phone,
                 address = :address
             WHERE id = :id',
            [
                'id'         => $id,
                'full_name'  => $data['full_name'],
                'student_id' => $data['student_id'],
                'department' => $data['department'],
                'email'      => $data['email'],
                'phone'      => $data['phone'],
                'address'    => $data['address'],
            ]
        );
    }

    /**
     * Update the user's password hash.
     */
    public function updatePassword(int $id, string $hashedPassword): void
    {
        $this->query(
            'UPDATE users SET password = :password WHERE id = :id',
            [
                'id'       => $id,
                'password' => $hashedPassword,
            ]
        );
    }

    /** F18: why this account may not be used right now, or null when it is fine. */
    public static function blockedReason(array $user): ?string
    {
        if ($user['account_status'] === 'banned') {
            return 'This account has been banned by an administrator.';
        }
        if ($user['account_status'] === 'suspended' && $user['suspended_until'] > date('Y-m-d H:i:s')) {
            return 'This account is suspended until ' . date('d M Y, h:i A', strtotime($user['suspended_until'])) . '.';
        }
        return null;
    }

    /** F18: user list for the moderation panel. */
    public function searchForAdmin(string $keyword): array
    {
        $like = '%' . $keyword . '%';
        return $this->query(
            'SELECT u.id, u.full_name, u.student_id, u.department, u.email, u.role, u.account_status,
                    u.suspended_until, u.warning_count,
                    (SELECT COUNT(*) FROM items i WHERE i.user_id = u.id) AS listing_count,
                    (SELECT COUNT(*) FROM reports r WHERE r.reported_user_id = u.id) AS report_count
             FROM users u
             WHERE u.full_name LIKE :name OR u.email LIKE :email OR u.student_id LIKE :sid
             ORDER BY report_count DESC, u.full_name',
            ['name' => $like, 'email' => $like, 'sid' => $like]
        )->fetchAll();
    }
}
