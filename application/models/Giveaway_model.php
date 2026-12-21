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
                    i.category, i.image, u.full_name AS owner_name, claimant.full_name AS claimant_name
             FROM giveaways g
             JOIN items i ON i.id = g.item_id
             JOIN users u ON u.id = g.user_id
             LEFT JOIN users claimant ON claimant.id = g.claimed_by
             WHERE i.moderation = \'visible\'
             ORDER BY g.created_at DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $row = $this->query(
            'SELECT g.*, i.title AS item_title, i.description AS item_description,
                    i.category, i.image, u.full_name AS owner_name, claimant.full_name AS claimant_name
             FROM giveaways g
             JOIN items i ON i.id = g.item_id
             JOIN users u ON u.id = g.user_id
             LEFT JOIN users claimant ON claimant.id = g.claimed_by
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
               AND NOT EXISTS (
                   SELECT 1 FROM giveaways g
                   WHERE g.item_id = items.id AND g.status IN ('available', 'claimed')
               )
             ORDER BY title",
            ['owner_id' => $ownerId]
        )->fetchAll();
    }

    public function create(int $ownerId, array $data): int
    {
        $item = $this->query(
            "SELECT id FROM items
             WHERE id = :item_id AND user_id = :owner_id AND status = 'available' AND moderation = 'visible'
               AND listing_type = 'giveaway'
               AND NOT EXISTS (
                   SELECT 1 FROM giveaways g
                   WHERE g.item_id = items.id AND g.status IN ('available', 'claimed')
               )",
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

    public function updatePickupLocation(int $id, int $ownerId, string $pickupLocation): bool
    {
        $statement = $this->query(
            "UPDATE giveaways SET pickup_location = :pickup_location
             WHERE id = :id AND user_id = :user_id AND status = 'available'",
            [
                'pickup_location' => $pickupLocation ?: null,
                'id' => $id,
                'user_id' => $ownerId,
            ]
        );
        if ($statement->rowCount() > 0) {
            return true;
        }
        return (bool)$this->query(
            "SELECT id FROM giveaways
             WHERE id = :id AND user_id = :user_id AND status = 'available'",
            ['id' => $id, 'user_id' => $ownerId]
        )->fetch();
    }

    public function claim(int $id, int $claimantId): void
    {
        $this->pdo->beginTransaction();
        try {
            $giveaway = $this->query(
                "SELECT g.item_id, g.user_id, g.status, i.status AS item_status, i.moderation, i.listing_type
                 FROM giveaways g
                 JOIN items i ON i.id = g.item_id
                 WHERE g.id = :id
                 FOR UPDATE",
                ['id' => $id]
            )->fetch();
            if (!$giveaway || $giveaway['status'] !== 'available'
                || (int)$giveaway['user_id'] === $claimantId
                || $giveaway['item_status'] !== 'available'
                || $giveaway['moderation'] !== 'visible'
                || $giveaway['listing_type'] !== 'giveaway') {
                throw new DomainException('This giveaway is no longer available to claim.');
            }

            $reserved = $this->query(
                "UPDATE items SET status = 'reserved'
                 WHERE id = :item_id AND user_id = :owner_id AND status = 'available'
                   AND moderation = 'visible' AND listing_type = 'giveaway'",
                ['item_id' => $giveaway['item_id'], 'owner_id' => $giveaway['user_id']]
            )->rowCount();
            $claimed = $this->query(
                "UPDATE giveaways SET status = 'claimed', claimed_by = :claimant_id
                 WHERE id = :id AND status = 'available'",
                ['claimant_id' => $claimantId, 'id' => $id]
            )->rowCount();
            if ($reserved !== 1 || $claimed !== 1) {
                throw new DomainException('This giveaway was claimed by another student.');
            }
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function completeHandover(int $id, int $ownerId): void
    {
        $this->pdo->beginTransaction();
        try {
            $giveaway = $this->query(
                "SELECT g.item_id, g.claimed_by, i.user_id AS item_owner_id, i.status AS item_status
                 FROM giveaways g
                 JOIN items i ON i.id = g.item_id
                 WHERE g.id = :id AND g.user_id = :owner_id AND g.status = 'claimed'
                 FOR UPDATE",
                ['id' => $id, 'owner_id' => $ownerId]
            )->fetch();
            if (!$giveaway || $giveaway['claimed_by'] === null
                || (int)$giveaway['item_owner_id'] !== $ownerId
                || $giveaway['item_status'] !== 'reserved') {
                throw new DomainException('There is no active claim to complete for this giveaway.');
            }
            $transferred = $this->query(
                "UPDATE items
                 SET user_id = :claimant_id, status = 'sold', sold_price = 0, sold_at = NOW()
                 WHERE id = :item_id AND user_id = :owner_id AND status = 'reserved'",
                [
                    'claimant_id' => $giveaway['claimed_by'],
                    'item_id' => $giveaway['item_id'],
                    'owner_id' => $ownerId,
                ]
            )->rowCount();
            if ($transferred !== 1) {
                throw new DomainException('The item could not be transferred because its reservation changed.');
            }
            $this->query(
                "UPDATE giveaways SET status = 'completed'
                 WHERE id = :id AND user_id = :owner_id AND status = 'claimed'",
                ['id' => $id, 'owner_id' => $ownerId]
            );
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function withdraw(int $id, int $ownerId): bool
    {
        $this->pdo->beginTransaction();
        try {
            $giveaway = $this->query(
                "SELECT item_id FROM giveaways
                 WHERE id = :id AND user_id = :owner_id AND status = 'available'
                 FOR UPDATE",
                ['id' => $id, 'owner_id' => $ownerId]
            )->fetch();
            if (!$giveaway) {
                $this->pdo->rollBack();
                return false;
            }
            $this->query(
                "UPDATE giveaways SET status = 'withdrawn'
                 WHERE id = :id AND user_id = :owner_id AND status = 'available'",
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

    public function deleteOwned(int $id, int $ownerId): bool
    {
        return $this->query(
            "DELETE FROM giveaways
             WHERE id = :id AND user_id = :user_id AND status IN ('available', 'withdrawn')",
            ['id' => $id, 'user_id' => $ownerId]
        )->rowCount() > 0;
    }
}
