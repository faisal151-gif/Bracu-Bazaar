<?php
defined('BASEPATH') OR exit('No direct script access allowed');


/**
 * SRS R12: Item Lending & Borrowing.
 */
class Lending_model extends MY_Model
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
            'SELECT l.*, i.title AS item_title, i.category, owner.full_name AS owner_name,
                    borrower.full_name AS borrower_name
             FROM lending_items l
             JOIN items i ON i.id = l.item_id
             JOIN users owner ON owner.id = l.owner_id
             LEFT JOIN users borrower ON borrower.id = l.borrower_id
             WHERE i.moderation = \'visible\'
             ORDER BY l.created_at DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $row = $this->query(
            'SELECT l.*, i.title AS item_title, i.category, owner.full_name AS owner_name,
                    borrower.full_name AS borrower_name
             FROM lending_items l
             JOIN items i ON i.id = l.item_id
             JOIN users owner ON owner.id = l.owner_id
             LEFT JOIN users borrower ON borrower.id = l.borrower_id
             WHERE l.id = :id',
            ['id' => $id]
        )->fetch();
        return $row ?: null;
    }

    public function availableItems(int $ownerId): array
    {
        return $this->query(
            "SELECT id, title, category FROM items
             WHERE user_id = :owner_id AND status = 'available' AND moderation = 'visible'
             ORDER BY title",
            ['owner_id' => $ownerId]
        )->fetchAll();
    }

    public function create(int $ownerId, array $data): int
    {
        $owned = $this->query(
            "SELECT id FROM items WHERE id = :item_id AND user_id = :owner_id AND status = 'available' AND moderation = 'visible'",
            ['item_id' => $data['item_id'], 'owner_id' => $ownerId]
        )->fetch();
        if (!$owned) {
            throw new DomainException('Choose an available item that belongs to you.');
        }

        $this->query(
            'INSERT INTO lending_items
                (item_id, owner_id, available_from, available_until, lending_terms, status)
             VALUES
                (:item_id, :owner_id, :available_from, :available_until, :lending_terms, :status)',
            [
                'item_id' => $data['item_id'],
                'owner_id' => $ownerId,
                'available_from' => $data['available_from'] ?: null,
                'available_until' => $data['available_until'] ?: null,
                'lending_terms' => $data['lending_terms'] ?: null,
                'status' => 'available',
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function updateOwned(int $id, int $ownerId, array $data): bool
    {
        $statement = $this->query(
            'UPDATE lending_items
             SET available_from = :available_from, available_until = :available_until,
                 lending_terms = :lending_terms, status = :status
             WHERE id = :id AND owner_id = :owner_id',
            [
                'available_from' => $data['available_from'] ?: null,
                'available_until' => $data['available_until'] ?: null,
                'lending_terms' => $data['lending_terms'] ?: null,
                'status' => $data['status'],
                'id' => $id,
                'owner_id' => $ownerId,
            ]
        );
        if ($statement->rowCount() > 0) {
            return true;
        }
        return (bool)$this->query(
            'SELECT id FROM lending_items WHERE id = :id AND owner_id = :owner_id',
            ['id' => $id, 'owner_id' => $ownerId]
        )->fetch();
    }

    public function deleteOwned(int $id, int $ownerId): bool
    {
        return $this->query(
            'DELETE FROM lending_items WHERE id = :id AND owner_id = :owner_id',
            ['id' => $id, 'owner_id' => $ownerId]
        )->rowCount() > 0;
    }
}
