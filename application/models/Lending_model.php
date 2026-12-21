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
               AND listing_type = 'lend'
               AND NOT EXISTS (
                   SELECT 1 FROM lending_items l
                   WHERE l.item_id = items.id AND l.status IN ('available', 'requested', 'borrowed')
               )
             ORDER BY title",
            ['owner_id' => $ownerId]
        )->fetchAll();
    }

    public function create(int $ownerId, array $data): int
    {
        $owned = $this->query(
            "SELECT id FROM items
             WHERE id = :item_id AND user_id = :owner_id AND status = 'available'
               AND moderation = 'visible' AND listing_type = 'lend'
               AND NOT EXISTS (
                   SELECT 1 FROM lending_items l
                   WHERE l.item_id = items.id AND l.status IN ('available', 'requested', 'borrowed')
               )",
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
                 lending_terms = :lending_terms
             WHERE id = :id AND owner_id = :owner_id',
            [
                'available_from' => $data['available_from'] ?: null,
                'available_until' => $data['available_until'] ?: null,
                'lending_terms' => $data['lending_terms'] ?: null,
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

    public function requestBorrow(int $id, int $borrowerId): bool
    {
        return $this->query(
            "UPDATE lending_items l
             JOIN items i ON i.id = l.item_id
             SET l.borrower_id = :borrower_id, l.status = 'requested'
             WHERE l.id = :id AND l.owner_id <> :different_borrower
               AND l.borrower_id IS NULL AND l.status = 'available'
               AND i.status = 'available' AND i.moderation = 'visible' AND i.listing_type = 'lend'",
            ['borrower_id' => $borrowerId, 'id' => $id, 'different_borrower' => $borrowerId]
        )->rowCount() > 0;
    }

    public function respondToRequest(int $id, int $ownerId, string $decision): bool
    {
        $this->pdo->beginTransaction();
        try {
            $record = $this->query(
                'SELECT status, borrower_id, item_id FROM lending_items
                 WHERE id = :id AND owner_id = :owner_id FOR UPDATE',
                ['id' => $id, 'owner_id' => $ownerId]
            )->fetch();
            if (!$record || $record['status'] !== 'requested' || $record['borrower_id'] === null) {
                $this->pdo->rollBack();
                return false;
            }

            if ($decision === 'accept') {
                $item = $this->query(
                    "SELECT id FROM items
                     WHERE id = :item_id AND user_id = :owner_id AND status = 'available'
                       AND listing_type = 'lend' AND moderation = 'visible'
                     FOR UPDATE",
                    ['item_id' => $record['item_id'], 'owner_id' => $ownerId]
                )->fetch();
                if (!$item) {
                    throw new DomainException('The lending item is no longer available.');
                }
                $reserved = $this->query(
                    "UPDATE items SET status = 'reserved'
                     WHERE id = :item_id AND user_id = :owner_id AND status = 'available'",
                    ['item_id' => $record['item_id'], 'owner_id' => $ownerId]
                )->rowCount();
                if ($reserved !== 1) {
                    throw new DomainException('The lending item is no longer available.');
                }
                $this->query(
                    "UPDATE lending_items SET status = 'borrowed'
                     WHERE id = :id AND owner_id = :owner_id AND status = 'requested'",
                    ['id' => $id, 'owner_id' => $ownerId]
                );
            } else {
                $this->query(
                    "UPDATE lending_items SET status = 'available', borrower_id = NULL
                     WHERE id = :id AND owner_id = :owner_id AND status = 'requested'",
                    ['id' => $id, 'owner_id' => $ownerId]
                );
            }
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function markReturned(int $id, int $ownerId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $record = $this->query(
                "SELECT l.item_id, i.status AS item_status, i.user_id AS item_owner_id
                 FROM lending_items l
                 JOIN items i ON i.id = l.item_id
                 WHERE l.id = :id AND l.owner_id = :owner_id AND l.status = 'borrowed'
                 FOR UPDATE",
                ['id' => $id, 'owner_id' => $ownerId]
            )->fetch();
            if (!$record || (int)$record['item_owner_id'] !== $ownerId
                || !in_array($record['item_status'], ['available', 'reserved'], true)) {
                $this->pdo->rollBack();
                return false;
            }
            if ($record['item_status'] === 'reserved') {
                $this->query(
                    "UPDATE items SET status = 'available'
                     WHERE id = :item_id AND user_id = :owner_id AND status = 'reserved'",
                    ['item_id' => $record['item_id'], 'owner_id' => $ownerId]
                );
            }
            $this->query(
                "UPDATE lending_items SET status = 'returned'
                 WHERE id = :id AND owner_id = :owner_id AND status = 'borrowed'",
                ['id' => $id, 'owner_id' => $ownerId]
            );
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function closeOffer(int $id, int $ownerId): bool
    {
        return $this->query(
            "UPDATE lending_items SET status = 'closed'
             WHERE id = :id AND owner_id = :owner_id AND status = 'available'",
            ['id' => $id, 'owner_id' => $ownerId]
        )->rowCount() > 0;
    }

    public function reopenOffer(int $id, int $ownerId): bool
    {
        return $this->query(
            "UPDATE lending_items SET status = 'available', borrower_id = NULL
             WHERE id = :id AND owner_id = :owner_id AND status IN ('closed', 'returned')",
            ['id' => $id, 'owner_id' => $ownerId]
        )->rowCount() > 0;
    }

    public function deleteOwned(int $id, int $ownerId): bool
    {
        return $this->query(
            "DELETE FROM lending_items
             WHERE id = :id AND owner_id = :owner_id AND status IN ('available', 'closed')",
            ['id' => $id, 'owner_id' => $ownerId]
        )->rowCount() > 0;
    }
}
