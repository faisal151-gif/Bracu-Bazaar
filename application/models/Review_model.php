<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F16: Ratings & Seller Reputation.
 */
class Review_model extends Table_model
{
    protected const TABLE = 'reviews';

    /** A seller with at least this reputation score gets the "Trusted Seller" badge. */
    public const TRUSTED_SCORE = 80;

    /**
     * Reputation score out of 100:
     *   up to 70 points from the average rating received as a seller
     *   up to 30 points from completed sales (3 points each, 10 sales for the full 30)
     */
    public static function score(float $averageRating, int $completedSales): int
    {
        return (int)round($averageRating / 5 * 70 + min($completedSales, 10) * 3);
    }

    public function reputation(int $userId): array
    {
        $row = $this->query(
            'SELECT COUNT(t.id) AS sales, COUNT(r.id) AS reviews, AVG(r.rating) AS average
             FROM transactions t
             LEFT JOIN reviews r ON r.transaction_id = t.id AND r.reviewee_id = t.seller_id
             WHERE t.seller_id = :user_id',
            ['user_id' => $userId]
        )->fetch();

        $average = (float)($row['average'] ?? 0);
        $reviews = (int)$row['reviews'];
        $sales = (int)$row['sales'];
        $score = $reviews > 0 ? self::score($average, $sales) : 0;

        return [
            'average' => $average,
            'reviews' => $reviews,
            'sales' => $sales,
            'score' => $score,
            'trusted' => $score >= self::TRUSTED_SCORE,
        ];
    }

    /** Completed deals this user has not rated yet. */
    public function pendingFor(int $userId): array
    {
        return $this->query(
            "SELECT t.id, t.receipt_no, t.item_title, t.final_price, t.created_at,
                    other.full_name AS other_name,
                    IF(t.seller_id = :u_role, 'buyer', 'seller') AS other_role
             FROM transactions t
             JOIN users other ON other.id = IF(t.seller_id = :u_other, t.buyer_id, t.seller_id)
             LEFT JOIN reviews r ON r.transaction_id = t.id AND r.reviewer_id = :u_reviewer
             WHERE (t.buyer_id = :u_buyer OR t.seller_id = :u_seller) AND r.id IS NULL
             ORDER BY t.created_at DESC, t.id DESC",
            ['u_role' => $userId, 'u_other' => $userId, 'u_reviewer' => $userId, 'u_buyer' => $userId, 'u_seller' => $userId]
        )->fetchAll();
    }

    public function receivedBy(int $userId): array
    {
        return $this->reviewsWhere('r.reviewee_id', 'r.reviewer_id', $userId);
    }

    public function givenBy(int $userId): array
    {
        return $this->reviewsWhere('r.reviewer_id', 'r.reviewee_id', $userId);
    }

    /** $mine and $other are fixed column names from the two methods above, never user input. */
    private function reviewsWhere(string $mine, string $other, int $userId): array
    {
        return $this->query(
            "SELECT r.*, t.item_title, other.id AS other_id, other.full_name AS other_name
             FROM reviews r
             JOIN transactions t ON t.id = r.transaction_id
             JOIN users other ON other.id = {$other}
             WHERE {$mine} = :user_id
             ORDER BY r.created_at DESC, r.id DESC",
            ['user_id' => $userId]
        )->fetchAll();
    }

    /** The deal, if $userId took part in it and has not reviewed it yet. */
    public function reviewableDeal(int $transactionId, int $userId): ?array
    {
        $row = $this->query(
            'SELECT t.* FROM transactions t
             LEFT JOIN reviews r ON r.transaction_id = t.id AND r.reviewer_id = :u_reviewer
             WHERE t.id = :id AND (t.buyer_id = :u_buyer OR t.seller_id = :u_seller) AND r.id IS NULL',
            ['id' => $transactionId, 'u_reviewer' => $userId, 'u_buyer' => $userId, 'u_seller' => $userId]
        )->fetch();
        return $row ?: null;
    }

    public function create(int $transactionId, int $reviewerId, int $revieweeId, int $rating, string $comment): void
    {
        $this->db->insert('reviews', [
            'transaction_id' => $transactionId,
            'reviewer_id' => $reviewerId,
            'reviewee_id' => $revieweeId,
            'rating' => $rating,
            'comment' => $comment !== '' ? $comment : null,
        ]);
    }
}
