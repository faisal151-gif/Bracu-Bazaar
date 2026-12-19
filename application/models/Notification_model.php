<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F20: Notification Center. Every feature sends its notifications through send().
 */
class Notification_model extends Table_model
{
    protected const TABLE = 'notifications';

    /** Types a user can switch on or off. */
    public const TYPES = [
        'offer' => 'Offers and counter-offers',
        'message' => 'New chat messages',
        'meetup' => 'Campus meetups',
        'wanted' => 'Responses to wanted requests',
        'transaction' => 'Completed deals and receipts',
        'alert' => 'Wishlist price and status alerts',
        'review' => 'Ratings and reviews',
        'report' => 'Outcome of your reports',
        'lending' => 'Overdue lending reminders',
    ];

    /**
     * $type is a key of TYPES, or "account" for moderation messages, which are always delivered.
     * $important notifications are also e-mailed to users who asked for that.
     */
    public function send(int $userId, string $type, string $message, ?int $itemId = null, bool $important = false): void
    {
        if ($this->isEnabled($userId, $type)) {
            $this->db->insert('notifications', [
                'user_id' => $userId,
                'item_id' => $itemId,
                'type' => $type,
                'message' => mb_strimwidth($message, 0, 255, '...', 'UTF-8'),
            ]);
        }
        if ($important) {
            $this->email($userId, $message);
        }
    }

    public function unreadCount(int $userId): int
    {
        return $this->db->where(['user_id' => $userId, 'is_read' => 0])->count_all_results('notifications');
    }

    /** $filter: "", "unread" or a key of TYPES. */
    public function listFor(int $userId, string $filter, int $limit = 100): array
    {
        $this->db->where('user_id', $userId);
        if ($filter === 'unread') {
            $this->db->where('is_read', 0);
        } elseif ($filter !== '') {
            $this->db->where('type', $filter);
        }
        return $this->db->order_by('id', 'DESC')->limit($limit)->get('notifications')->result_array();
    }

    public function findOwned(int $id, int $userId): ?array
    {
        return $this->db->get_where('notifications', ['id' => $id, 'user_id' => $userId])->row_array();
    }

    public function markRead(int $id, int $userId): void
    {
        $this->db->update('notifications', ['is_read' => 1], ['id' => $id, 'user_id' => $userId]);
    }

    public function markAllRead(int $userId): void
    {
        $this->db->update('notifications', ['is_read' => 1], ['user_id' => $userId, 'is_read' => 0]);
    }

    /** Page that lets the user act on the notification. */
    public static function target(array $notification): string
    {
        $item = (int)($notification['item_id'] ?? 0);
        $pages = [
            'offer' => 'f6',
            'message' => $item > 0 ? "f7?item_id={$item}" : 'f7',
            'meetup' => 'f8',
            'wanted' => 'f9?tab=my_requests',
            'transaction' => 'f10',
            'review' => 'f16',
            'report' => 'f17',
            'lending' => 'f12',
        ];
        return $pages[$notification['type']] ?? ($item > 0 ? "f1/{$item}" : 'f20');
    }

    // ---------- preferences ----------

    /** Returns type => true/false for every key of TYPES. */
    public function preferences(int $userId): array
    {
        $rows = $this->db->get_where('notification_preferences', ['user_id' => $userId])->result_array();
        $saved = array_column($rows, 'is_enabled', 'type');
        $result = [];
        foreach (array_keys(self::TYPES) as $type) {
            $result[$type] = (bool)($saved[$type] ?? true);
        }
        return $result;
    }

    /** $enabled lists the types that stay on; every other type is switched off. */
    public function savePreferences(int $userId, array $enabled, bool $email): void
    {
        foreach (array_keys(self::TYPES) as $type) {
            $this->db->replace('notification_preferences', [
                'user_id' => $userId,
                'type' => $type,
                'is_enabled' => in_array($type, $enabled, true) ? 1 : 0,
            ]);
        }
        $this->db->update('users', ['email_notifications' => $email ? 1 : 0], ['id' => $userId]);
    }

    private function isEnabled(int $userId, string $type): bool
    {
        return $this->preferences($userId)[$type] ?? true;
    }

    // ---------- overdue lending ----------

    /**
     * Reminds borrower and owner about items that are past their return date, at most once
     * per person, item and day. Limited to one user when $onlyUserId is given.
     * Returns the number of reminders sent.
     */
    public function sendOverdueReminders(?int $onlyUserId = null): int
    {
        $loans = $this->query(
            "SELECT l.item_id, l.owner_id, l.borrower_id, l.available_until, i.title,
                    owner.full_name AS owner_name, borrower.full_name AS borrower_name
             FROM lending_items l
             JOIN items i ON i.id = l.item_id
             JOIN users owner ON owner.id = l.owner_id
             JOIN users borrower ON borrower.id = l.borrower_id
             WHERE l.status = 'borrowed' AND l.available_until < CURDATE()"
        )->fetchAll();

        $sent = 0;
        foreach ($loans as $loan) {
            $itemId = (int)$loan['item_id'];
            $due = date('d M Y', strtotime($loan['available_until']));
            $messages = [
                (int)$loan['borrower_id'] => "Overdue: please return '{$loan['title']}' to {$loan['owner_name']}. It was due on {$due}.",
                (int)$loan['owner_id'] => "Overdue: {$loan['borrower_name']} has not returned '{$loan['title']}'. It was due on {$due}.",
            ];
            foreach ($messages as $userId => $message) {
                if ($onlyUserId !== null && $userId !== $onlyUserId) {
                    continue;
                }
                if (!$this->isEnabled($userId, 'lending') || $this->remindedToday($userId, $itemId)) {
                    continue;
                }
                $this->send($userId, 'lending', $message, $itemId, true);
                $sent++;
            }
        }
        return $sent;
    }

    private function remindedToday(int $userId, int $itemId): bool
    {
        return (bool)$this->query(
            "SELECT id FROM notifications
             WHERE user_id = :user_id AND item_id = :item_id AND type = 'lending' AND created_at >= CURDATE()
             LIMIT 1",
            ['user_id' => $userId, 'item_id' => $itemId]
        )->fetch();
    }

    // ---------- e-mail ----------

    /** Sends only when the user opted in and a sender address is set in config/email.php. */
    private function email(int $userId, string $message): void
    {
        $this->config->load('email', true);
        $from = (string)$this->config->item('from_address', 'email');
        $user = $this->db->get_where('users', ['id' => $userId])->row_array();
        if ($from === '' || $user === null || !$user['email_notifications']) {
            return;
        }

        $this->load->library('email');
        $this->email->clear();
        $this->email->from($from, 'BRACU Bazaar');
        $this->email->to($user['email']);
        $this->email->subject('BRACU Bazaar notification');
        $this->email->message("Hello {$user['full_name']},\n\n{$message}\n\n" . site_url('f20'));
        // @: an unreachable mail server must not break the page the user is on
        if (!@$this->email->send()) {
            log_message('error', "Notification e-mail to user {$userId} was not sent.");
        }
    }
}
