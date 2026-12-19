<?php
defined('BASEPATH') OR exit('No direct script access allowed');


/**
 * SRS R13: Book Swap Exchange.
 */
class Book_swap_model extends MY_Model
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
            'SELECT s.*, offered.title AS offered_title, requested.title AS requested_title,
                    proposer.full_name AS proposer_name, receiver.full_name AS receiver_name
             FROM book_swaps s
             JOIN items offered ON offered.id = s.offered_item_id
             LEFT JOIN items requested ON requested.id = s.requested_item_id
             JOIN users proposer ON proposer.id = s.proposer_id
             LEFT JOIN users receiver ON receiver.id = s.receiver_id
             WHERE offered.moderation = \'visible\'
             ORDER BY s.created_at DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $row = $this->query(
            'SELECT s.*, offered.title AS offered_title, offered.description AS offered_description,
                    requested.title AS requested_title, proposer.full_name AS proposer_name,
                    receiver.full_name AS receiver_name
             FROM book_swaps s
             JOIN items offered ON offered.id = s.offered_item_id
             LEFT JOIN items requested ON requested.id = s.requested_item_id
             JOIN users proposer ON proposer.id = s.proposer_id
             LEFT JOIN users receiver ON receiver.id = s.receiver_id
             WHERE s.id = :id',
            ['id' => $id]
        )->fetch();
        return $row ?: null;
    }

    public function ownedAvailableBooks(int $ownerId): array
    {
        return $this->query(
            "SELECT id, title, category FROM items
             WHERE user_id = :owner_id AND status = 'available' AND category = 'Book' AND moderation = 'visible'
             ORDER BY title",
            ['owner_id' => $ownerId]
        )->fetchAll();
    }

    public function availableBooks(): array
    {
        return $this->query(
            "SELECT i.id, i.title, i.category, u.full_name AS owner_name
             FROM items i JOIN users u ON u.id = i.user_id
             WHERE i.status = 'available' AND i.category = 'Book' AND i.moderation = 'visible'
             ORDER BY i.title"
        )->fetchAll();
    }

    public function create(int $proposerId, array $data): int
    {
        $offered = $this->query(
            "SELECT id FROM items
             WHERE id = :item_id AND user_id = :proposer_id
               AND status = 'available' AND category = 'Book' AND moderation = 'visible'",
            ['item_id' => $data['offered_item_id'], 'proposer_id' => $proposerId]
        )->fetch();
        if (!$offered) {
            throw new DomainException('Choose an available book that belongs to you.');
        }

        if ($data['requested_item_id'] !== null) {
            $requested = $this->query(
                "SELECT id FROM items
                 WHERE id = :item_id AND status = 'available' AND category = 'Book' AND moderation = 'visible'
                   AND user_id <> :proposer_id",
                ['item_id' => $data['requested_item_id'], 'proposer_id' => $proposerId]
            )->fetch();
            if (!$requested) {
                throw new DomainException('The requested book is no longer available.');
            }
        }

        $this->query(
            'INSERT INTO book_swaps
                (offered_item_id, requested_item_id, proposer_id, note, status)
             VALUES (:offered_item_id, :requested_item_id, :proposer_id, :note, :status)',
            [
                'offered_item_id' => $data['offered_item_id'],
                'requested_item_id' => $data['requested_item_id'],
                'proposer_id' => $proposerId,
                'note' => $data['note'] ?: null,
                'status' => 'open',
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function updateOwned(int $id, int $proposerId, array $data): bool
    {
        $statement = $this->query(
            'UPDATE book_swaps SET note = :note, status = :status
             WHERE id = :id AND proposer_id = :proposer_id',
            [
                'note' => $data['note'] ?: null,
                'status' => $data['status'],
                'id' => $id,
                'proposer_id' => $proposerId,
            ]
        );
        if ($statement->rowCount() > 0) {
            return true;
        }
        return (bool)$this->query(
            'SELECT id FROM book_swaps WHERE id = :id AND proposer_id = :proposer_id',
            ['id' => $id, 'proposer_id' => $proposerId]
        )->fetch();
    }

    public function deleteOwned(int $id, int $proposerId): bool
    {
        return $this->query(
            'DELETE FROM book_swaps WHERE id = :id AND proposer_id = :proposer_id',
            ['id' => $id, 'proposer_id' => $proposerId]
        )->rowCount() > 0;
    }
}
