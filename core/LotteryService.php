<?php

namespace Core;

use PDO;
use Exception;

class LotteryService
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Get user points from wp_usermeta
     */
    public function getUserPoints($userId)
    {
        $stmt = $this->db->prepare("SELECT meta_value FROM wp_usermeta WHERE user_id = ? AND meta_key = 'points'");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ? (int) $row['meta_value'] : 0;
    }

    /**
     * Get configuration
     */
    public function getConfig($key, $default = null)
    {
        $stmt = $this->db->prepare("SELECT config_value FROM wp_lottery_config WHERE config_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['config_value'] : $default;
    }

    /**
     * Main draw function
     */
    public function draw($userId)
    {
        $points = $this->getUserPoints($userId);
        $cost = (int) $this->getConfig('cost_per_draw', 100);

        if ($points < $cost) {
            throw new Exception("积分不足");
        }

        try {
            $this->db->beginTransaction();

            // 1. Get or create pity counters
            $stmt = $this->db->prepare("SELECT * FROM wp_lottery_guarantee WHERE user_id = ?");
            $stmt->execute([$userId]);
            $pity = $stmt->fetch();
            if (!$pity) {
                $this->db->prepare("INSERT INTO wp_lottery_guarantee (user_id) VALUES (?)")->execute([$userId]);
                $pity = ['count_precious' => 0, 'count_rare' => 0, 'count_limited' => 0];
            }

            // 2. Determine quality based on pity
            $forcedQuality = null;
            if ($pity['count_limited'] + 1 >= (int) $this->getConfig('pity_threshold_limited', 250)) {
                $forcedQuality = 'limited';
            } elseif ($pity['count_rare'] + 1 >= (int) $this->getConfig('pity_threshold_rare', 60)) {
                $forcedQuality = 'rare';
            } elseif ($pity['count_precious'] + 1 >= (int) $this->getConfig('pity_threshold_precious', 10)) {
                $forcedQuality = 'precious';
            }

            // 3. Select prize
            $prize = $this->rollPrize($forcedQuality);
            if (!$prize) {
                throw new Exception("当前没有可用的奖品");
            }

            // 4. Update points
            $newPoints = $points - $cost;
            $stmt = $this->db->prepare("UPDATE wp_usermeta SET meta_value = ? WHERE user_id = ? AND meta_key = 'points'");
            $stmt->execute([$newPoints, $userId]);

            // 5. Update pity counters
            $this->updatePity($userId, $prize['quality'], $pity);

            // 6. Log the win
            $stmt = $this->db->prepare("INSERT INTO wp_lottery_logs (user_id, prize_id, prize_name, prize_quality) VALUES (?, ?, ?, ?)");
            $stmt->execute([$userId, $prize['id'], $prize['name'], $prize['quality']]);

            // 7. Handle card codes if applicable
            $card = null;
            if ($prize['use_card_code']) {
                $card = $this->claimCard($userId, $prize['id']);
            }

            // 8. Record high value wins (Precious or higher)
            if (in_array($prize['quality'], ['limited', 'rare', 'precious'])) {
                $stmt = $this->db->prepare("SELECT user_login FROM wp_users WHERE ID = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();

                $stmt = $this->db->prepare("INSERT INTO wp_lottery_high_value_wins (user_id, user_login, prize_name, quality) VALUES (?, ?, ?, ?)");
                $stmt->execute([$userId, $user['user_login'], $prize['name'], $prize['quality']]);
            }

            $this->db->commit();

            return [
                'success' => true,
                'prize' => $prize,
                'card' => $card,
                'remaining_points' => $newPoints
            ];

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function rollPrize($forcedQuality = null)
    {
        if ($forcedQuality) {
            $stmt = $this->db->prepare("SELECT * FROM wp_lottery_prizes WHERE quality = ? AND is_active = 1 AND (start_time IS NULL OR start_time <= NOW()) AND (end_time IS NULL OR end_time >= NOW()) ORDER BY RAND() LIMIT 1");
            $stmt->execute([$forcedQuality]);
            return $stmt->fetch();
        }

        // Weighted random
        $stmt = $this->db->query("SELECT * FROM wp_lottery_prizes WHERE is_active = 1 AND (start_time IS NULL OR start_time <= NOW()) AND (end_time IS NULL OR end_time >= NOW())");
        $prizes = $stmt->fetchAll();

        if (empty($prizes))
            return null;

        $totalRate = array_sum(array_column($prizes, 'rate'));
        $rand = mt_rand() / mt_getrandmax() * $totalRate;

        $current = 0;
        foreach ($prizes as $prize) {
            $current += (float) $prize['rate'];
            if ($rand <= $current) {
                return $prize;
            }
        }

        return end($prizes);
    }

    private function updatePity($userId, $quality, $pity)
    {
        $next = [
            'count_precious' => $pity['count_precious'] + 1,
            'count_rare' => $pity['count_rare'] + 1,
            'count_limited' => $pity['count_limited'] + 1
        ];

        if ($quality == 'limited') {
            $next['count_limited'] = 0;
            $next['count_rare'] = 0;
            $next['count_precious'] = 0;
        } elseif ($quality == 'rare') {
            $next['count_rare'] = 0;
            $next['count_precious'] = 0;
        } elseif ($quality == 'precious') {
            $next['count_precious'] = 0;
        }

        $stmt = $this->db->prepare("UPDATE wp_lottery_guarantee SET count_precious = ?, count_rare = ?, count_limited = ? WHERE user_id = ?");
        $stmt->execute([$next['count_precious'], $next['count_rare'], $next['count_limited'], $userId]);
    }

    private function claimCard($userId, $prizeId)
    {
        // Find an unused card for this prize
        $stmt = $this->db->prepare("SELECT * FROM wp_lottery_cards WHERE prize_id = ? AND is_used = 0 LIMIT 1 FOR UPDATE");
        $stmt->execute([$prizeId]);
        $card = $stmt->fetch();

        if ($card) {
            $stmt = $this->db->prepare("UPDATE wp_lottery_cards SET is_used = 1, user_id = ?, used_at = NOW() WHERE id = ?");
            $stmt->execute([$userId, $card['id']]);
            return $card;
        }
        return null; // Out of stock
    }

    public function getLogs($userId)
    {
        $stmt = $this->db->prepare("SELECT l.*, c.card_number, c.card_password FROM wp_lottery_logs l LEFT JOIN wp_lottery_cards c ON (l.user_id = c.user_id AND l.prize_id = c.prize_id AND DATE(l.created_at) = DATE(c.used_at)) WHERE l.user_id = ? ORDER BY l.created_at DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
