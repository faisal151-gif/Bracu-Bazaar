<?php
defined('BASEPATH') OR exit('No direct script access allowed');


/**
 * F6: Offer & Bargaining System (also auto-provisions F6-F10 tables if missing in MySQL).
 */
class Offer_model extends Table_model
{
    protected const TABLE = 'offers';

    public const MAX_OFFER_ROUNDS = 6;

    private static bool $schemaChecked = false;

    public function __construct()
    {
        parent::__construct();
        self::ensureSchema($this->pdo);
    }

    /**
     * Ensures the F6-F10 tables exist in the active database so the features work
     * seamlessly even when the database was initialized from an earlier Sprint 1 schema.
     */
    public static function ensureSchema(PDO $db): void
    {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        $existing = array_map(
            'strtolower',
            $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN)
        );

        $required = [
            'courses',
            'notifications',
            'offers',
            'offer_rounds',
            'conversations',
            'messages',
            'meetups',
            'wanted_items',
            'wanted_responses',
            'transactions',
        ];

        if (empty(array_diff($required, $existing))) {
            return;
        }

        $detectIdType = static function (PDO $pdo, string $table): string {
            $stmt = $pdo->prepare(
                'SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tbl AND COLUMN_NAME = :col
                 LIMIT 1'
            );
            $stmt->execute(['tbl' => $table, 'col' => 'id']);
            $row = $stmt->fetch();
            if ($row && isset($row['COLUMN_TYPE']) && stripos((string)$row['COLUMN_TYPE'], 'unsigned') !== false) {
                return 'INT UNSIGNED';
            }
            return 'INT';
        };

        $uType = $detectIdType($db, 'users');
        $iType = $detectIdType($db, 'items');
        $pkType = ($uType === 'INT UNSIGNED' && $iType === 'INT UNSIGNED') ? 'INT UNSIGNED' : 'INT';

        $execDdl = static function (PDO $pdo, string $withFk, string $withoutFk): void {
            try {
                $pdo->exec($withFk);
            } catch (PDOException $e) {
                $pdo->exec($withoutFk);
            }
        };

