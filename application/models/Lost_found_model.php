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
            'lost_found_matches',
            'lending_items',
            'book_swaps',
            'book_swap_responses',
            'giveaways',
            'sale_events',
            'sale_event_items',
        ];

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

        // F11: two-party confirmation between a lost report and a found report.
        if (!in_array('lost_found_matches', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                lost_report_id {$pkType} NOT NULL,
                found_report_id {$pkType} NOT NULL,
                proposed_by {$uType} NOT NULL,
                status ENUM('pending', 'accepted', 'declined', 'cancelled') NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                responded_at DATETIME DEFAULT NULL,
                INDEX idx_lost_found_matches_lost (lost_report_id, status),
                INDEX idx_lost_found_matches_found (found_report_id, status)";
            $fks = ",
                CONSTRAINT fk_lost_found_match_lost FOREIGN KEY (lost_report_id) REFERENCES lost_found_reports(id) ON DELETE CASCADE,
                CONSTRAINT fk_lost_found_match_found FOREIGN KEY (found_report_id) REFERENCES lost_found_reports(id) ON DELETE CASCADE,
                CONSTRAINT fk_lost_found_match_user FOREIGN KEY (proposed_by) REFERENCES users(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS lost_found_matches ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS lost_found_matches ({$base}) ENGINE=InnoDB"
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

        // F13: responses to swaps that are open to offers.
        if (!in_array('book_swap_responses', $existing, true)) {
            $base = "
                id {$pkType} AUTO_INCREMENT PRIMARY KEY,
                swap_id {$pkType} NOT NULL,
                responder_id {$uType} NOT NULL,
                offered_item_id {$iType} NOT NULL,
                status ENUM('pending', 'accepted', 'rejected', 'withdrawn') NOT NULL DEFAULT 'pending',
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uq_book_swap_response_item (swap_id, offered_item_id),
                INDEX idx_book_swap_responses_status (swap_id, status)";
            $fks = ",
                CONSTRAINT fk_book_swap_response_swap FOREIGN KEY (swap_id) REFERENCES book_swaps(id) ON DELETE CASCADE,
                CONSTRAINT fk_book_swap_response_user FOREIGN KEY (responder_id) REFERENCES users(id) ON DELETE CASCADE,
                CONSTRAINT fk_book_swap_response_item FOREIGN KEY (offered_item_id) REFERENCES items(id) ON DELETE CASCADE";
            $execDdl(
                $db,
                "CREATE TABLE IF NOT EXISTS book_swap_responses ({$base}{$fks}) ENGINE=InnoDB",
                "CREATE TABLE IF NOT EXISTS book_swap_responses ({$base}) ENGINE=InnoDB"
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

        $hasColumn = static function (PDO $pdo, string $table, string $column): bool {
            $statement = $pdo->prepare(
                'SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name AND COLUMN_NAME = :column_name'
            );
            $statement->execute(['table_name' => $table, 'column_name' => $column]);
            return (bool)$statement->fetchColumn();
        };

        if (!$hasColumn($db, 'book_swaps', 'proposer_confirmed_at')) {
            $db->exec('ALTER TABLE book_swaps ADD COLUMN proposer_confirmed_at DATETIME DEFAULT NULL');
        }
        if (!$hasColumn($db, 'book_swaps', 'receiver_confirmed_at')) {
            $db->exec('ALTER TABLE book_swaps ADD COLUMN receiver_confirmed_at DATETIME DEFAULT NULL');
        }
        if (!$hasColumn($db, 'giveaways', 'claimed_by')) {
            $db->exec("ALTER TABLE giveaways ADD COLUMN claimed_by {$uType} DEFAULT NULL");
        }
        $hasConstraint = static function (PDO $pdo, string $table, string $constraint): bool {
            $statement = $pdo->prepare(
                'SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :table_name
                   AND CONSTRAINT_NAME = :constraint_name AND CONSTRAINT_TYPE = \'FOREIGN KEY\''
            );
            $statement->execute(['table_name' => $table, 'constraint_name' => $constraint]);
            return (bool)$statement->fetchColumn();
        };
        if (!$hasConstraint($db, 'giveaways', 'fk_giveaways_claimed_by')) {
            $db->exec(
                'ALTER TABLE giveaways
                 ADD CONSTRAINT fk_giveaways_claimed_by
                 FOREIGN KEY (claimed_by) REFERENCES users(id) ON DELETE SET NULL'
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

    public function matchCandidates(int $reportId, int $userId): array
    {
        return $this->query(
            "SELECT r.id, r.report_type, r.title, r.location, r.event_date, u.full_name AS reporter_name
             FROM lost_found_reports mine
             JOIN lost_found_reports r
               ON r.report_type <> mine.report_type
              AND r.status = 'open'
              AND r.user_id <> mine.user_id
             JOIN users u ON u.id = r.user_id
             WHERE mine.id = :report_id AND mine.user_id = :user_id AND mine.status = 'open'
               AND NOT EXISTS (
                   SELECT 1 FROM lost_found_matches m
                   WHERE m.status = 'pending'
                     AND (
                         m.lost_report_id IN (mine.id, r.id)
                         OR m.found_report_id IN (mine.id, r.id)
                     )
               )
             ORDER BY r.created_at DESC",
            ['report_id' => $reportId, 'user_id' => $userId]
        )->fetchAll();
    }

    public function incomingMatches(int $reportId, int $userId): array
    {
        return $this->query(
            "SELECT m.id AS match_id, m.created_at, source.id AS source_report_id,
                    source.report_type AS source_type, source.title AS source_title,
                    source.location AS source_location, proposer.full_name AS proposer_name
             FROM lost_found_matches m
             JOIN lost_found_reports mine ON mine.id IN (m.lost_report_id, m.found_report_id)
             JOIN lost_found_reports source
               ON source.id IN (m.lost_report_id, m.found_report_id)
              AND source.user_id = m.proposed_by
             JOIN users proposer ON proposer.id = m.proposed_by
             WHERE mine.id = :report_id AND mine.user_id = :user_id
               AND m.status = 'pending' AND m.proposed_by <> :proposer_excluded
             ORDER BY m.created_at DESC",
            ['report_id' => $reportId, 'user_id' => $userId, 'proposer_excluded' => $userId]
        )->fetchAll();
    }

    public function outgoingMatches(int $reportId, int $userId): array
    {
        return $this->query(
            "SELECT m.id AS match_id, m.created_at, target.id AS target_report_id,
                    target.report_type AS target_type, target.title AS target_title,
                    target.location AS target_location, receiver.full_name AS receiver_name
             FROM lost_found_matches m
             JOIN lost_found_reports source
               ON source.id IN (m.lost_report_id, m.found_report_id)
              AND source.user_id = m.proposed_by
             JOIN lost_found_reports target
               ON target.id IN (m.lost_report_id, m.found_report_id)
              AND target.id <> source.id
             JOIN users receiver ON receiver.id = target.user_id
             WHERE source.id = :report_id AND source.user_id = :user_id
               AND m.status = 'pending'
             ORDER BY m.created_at DESC",
            ['report_id' => $reportId, 'user_id' => $userId]
        )->fetchAll();
    }

    public function proposeMatch(int $reportId, int $targetReportId, int $userId): int
    {
        $this->pdo->beginTransaction();
        try {
            $reports = $this->query(
                'SELECT id, user_id, report_type, status
                 FROM lost_found_reports
                 WHERE id IN (:report_id, :target_report_id)
                 FOR UPDATE',
                ['report_id' => $reportId, 'target_report_id' => $targetReportId]
            )->fetchAll();
            $byId = [];
            foreach ($reports as $report) {
                $byId[(int)$report['id']] = $report;
            }
            $source = $byId[$reportId] ?? null;
            $target = $byId[$targetReportId] ?? null;
            if (!$source || !$target || (int)$source['user_id'] !== $userId) {
                throw new DomainException('Choose one of your reports and a valid possible match.');
            }
            if ((int)$source['user_id'] === (int)$target['user_id']
                || $source['report_type'] === $target['report_type']
                || $source['status'] !== 'open'
                || $target['status'] !== 'open') {
                throw new DomainException('Only open lost and found reports from different students can be matched.');
            }

            $lostId = $source['report_type'] === 'lost' ? $reportId : $targetReportId;
            $foundId = $source['report_type'] === 'found' ? $reportId : $targetReportId;
            $active = $this->query(
                "SELECT id FROM lost_found_matches
                 WHERE status = 'pending'
                   AND (
                       lost_report_id IN (:lost_id_a, :lost_id_b)
                       OR found_report_id IN (:found_id_a, :found_id_b)
                   )
                 LIMIT 1 FOR UPDATE",
                [
                    'lost_id_a' => $lostId,
                    'lost_id_b' => $foundId,
                    'found_id_a' => $lostId,
                    'found_id_b' => $foundId,
                ]
            )->fetch();
            if ($active) {
                throw new DomainException('One of these reports already has a pending match proposal.');
            }

            $this->query(
                "INSERT INTO lost_found_matches (lost_report_id, found_report_id, proposed_by)
                 VALUES (:lost_report_id, :found_report_id, :proposed_by)",
                ['lost_report_id' => $lostId, 'found_report_id' => $foundId, 'proposed_by' => $userId]
            );
            $matchId = (int)$this->pdo->lastInsertId();
            $this->pdo->commit();
            return $matchId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function respondToMatch(int $matchId, int $userId, string $decision): int
    {
        $this->pdo->beginTransaction();
        try {
            $match = $this->query(
                "SELECT m.*, lost.user_id AS lost_owner_id, found.user_id AS found_owner_id,
                        lost.status AS lost_status, found.status AS found_status
                 FROM lost_found_matches m
                 JOIN lost_found_reports lost ON lost.id = m.lost_report_id
                 JOIN lost_found_reports found ON found.id = m.found_report_id
                 WHERE m.id = :match_id AND m.status = 'pending'
                 FOR UPDATE",
                ['match_id' => $matchId]
            )->fetch();
            if (!$match || (int)$match['proposed_by'] === $userId
                || !in_array($userId, [(int)$match['lost_owner_id'], (int)$match['found_owner_id']], true)
                || $match['lost_status'] !== 'open' || $match['found_status'] !== 'open') {
                throw new DomainException('This match proposal is no longer available to you.');
            }

            $newStatus = $decision === 'accept' ? 'accepted' : 'declined';
            $this->query(
                'UPDATE lost_found_matches SET status = :status, responded_at = NOW() WHERE id = :id',
                ['status' => $newStatus, 'id' => $matchId]
            );
            if ($decision === 'accept') {
                $resolved = $this->query(
                    "UPDATE lost_found_reports SET status = 'resolved'
                     WHERE id IN (:lost_id, :found_id) AND status = 'open'",
                    ['lost_id' => $match['lost_report_id'], 'found_id' => $match['found_report_id']]
                )->rowCount();
                if ($resolved !== 2) {
                    throw new DomainException('The reports are no longer available to resolve.');
                }
            }
            $reportId = $this->query(
                'SELECT id FROM lost_found_reports
                 WHERE id IN (:lost_id, :found_id) AND user_id = :user_id
                 LIMIT 1',
                [
                    'lost_id' => $match['lost_report_id'],
                    'found_id' => $match['found_report_id'],
                    'user_id' => $userId,
                ]
            )->fetchColumn();
            $this->pdo->commit();
            return (int)$reportId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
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
                 location = :location, event_date = :event_date, image = :image
             WHERE id = :id AND user_id = :user_id AND status = \'open\'
               AND NOT EXISTS (
                   SELECT 1 FROM lost_found_matches m
                   WHERE m.status = \'pending\'
                     AND (m.lost_report_id = lost_found_reports.id OR m.found_report_id = lost_found_reports.id)
               )',
            [
                'report_type' => $data['report_type'],
                'title' => $data['title'],
                'description' => $data['description'],
                'location' => $data['location'],
                'event_date' => $data['event_date'] ?: null,
                'image' => $data['image'] ?: null,
                'id' => $id,
                'user_id' => $userId,
            ]
        );
        if ($statement->rowCount() > 0) {
            return true;
        }
        return (bool)$this->query(
            'SELECT id FROM lost_found_reports
             WHERE id = :id AND user_id = :user_id AND status = \'open\'
               AND NOT EXISTS (
                   SELECT 1 FROM lost_found_matches m
                   WHERE m.status = \'pending\'
                     AND (m.lost_report_id = lost_found_reports.id OR m.found_report_id = lost_found_reports.id)
               )',
            ['id' => $id, 'user_id' => $userId]
        )->fetch();
    }

    public function deleteOwned(int $id, int $userId): bool
    {
        return $this->query(
            'DELETE FROM lost_found_reports
             WHERE id = :id AND user_id = :user_id AND status = \'open\'
               AND NOT EXISTS (
                   SELECT 1 FROM lost_found_matches m
                   WHERE m.status = \'pending\'
                     AND (m.lost_report_id = lost_found_reports.id OR m.found_report_id = lost_found_reports.id)
               )',
            ['id' => $id, 'user_id' => $userId]
        )->rowCount() > 0;
    }
}
