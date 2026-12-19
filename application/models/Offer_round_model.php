<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F6: Immutable history of offers, counter-offers, and negotiation actions.
 */
class Offer_round_model extends Table_model
{
    protected const TABLE = 'offer_rounds';

    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'models/Offer_model.php';
        Offer_model::ensureSchema($this->pdo);
    }

    public function add(int $offerId, int $userId, string $action, ?float $price, ?string $note): int
    {
        $cleanNote = ($note !== null && trim($note) !== '') ? substr(trim($note), 0, 255) : null;
        $formattedPrice = $price !== null ? number_format($price, 2, '.', '') : null;

        $this->query(
            'INSERT INTO offer_rounds (offer_id, user_id, action, price, note)
             VALUES (:offer_id, :user_id, :action, :price, :note)',
            [
                'offer_id' => $offerId,
                'user_id' => $userId,
                'action' => substr($action, 0, 15),
                'price' => $formattedPrice,
                'note' => $cleanNote,
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function forOffer(int $offerId): array
    {
        return $this->query(
            'SELECT r.*, u.full_name
             FROM offer_rounds r
             JOIN users u ON u.id = r.user_id
             WHERE r.offer_id = :offer_id
             ORDER BY r.id ASC',
            ['offer_id' => $offerId]
        )->fetchAll();
    }

    public function countForOffer(int $offerId): int
    {
        $row = $this->query(
            'SELECT COUNT(*) AS c FROM offer_rounds WHERE offer_id = :offer_id',
            ['offer_id' => $offerId]
        )->fetch();
        return $row ? (int)$row['c'] : 0;
    }
}
