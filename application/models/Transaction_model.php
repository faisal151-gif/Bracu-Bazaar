<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F10: Transaction History & Official Printable Digital Receipts.
 */
class Transaction_model extends Table_model
{
    protected const TABLE = 'transactions';

    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'models/Offer_model.php';
        Offer_model::ensureSchema($this->pdo);
    }

    public const LISTING_TYPE_LABELS = [
        'sell' => 'For Sale',
        'swap' => 'Swap',
        'lend' => 'Lend',
        'giveaway' => 'Give Away',
    ];

    public static function generateReceiptNo(): string
    {
        return 'BRACU-RCP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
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

    public function findUser(int $userId): ?array
    {
        $row = $this->query(
            'SELECT * FROM users WHERE id = :id',
            ['id' => $userId]
        )->fetch();
        return $row ?: null;
    }

    public function findByItemId(int $itemId): ?array
    {
        $row = $this->query(
            'SELECT * FROM transactions WHERE item_id = :item_id LIMIT 1',
            ['item_id' => $itemId]
        )->fetch();
        return $row ?: null;
    }

    public function findByReceiptNo(string $receiptNo): ?array
    {
        $row = $this->query(
            'SELECT t.*,
                    seller.full_name AS seller_name, seller.student_id AS seller_sid,
                    seller.department AS seller_dept, seller.email AS seller_email,
                    buyer.full_name AS buyer_name, buyer.student_id AS buyer_sid,
                    buyer.department AS buyer_dept, buyer.email AS buyer_email
             FROM transactions t
             JOIN users seller ON seller.id = t.seller_id
             JOIN users buyer ON buyer.id = t.buyer_id
             WHERE t.receipt_no = :receipt_no
             LIMIT 1',
            ['receipt_no' => $receiptNo]
        )->fetch();
        return $row ?: null;
    }

    public function purchasesForBuyer(int $buyerId): array
    {
        return $this->query(
            'SELECT t.*, seller.full_name AS counterparty_name, seller.department AS counterparty_dept
             FROM transactions t
             JOIN users seller ON seller.id = t.seller_id
             WHERE t.buyer_id = :buyer_id
             ORDER BY t.created_at DESC, t.id DESC',
            ['buyer_id' => $buyerId]
        )->fetchAll();
    }

    public function salesForSeller(int $sellerId): array
    {
        return $this->query(
            'SELECT t.*, buyer.full_name AS counterparty_name, buyer.department AS counterparty_dept
             FROM transactions t
             JOIN users buyer ON buyer.id = t.buyer_id
             WHERE t.seller_id = :seller_id
             ORDER BY t.created_at DESC, t.id DESC',
            ['seller_id' => $sellerId]
        )->fetchAll();
    }

    public function statsForUser(int $userId): array
    {
        $p = $this->query(
            'SELECT COUNT(*) AS c, COALESCE(SUM(final_price), 0) AS s FROM transactions WHERE buyer_id = :buyer_id',
            ['buyer_id' => $userId]
        )->fetch();

        $s = $this->query(
            'SELECT COUNT(*) AS c, COALESCE(SUM(final_price), 0) AS s FROM transactions WHERE seller_id = :seller_id',
            ['seller_id' => $userId]
        )->fetch();

        $pCount = $p ? (int)$p['c'] : 0;
        $sCount = $s ? (int)$s['c'] : 0;

        return [
            'purchases_count' => $pCount,
            'purchases_spent' => $p ? (float)$p['s'] : 0.0,
            'sales_count' => $sCount,
            'sales_earned' => $s ? (float)$s['s'] : 0.0,
            'total_deals' => $pCount + $sCount,
        ];
    }

    public function completableDealsForUser(int $userId): array
    {
        $deals = [];
        $seen = [];

        // 1. Confirmed meetups not yet recorded in transactions
        $meetups = $this->query(
            "SELECT m.id AS meetup_id, m.item_id, m.buyer_id, m.seller_id, m.location,
                    i.title, i.price,
                    buyer.full_name AS buyer_name, seller.full_name AS seller_name,
                    (SELECT o.id FROM offers o
                     WHERE o.item_id = m.item_id AND o.buyer_id = m.buyer_id AND o.status = 'accepted'
                     ORDER BY o.id DESC LIMIT 1) AS offer_id,
                    (SELECT o.current_price FROM offers o
                     WHERE o.item_id = m.item_id AND o.buyer_id = m.buyer_id AND o.status = 'accepted'
                     ORDER BY o.id DESC LIMIT 1) AS agreed_price
             FROM meetups m
             JOIN items i ON i.id = m.item_id
             JOIN users buyer ON buyer.id = m.buyer_id
             JOIN users seller ON seller.id = m.seller_id
             LEFT JOIN transactions t ON t.item_id = m.item_id
             WHERE (m.buyer_id = :u_buyer OR m.seller_id = :u_seller)
               AND m.status = 'confirmed'
               AND i.status <> 'sold'
               AND t.id IS NULL
             ORDER BY m.meetup_date ASC",
            ['u_buyer' => $userId, 'u_seller' => $userId]
        )->fetchAll();

        foreach ($meetups as $m) {
            $key = $m['item_id'] . ':' . $m['buyer_id'];
            $seen[$key] = true;
            $price = $m['agreed_price'] !== null ? (float)$m['agreed_price'] : (float)$m['price'];
            $qs = http_build_query([
                'action' => 'create',
                'item_id' => (int)$m['item_id'],
                'buyer_id' => (int)$m['buyer_id'],
                'offer_id' => $m['offer_id'] !== null ? (int)$m['offer_id'] : 0,
                'meetup_id' => (int)$m['meetup_id'],
                'final_price' => $price,
                'location' => $m['location'],
            ]);
            $deals[] = [
                'url' => '/f10?' . $qs,
                'label' => 'Confirmed Meetup: ' . $m['title'] . ' — Tk ' . number_format($price, 0) . ' at ' . $m['location'] . ' (' . $m['buyer_name'] . ' / ' . $m['seller_name'] . ')',
            ];
        }

        // 2. Accepted offers not yet recorded in transactions
        $offers = $this->query(
            "SELECT o.id AS offer_id, o.item_id, o.buyer_id, o.seller_id, o.current_price,
                    i.title, buyer.full_name AS buyer_name, seller.full_name AS seller_name
             FROM offers o
             JOIN items i ON i.id = o.item_id
             JOIN users buyer ON buyer.id = o.buyer_id
             JOIN users seller ON seller.id = o.seller_id
             LEFT JOIN transactions t ON t.item_id = o.item_id
             WHERE (o.buyer_id = :u_buyer OR o.seller_id = :u_seller)
               AND o.status = 'accepted'
               AND i.status <> 'sold'
               AND t.id IS NULL
             ORDER BY o.updated_at DESC",
            ['u_buyer' => $userId, 'u_seller' => $userId]
        )->fetchAll();

        foreach ($offers as $o) {
            $key = $o['item_id'] . ':' . $o['buyer_id'];
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $qs = http_build_query([
                'action' => 'create',
                'item_id' => (int)$o['item_id'],
                'buyer_id' => (int)$o['buyer_id'],
                'offer_id' => (int)$o['offer_id'],
                'final_price' => (float)$o['current_price'],
            ]);
            $deals[] = [
                'url' => '/f10?' . $qs,
                'label' => 'Accepted Offer: ' . $o['title'] . ' — Agreed Tk ' . number_format((float)$o['current_price'], 0) . ' (' . $o['buyer_name'] . ' / ' . $o['seller_name'] . ')',
            ];
        }

        // 3. Direct purchase handover on available listings where current user is buyer
        $items = $this->query(
            "SELECT i.id AS item_id, i.title, i.price, i.listing_type, u.full_name AS seller_name
             FROM items i
             JOIN users u ON u.id = i.user_id
             LEFT JOIN transactions t ON t.item_id = i.id
             WHERE i.user_id <> :buyer_id
               AND i.status = 'available'
               AND t.id IS NULL
             ORDER BY i.created_at DESC, i.id DESC",
            ['buyer_id' => $userId]
        )->fetchAll();

        foreach ($items as $it) {
            $key = $it['item_id'] . ':' . $userId;
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $qs = http_build_query([
                'action' => 'create',
                'item_id' => (int)$it['item_id'],
                'buyer_id' => $userId,
                'final_price' => (float)$it['price'],
            ]);
            $priceText = $it['listing_type'] === 'sell'
                ? 'Tk ' . number_format((float)$it['price'], 0)
                : ucfirst((string)$it['listing_type']);
            $deals[] = [
                'url' => '/f10?' . $qs,
                'label' => 'Direct Handover: ' . $it['title'] . ' — ' . $priceText . ' (Seller: ' . $it['seller_name'] . ')',
            ];
        }

        return $deals;
    }

    public function validOfferId(int $offerId, int $itemId, int $buyerId, int $sellerId): ?int
    {
        if ($offerId < 1) {
            return null;
        }
        $row = $this->query(
            'SELECT id FROM offers WHERE id = :id AND item_id = :item_id AND buyer_id = :buyer_id AND seller_id = :seller_id',
            ['id' => $offerId, 'item_id' => $itemId, 'buyer_id' => $buyerId, 'seller_id' => $sellerId]
        )->fetch();
        return $row ? (int)$row['id'] : null;
    }

    public function validMeetupId(int $meetupId, int $itemId, int $buyerId, int $sellerId): ?int
    {
        if ($meetupId < 1) {
            return null;
        }
        $row = $this->query(
            'SELECT id FROM meetups WHERE id = :id AND item_id = :item_id AND buyer_id = :buyer_id AND seller_id = :seller_id',
            ['id' => $meetupId, 'item_id' => $itemId, 'buyer_id' => $buyerId, 'seller_id' => $sellerId]
        )->fetch();
        return $row ? (int)$row['id'] : null;
    }

    public function recordTransaction(
        array $item,
        int $buyerId,
        float $finalPrice,
        string $location,
        string $note,
        ?int $offerId,
        ?int $meetupId
    ): string {
        $receiptNo = self::generateReceiptNo();
        $itemId = (int)$item['id'];
        $sellerId = (int)$item['user_id'];
        $cleanLocation = trim($location) !== '' ? substr(trim($location), 0, 120) : 'BRACU Campus Safe Spot';
        $cleanNote = trim($note) !== '' ? substr(trim($note), 0, 255) : null;

        $this->pdo->beginTransaction();
        try {
            $this->query(
                "INSERT INTO transactions
                    (receipt_no, item_id, item_title, item_category, course_code, item_condition,
                     listing_type, seller_id, buyer_id, offer_id, meetup_id, asking_price,
                     final_price, payment_method, meetup_location, note)
                 VALUES
                    (:receipt_no, :item_id, :item_title, :item_category, :course_code, :item_condition,
                     :listing_type, :seller_id, :buyer_id, :offer_id, :meetup_id, :asking_price,
                     :final_price, 'Cash on Delivery (Campus Meetup)', :meetup_location, :note)",
                [
                    'receipt_no' => $receiptNo,
                    'item_id' => $itemId,
                    'item_title' => substr((string)$item['title'], 0, 150),
                    'item_category' => substr((string)$item['category'], 0, 30),
                    'course_code' => !empty($item['course_code']) ? (string)$item['course_code'] : null,
                    'item_condition' => substr((string)$item['item_condition'], 0, 20),
                    'listing_type' => substr((string)$item['listing_type'], 0, 10),
                    'seller_id' => $sellerId,
                    'buyer_id' => $buyerId,
                    'offer_id' => $offerId,
                    'meetup_id' => $meetupId,
                    'asking_price' => number_format((float)$item['price'], 2, '.', ''),
                    'final_price' => number_format($finalPrice, 2, '.', ''),
                    'meetup_location' => $cleanLocation,
                    'note' => $cleanNote,
                ]
            );

            $this->query(
                "UPDATE items
                 SET status = 'sold', sold_price = :sold_price, sold_at = NOW()
                 WHERE id = :item_id",
                [
                    'sold_price' => number_format($finalPrice, 2, '.', ''),
                    'item_id' => $itemId,
                ]
            );

            if ($offerId !== null) {
                $this->query(
                    "UPDATE offers SET status = 'completed' WHERE id = :id",
                    ['id' => $offerId]
                );
            }

            if ($meetupId !== null) {
                $this->query(
                    "UPDATE meetups SET status = 'completed' WHERE id = :id",
                    ['id' => $meetupId]
                );
            }

            $this->pdo->commit();
            return $receiptNo;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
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
