<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F7: Buyer-Seller Messaging with automatic phone-number privacy filtering.
 */
class Message_model extends Table_model
{
    protected const TABLE = 'messages';

    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'models/Offer_model.php';
        Offer_model::ensureSchema($this->pdo);
    }

    /**
     * Masks Bangladeshi mobile numbers and long digit sequences so users
     * communicate safely inside the campus platform without sharing phone numbers.
     */
    public static function hidePhoneNumbers(string $text): string
    {
        if ($text === '') {
            return '';
        }

        $bdPhonePattern = '/(\+?880[\s\-\.]?|0)1[3-9](?:[\s\-\.]?\d){8}/';
        $masked = preg_replace(
            $bdPhonePattern,
            '[phone number hidden for safety - please use campus meetup]',
            $text
        );
        $text = is_string($masked) ? $masked : $text;

        $longDigits = preg_replace('/\b\d{10,}\b/', '[number hidden]', $text);
        return is_string($longDigits) ? $longDigits : $text;
    }

    public function send(int $conversationId, int $senderId, string $rawBody): int
    {
        $safeBody = self::hidePhoneNumbers(trim($rawBody));

        $this->query(
            'INSERT INTO messages (conversation_id, sender_id, body)
             VALUES (:conv_id, :sender_id, :body)',
            [
                'conv_id' => $conversationId,
                'sender_id' => $senderId,
                'body' => $safeBody,
            ]
        );
        $messageId = (int)$this->pdo->lastInsertId();

        $this->query(
            'UPDATE conversations SET updated_at = NOW() WHERE id = :id',
            ['id' => $conversationId]
        );

        return $messageId;
    }

    public function forConversation(int $conversationId): array
    {
        return $this->query(
            'SELECT m.*, u.full_name AS sender_name
             FROM messages m
             JOIN users u ON u.id = m.sender_id
             WHERE m.conversation_id = :conv_id
             ORDER BY m.id ASC',
            ['conv_id' => $conversationId]
        )->fetchAll();
    }

    public function markIncomingAsRead(int $conversationId, int $userId): void
    {
        $this->query(
            'UPDATE messages
             SET is_read = 1
             WHERE conversation_id = :conv_id AND sender_id <> :user_id AND is_read = 0',
            ['conv_id' => $conversationId, 'user_id' => $userId]
        );
    }

    public function unreadCountForUser(int $userId): int
    {
        $row = $this->query(
            'SELECT COUNT(*) AS c
             FROM messages m
             JOIN conversations c ON c.id = m.conversation_id
             WHERE m.is_read = 0
               AND m.sender_id <> :u_sender
               AND (c.buyer_id = :u_buyer OR c.seller_id = :u_seller)',
            ['u_sender' => $userId, 'u_buyer' => $userId, 'u_seller' => $userId]
        )->fetch();
        return $row ? (int)$row['c'] : 0;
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
