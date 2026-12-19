<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F19: which listings were opened, and by whom.
 */
class Item_view_model extends Table_model
{
    protected const TABLE = 'item_views';

    /** A user counts once per item and day; a guest counts once per item and session. */
    public function record(int $itemId, int $userId): void
    {
        if ($userId === 0) {
            if (isset($_SESSION['guest_views'][$itemId])) {
                return;
            }
            $_SESSION['guest_views'][$itemId] = true;
        }
        $this->query(
            'INSERT INTO item_views (user_id, item_id, view_day, viewed_at)
             VALUES (:user_id, :item_id, CURDATE(), NOW())
             ON DUPLICATE KEY UPDATE viewed_at = NOW()',
            ['user_id' => $userId ?: null, 'item_id' => $itemId]
        );
    }

    public function recent(int $userId, int $limit): array
    {
        return $this->query(
            "SELECT i.*
             FROM (SELECT item_id, MAX(viewed_at) AS last_view FROM item_views WHERE user_id = :user_id GROUP BY item_id) v
             JOIN items i ON i.id = v.item_id
             WHERE i.moderation = 'visible'
             ORDER BY v.last_view DESC
             LIMIT {$limit}",
            ['user_id' => $userId]
        )->fetchAll();
    }

    /** Keeps the rows for the trending counts but detaches them from the user. */
    public function forget(int $userId): void
    {
        $this->query('UPDATE item_views SET user_id = NULL WHERE user_id = :user_id', ['user_id' => $userId]);
    }
}
