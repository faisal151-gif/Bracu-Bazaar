<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F1 (listings), F3 (search) and F4 (price suggestion) all use the items table.
 */
class Listing_model extends Table_model
{
    protected const TABLE = 'items';

    public const CATEGORIES = ['Book', 'Notes', 'Lab Materials', 'Electronics', 'Furniture', 'Other'];
    public const CONDITIONS = ['Like New', 'Very Good', 'Good', 'Fair'];
    public const TYPES = ['sell', 'swap', 'lend', 'giveaway'];
    public const STATUSES = ['available', 'reserved', 'sold'];

    // ---------- F1: listing management ----------

    public function all(?int $userId, string $status): array
    {
        $sql = 'SELECT i.*, u.full_name AS seller_name
                FROM items i
                JOIN users u ON u.id = i.user_id
                WHERE 1 = 1';
        $params = [];
        if ($userId !== null) {
            $sql .= ' AND i.user_id = :user_id';
            $params['user_id'] = $userId;
        }
        if ($status !== '') {
            $sql .= ' AND i.status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY i.created_at DESC, i.id DESC';
        return $this->query($sql, $params)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $row = $this->query(
            'SELECT i.*, u.full_name AS seller_name, u.department AS seller_department, c.name AS course_name
             FROM items i
             JOIN users u ON u.id = i.user_id
             LEFT JOIN courses c ON c.code = i.course_code
             WHERE i.id = :id',
            ['id' => $id]
        )->fetch();
        return $row ?: null;
    }

    public function create(int $userId, array $d): int
    {
        $this->query(
            'INSERT INTO items
                (user_id, title, description, category, course_code, item_condition, listing_type, price, status, image)
             VALUES
                (:user_id, :title, :description, :category, :course_code, :item_condition, :listing_type, :price, :status, :image)',
            [
                'user_id' => $userId,
                'title' => $d['title'],
                'description' => $d['description'],
                'category' => $d['category'],
                'course_code' => $d['course_code'] !== '' ? $d['course_code'] : null,
                'item_condition' => $d['item_condition'],
                'listing_type' => $d['listing_type'],
                'price' => number_format((float)$d['price'], 2, '.', ''),
                'status' => 'available',
                'image' => $d['image'] !== '' ? $d['image'] : null,
            ]
        );
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, int $userId, array $d): void
    {
        $isSold = $d['status'] === 'sold';
        $this->query(
            'UPDATE items
             SET title = :title, description = :description, category = :category, course_code = :course_code,
                 item_condition = :item_condition, listing_type = :listing_type, price = :price,
                 status = :status, sold_price = :sold_price,
                 sold_at = IF(:is_sold = 1, COALESCE(sold_at, NOW()), NULL),
                 image = :image
             WHERE id = :id AND user_id = :user_id',
            [
                'title' => $d['title'],
                'description' => $d['description'],
                'category' => $d['category'],
                'course_code' => $d['course_code'] !== '' ? $d['course_code'] : null,
                'item_condition' => $d['item_condition'],
                'listing_type' => $d['listing_type'],
                'price' => number_format((float)$d['price'], 2, '.', ''),
                'status' => $d['status'],
                'sold_price' => $isSold ? number_format((float)$d['sold_price'], 2, '.', '') : null,
                'is_sold' => $isSold ? 1 : 0,
                'image' => $d['image'] !== '' ? $d['image'] : null,
                'id' => $id,
                'user_id' => $userId,
            ]
        );
    }

    public function delete(int $id, int $userId): void
    {
        $this->query('DELETE FROM items WHERE id = :id AND user_id = :user_id', ['id' => $id, 'user_id' => $userId]);
    }

    public function courses(): array
    {
        return $this->query('SELECT code, name FROM courses ORDER BY code')->fetchAll();
    }

    public function courseExists(string $code): bool
    {
        return (bool)$this->query('SELECT code FROM courses WHERE code = :code', ['code' => $code])->fetch();
    }

    // ---------- F3: search and filtering ----------

    public function search(array $f): array
    {
        $sql = 'SELECT i.*, u.full_name AS seller_name
                FROM items i
                JOIN users u ON u.id = i.user_id
                WHERE 1 = 1';
        $params = [];

        // every word typed must appear somewhere in title / description / course code / category
        $words = preg_split('/\s+/', $f['q'], -1, PREG_SPLIT_NO_EMPTY);
        $words = array_slice($words === false ? [] : $words, 0, 6);
        foreach ($words as $n => $word) {
            $sql .= " AND (i.title LIKE :w{$n}a OR i.description LIKE :w{$n}b OR i.course_code LIKE :w{$n}c OR i.category LIKE :w{$n}d)";
            $like = '%' . $word . '%';
            $params["w{$n}a"] = $like;
            $params["w{$n}b"] = $like;
            $params["w{$n}c"] = $like;
            $params["w{$n}d"] = $like;
        }
        if ($f['category'] !== '') {
            $sql .= ' AND i.category = :category';
            $params['category'] = $f['category'];
        }
        if ($f['course'] !== '') {
            $sql .= ' AND i.course_code = :course';
            $params['course'] = $f['course'];
        }
        if ($f['condition'] !== '') {
            $sql .= ' AND i.item_condition = :cond';
            $params['cond'] = $f['condition'];
        }
        if ($f['type'] !== '') {
            $sql .= ' AND i.listing_type = :type';
            $params['type'] = $f['type'];
        }
        if ($f['status'] !== '') {
            $sql .= ' AND i.status = :status';
            $params['status'] = $f['status'];
        }
        if ($f['min'] !== '' && is_numeric($f['min'])) {
            $sql .= ' AND i.price >= :min_price';
            $params['min_price'] = (float)$f['min'];
        }
        if ($f['max'] !== '' && is_numeric($f['max'])) {
            $sql .= ' AND i.price <= :max_price';
            $params['max_price'] = (float)$f['max'];
        }

        $orders = [
            'newest' => 'i.created_at DESC, i.id DESC',
            'price_low' => 'i.price ASC, i.id DESC',
            'price_high' => 'i.price DESC, i.id DESC',
            'title' => 'i.title ASC',
        ];
        $sql .= ' ORDER BY ' . ($orders[$f['sort']] ?? $orders['newest']);
        return $this->query($sql, $params)->fetchAll();
    }

    // ---------- F4: price suggestion ----------

    /**
     * Looks at recently SOLD items. First tries the most exact match
     * (category + course + condition) and then loosens the match step by step
     * until it finds some sold items to average.
     */
    public function suggestPrice(string $category, string $course, string $condition): array
    {
        $result = [
            'found' => false, 'count' => 0, 'average' => 0.0, 'min' => 0.0, 'max' => 0.0,
            'suggested' => 0.0, 'basis' => '', 'items' => [],
        ];

        $attempts = [
            ['category' => $category, 'course' => $course, 'condition' => $condition],
            ['category' => $category, 'course' => $course, 'condition' => ''],
            ['category' => $category, 'course' => '', 'condition' => $condition],
            ['category' => $category, 'course' => '', 'condition' => ''],
        ];

        foreach ($attempts as $a) {
            $sql = "SELECT i.id, i.title, i.category, i.course_code, i.item_condition, i.sold_price, i.sold_at
                    FROM items i
                    WHERE i.status = 'sold' AND i.listing_type = 'sell' AND i.sold_price IS NOT NULL";
            $params = [];
            $basis = [];
            if ($a['category'] !== '') {
                $sql .= ' AND i.category = :category';
                $params['category'] = $a['category'];
                $basis[] = 'category ' . $a['category'];
            }
            if ($a['course'] !== '') {
                $sql .= ' AND i.course_code = :course';
                $params['course'] = $a['course'];
                $basis[] = 'course ' . $a['course'];
            }
            if ($a['condition'] !== '') {
                $sql .= ' AND i.item_condition = :cond';
                $params['cond'] = $a['condition'];
                $basis[] = 'condition ' . $a['condition'];
            }
            $sql .= ' ORDER BY i.sold_at DESC, i.id DESC LIMIT 20';

            $rows = $this->query($sql, $params)->fetchAll();
            if (count($rows) === 0) {
                continue;
            }

            $prices = [];
            foreach ($rows as $row) {
                $prices[] = (float)$row['sold_price'];
            }
            $average = array_sum($prices) / count($prices);

            $result['found'] = true;
            $result['count'] = count($rows);
            $result['average'] = $average;
            $result['min'] = min($prices);
            $result['max'] = max($prices);
            $result['suggested'] = round($average);
            $result['basis'] = $basis ? implode(', ', $basis) : 'all categories';
            $result['items'] = $rows;
            break;
        }

        return $result;
    }
}
