<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F7: Private buyer-seller conversation threads per listing.
 */
class Conversation_model extends Table_model
{
    protected const TABLE = 'conversations';

    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'models/Offer_model.php';
        Offer_model::ensureSchema($this->pdo);
    }

    public function findItem(int $itemId): ?array
    {
        $row = $this->query(
            'SELECT i.*, u.full_name AS seller_name, u.department AS seller_dept
             FROM items i
             JOIN users u ON u.id = i.user_id
             WHERE i.id = :id',
            ['id' => $itemId]
        )->fetch();
        return $row ?: null;
    }

    public function userExists(int $userId): bool
    {
        return (bool)$this->query('SELECT id FROM users WHERE id = :id', ['id' => $userId])->fetch();
    }

    public function availableItemsForBuyer(int $buyerId): array
    {
        return $this->query(
            "SELECT i.id, i.title, i.price, i.listing_type, i.status, u.full_name AS seller_name
             FROM items i
             JOIN users u ON u.id = i.user_id
             WHERE i.user_id <> :buyer_id
               AND i.status IN ('available', 'reserved')
               AND i.moderation = 'visible'
             ORDER BY i.created_at DESC, i.id DESC",
            ['buyer_id' => $buyerId]
        )->fetchAll();
    }

    public function findOrCreate(int $itemId, int $buyerId, int $sellerId): int
    {
        $existing = $this->query(
            'SELECT id FROM conversations WHERE item_id = :item_id AND buyer_id = :buyer_id LIMIT 1',
            ['item_id' => $itemId, 'buyer_id' => $buyerId]
        )->fetch();
        if ($existing) {
            return (int)$existing['id'];
        }

        $this->query(
            'INSERT INTO conversations (item_id, buyer_id, seller_id)
             VALUES (:item_id, :buyer_id, :seller_id)',
            ['item_id' => $itemId, 'buyer_id' => $buyerId, 'seller_id' => $sellerId]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function findLatestForSellerOnItem(int $itemId, int $sellerId): ?int
    {
        $row = $this->query(
            'SELECT id FROM conversations
             WHERE item_id = :item_id AND seller_id = :seller_id
             ORDER BY updated_at DESC, id DESC
             LIMIT 1',
            ['item_id' => $itemId, 'seller_id' => $sellerId]
        )->fetch();
        return $row ? (int)$row['id'] : null;
    }

    public function findForParticipant(int $convId, int $userId): ?array
    {
        $row = $this->query(
            'SELECT c.*, i.title AS item_title, i.price AS item_price, i.status AS item_status, i.listing_type,
                    buyer.full_name AS buyer_name, buyer.department AS buyer_dept,
                    seller.full_name AS seller_name, seller.department AS seller_dept
             FROM conversations c
             JOIN items i ON i.id = c.item_id
             JOIN users buyer ON buyer.id = c.buyer_id
             JOIN users seller ON seller.id = c.seller_id
             WHERE c.id = :id AND (c.buyer_id = :u_buyer OR c.seller_id = :u_seller)',
            ['id' => $convId, 'u_buyer' => $userId, 'u_seller' => $userId]
        )->fetch();
        return $row ?: null;
    }

    public function inboxForUser(int $userId): array
    {
        return $this->query(
            'SELECT c.*, i.title AS item_title, i.image, i.listing_type, i.price AS item_price,
                    buyer.full_name AS buyer_name, seller.full_name AS seller_name,
                    (SELECT m.body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_msg,
                    (SELECT m.created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_msg_time,
                    (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id <> :u_unread AND m.is_read = 0) AS unread_count
             FROM conversations c
             JOIN items i ON i.id = c.item_id
             JOIN users buyer ON buyer.id = c.buyer_id
             JOIN users seller ON seller.id = c.seller_id
             WHERE c.buyer_id = :u_buyer OR c.seller_id = :u_seller
             ORDER BY c.updated_at DESC, c.id DESC',
            ['u_unread' => $userId, 'u_buyer' => $userId, 'u_seller' => $userId]
        )->fetchAll();
    }

    public function touch(int $convId): void
    {
        $this->query('UPDATE conversations SET updated_at = NOW() WHERE id = :id', ['id' => $convId]);
    }
}
