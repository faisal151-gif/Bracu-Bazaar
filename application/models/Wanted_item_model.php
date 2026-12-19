<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F9: Wanted Item Board.
 */
class Wanted_item_model extends Table_model
{
    protected const TABLE = 'wanted_items';

    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'models/Offer_model.php';
        Offer_model::ensureSchema($this->pdo);
    }

    public const CATEGORIES = [
        'Book',
        'Notes',
        'Lab Materials',
        'Electronics',
        'Furniture',
        'Clothing',
        'Stationery',
        'Other',
    ];

    public const STATUSES = ['open', 'fulfilled', 'closed'];

    private function responses(): Wanted_response_model
    {
        require_once APPPATH . 'models/Wanted_response_model.php';
        return new Wanted_response_model();
    }

    public function courses(): array
    {
        return $this->query('SELECT code, name FROM courses ORDER BY code')->fetchAll();
    }

    public function courseExists(string $code): bool
    {
        return (bool)$this->query('SELECT code FROM courses WHERE code = :code', ['code' => $code])->fetch();
    }

    public function openRequests(string $keyword = '', string $category = '', string $course = ''): array
    {
        $sql = "SELECT w.*, u.full_name AS requester_name, u.department AS requester_dept,
                       (SELECT COUNT(*) FROM wanted_responses r WHERE r.wanted_id = w.id) AS response_count
                FROM wanted_items w
                JOIN users u ON u.id = w.user_id
                WHERE w.status = 'open'";
        $params = [];

        if ($keyword !== '') {
            $like = '%' . $keyword . '%';
            $sql .= ' AND (w.title LIKE :kw_title OR w.description LIKE :kw_desc)';
            $params['kw_title'] = $like;
            $params['kw_desc'] = $like;
        }
        if ($category !== '') {
            $sql .= ' AND w.category = :category';
            $params['category'] = $category;
        }
        if ($course !== '') {
            $sql .= ' AND w.course_code LIKE :course';
            $params['course'] = '%' . $course . '%';
        }

        $sql .= ' ORDER BY w.created_at DESC, w.id DESC';
        return $this->query($sql, $params)->fetchAll();
    }

    public function myRequests(int $userId): array
    {
        $rows = $this->query(
            'SELECT w.*,
                    (SELECT COUNT(*) FROM wanted_responses r WHERE r.wanted_id = w.id) AS response_count
             FROM wanted_items w
             WHERE w.user_id = :user_id
             ORDER BY w.created_at DESC, w.id DESC',
            ['user_id' => $userId]
        )->fetchAll();

        $respModel = $this->responses();
        foreach ($rows as &$row) {
            $row['responses'] = $respModel->forWanted((int)$row['id']);
        }
        unset($row);

        return $rows;
    }

    public function findOpen(int $wantedId): ?array
    {
        $row = $this->query(
            "SELECT * FROM wanted_items WHERE id = :id AND status = 'open'",
            ['id' => $wantedId]
        )->fetch();
        return $row ?: null;
    }

    public function ownedAvailableItems(int $userId): array
    {
        return $this->query(
            "SELECT id, title, price, listing_type, category
             FROM items
             WHERE user_id = :user_id AND status = 'available'
             ORDER BY created_at DESC, id DESC",
            ['user_id' => $userId]
        )->fetchAll();
    }

    public function findOwnedAvailableItem(int $itemId, int $userId): ?array
    {
        $row = $this->query(
            "SELECT * FROM items WHERE id = :id AND user_id = :user_id AND status = 'available'",
            ['id' => $itemId, 'user_id' => $userId]
        )->fetch();
        return $row ?: null;
    }

    public function create(int $userId, array $data): int
    {
        $this->query(
            "INSERT INTO wanted_items
                (user_id, title, description, category, course_code, max_budget, needed_by, status)
             VALUES
                (:user_id, :title, :description, :category, :course_code, :max_budget, :needed_by, 'open')",
            [
                'user_id' => $userId,
                'title' => $data['title'],
                'description' => $data['description'] !== '' ? $data['description'] : null,
                'category' => $data['category'],
                'course_code' => $data['course_code'] !== '' ? $data['course_code'] : null,
                'max_budget' => number_format((float)$data['max_budget'], 2, '.', ''),
                'needed_by' => $data['needed_by'] !== '' ? $data['needed_by'] : null,
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function hasResponse(int $wantedId, int $itemId): bool
    {
        return $this->responses()->exists($wantedId, $itemId);
    }

    public function addResponse(int $wantedId, int $userId, int $itemId, string $message): int
    {
        return $this->responses()->create($wantedId, $userId, $itemId, $message);
    }

    public function updateStatus(int $wantedId, int $userId, string $status): bool
    {
        $stmt = $this->query(
            'UPDATE wanted_items SET status = :status WHERE id = :id AND user_id = :user_id',
            ['status' => $status, 'id' => $wantedId, 'user_id' => $userId]
        );
        if ($stmt->rowCount() > 0) {
            return true;
        }
        return (bool)$this->query(
            'SELECT id FROM wanted_items WHERE id = :id AND user_id = :user_id',
            ['id' => $wantedId, 'user_id' => $userId]
        )->fetch();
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
