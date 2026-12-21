<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * SRS R15: Semester-End Sale Events.
 */
class Sale_event_model extends MY_Model
{
    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'models/Lost_found_model.php';
        Lost_found_model::ensureSchema($this->pdo);
    }

    public function all(): array
    {
        return $this->query(
            'SELECT e.*, u.full_name AS organizer_name
             FROM sale_events e
             JOIN users u ON u.id = e.user_id
             ORDER BY e.starts_at DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $row = $this->query(
            'SELECT e.*, u.full_name AS organizer_name
             FROM sale_events e
             JOIN users u ON u.id = e.user_id
             WHERE e.id = :id',
            ['id' => $id]
        )->fetch();
        return $row ?: null;
    }

    public function create(int $userId, array $data): int
    {
        $this->query(
            'INSERT INTO sale_events (user_id, title, description, location, starts_at, ends_at, status)
             VALUES (:user_id, :title, :description, :location, :starts_at, :ends_at, :status)',
            [
                'user_id' => $userId,
                'title' => $data['title'],
                'description' => $data['description'] ?: null,
                'location' => $data['location'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'status' => 'scheduled',
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function updateOwned(int $id, int $userId, array $data): bool
    {
        $statement = $this->query(
            'UPDATE sale_events
             SET title = :title, description = :description, location = :location,
                 starts_at = :starts_at, ends_at = :ends_at, status = :status
             WHERE id = :id AND user_id = :user_id',
            [
                'title' => $data['title'],
                'description' => $data['description'] ?: null,
                'location' => $data['location'],
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'status' => $data['status'],
                'id' => $id,
                'user_id' => $userId,
            ]
        );
        if ($statement->rowCount() > 0) {
            return true;
        }
        return (bool)$this->query(
            'SELECT id FROM sale_events WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        )->fetch();
    }

    public function deleteOwned(int $id, int $userId): bool
    {
        return $this->query(
            'DELETE FROM sale_events WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        )->rowCount() > 0;
    }

    public function itemsInEvent(int $eventId): array
    {
        return $this->query(
            'SELECT i.id, i.title, i.price, i.category
             FROM sale_event_items ei
             JOIN sale_events e ON e.id = ei.event_id
             JOIN items i ON i.id = ei.item_id
             WHERE ei.event_id = :event_id
               AND i.listing_type = \'sell\' AND i.status = \'available\' AND i.moderation = \'visible\'
             ORDER BY i.title',
            ['event_id' => $eventId]
        )->fetchAll();
    }

    public function availableSaleItems(int $eventId, int $organizerId): array
    {
        return $this->query(
            "SELECT i.id, i.title, i.price, i.category
             FROM sale_events e
             JOIN items i ON i.user_id = e.user_id
             WHERE e.id = :event_id AND e.user_id = :organizer_id
               AND e.status IN ('scheduled', 'active')
               AND i.status = 'available' AND i.moderation = 'visible' AND i.listing_type = 'sell'
               AND NOT EXISTS (
                   SELECT 1 FROM sale_event_items ei
                   WHERE ei.event_id = e.id AND ei.item_id = i.id
               )
             ORDER BY i.title",
            ['event_id' => $eventId, 'organizer_id' => $organizerId]
        )->fetchAll();
    }

    public function addItem(int $eventId, int $organizerId, int $itemId): void
    {
        $this->pdo->beginTransaction();
        try {
            $event = $this->query(
                "SELECT id FROM sale_events
                 WHERE id = :event_id AND user_id = :organizer_id
                   AND status IN ('scheduled', 'active')
                 FOR UPDATE",
                ['event_id' => $eventId, 'organizer_id' => $organizerId]
            )->fetch();
            if (!$event) {
                throw new DomainException('Only the organizer can add items to an active or scheduled event.');
            }
            $item = $this->query(
                "SELECT id FROM items
                 WHERE id = :item_id AND user_id = :organizer_id
                   AND status = 'available' AND moderation = 'visible' AND listing_type = 'sell'
                 FOR UPDATE",
                ['item_id' => $itemId, 'organizer_id' => $organizerId]
            )->fetch();
            if (!$item) {
                throw new DomainException('Choose an available, visible sale listing that belongs to you.');
            }
            $existing = $this->query(
                'SELECT item_id FROM sale_event_items WHERE event_id = :event_id AND item_id = :item_id',
                ['event_id' => $eventId, 'item_id' => $itemId]
            )->fetch();
            if ($existing) {
                throw new DomainException('This listing is already linked to the event.');
            }
            $this->query(
                'INSERT INTO sale_event_items (event_id, item_id) VALUES (:event_id, :item_id)',
                ['event_id' => $eventId, 'item_id' => $itemId]
            );
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function removeItem(int $eventId, int $organizerId, int $itemId): bool
    {
        return $this->query(
            "DELETE ei FROM sale_event_items ei
             JOIN sale_events e ON e.id = ei.event_id
             WHERE ei.event_id = :event_id AND ei.item_id = :item_id AND e.user_id = :organizer_id",
            ['event_id' => $eventId, 'item_id' => $itemId, 'organizer_id' => $organizerId]
        )->rowCount() > 0;
    }
}