        if (!in_array('courses', $existing, true)) {
            $db->exec(
                'CREATE TABLE IF NOT EXISTS courses (
                    code VARCHAR(10) PRIMARY KEY,
                    name VARCHAR(100) NOT NULL
                ) ENGINE=InnoDB'
            );
            $existing[] = 'courses';
        }
        $hasCourses = in_array('courses', $existing, true);

        if (!in_array('notifications', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                user_id {$uType} NOT NULL,
                item_id {$iType} DEFAULT NULL,
                message VARCHAR(255) NOT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_notifications_user_read (user_id, is_read, created_at)";
            $fks = ",
                CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_notifications_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS notifications ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS notifications ({$base}) ENGINE=InnoDB"
            );
        }

        // F6: offers
        if (!in_array('offers', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                item_id {$iType} NOT NULL,
                buyer_id {$uType} NOT NULL,
                seller_id {$uType} NOT NULL,
                current_price DECIMAL(10,2) NOT NULL,
                last_offer_by ENUM('buyer', 'seller') NOT NULL DEFAULT 'buyer',
                status ENUM('open', 'accepted', 'rejected', 'withdrawn', 'completed') NOT NULL DEFAULT 'open',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_offers_buyer_status (buyer_id, status),
                INDEX idx_offers_seller_status (seller_id, status)";
            $fks = ",
                CONSTRAINT fk_offers_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
                CONSTRAINT fk_offers_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_offers_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS offers ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS offers ({$base}) ENGINE=InnoDB"
            );
        }
        $oType = $detectIdType($db, 'offers');

        // F6: offer_rounds
        if (!in_array('offer_rounds', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                offer_id {$oType} NOT NULL,
                user_id {$uType} NOT NULL,
                action VARCHAR(15) NOT NULL,
                price DECIMAL(10,2) DEFAULT NULL,
                note VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP";
            $fks = ",
                CONSTRAINT fk_offer_rounds_offer FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE CASCADE,
                CONSTRAINT fk_offer_rounds_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS offer_rounds ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS offer_rounds ({$base}) ENGINE=InnoDB"
            );
        }

        // F7: conversations
        if (!in_array('conversations', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                item_id {$iType} NOT NULL,
                buyer_id {$uType} NOT NULL,
                seller_id {$uType} NOT NULL,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_conversation_item_buyer (item_id, buyer_id)";
            $fks = ",
                CONSTRAINT fk_conversations_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
                CONSTRAINT fk_conversations_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_conversations_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS conversations ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS conversations ({$base}) ENGINE=InnoDB"
            );
        }
        $cType = $detectIdType($db, 'conversations');

        // F7: messages
        if (!in_array('messages', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                conversation_id {$cType} NOT NULL,
                sender_id {$uType} NOT NULL,
                body TEXT NOT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_messages_conversation (conversation_id, id)";
            $fks = ",
                CONSTRAINT fk_messages_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
                CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS messages ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS messages ({$base}) ENGINE=InnoDB"
            );
        }

        // F8: meetups
        if (!in_array('meetups', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                item_id {$iType} NOT NULL,
                buyer_id {$uType} NOT NULL,
                seller_id {$uType} NOT NULL,
                proposed_by {$uType} NOT NULL,
                location VARCHAR(120) NOT NULL,
                meetup_date DATE NOT NULL,
                meetup_time TIME NOT NULL,
                note VARCHAR(255) DEFAULT NULL,
                status ENUM('proposed', 'confirmed', 'declined', 'cancelled', 'completed') NOT NULL DEFAULT 'proposed',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_meetups_buyer_status (buyer_id, status),
                INDEX idx_meetups_seller_status (seller_id, status)";
            $fks = ",
                CONSTRAINT fk_meetups_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
                CONSTRAINT fk_meetups_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_meetups_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_meetups_proposer FOREIGN KEY (proposed_by) REFERENCES users(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS meetups ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS meetups ({$base}) ENGINE=InnoDB"
            );
        }
        $mType = $detectIdType($db, 'meetups');

        // F9: wanted_items
        if (!in_array('wanted_items', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                user_id {$uType} NOT NULL,
                title VARCHAR(150) NOT NULL,
                description TEXT,
                category VARCHAR(30) NOT NULL,
                course_code VARCHAR(10) DEFAULT NULL,
                max_budget DECIMAL(10,2) NOT NULL DEFAULT 0,
                needed_by DATE DEFAULT NULL,
                status ENUM('open', 'fulfilled', 'closed') NOT NULL DEFAULT 'open',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_wanted_status_created (status, created_at)";
            $fks = ",
                CONSTRAINT fk_wanted_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE"
                . ($hasCourses ? ",
                CONSTRAINT fk_wanted_course FOREIGN KEY (course_code) REFERENCES courses(code) ON DELETE SET NULL" : '');
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS wanted_items ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS wanted_items ({$base}) ENGINE=InnoDB"
            );
        }
        $wType = $detectIdType($db, 'wanted_items');

        // F9: wanted_responses
        if (!in_array('wanted_responses', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                wanted_id {$wType} NOT NULL,
                user_id {$uType} NOT NULL,
                item_id {$iType} NOT NULL,
                message VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_wanted_response_item (wanted_id, item_id)";
            $fks = ",
                CONSTRAINT fk_wanted_responses_wanted FOREIGN KEY (wanted_id) REFERENCES wanted_items(id) ON DELETE CASCADE,
                CONSTRAINT fk_wanted_responses_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_wanted_responses_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS wanted_responses ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS wanted_responses ({$base}) ENGINE=InnoDB"
            );
        }

        // F10: transactions
        if (!in_array('transactions', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                receipt_no VARCHAR(40) NOT NULL UNIQUE,
                item_id {$iType} DEFAULT NULL,
                item_title VARCHAR(150) NOT NULL,
                item_category VARCHAR(30) NOT NULL,
                course_code VARCHAR(10) DEFAULT NULL,
                item_condition VARCHAR(20) NOT NULL,
                listing_type VARCHAR(10) NOT NULL DEFAULT 'sell',
                seller_id {$uType} NOT NULL,
                buyer_id {$uType} NOT NULL,
                offer_id {$oType} DEFAULT NULL,
                meetup_id {$mType} DEFAULT NULL,
                asking_price DECIMAL(10,2) NOT NULL DEFAULT 0,
                final_price DECIMAL(10,2) NOT NULL DEFAULT 0,
                payment_method VARCHAR(50) NOT NULL DEFAULT 'Cash on Delivery (Campus Meetup)',
                meetup_location VARCHAR(120) DEFAULT 'BRACU Campus Safe Spot',
                note VARCHAR(255) DEFAULT NULL,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_transactions_buyer_date (buyer_id, created_at),
                INDEX idx_transactions_seller_date (seller_id, created_at)";
            $fks = ",
                CONSTRAINT fk_transactions_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL,
                CONSTRAINT fk_transactions_seller FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_transactions_buyer FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_transactions_offer FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE SET NULL,
                CONSTRAINT fk_transactions_meetup FOREIGN KEY (meetup_id) REFERENCES meetups(id) ON DELETE SET NULL";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS transactions ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS transactions ({$base}) ENGINE=InnoDB"
            );
        }
    }

    private function rounds(): Offer_round_model
    {
        require_once APPPATH . 'models/Offer_round_model.php';
        return new Offer_round_model();
    }

    private function itemStatusSupportsReserved(): bool
    {
        $row = $this->query(
            "SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'items' AND COLUMN_NAME = 'status'
             LIMIT 1"
        )->fetch();
        if (!$row || empty($row['COLUMN_TYPE'])) {
            return false;
        }
        $type = strtolower((string)$row['COLUMN_TYPE']);
        return strpos($type, 'enum(') === false || strpos($type, "'reserved'") !== false;
    }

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

    public function availableSellItemsForBuyer(int $buyerId): array
    {
        return $this->query(
            "SELECT i.id, i.title, i.price, i.category, i.course_code, i.item_condition,
                    u.full_name AS seller_name
             FROM items i
             JOIN users u ON u.id = i.user_id
             WHERE i.status = 'available'
               AND i.listing_type = 'sell'
               AND i.user_id <> :buyer_id
             ORDER BY i.created_at DESC, i.id DESC",
            ['buyer_id' => $buyerId]
        )->fetchAll();
    }

    public function findOpenOffer(int $itemId, int $buyerId): ?array
    {
        $row = $this->query(
            "SELECT * FROM offers
             WHERE item_id = :item_id AND buyer_id = :buyer_id AND status = 'open'
             LIMIT 1",
            ['item_id' => $itemId, 'buyer_id' => $buyerId]
        )->fetch();
        return $row ?: null;
    }

    public function createOffer(int $itemId, int $buyerId, int $sellerId, float $price, string $note): int
    {
        $this->pdo->beginTransaction();
        try {
            $this->query(
                "INSERT INTO offers (item_id, buyer_id, seller_id, current_price, last_offer_by, status)
                 VALUES (:item_id, :buyer_id, :seller_id, :price, 'buyer', 'open')",
                [
                    'item_id' => $itemId,
                    'buyer_id' => $buyerId,
                    'seller_id' => $sellerId,
                    'price' => number_format($price, 2, '.', ''),
                ]
            );
            $offerId = (int)$this->pdo->lastInsertId();
            $this->rounds()->add($offerId, $buyerId, 'offer', $price, $note);
            $this->pdo->commit();
            return $offerId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findForParticipant(int $offerId, int $userId): ?array
    {
        $row = $this->query(
            'SELECT o.*, i.title, i.price AS asking_price, i.image, i.status AS item_status, i.listing_type,
                    buyer.full_name AS buyer_name, buyer.department AS buyer_dept,
                    seller.full_name AS seller_name, seller.department AS seller_dept
             FROM offers o
             JOIN items i ON i.id = o.item_id
             JOIN users buyer ON buyer.id = o.buyer_id
             JOIN users seller ON seller.id = o.seller_id
             WHERE o.id = :id AND (o.buyer_id = :buyer_uid OR o.seller_id = :seller_uid)',
            ['id' => $offerId, 'buyer_uid' => $userId, 'seller_uid' => $userId]
        )->fetch();
        return $row ?: null;
    }

    public function roundsForOffer(int $offerId): array
    {
        return $this->rounds()->forOffer($offerId);
    }

    public function roundCount(int $offerId): int
    {
        return $this->rounds()->countForOffer($offerId);
    }

    public function receivedForSeller(int $sellerId): array
    {
        return $this->query(
            'SELECT o.*, i.title, i.price AS asking_price, i.image,
                    u.full_name AS other_party, u.department AS other_dept
             FROM offers o
             JOIN items i ON i.id = o.item_id
             JOIN users u ON u.id = o.buyer_id
             WHERE o.seller_id = :seller_id
             ORDER BY o.updated_at DESC, o.id DESC',
            ['seller_id' => $sellerId]
        )->fetchAll();
    }

    public function sentByBuyer(int $buyerId): array
    {
        return $this->query(
            'SELECT o.*, i.title, i.price AS asking_price, i.image,
                    u.full_name AS other_party, u.department AS other_dept
             FROM offers o
             JOIN items i ON i.id = o.item_id
             JOIN users u ON u.id = o.seller_id
             WHERE o.buyer_id = :buyer_id
             ORDER BY o.updated_at DESC, o.id DESC',
            ['buyer_id' => $buyerId]
        )->fetchAll();
    }

    public function pendingCountForUser(int $userId): int
    {
        $row = $this->query(
            "SELECT COUNT(*) AS c
             FROM offers
             WHERE status = 'open'
               AND ((seller_id = :s_uid AND last_offer_by = 'buyer')
                 OR (buyer_id = :b_uid AND last_offer_by = 'seller'))",
            ['s_uid' => $userId, 'b_uid' => $userId]
        )->fetch();
        return $row ? (int)$row['c'] : 0;
    }

    public function acceptOffer(int $offerId, int $userId, int $itemId, float $price): void
    {
        $canReserve = $this->itemStatusSupportsReserved();
        $this->pdo->beginTransaction();
        try {
            $this->query(
                "UPDATE offers SET status = 'accepted' WHERE id = :id AND status = 'open'",
                ['id' => $offerId]
            );
            $this->rounds()->add($offerId, $userId, 'accept', $price, 'Offer accepted');
            if ($canReserve) {
                $this->query(
                    "UPDATE items SET status = 'reserved' WHERE id = :item_id AND status = 'available'",
                    ['item_id' => $itemId]
                );
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function counterOffer(int $offerId, int $userId, float $counterPrice, string $note, string $lastOfferBy): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->query(
                "UPDATE offers
                 SET current_price = :price, last_offer_by = :last_by
                 WHERE id = :id AND status = 'open'",
                [
                    'price' => number_format($counterPrice, 2, '.', ''),
                    'last_by' => $lastOfferBy,
                    'id' => $offerId,
                ]
            );
            $this->rounds()->add($offerId, $userId, 'counter', $counterPrice, $note);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function rejectOffer(int $offerId, int $userId, float $currentPrice, string $note): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->query(
                "UPDATE offers SET status = 'rejected' WHERE id = :id AND status = 'open'",
                ['id' => $offerId]
            );
            $this->rounds()->add($offerId, $userId, 'reject', $currentPrice, $note !== '' ? $note : 'Offer declined.');
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function withdrawOffer(int $offerId, int $buyerId, float $currentPrice): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->query(
                "UPDATE offers SET status = 'withdrawn'
                 WHERE id = :id AND buyer_id = :buyer_id AND status = 'open'",
                ['id' => $offerId, 'buyer_id' => $buyerId]
            );
            $this->rounds()->add($offerId, $buyerId, 'withdraw', $currentPrice, 'Withdrawn by buyer');
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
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
