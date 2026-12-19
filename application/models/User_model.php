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
            'SELECT id, full_name, student_id, department, email, phone, address, created_at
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
}
