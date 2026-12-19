<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F9: Peer responses linking an available listing to a wanted request.
 */
class Wanted_response_model extends Table_model
{
    protected const TABLE = 'wanted_responses';

    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'models/Offer_model.php';
        Offer_model::ensureSchema($this->pdo);
    }

    public function exists(int $wantedId, int $itemId): bool
    {
        return (bool)$this->query(
            'SELECT id FROM wanted_responses WHERE wanted_id = :wanted_id AND item_id = :item_id LIMIT 1',
            ['wanted_id' => $wantedId, 'item_id' => $itemId]
        )->fetch();
    }

    public function create(int $wantedId, int $userId, int $itemId, string $message): int
    {
        $cleanMessage = trim($message) !== '' ? substr(trim($message), 0, 255) : null;

        $this->query(
            'INSERT INTO wanted_responses (wanted_id, user_id, item_id, message)
             VALUES (:wanted_id, :user_id, :item_id, :message)',
            [
                'wanted_id' => $wantedId,
                'user_id' => $userId,
                'item_id' => $itemId,
                'message' => $cleanMessage,
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function forWanted(int $wantedId): array
    {
        return $this->query(
            'SELECT r.*, i.title AS item_title, i.price AS item_price, i.listing_type, i.status AS item_status,
                    u.full_name AS responder_name, u.department AS responder_dept
             FROM wanted_responses r
             JOIN items i ON i.id = r.item_id
             JOIN users u ON u.id = r.user_id
             WHERE r.wanted_id = :wanted_id
             ORDER BY r.created_at DESC, r.id DESC',
            ['wanted_id' => $wantedId]
        )->fetchAll();
    }
}
