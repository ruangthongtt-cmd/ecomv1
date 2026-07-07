<?php
/**
 * Google Map Review Campaign — KPI / dashboard queries.
 * Used by admin/review-campaign-dashboard.php.
 */

class ReviewCampaignQueries {

    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // ── Table guard ─────────────────────────────────────────────────────────

    public function tablesExist(): bool {
        try {
            $this->pdo->query("SELECT 1 FROM review_campaign_sessions LIMIT 1");
            $this->pdo->query("SELECT 1 FROM review_campaigns LIMIT 1");
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    // ── Filter helpers ───────────────────────────────────────────────────────

    public function parseFilters(): array {
        $campaignId = (int) ($_GET['campaign_id'] ?? 0);
        $dateFrom   = $_GET['date_from'] ?? '';
        $dateTo     = $_GET['date_to']   ?? '';
        $branchId   = (int) ($_GET['branch_id']  ?? 0);
        $staffId    = (int) ($_GET['staff_id']   ?? 0);

        if ($dateFrom && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = '';
        if ($dateTo   && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo))   $dateTo   = '';

        return compact('campaignId', 'dateFrom', 'dateTo', 'branchId', 'staffId');
    }

    private function buildWhere(array $f, string $alias = 's'): array {
        $where = ['1=1'];
        $params = [];
        if ($f['campaignId'] > 0) {
            $where[] = "{$alias}.campaign_id = ?";
            $params[] = $f['campaignId'];
        }
        if ($f['dateFrom']) {
            $where[] = "{$alias}.scanned_at >= ?";
            $params[] = $f['dateFrom'] . ' 00:00:00';
        }
        if ($f['dateTo']) {
            $where[] = "{$alias}.scanned_at <= ?";
            $params[] = $f['dateTo'] . ' 23:59:59';
        }
        if ($f['branchId'] > 0) {
            $where[] = "{$alias}.store_location_id = ?";
            $params[] = $f['branchId'];
        }
        if ($f['staffId'] > 0) {
            $where[] = "{$alias}.staff_id = ?";
            $params[] = $f['staffId'];
        }
        return ['sql' => implode(' AND ', $where), 'params' => $params];
    }

    // ── KPI summary ─────────────────────────────────────────────────────────

    public function kpiSummary(array $f): array {
        $w = $this->buildWhere($f);

        $sql = "SELECT
            COUNT(*)                                             AS qr_scans,
            SUM(maps_opened_at IS NOT NULL)                     AS maps_opened,
            SUM(posted_confirmed_at IS NOT NULL)                AS posted_confirmed,
            SUM(claim_generated_at IS NOT NULL)                 AS claim_generated,
            SUM(gift_claimed_at IS NOT NULL)                    AS gift_claimed,
            ROUND(AVG(CASE WHEN self_reported_rating > 0 THEN self_reported_rating END), 1) AS avg_rating
          FROM review_campaign_sessions s
         WHERE {$w['sql']}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $scans   = (int) ($row['qr_scans']       ?? 0);
        $opened  = (int) ($row['maps_opened']     ?? 0);
        $claimed = (int) ($row['gift_claimed']    ?? 0);
        $posted  = (int) ($row['posted_confirmed'] ?? 0);

        // Estimated posted: prefer self-reported, fallback to campaign rate * maps_opened
        $estPosted = $posted;
        if ($estPosted === 0 && $opened > 0 && $f['campaignId'] > 0) {
            $campaign = $this->pdo->prepare("SELECT estimated_post_rate FROM review_campaigns WHERE id = ?");
            $campaign->execute([$f['campaignId']]);
            $rate = (float) ($campaign->fetchColumn() ?? 50.0);
            $estPosted = (int) round($opened * $rate / 100);
        }

        $convRate = $opened > 0 ? round($claimed / $opened * 100) : 0;
        $avgRating = $row['avg_rating'] ? number_format((float) $row['avg_rating'], 1) : null;

        return [
            'qr_scans'        => $scans,
            'maps_opened'     => $opened,
            'est_posted'      => $estPosted,
            'gift_claimed'    => $claimed,
            'conversion_rate' => $convRate,
            'avg_rating'      => $avgRating,
        ];
    }

    // ── Funnel chart ─────────────────────────────────────────────────────────

    public function funnelSteps(array $f): array {
        $w = $this->buildWhere($f);
        $sql = "SELECT
            COUNT(*)                                         AS scans,
            SUM(branch_selected_at IS NOT NULL)              AS branch_selected,
            SUM(feedback_selected_at IS NOT NULL)            AS feedback_selected,
            SUM(text_copied_at IS NOT NULL)                  AS text_copied,
            SUM(maps_opened_at IS NOT NULL)                  AS maps_opened,
            SUM(posted_confirmed_at IS NOT NULL)             AS posted,
            SUM(claim_generated_at IS NOT NULL)              AS claimed
          FROM review_campaign_sessions s WHERE {$w['sql']}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    // ── Daily trend ──────────────────────────────────────────────────────────

    public function dailyTrend(array $f, int $days = 30): array {
        $w = $this->buildWhere($f);
        $sql = "SELECT
            DATE(s.scanned_at)                           AS d,
            COUNT(*)                                     AS scans,
            SUM(s.maps_opened_at IS NOT NULL)            AS maps_opened,
            SUM(s.gift_claimed_at IS NOT NULL)           AS gifts
          FROM review_campaign_sessions s
         WHERE {$w['sql']} AND s.scanned_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)
         GROUP BY DATE(s.scanned_at)
         ORDER BY d ASC";
        $params = array_merge($w['params'], [$days]);
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Top branches ─────────────────────────────────────────────────────────

    public function topBranches(array $f, int $limit = 10): array {
        $w = $this->buildWhere($f);
        $sql = "SELECT
            sl.id, sl.name_en, sl.name_th,
            COUNT(s.id)                                  AS scans,
            SUM(s.gift_claimed_at IS NOT NULL)           AS gifts
          FROM review_campaign_sessions s
          LEFT JOIN store_locations sl ON sl.id = s.store_location_id
         WHERE {$w['sql']}
         GROUP BY s.store_location_id
         ORDER BY gifts DESC, scans DESC
         LIMIT {$limit}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Top staff ────────────────────────────────────────────────────────────

    public function topStaff(array $f, int $limit = 10): array {
        $w = $this->buildWhere($f);
        $sql = "SELECT
            st.id, st.name, st.staff_code,
            sl.name_en AS branch_name_en, sl.name_th AS branch_name_th,
            COUNT(s.id)                                  AS scans,
            SUM(s.gift_claimed_at IS NOT NULL)           AS gifts
          FROM review_campaign_sessions s
          LEFT JOIN review_campaign_staff st ON st.id = s.staff_id
          LEFT JOIN store_locations sl ON sl.id = st.store_location_id
         WHERE {$w['sql']} AND s.staff_id IS NOT NULL
         GROUP BY s.staff_id
         ORDER BY gifts DESC, scans DESC
         LIMIT {$limit}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Country / language breakdown ─────────────────────────────────────────

    public function countryBreakdown(array $f, int $limit = 15): array {
        $w = $this->buildWhere($f);
        $sql = "SELECT
            COALESCE(NULLIF(customer_country,''), NULLIF(country_code,''), 'Unknown') AS country,
            COUNT(*)                                     AS scans,
            SUM(gift_claimed_at IS NOT NULL)             AS gifts
          FROM review_campaign_sessions s
         WHERE {$w['sql']}
         GROUP BY country
         ORDER BY scans DESC
         LIMIT {$limit}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function answerBreakdown(array $f, string $column, int $limit = 10): array {
        $allowed = ['customer_country', 'thailand_visit_count', 'shop_visit_count', 'shopping_for', 'discovery_source'];
        if (!in_array($column, $allowed, true)) {
            return [];
        }
        $w = $this->buildWhere($f);
        $sql = "SELECT COALESCE(NULLIF({$column},''), 'Unknown') AS label,
                       COUNT(*) AS total,
                       SUM(gift_claimed_at IS NOT NULL) AS gifts
                  FROM review_campaign_sessions s
                 WHERE {$w['sql']}
                 GROUP BY label
                 ORDER BY total DESC
                 LIMIT {$limit}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function feedbackByBranch(array $f, int $limit = 10): array {
        $w = $this->buildWhere($f);
        $sql = "SELECT sl.name_en AS branch_name_en, sl.name_th AS branch_name_th,
                       s.feedback_tags_json, COUNT(*) AS total
                  FROM review_campaign_sessions s
                  LEFT JOIN store_locations sl ON sl.id = s.store_location_id
                 WHERE {$w['sql']} AND s.feedback_tags_json IS NOT NULL
                 GROUP BY s.store_location_id, s.feedback_tags_json
                 ORDER BY total DESC
                 LIMIT {$limit}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recentClaimsWithAnswers(array $f, int $limit = 25): array {
        $w = $this->buildWhere($f);
        $sql = "SELECT s.id, s.claim_code, s.self_reported_rating, s.customer_country,
                       s.thailand_visit_count, s.shop_visit_count, s.shopping_for,
                       s.discovery_source, s.customer_name, s.customer_contact, s.customer_email,
                       s.claim_generated_at, s.notification_sent_at,
                       st.name AS staff_name,
                       sl.name_en AS branch_name_en, sl.name_th AS branch_name_th
                  FROM review_campaign_sessions s
                  LEFT JOIN review_campaign_staff st ON st.id = s.staff_id
                  LEFT JOIN store_locations sl ON sl.id = s.store_location_id
                 WHERE {$w['sql']} AND s.claim_code IS NOT NULL
                 ORDER BY s.claim_generated_at DESC, s.id DESC
                 LIMIT {$limit}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function langBreakdown(array $f): array {
        $w = $this->buildWhere($f);
        $sql = "SELECT
            COALESCE(NULLIF(client_lang,''), 'unknown') AS lang,
            COUNT(*) AS scans
          FROM review_campaign_sessions s
         WHERE {$w['sql']}
         GROUP BY client_lang
         ORDER BY scans DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Rating distribution ──────────────────────────────────────────────────

    public function ratingDistribution(array $f): array {
        $w = $this->buildWhere($f);
        $sql = "SELECT
            self_reported_rating AS stars,
            COUNT(*) AS cnt
          FROM review_campaign_sessions s
         WHERE {$w['sql']} AND self_reported_rating IS NOT NULL
         GROUP BY self_reported_rating
         ORDER BY self_reported_rating DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($rows as $r) {
            $dist[(int)$r['stars']] = (int)$r['cnt'];
        }
        return $dist;
    }

    // ── Dropdown helpers ─────────────────────────────────────────────────────

    public function allCampaigns(): array {
        try {
            return $this->pdo->query("SELECT id, slug, name_en, name_th FROM review_campaigns ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    public function staffForCampaign(int $campaignId): array {
        $stmt = $this->pdo->prepare("SELECT id, name, staff_code FROM review_campaign_staff WHERE campaign_id = ? AND is_active = 1 ORDER BY name ASC");
        $stmt->execute([$campaignId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Baseline snapshots ───────────────────────────────────────────────────

    public function latestBaselineByBranch(): array {
        try {
            $sql = "SELECT b.store_location_id, b.snapshot_date, b.review_count, b.avg_rating,
                        sl.name_en, sl.name_th
                  FROM review_campaign_baseline_snapshots b
                  JOIN store_locations sl ON sl.id = b.store_location_id
                  WHERE b.snapshot_date = (
                      SELECT MAX(b2.snapshot_date) FROM review_campaign_baseline_snapshots b2
                       WHERE b2.store_location_id = b.store_location_id
                  )
                  ORDER BY sl.name_en ASC";
            return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }

    // ── Recent sessions (for admin tables) ──────────────────────────────────

    public function recentSessions(array $f, int $limit = 50): array {
        $w = $this->buildWhere($f);
        $sql = "SELECT s.*, st.name AS staff_name, sl.name_en AS branch_name_en, sl.name_th AS branch_name_th
                  FROM review_campaign_sessions s
                  LEFT JOIN review_campaign_staff st ON st.id = s.staff_id
                  LEFT JOIN store_locations sl ON sl.id = s.store_location_id
                 WHERE {$w['sql']}
                 ORDER BY s.id DESC
                 LIMIT {$limit}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($w['params']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
