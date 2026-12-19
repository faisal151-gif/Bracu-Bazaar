<?php
defined('BASEPATH') OR exit('No direct script access allowed');


/**
 * SRS R14: Free Giveaway Corner.
 */
class Giveaway_model extends MY_Model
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
            'SELECT g.*, i.title AS item_title, i.description AS item_description,
                    i.category, i.image, u.full_name AS owner_name
             FROM giveaways g
             JOIN items i ON i.id = g.item_id
             JOIN users u ON u.id = g.user_id
             WHERE i.moderation = \'visible\'
             ORDER BY g.created_at DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $row = $this->query(
            'SELECT g.*, i.title AS item_title, i.description AS item_description,
                    i.category, i.image, u.full_name AS owner_name
             FROM giveaways g
             JOIN items i ON i.id = g.item_id
             JOIN users u ON u.id = g.user_id
             WHERE g.id = :id',
            ['id' => $id]
        )->fetch();
        return $row ?: null;
    }

    public function availableItems(int $ownerId): array
    {
        return $this->query(
            "SELECT id, title, category FROM items
             WHERE user_id = :owner_id AND status = 'available' AND moderation = 'visible'
               AND listing_type = 'giveaway'
             ORDER BY title",
            ['owner_id' => $ownerId]
        )->fetchAll();
    }

    public function create(int $ownerId, array $data): int
    {
        $item = $this->query(
            "SELECT id FROM items
             WHERE id = :item_id AND user_id = :owner_id AND status = 'available' AND moderation = 'visible'
               AND listing_type = 'giveaway'",
            ['item_id' => $data['item_id'], 'owner_id' => $ownerId]
        )->fetch();
        if (!$item) {
            throw new DomainException('Choose an available giveaway listing that belongs to you.');
        }

        $this->query(
            'INSERT INTO giveaways (item_id, user_id, pickup_location, status)
             VALUES (:item_id, :user_id, :pickup_location, :status)',
            [
                'item_id' => $data['item_id'],
                'user_id' => $ownerId,
                'pickup_location' => $data['pickup_location'] ?: null,
                'status' => 'available',
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function updateOwned(int $id, int $ownerId, array $data): bool
    {
        $statement = $this->query(
            'UPDATE giveaways SET pickup_location = :pickup_location, status = :status
             WHERE id = :id AND user_id = :user_id',
            [
                'pickup_location' => $data['pickup_location'] ?: null,
                'status' => $data['status'],
                'id' => $id,
                'user_id' => $ownerId,
            ]
        );
        if ($statement->rowCount() > 0) {
            return true;
        }
        return (bool)$this->query(
            'SELECT id FROM giveaways WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $ownerId]
        )->fetch();
    }

    public function deleteOwned(int $id, int $ownerId): bool
    {
        return $this->query(
            'DELETE FROM giveaways WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $ownerId]
        )->rowCount() > 0;
    }
}
