<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

/**
 * SRS R11: Lost & Found Board.
 */
final class LostFoundModel extends Model
{
    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    public function all(): array
    {
        return $this->query(
            'SELECT r.*, u.full_name AS reporter_name
             FROM lost_found_reports r
             JOIN users u ON u.id = r.user_id
             ORDER BY r.created_at DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $row = $this->query(
            'SELECT r.*, u.full_name AS reporter_name
             FROM lost_found_reports r
             JOIN users u ON u.id = r.user_id
             WHERE r.id = :id',
            ['id' => $id]
        )->fetch();
        return $row ?: null;
    }

    public function create(int $userId, array $data): int
    {
        $this->query(
            'INSERT INTO lost_found_reports
                (user_id, report_type, title, description, location, event_date, image, status)
             VALUES
                (:user_id, :report_type, :title, :description, :location, :event_date, :image, :status)',
            [
                'user_id' => $userId,
                'report_type' => $data['report_type'],
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'],
                'event_date' => $data['event_date'] ?: null,
                'image' => $data['image'] ?: null,
                'status' => 'open',
            ]
        );
        return (int)$this->db->lastInsertId();
    }

    public function updateOwned(int $id, int $userId, array $data): bool
    {
        $statement = $this->query(
            'UPDATE lost_found_reports
             SET report_type = :report_type, title = :title, description = :description,
                 location = :location, event_date = :event_date, image = :image, status = :status
             WHERE id = :id AND user_id = :user_id',
            [
                'report_type' => $data['report_type'],
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'],
                'event_date' => $data['event_date'] ?: null,
                'image' => $data['image'] ?: null,
                'status' => $data['status'],
                'id' => $id,
                'user_id' => $userId,
            ]
        );
        if ($statement->rowCount() > 0) {
            return true;
        }
        return (bool)$this->query(
            'SELECT id FROM lost_found_reports WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        )->fetch();
    }

    public function deleteOwned(int $id, int $userId): bool
    {
        return $this->query(
            'DELETE FROM lost_found_reports WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        )->rowCount() > 0;
    }
}
