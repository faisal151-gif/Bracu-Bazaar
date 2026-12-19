<?php
defined('BASEPATH') OR exit('No direct script access allowed');


/**
 * SRS R11: Lost & Found Board (also auto-provisions F11-F15 tables if missing in MySQL).
 */
class Lost_found_model extends MY_Model
{
    // Implemented by Suvro Singha (ID: 22101341) - Sprint 1+2 Integration
    private static bool $schemaChecked = false;

    public function __construct()
    {
        parent::__construct();
        self::ensureSchema($this->pdo);
    }

    /**
     * Ensures the F11-F15 tables exist in the active database so Features 11-15 work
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
            'lost_found_reports',
            'lending_items',
            'book_swaps',
            'giveaways',
            'sale_events',
            'sale_event_items',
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

        // F11: lost_found_reports
        if (!in_array('lost_found_reports', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                user_id {$uType} NOT NULL,
                report_type ENUM('lost', 'found') NOT NULL,
                title VARCHAR(150) NOT NULL,
                description TEXT,
                location VARCHAR(150) NOT NULL,
                event_date DATE DEFAULT NULL,
                image VARCHAR(255) DEFAULT NULL,
                status ENUM('open', 'matched', 'resolved', 'closed') NOT NULL DEFAULT 'open',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_lost_found_status (status, report_type)";
            $fks = ",
                CONSTRAINT fk_lost_found_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS lost_found_reports ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS lost_found_reports ({$base}) ENGINE=InnoDB"
            );
        }

        // F12: lending_items
        if (!in_array('lending_items', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                item_id {$iType} NOT NULL,
                owner_id {$uType} NOT NULL,
                borrower_id {$uType} DEFAULT NULL,
                available_from DATE DEFAULT NULL,
                available_until DATE DEFAULT NULL,
                lending_terms VARCHAR(255) DEFAULT NULL,
                status ENUM('available', 'requested', 'borrowed', 'returned', 'closed') NOT NULL DEFAULT 'available',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_lending_status_dates (status, available_from, available_until)";
            $fks = ",
                CONSTRAINT fk_lending_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
                CONSTRAINT fk_lending_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_lending_borrower FOREIGN KEY (borrower_id) REFERENCES users(id) ON DELETE SET NULL";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS lending_items ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS lending_items ({$base}) ENGINE=InnoDB"
            );
        }

        // F13: book_swaps
        if (!in_array('book_swaps', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                offered_item_id {$iType} NOT NULL,
                requested_item_id {$iType} DEFAULT NULL,
                proposer_id {$uType} NOT NULL,
                receiver_id {$uType} DEFAULT NULL,
                note VARCHAR(255) DEFAULT NULL,
                status ENUM('open', 'accepted', 'rejected', 'completed', 'cancelled') NOT NULL DEFAULT 'open',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_book_swaps_status (status, created_at)";
            $fks = ",
                CONSTRAINT fk_book_swaps_offered FOREIGN KEY (offered_item_id) REFERENCES items(id) ON DELETE CASCADE,
                CONSTRAINT fk_book_swaps_requested FOREIGN KEY (requested_item_id) REFERENCES items(id) ON DELETE SET NULL,
                CONSTRAINT fk_book_swaps_proposer FOREIGN KEY (proposer_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_book_swaps_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE SET NULL";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS book_swaps ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS book_swaps ({$base}) ENGINE=InnoDB"
            );
        }

        // F14: giveaways
        if (!in_array('giveaways', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                item_id {$iType} NOT NULL,
                user_id {$uType} NOT NULL,
                pickup_location VARCHAR(150) DEFAULT NULL,
                status ENUM('available', 'claimed', 'completed', 'withdrawn') NOT NULL DEFAULT 'available',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_giveaways_status_created (status, created_at)";
            $fks = ",
                CONSTRAINT fk_giveaways_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
                CONSTRAINT fk_giveaways_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS giveaways ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS giveaways ({$base}) ENGINE=InnoDB"
            );
        }

        // F15: sale_events
        if (!in_array('sale_events', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                user_id {$uType} NOT NULL,
                title VARCHAR(150) NOT NULL,
                description TEXT,
                location VARCHAR(150) NOT NULL,
                starts_at DATETIME NOT NULL,
                ends_at DATETIME NOT NULL,
                status ENUM('scheduled', 'active', 'ended', 'cancelled') NOT NULL DEFAULT 'scheduled',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_sale_events_dates (status, starts_at, ends_at)";
            $fks = ",
                CONSTRAINT fk_sale_events_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS sale_events ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS sale_events ({$base}) ENGINE=InnoDB"
            );
        }
        $eType = $detectIdType($db, 'sale_events');

        // F15: sale_event_items
        if (!in_array('sale_event_items', $existing, true)) {
            $base = "
                event_id {$eType} NOT NULL,
                item_id {$iType} NOT NULL,
                PRIMARY KEY (event_id, item_id)";
            $fks = ",
                CONSTRAINT fk_sale_event_items_event FOREIGN KEY (event_id) REFERENCES sale_events(id) ON DELETE CASCADE,
                CONSTRAINT fk_sale_event_items_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS sale_event_items ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS sale_event_items ({$base}) ENGINE=InnoDB"
            );
        }
    }

    public function all(): array
    {
        return $this->query(
            'SELECT r.*, u.full_name AS reporter_name
             FROM lost_found_reports r
             JOIN users u ON u.id = r.user_id
             ORDER BY r.created_at DESC'
        )->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $row = $this->query(
            'SELECT r.*, u.full_name AS reporter_name
             FROM lost_found_reports r
             JOIN users u ON u.id = r.user_id
             WHERE r.id = :id',
            ['id' => $id]
        )->fetch();
        return $row ?: null;
    }

    public function create(int $userId, array $data): int
    {
        $this->query(
            'INSERT INTO lost_found_reports
                (user_id, report_type, title, description, location, event_date, image, status)
             VALUES
                (:user_id, :report_type, :title, :description, :location, :event_date, :image, :status)',
            [
                'user_id' => $userId,
                'report_type' => $data['report_type'],
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'],
                'event_date' => $data['event_date'] ?: null,
                'image' => $data['image'] ?: null,
                'status' => 'open',
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function updateOwned(int $id, int $userId, array $data): bool
    {
        $statement = $this->query(
            'UPDATE lost_found_reports
             SET report_type = :report_type, title = :title, description = :description,
                 location = :location, event_date = :event_date, image = :image, status = :status
             WHERE id = :id AND user_id = :user_id',
            [
                'report_type' => $data['report_type'],
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'],
                'event_date' => $data['event_date'] ?: null,
                'image' => $data['image'] ?: null,
                'status' => $data['status'],
                'id' => $id,
                'user_id' => $userId,
            ]
        );
        if ($statement->rowCount() > 0) {
            return true;
        }
        return (bool)$this->query(
            'SELECT id FROM lost_found_reports WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        )->fetch();
    }

    public function deleteOwned(int $id, int $userId): bool
    {
        return $this->query(
            'DELETE FROM lost_found_reports WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $userId]
        )->rowCount() > 0;
    }
}
