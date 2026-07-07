<?php
declare(strict_types=1);

/**
 * Customer segment registry for marketing broadcasts.
 *
 * A "segment" is a query that produces a list of recipients (each with
 * label + address) for a given channel. Segments draw from local tables
 * (review_campaign_sessions, marketing_alert_subscribers) so they work
 * even when ERP API is down. ERP is only used for richer behavioral
 * segments — those gracefully return [] if ERP is unavailable.
 *
 * Each recipient row: ['label' => string, 'address' => string,
 *                     'channel_hint' => 'line'|'email'|'telegram'|null,
 *                     'meta' => array]
 */

require_once __DIR__ . '/erp_widgets.php';

if (!function_exists('marketing_segments_registry')) {
    /**
     * @return array<string, array{label:string, description:string, channels:list<string>}>
     */
    function marketing_segments_registry(): array
    {
        return [
            'review_first_time_thailand' => [
                'label' => 'Review customers — first time in Thailand',
                'description' => 'นักท่องเที่ยวที่บอกว่ามาไทยครั้งแรกผ่าน Google Review wizard. ส่งคูปองดึงกลับ.',
                'channels' => ['email', 'line'],
            ],
            'review_repeat_customers' => [
                'label' => 'Review customers — repeat shop visit (2+)',
                'description' => 'ลูกค้าที่บอกว่าเคยมาร้านมากกว่า 1 ครั้ง. ขายของใหม่หรือชวนรีวิว.',
                'channels' => ['email', 'line'],
            ],
            'review_top_country' => [
                'label' => 'Review customers — by country',
                'description' => 'กลุ่มประเทศที่เลือก (เช่น CN, MY). Param: country_code.',
                'channels' => ['email', 'line'],
                'params' => ['country_code'],
            ],
            'review_high_rating' => [
                'label' => 'Review customers — rated 4-5 stars',
                'description' => 'ลูกค้าที่ self-report rating สูง. ใช้ขอ feedback ตัวจริง / brand ambassador.',
                'channels' => ['email', 'line'],
            ],
            'review_all_with_contact' => [
                'label' => 'All review customers with contact',
                'description' => 'ทุก lead จาก Google Review wizard ที่ทิ้ง email/LINE/phone ไว้.',
                'channels' => ['email', 'line'],
            ],
            'survey_all_with_contact' => [
                'label' => 'Survey respondents with contact',
                'description' => 'ผู้ตอบแบบสอบถามที่ทิ้ง email/contact ไว้.',
                'channels' => ['email', 'line'],
            ],
            'erp_top_selling_branches' => [
                'label' => 'Subscribers @ top selling branches (ERP)',
                'description' => 'Internal staff/managers ที่ subscribe เฉพาะสาขายอดขายดี — ใช้ส่ง insight.',
                'channels' => ['line', 'telegram'],
            ],
            'all_alert_subscribers' => [
                'label' => 'All alert subscribers (Telegram/LINE staff)',
                'description' => 'ทุกคนใน marketing_alert_subscribers (active).',
                'channels' => ['line', 'telegram', 'email'],
            ],
            'line_oa_broadcast' => [
                'label' => 'LINE Official Account broadcast (everyone)',
                'description' => 'ส่ง broadcast ผ่าน LINE OA ไปทุกคนที่ add เป็นเพื่อน (ใช้ broadcast endpoint).',
                'channels' => ['line_oa_broadcast'],
            ],
        ];
    }
}

