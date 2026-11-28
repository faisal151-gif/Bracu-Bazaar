<?php
declare(strict_types=1);

namespace App\Models;

final class UserModel extends TableModel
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
        return (int)$this->db->lastInsertId();
    }

    public function findByEmail(string $email): ?array
    {
        $row = $this->query('SELECT * FROM users WHERE email = :email LIMIT 1', [
            'email' => $email,
        ])->fetch();
        return $row ?: null;
    }
}
