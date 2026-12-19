<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F8: Campus Meetup Scheduler at designated BRAC University safe spots.
 */
class Meetup_model extends Table_model
{
    protected const TABLE = 'meetups';

    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'models/Offer_model.php';
        Offer_model::ensureSchema($this->pdo);
    }

    public const SAFE_LOCATIONS = [
        'UB2 Ground Floor Plaza',
        'Merul Badda Campus Main Gate Security Desk',
        'Prangon (Open Courtyard)',
        'Central Library Entrance (Level 3)',
        'Cafeteria Common Area (Level 6)',
        'Student Lounge / Indoor Games Room',
        'UB1 / UB2 Admission Office Lobby',
        'BRACU Cafeteria',
        'BRACU Library',
    ];

    public function findItemWithSeller(int $itemId): ?array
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

    public function findUser(int $userId): ?array
    {
        $row = $this->query(
            'SELECT id, full_name, student_id, department, email FROM users WHERE id = :id',
            ['id' => $userId]
        )->fetch();
        return $row ?: null;
    }

    public function proposableDealsForUser(int $userId): array
    {
        $deals = [];
        $seen = [];

        // 1. Accepted or open offers involving this user (as buyer or seller)
        $offerRows = $this->query(
            "SELECT o.item_id, o.buyer_id, o.seller_id, i.title, i.price,
                    buyer.full_name AS buyer_name, seller.full_name AS seller_name
             FROM offers o
             JOIN items i ON i.id = o.item_id
             JOIN users buyer ON buyer.id = o.buyer_id
             JOIN users seller ON seller.id = o.seller_id
             WHERE (o.buyer_id = :u_buyer OR o.seller_id = :u_seller)
               AND o.status IN ('accepted', 'open')
               AND i.status IN ('available', 'reserved')
             ORDER BY o.updated_at DESC",
            ['u_buyer' => $userId, 'u_seller' => $userId]
        )->fetchAll();

        foreach ($offerRows as $r) {
            $key = $r['item_id'] . ':' . $r['buyer_id'];
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $deals[] = [
                    'pair' => $key,
                    'label' => $r['title'] . ' — Buyer: ' . $r['buyer_name'] . ' / Seller: ' . $r['seller_name'],
                ];
            }
        }

        // 2. Any available/reserved listing where the current user can propose as buyer
        $itemRows = $this->query(
            "SELECT i.id AS item_id, i.user_id AS seller_id, i.title, u.full_name AS seller_name
             FROM items i
             JOIN users u ON u.id = i.user_id
             WHERE i.user_id <> :buyer_id
               AND i.status IN ('available', 'reserved')
             ORDER BY i.created_at DESC, i.id DESC",
            ['buyer_id' => $userId]
        )->fetchAll();

        foreach ($itemRows as $r) {
            $key = $r['item_id'] . ':' . $userId;
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $deals[] = [
                    'pair' => $key,
                    'label' => $r['title'] . ' (Seller: ' . $r['seller_name'] . ')',
                ];
            }
        }

        return $deals;
    }

    public function hasActiveMeetup(int $itemId, int $buyerId): bool
    {
        return (bool)$this->query(
            "SELECT id FROM meetups
             WHERE item_id = :item_id AND buyer_id = :buyer_id
               AND status IN ('proposed', 'confirmed')
             LIMIT 1",
            ['item_id' => $itemId, 'buyer_id' => $buyerId]
        )->fetch();
    }

    public function propose(
        int $itemId,
        int $buyerId,
        int $sellerId,
        int $proposedBy,
        string $location,
        string $date,
        string $time,
        string $note
    ): int {
        $cleanNote = trim($note) !== '' ? substr(trim($note), 0, 255) : null;

        $this->query(
            "INSERT INTO meetups
                (item_id, buyer_id, seller_id, proposed_by, location, meetup_date, meetup_time, note, status)
             VALUES
                (:item_id, :buyer_id, :seller_id, :proposed_by, :location, :m_date, :m_time, :note, 'proposed')",
            [
                'item_id' => $itemId,
                'buyer_id' => $buyerId,
                'seller_id' => $sellerId,
                'proposed_by' => $proposedBy,
                'location' => substr($location, 0, 120),
                'm_date' => $date,
                'm_time' => $time,
                'note' => $cleanNote,
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function findForParticipant(int $meetupId, int $userId): ?array
    {
        $row = $this->query(
            'SELECT m.*, i.title AS item_title, i.price AS item_price,
                    buyer.full_name AS buyer_name, seller.full_name AS seller_name,
                    proposer.full_name AS proposer_name
             FROM meetups m
             JOIN items i ON i.id = m.item_id
             JOIN users buyer ON buyer.id = m.buyer_id
             JOIN users seller ON seller.id = m.seller_id
             JOIN users proposer ON proposer.id = m.proposed_by
             WHERE m.id = :id AND (m.buyer_id = :u_buyer OR m.seller_id = :u_seller)',
            ['id' => $meetupId, 'u_buyer' => $userId, 'u_seller' => $userId]
        )->fetch();
        return $row ?: null;
    }

    public function confirm(int $meetupId): void
    {
        $this->query(
            "UPDATE meetups SET status = 'confirmed' WHERE id = :id AND status = 'proposed'",
            ['id' => $meetupId]
        );
    }

    public function reschedule(
        int $meetupId,
        int $proposedBy,
        string $location,
        string $date,
        string $time,
        string $note
    ): void {
        $cleanNote = trim($note) !== '' ? substr(trim($note), 0, 255) : null;

        $this->query(
            "UPDATE meetups
             SET location = :location,
                 meetup_date = :m_date,
                 meetup_time = :m_time,
                 note = :note,
                 status = 'proposed',
                 proposed_by = :proposed_by
             WHERE id = :id AND status IN ('proposed', 'confirmed')",
            [
                'location' => substr($location, 0, 120),
                'm_date' => $date,
                'm_time' => $time,
                'note' => $cleanNote,
                'proposed_by' => $proposedBy,
                'id' => $meetupId,
            ]
        );
    }

    public function setStatus(int $meetupId, string $status): void
    {
        $this->query(
            'UPDATE meetups SET status = :status WHERE id = :id',
            ['status' => $status, 'id' => $meetupId]
        );
    }

    public function forUser(int $userId, string $group = 'active'): array
    {
        $isActive = ($group === 'active');
        $statusClause = $isActive
            ? "m.status IN ('proposed', 'confirmed')"
            : "m.status IN ('declined', 'cancelled', 'completed')";
        $orderClause = $isActive
            ? 'm.meetup_date ASC, m.meetup_time ASC'
            : 'm.updated_at DESC, m.id DESC';

        return $this->query(
            "SELECT m.*, i.title AS item_title, i.image, i.price AS item_price,
                    buyer.full_name AS buyer_name, seller.full_name AS seller_name,
                    proposer.full_name AS proposer_name
             FROM meetups m
             JOIN items i ON i.id = m.item_id
             JOIN users buyer ON buyer.id = m.buyer_id
             JOIN users seller ON seller.id = m.seller_id
             JOIN users proposer ON proposer.id = m.proposed_by
             WHERE (m.buyer_id = :u_buyer OR m.seller_id = :u_seller)
               AND {$statusClause}
             ORDER BY {$orderClause}",
            ['u_buyer' => $userId, 'u_seller' => $userId]
        )->fetchAll();
    }

    public function pendingCountForUser(int $userId): int
    {
        $row = $this->query(
            "SELECT COUNT(*) AS c
             FROM meetups
             WHERE status = 'proposed'
               AND proposed_by <> :u_prop
               AND (buyer_id = :u_buyer OR seller_id = :u_seller)",
            ['u_prop' => $userId, 'u_buyer' => $userId, 'u_seller' => $userId]
        )->fetch();
        return $row ? (int)$row['c'] : 0;
    }

    public function userName(int $userId): string
    {
        $row = $this->query('SELECT full_name FROM users WHERE id = :id', ['id' => $userId])->fetch();
        return $row ? (string)$row['full_name'] : 'Student';
    }

    public function notify(int $userId, int $itemId, string $message): void
    {
        $this->query(
            'INSERT INTO notifications (user_id, item_id, message) VALUES (:user_id, :item_id, :message)',
            [
                'user_id' => $userId,
                'item_id' => $itemId,
                'message' => substr($message, 0, 255),
            ]
        );
    }
}