if (!function_exists('marketing_segment_recipients')) {
    /**
     * Resolve a segment to a list of recipients for a given channel.
     *
     * @param array<string,mixed> $params Extra params per segment.
     * @return list<array{label:string, address:string, channel:string, meta:array<string,mixed>}>
     */
    function marketing_segment_recipients(string $segmentKey, string $channel, array $params = []): array
    {
        global $pdo;
        $channel = strtolower(trim($channel));

        if ($segmentKey === 'line_oa_broadcast') {
            return [[
                'label' => 'LINE OA broadcast (all followers)',
                'address' => '__line_oa_broadcast__',
                'channel' => 'line_oa_broadcast',
                'meta' => [],
            ]];
        }

        if ($segmentKey === 'all_alert_subscribers') {
            try {
                $stmt = $pdo->prepare("SELECT label, channel, address FROM marketing_alert_subscribers WHERE is_active = 1 AND channel = ?");
                $stmt->execute([$channel === 'line' ? 'line' : $channel]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (Throwable $e) {
                return [];
            }
            return array_map(static fn ($r) => [
                'label' => (string) $r['label'],
                'address' => (string) $r['address'],
                'channel' => (string) $r['channel'],
                'meta' => [],
            ], $rows);
        }

        // Review-campaign segments (depend on review_campaign_sessions)
        if (str_starts_with($segmentKey, 'review_') || $segmentKey === 'survey_all_with_contact') {
            return marketing_segment_from_review($pdo, $segmentKey, $channel, $params);
        }

        if ($segmentKey === 'erp_top_selling_branches') {
            return marketing_segment_top_branches($pdo, $channel);
        }

        return [];
    }
}

if (!function_exists('marketing_segment_count')) {
    function marketing_segment_count(string $segmentKey, string $channel, array $params = []): int
    {
        return count(marketing_segment_recipients($segmentKey, $channel, $params));
    }
}

/**
 * Pulls customers from the Google Review wizard and survey wizard who
 * left a contact, filtered by behavioral segment.
 *
 * @return list<array{label:string, address:string, channel:string, meta:array<string,mixed>}>
 */
function marketing_segment_from_review(PDO $pdo, string $segmentKey, string $channel, array $params): array
{
    $contactCol = $channel === 'email' ? 'customer_email' : 'customer_contact';

    $extraWhere = '';
    $args = [];

    switch ($segmentKey) {
        case 'review_first_time_thailand':
            $extraWhere = " AND thailand_visit_count = 'First time'";
            break;
        case 'review_repeat_customers':
            $extraWhere = " AND shop_visit_count IS NOT NULL AND shop_visit_count NOT IN ('First time','—','')";
            break;
        case 'review_top_country':
            $cc = strtoupper(trim((string) ($params['country_code'] ?? '')));
            if ($cc === '') return [];
            $extraWhere = " AND (customer_country_code = ? OR customer_country = ?)";
            $args[] = $cc;
            $args[] = $cc;
            break;
        case 'review_high_rating':
            $extraWhere = " AND self_reported_rating >= 4";
            break;
        case 'review_all_with_contact':
            $extraWhere = '';
            break;
        case 'survey_all_with_contact':
            return marketing_segment_from_survey($pdo, $channel);
        default:
            return [];
    }

    $sql = "SELECT DISTINCT
                $contactCol AS address,
                COALESCE(customer_name, customer_country, 'Customer') AS label,
                customer_country_code,
                self_reported_rating
              FROM review_campaign_sessions
             WHERE $contactCol IS NOT NULL
               AND $contactCol <> ''
               $extraWhere";

    if ($channel === 'email') {
        $sql .= " AND $contactCol LIKE '%@%'";
    } elseif ($channel === 'line') {
        // LINE userId starts with U + 32 hex chars
        $sql .= " AND $contactCol REGEXP '^U[0-9a-fA-F]{32}$'";
    }

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($args);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }

    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'label' => trim((string) $r['label']),
            'address' => trim((string) $r['address']),
            'channel' => $channel,
            'meta' => [
                'country' => $r['customer_country_code'] ?? null,
                'rating' => (int) ($r['self_reported_rating'] ?? 0),
            ],
        ];
    }
    return $out;
}

function marketing_segment_from_survey(PDO $pdo, string $channel): array
{
    try {
        $pdo->query('SELECT 1 FROM survey_sessions LIMIT 1');
    } catch (Throwable $e) {
        return [];
    }
    $col = $channel === 'email' ? 'customer_email' : 'customer_contact';
    try {
        $stmt = $pdo->prepare("SELECT DISTINCT $col AS address, COALESCE(customer_name, customer_country, 'Customer') AS label
                                 FROM survey_sessions
                                WHERE $col IS NOT NULL AND $col <> ''");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
    $out = [];
    foreach ($rows as $r) {
        $addr = trim((string) $r['address']);
        if ($channel === 'email' && !filter_var($addr, FILTER_VALIDATE_EMAIL)) continue;
        if ($channel === 'line' && !preg_match('/^U[0-9a-fA-F]{32}$/', $addr)) continue;
        $out[] = [
            'label' => trim((string) $r['label']),
            'address' => $addr,
            'channel' => $channel,
            'meta' => [],
        ];
    }
    return $out;
}

function marketing_segment_top_branches(PDO $pdo, string $channel): array
{
    if (!erp_widgets_enabled()) return [];
    $from = date('Y-m-d', strtotime('-29 days'));
    $to = date('Y-m-d');
    $branches = erp_sales_by_branch($from, $to);
    $branches = array_values(array_filter($branches, static function ($b) {
        $sc = strtoupper(trim((string) ($b['shortcode'] ?? '')));
        return ($sc !== '' && $sc !== 'STICKER PR' && (float) ($b['revenue'] ?? 0) > 0);
    }));
    usort($branches, static fn ($a, $b) => ($b['revenue'] ?? 0) <=> ($a['revenue'] ?? 0));
    $topCodes = array_map(static fn ($b) => strtoupper(trim((string) ($b['shortcode'] ?? ''))), array_slice($branches, 0, 5));

    if (empty($topCodes)) return [];

    try {
        $place = implode(',', array_fill(0, count($topCodes), '?'));
        $stmt = $pdo->prepare("SELECT label, channel, address, branch_filter
                                 FROM marketing_alert_subscribers
                                WHERE is_active = 1 AND channel = ?
                                  AND (branch_filter IS NULL OR branch_filter = '' OR UPPER(branch_filter) IN ($place))");
        $stmt->execute(array_merge([$channel], $topCodes));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
    return array_map(static fn ($r) => [
        'label' => (string) $r['label'],
        'address' => (string) $r['address'],
        'channel' => (string) $r['channel'],
        'meta' => ['branch_filter' => $r['branch_filter']],
    ], $rows);
}
