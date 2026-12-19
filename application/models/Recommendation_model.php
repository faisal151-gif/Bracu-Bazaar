<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * F19: Personalized Recommendations & Trending.
 * Both lists are calculated when the page opens, so they never go out of date.
 */
class Recommendation_model extends MY_Model
{
    private const VIEW_WEIGHT = 1;
    private const WISHLIST_WEIGHT = 3;
    private const COURSE_BONUS = 2; // a shared course code says more than a shared category

    /** Most viewed and wishlisted listings of the last 7 days. */
    public function trending(int $limit): array
    {
        $viewWeight = self::VIEW_WEIGHT;
        $saveWeight = self::WISHLIST_WEIGHT;
        return $this->query(
            "SELECT i.*, COALESCE(v.views, 0) AS views, COALESCE(w.saves, 0) AS saves,
                    COALESCE(v.views, 0) * {$viewWeight} + COALESCE(w.saves, 0) * {$saveWeight} AS trend_score
             FROM items i
             LEFT JOIN (SELECT item_id, COUNT(*) AS views FROM item_views
                        WHERE viewed_at >= NOW() - INTERVAL 7 DAY GROUP BY item_id) v ON v.item_id = i.id
             LEFT JOIN (SELECT item_id, COUNT(*) AS saves FROM wishlist
                        WHERE created_at >= NOW() - INTERVAL 7 DAY GROUP BY item_id) w ON w.item_id = i.id
             WHERE i.status = 'available' AND i.moderation = 'visible'
             HAVING trend_score > 0
             ORDER BY trend_score DESC, i.id DESC
             LIMIT {$limit}"
        )->fetchAll();
    }

    /**
     * Available listings that match the categories and course codes this user has
     * viewed or wishlisted, best match first.
     */
    public function personalized(int $userId, int $limit): array
    {
        [$categories, $courses] = $this->interests($userId);
        if ($categories === []) {
            return [];
        }

        $candidates = $this->query(
            "SELECT i.*
             FROM items i
             LEFT JOIN wishlist w ON w.item_id = i.id AND w.user_id = :wish_user
             WHERE i.status = 'available' AND i.moderation = 'visible'
               AND i.user_id <> :owner_user AND w.id IS NULL
             ORDER BY i.created_at DESC, i.id DESC
             LIMIT 300",
            ['wish_user' => $userId, 'owner_user' => $userId]
        )->fetchAll();

        $matches = [];
        foreach ($candidates as $item) {
            $categoryScore = $categories[$item['category']] ?? 0;
            $courseScore = ($courses[$item['course_code'] ?? ''] ?? 0) * self::COURSE_BONUS;
            if ($categoryScore + $courseScore === 0) {
                continue;
            }
            $item['match_score'] = $categoryScore + $courseScore;
            $item['reason'] = 'Because you looked at ' . ($courseScore > 0 ? $item['course_code'] : $item['category']) . ' items';
            $matches[] = $item;
        }
        usort($matches, static function (array $a, array $b): int {
            return $b['match_score'] <=> $a['match_score'];
        });
        return array_slice($matches, 0, $limit);
    }

    /** Returns [weight per category, weight per course code] from views (last 60 days) and the wishlist. */
    private function interests(int $userId): array
    {
        $viewWeight = self::VIEW_WEIGHT;
        $saveWeight = self::WISHLIST_WEIGHT;
        $rows = $this->query(
            "SELECT i.category, i.course_code, SUM(s.weight) AS weight
             FROM (
                 SELECT DISTINCT item_id, {$viewWeight} AS weight FROM item_views
                 WHERE user_id = :view_user AND viewed_at >= NOW() - INTERVAL 60 DAY
                 UNION ALL
                 SELECT item_id, {$saveWeight} AS weight FROM wishlist WHERE user_id = :wish_user
             ) s
             JOIN items i ON i.id = s.item_id
             GROUP BY i.category, i.course_code",
            ['view_user' => $userId, 'wish_user' => $userId]
        )->fetchAll();

        $categories = [];
        $courses = [];
        foreach ($rows as $row) {
            $categories[$row['category']] = ($categories[$row['category']] ?? 0) + (int)$row['weight'];
            if ($row['course_code'] !== null) {
                $courses[$row['course_code']] = ($courses[$row['course_code']] ?? 0) + (int)$row['weight'];
            }
        }
        return [$categories, $courses];
    }
}
