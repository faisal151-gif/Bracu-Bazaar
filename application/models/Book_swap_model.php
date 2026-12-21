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
                    requested.title AS requested_title, requested.user_id AS requested_owner_id,
                    proposer.full_name AS proposer_name,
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
             WHERE user_id = :owner_id AND status = 'available' AND category = 'Book'
               AND listing_type = 'swap' AND moderation = 'visible'
               AND NOT EXISTS (
                   SELECT 1 FROM book_swaps s
                   WHERE s.offered_item_id = items.id AND s.status IN ('open', 'accepted')
               )
               AND NOT EXISTS (
                   SELECT 1 FROM book_swap_responses r
                   JOIN book_swaps active_swap ON active_swap.id = r.swap_id
                   WHERE r.offered_item_id = items.id AND r.status IN ('pending', 'accepted')
                     AND active_swap.status IN ('open', 'accepted')
               )
             ORDER BY title",
            ['owner_id' => $ownerId]
        )->fetchAll();
    }

    public function availableBooks(int $excludingUserId): array
    {
        return $this->query(
            "SELECT i.id, i.title, i.category, u.full_name AS owner_name
             FROM items i JOIN users u ON u.id = i.user_id
             WHERE i.status = 'available' AND i.category = 'Book' AND i.moderation = 'visible'
               AND i.user_id <> :owner_id
             ORDER BY i.title",
            ['owner_id' => $excludingUserId]
        )->fetchAll();
    }

    public function create(int $proposerId, array $data): int
    {
        $offered = $this->query(
            "SELECT id FROM items
             WHERE id = :item_id AND user_id = :proposer_id
               AND status = 'available' AND category = 'Book'
               AND listing_type = 'swap' AND moderation = 'visible'
               AND NOT EXISTS (
                   SELECT 1 FROM book_swaps s
                   WHERE s.offered_item_id = items.id AND s.status IN ('open', 'accepted')
               )
               AND NOT EXISTS (
                   SELECT 1 FROM book_swap_responses r
                   JOIN book_swaps active_swap ON active_swap.id = r.swap_id
                   WHERE r.offered_item_id = items.id AND r.status IN ('pending', 'accepted')
                     AND active_swap.status IN ('open', 'accepted')
               )",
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

    public function pendingResponses(int $swapId, int $proposerId): array
    {
        return $this->query(
            "SELECT r.id, r.responder_id, r.offered_item_id, i.title AS offered_title,
                    u.full_name AS responder_name, r.created_at
             FROM book_swap_responses r
             JOIN items i ON i.id = r.offered_item_id
             JOIN users u ON u.id = r.responder_id
             JOIN book_swaps s ON s.id = r.swap_id
             WHERE r.swap_id = :swap_id AND s.proposer_id = :proposer_id
               AND r.status = 'pending'
             ORDER BY r.created_at",
            ['swap_id' => $swapId, 'proposer_id' => $proposerId]
        )->fetchAll();
    }

    public function createResponse(int $swapId, int $responderId, int $offeredItemId): void
    {
        $this->pdo->beginTransaction();
        try {
            $swap = $this->query(
                "SELECT proposer_id FROM book_swaps
                 WHERE id = :swap_id AND status = 'open' AND requested_item_id IS NULL
                 FOR UPDATE",
                ['swap_id' => $swapId]
            )->fetch();
            if (!$swap || (int)$swap['proposer_id'] === $responderId) {
                throw new DomainException('This swap is not open to responses.');
            }
            $item = $this->query(
                "SELECT id FROM items
                 WHERE id = :item_id AND user_id = :responder_id AND status = 'available'
                   AND category = 'Book' AND listing_type = 'swap' AND moderation = 'visible'
                   AND NOT EXISTS (
                       SELECT 1 FROM book_swaps s
                       WHERE s.offered_item_id = items.id AND s.status IN ('open', 'accepted')
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM book_swap_responses r
                       JOIN book_swaps active_swap ON active_swap.id = r.swap_id
                       WHERE r.offered_item_id = items.id AND r.status IN ('pending', 'accepted')
                         AND active_swap.status IN ('open', 'accepted')
                   )
                 FOR UPDATE",
                ['item_id' => $offeredItemId, 'responder_id' => $responderId]
            )->fetch();
            if (!$item) {
                throw new DomainException('Choose an available book listing of type Swap that belongs to you.');
            }
            $existing = $this->query(
                'SELECT id FROM book_swap_responses
                 WHERE swap_id = :swap_id AND offered_item_id = :item_id',
                ['swap_id' => $swapId, 'item_id' => $offeredItemId]
            )->fetch();
            if ($existing) {
                throw new DomainException('This book has already been offered for this swap.');
            }
            $this->query(
                "INSERT INTO book_swap_responses (swap_id, responder_id, offered_item_id)
                 VALUES (:swap_id, :responder_id, :offered_item_id)",
                ['swap_id' => $swapId, 'responder_id' => $responderId, 'offered_item_id' => $offeredItemId]
            );
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function respondToRequestedSwap(int $swapId, int $receiverId, string $decision): void
    {
        $this->pdo->beginTransaction();
        try {
            $swap = $this->query(
                "SELECT s.*, requested.user_id AS requested_owner_id
                 FROM book_swaps s
                 JOIN items requested ON requested.id = s.requested_item_id
                 WHERE s.id = :swap_id AND s.status = 'open' AND s.requested_item_id IS NOT NULL
                 FOR UPDATE",
                ['swap_id' => $swapId]
            )->fetch();
            if (!$swap || (int)$swap['requested_owner_id'] !== $receiverId
                || (int)$swap['proposer_id'] === $receiverId) {
                throw new DomainException('This swap request is no longer available to you.');
            }
            if ($decision === 'accept') {
                $this->reserveSwapItems($swap, $receiverId, (int)$swap['requested_item_id']);
            } else {
                $this->query(
                    "UPDATE book_swaps SET status = 'rejected', receiver_id = :receiver_id
                     WHERE id = :swap_id AND status = 'open'",
                    ['receiver_id' => $receiverId, 'swap_id' => $swapId]
                );
            }
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function decideResponse(int $swapId, int $responseId, int $proposerId, string $decision): void
    {
        $this->pdo->beginTransaction();
        try {
            $swap = $this->query(
                "SELECT * FROM book_swaps
                 WHERE id = :swap_id AND proposer_id = :proposer_id
                   AND status = 'open' AND requested_item_id IS NULL
                 FOR UPDATE",
                ['swap_id' => $swapId, 'proposer_id' => $proposerId]
            )->fetch();
            $response = $this->query(
                "SELECT * FROM book_swap_responses
                 WHERE id = :response_id AND swap_id = :swap_id AND status = 'pending'
                 FOR UPDATE",
                ['response_id' => $responseId, 'swap_id' => $swapId]
            )->fetch();
            if (!$swap || !$response) {
                throw new DomainException('This swap response is no longer available.');
            }

            if ($decision === 'accept') {
                $this->reserveSwapItems($swap, (int)$response['responder_id'], (int)$response['offered_item_id']);
                $this->query(
                    "UPDATE book_swap_responses SET status = 'accepted'
                     WHERE id = :response_id",
                    ['response_id' => $responseId]
                );
                $this->query(
                    "UPDATE book_swap_responses SET status = 'rejected'
                     WHERE swap_id = :swap_id AND id <> :response_id AND status = 'pending'",
                    ['swap_id' => $swapId, 'response_id' => $responseId]
                );
            } else {
                $this->query(
                    "UPDATE book_swap_responses SET status = 'rejected'
                     WHERE id = :response_id",
                    ['response_id' => $responseId]
                );
            }
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    private function reserveSwapItems(array $swap, int $receiverId, int $requestedItemId): void
    {
        if ($requestedItemId === (int)$swap['offered_item_id']) {
            throw new DomainException('You cannot swap a book for itself.');
        }
        $offered = $this->query(
            "UPDATE items SET status = 'reserved'
             WHERE id = :item_id AND user_id = :owner_id AND status = 'available'
               AND category = 'Book' AND listing_type = 'swap' AND moderation = 'visible'",
            ['item_id' => $swap['offered_item_id'], 'owner_id' => $swap['proposer_id']]
        )->rowCount();
        $requested = $this->query(
            "UPDATE items SET status = 'reserved'
             WHERE id = :item_id AND user_id = :owner_id AND status = 'available'
               AND category = 'Book' AND moderation = 'visible'",
            ['item_id' => $requestedItemId, 'owner_id' => $receiverId]
        )->rowCount();
        if ($offered !== 1 || $requested !== 1) {
            throw new DomainException('One of these books is no longer available for the swap.');
        }
        $this->query(
            "UPDATE book_swaps SET requested_item_id = :requested_item_id, receiver_id = :receiver_id,
                    status = 'accepted', proposer_confirmed_at = NULL, receiver_confirmed_at = NULL
             WHERE id = :swap_id AND status = 'open'",
            [
                'requested_item_id' => $requestedItemId,
                'receiver_id' => $receiverId,
                'swap_id' => $swap['id'],
            ]
        );
    }

    public function confirmCompletion(int $swapId, int $userId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $swap = $this->query(
                "SELECT * FROM book_swaps WHERE id = :swap_id AND status = 'accepted' FOR UPDATE",
                ['swap_id' => $swapId]
            )->fetch();
            if (!$swap || !in_array($userId, [(int)$swap['proposer_id'], (int)$swap['receiver_id']], true)) {
                throw new DomainException('Only the two students in an accepted swap can confirm it.');
            }
            if ((int)$swap['proposer_id'] === $userId) {
                $this->query(
                    'UPDATE book_swaps SET proposer_confirmed_at = COALESCE(proposer_confirmed_at, NOW())
                     WHERE id = :swap_id',
                    ['swap_id' => $swapId]
                );
            } else {
                $this->query(
                    'UPDATE book_swaps SET receiver_confirmed_at = COALESCE(receiver_confirmed_at, NOW())
                     WHERE id = :swap_id',
                    ['swap_id' => $swapId]
                );
            }
            $updated = $this->query('SELECT * FROM book_swaps WHERE id = :id', ['id' => $swapId])->fetch();
            $completed = $updated['proposer_confirmed_at'] !== null && $updated['receiver_confirmed_at'] !== null;
            if ($completed) {
                $offered = $this->query(
                    "UPDATE items SET user_id = :new_owner, listing_type = 'swap', price = 0, status = 'available'
                     WHERE id = :item_id AND user_id = :old_owner AND status = 'reserved'",
                    [
                        'new_owner' => $updated['receiver_id'],
                        'item_id' => $updated['offered_item_id'],
                        'old_owner' => $updated['proposer_id'],
                    ]
                )->rowCount();
                $requested = $this->query(
                    "UPDATE items SET user_id = :new_owner, listing_type = 'swap', price = 0, status = 'available'
                     WHERE id = :item_id AND user_id = :old_owner AND status = 'reserved'",
                    [
                        'new_owner' => $updated['proposer_id'],
                        'item_id' => $updated['requested_item_id'],
                        'old_owner' => $updated['receiver_id'],
                    ]
                )->rowCount();
                if ($offered !== 1 || $requested !== 1) {
                    throw new DomainException('The books could not be transferred because their reservation changed.');
                }
                $this->query(
                    "UPDATE book_swaps SET status = 'completed' WHERE id = :swap_id",
                    ['swap_id' => $swapId]
                );
            }
            $this->pdo->commit();
            return $completed;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function updateOwned(int $id, int $proposerId, array $data): bool
    {
        $statement = $this->query(
            "UPDATE book_swaps SET note = :note
             WHERE id = :id AND proposer_id = :proposer_id AND status = 'open'",
            [
                'note' => $data['note'] ?: null,
                'id' => $id,
                'proposer_id' => $proposerId,
            ]
        );
        if ($statement->rowCount() > 0) {
            return true;
        }
        return (bool)$this->query(
            "SELECT id FROM book_swaps WHERE id = :id AND proposer_id = :proposer_id AND status = 'open'",
            ['id' => $id, 'proposer_id' => $proposerId]
        )->fetch();
    }

    public function deleteOwned(int $id, int $proposerId): bool
    {
        return $this->query(
            "DELETE FROM book_swaps WHERE id = :id AND proposer_id = :proposer_id AND status = 'open'",
            ['id' => $id, 'proposer_id' => $proposerId]
        )->rowCount() > 0;
    }
}
