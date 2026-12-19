<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F5: Wishlist and price-drop alerts (wishlist + notifications tables).
 */
class Wishlist_model extends Table_model
{
    protected const TABLE = 'wishlist';

    public function forUser(int $userId): array
    {
        return $this->query(
            'SELECT w.id, w.item_id, w.price_when_saved, w.created_at AS saved_at,
                    i.title, i.price, i.status, i.listing_type, i.category, i.course_code
             FROM wishlist w
             JOIN items i ON i.id = w.item_id
             WHERE w.user_id = :user_id
             ORDER BY w.created_at DESC, w.id DESC',
            ['user_id' => $userId]
        )->fetchAll();
    }

    public function exists(int $userId, int $itemId): bool
    {
        return (bool)$this->query(
            'SELECT id FROM wishlist WHERE user_id = :user_id AND item_id = :item_id',
            ['user_id' => $userId, 'item_id' => $itemId]
        )->fetch();
    }

    public function add(int $userId, int $itemId, float $price): void
    {
        if ($this->exists($userId, $itemId)) {
            return;
        }
        $this->query(
            'INSERT INTO wishlist (user_id, item_id, price_when_saved) VALUES (:user_id, :item_id, :price)',
            ['user_id' => $userId, 'item_id' => $itemId, 'price' => number_format($price, 2, '.', '')]
        );
    }

    public function remove(int $userId, int $itemId): void
    {
        $this->query(
            'DELETE FROM wishlist WHERE user_id = :user_id AND item_id = :item_id',
            ['user_id' => $userId, 'item_id' => $itemId]
        );
    }

    /** Unread alerts about items that are in this user's wishlist. */
    public function alerts(int $userId): array
    {
        return $this->query(
            'SELECT n.id, n.item_id, n.message, n.created_at
             FROM notifications n
             WHERE n.user_id = :user_id
               AND n.is_read = 0
               AND n.type IN (\'alert\', \'general\')
               AND n.item_id IN (SELECT w.item_id FROM wishlist w WHERE w.user_id = :wish_user_id)
             ORDER BY n.created_at DESC, n.id DESC',
            ['user_id' => $userId, 'wish_user_id' => $userId]
        )->fetchAll();
    }

    public function dismissAlert(int $userId, int $notificationId): void
    {
        $this->query(
            'UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :user_id',
            ['id' => $notificationId, 'user_id' => $userId]
        );
    }

    /** Tell everybody who saved this item (except the seller) that something changed. */
    public function notifyWatchers(int $itemId, int $sellerId, string $message): void
    {
        $watchers = $this->query(
            'SELECT user_id FROM wishlist WHERE item_id = :item_id AND user_id <> :seller_id',
            ['item_id' => $itemId, 'seller_id' => $sellerId]
        )->fetchAll();

        $this->load->model('Notification_model');
        foreach ($watchers as $watcher) {
            $this->Notification_model->send((int)$watcher['user_id'], 'alert', $message, $itemId);
        }
    }
}
