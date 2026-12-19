<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F2: Course-based catalogue (courses table + items linked by course_code).
 */
class Course_book_model extends Table_model
{
    protected const TABLE = 'courses';

    public function courses(): array
    {
        return $this->query(
            "SELECT c.code, c.name, COUNT(i.id) AS item_count
             FROM courses c
             LEFT JOIN items i ON i.course_code = c.code AND i.status = 'available' AND i.moderation = 'visible'
             GROUP BY c.code, c.name
             ORDER BY c.code"
        )->fetchAll();
    }

    public function find(string $code): ?array
    {
        $row = $this->query('SELECT code, name FROM courses WHERE code = :code', ['code' => $code])->fetch();
        return $row ?: null;
    }

    public function addCourse(string $code, string $name): void
    {
        $this->query('INSERT INTO courses (code, name) VALUES (:code, :name)', ['code' => $code, 'name' => $name]);
    }

    public function items(string $course, string $category): array
    {
        $sql = "SELECT i.*, u.full_name AS seller_name, c.name AS course_name
                FROM items i
                JOIN users u ON u.id = i.user_id
                JOIN courses c ON c.code = i.course_code
                WHERE i.status = 'available' AND i.moderation = 'visible'";
        $params = [];
        if ($course !== '') {
            $sql .= ' AND i.course_code = :course';
            $params['course'] = $course;
        }
        if ($category !== '') {
            $sql .= ' AND i.category = :category';
            $params['category'] = $category;
        }
        $sql .= ' ORDER BY i.course_code, i.created_at DESC, i.id DESC';
        return $this->query($sql, $params)->fetchAll();
    }
}
