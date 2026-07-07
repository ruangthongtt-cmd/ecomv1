<?php
/**
 * Query helpers for the Web Analytics dashboard (admin/web-analytics.php).
 * All queries exclude bots (is_bot = 0) and accept a [from, to] date range
 * (YYYY-MM-DD, inclusive). Returns plain arrays ready for the view / Chart.js.
 */

declare(strict_types=1);

/** Common WHERE for a date range, bots excluded. Binds :from / :to. */
function wa_range_where(string $alias = ''): string {
    $a = $alias !== '' ? $alias . '.' : '';
    return "{$a}is_bot = 0 AND {$a}created_at >= :from AND {$a}created_at < (:to + INTERVAL 1 DAY)";
}

/** Headline KPIs for the range. */
function wa_kpis(PDO $pdo, string $from, string $to): array {
    $sql = "SELECT
                COUNT(*) AS pageviews,
                COUNT(DISTINCT visitor_id) AS visitors,
                COUNT(DISTINCT session_id) AS sessions
            FROM analytics_events
            WHERE event_type = 'pageview' AND " . wa_range_where();
    $st = $pdo->prepare($sql);
    $st->execute([':from' => $from, ':to' => $to]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: ['pageviews' => 0, 'visitors' => 0, 'sessions' => 0];

    $pv = (int) $row['pageviews'];
    $sess = (int) $row['sessions'];
    $row['avg_pages_per_session'] = $sess > 0 ? round($pv / $sess, 2) : 0;

    // Cart abandonment: sessions that began checkout (or viewed cart) but never purchased.
    $cartSql = "SELECT
            COUNT(DISTINCT CASE WHEN event_type IN ('view_cart','begin_checkout','add_to_cart') THEN session_id END) AS cart_sessions,
            COUNT(DISTINCT CASE WHEN event_type = 'purchase' THEN session_id END) AS purchase_sessions
        FROM analytics_events WHERE " . wa_range_where();
    $cs = $pdo->prepare($cartSql);
    $cs->execute([':from' => $from, ':to' => $to]);
    $c = $cs->fetch(PDO::FETCH_ASSOC) ?: ['cart_sessions' => 0, 'purchase_sessions' => 0];
    $cartSessions = (int) $c['cart_sessions'];
    $purchaseSessions = (int) $c['purchase_sessions'];
    $row['cart_sessions'] = $cartSessions;
    $row['purchase_sessions'] = $purchaseSessions;
    $row['cart_abandonment_rate'] = $cartSessions > 0
        ? round((1 - min($purchaseSessions, $cartSessions) / $cartSessions) * 100, 1)
        : 0.0;

    return $row;
}

/** Daily pageviews + visitors trend (for the line chart). */
function wa_daily_trend(PDO $pdo, string $from, string $to): array {
    $sql = "SELECT DATE(created_at) AS d,
                   COUNT(*) AS pageviews,
                   COUNT(DISTINCT visitor_id) AS visitors
            FROM analytics_events
            WHERE event_type = 'pageview' AND " . wa_range_where() . "
            GROUP BY DATE(created_at)
            ORDER BY d ASC";
    $st = $pdo->prepare($sql);
    $st->execute([':from' => $from, ':to' => $to]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** Top pages by views. */
function wa_top_pages(PDO $pdo, string $from, string $to, int $limit = 15): array {
    $limit = max(1, min(100, $limit));
    $sql = "SELECT page_path,
                   MAX(title) AS title,
                   COUNT(*) AS views,
                   COUNT(DISTINCT visitor_id) AS visitors
            FROM analytics_events
            WHERE event_type = 'pageview' AND " . wa_range_where() . "
            GROUP BY page_path
            ORDER BY views DESC
            LIMIT {$limit}";
    $st = $pdo->prepare($sql);
    $st->execute([':from' => $from, ':to' => $to]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** Most-viewed products (joins products for name/image). */
function wa_top_products(PDO $pdo, string $from, string $to, int $limit = 15): array {
    $limit = max(1, min(100, $limit));
    $sql = "SELECT a.ref_id, COUNT(*) AS views,
                   p.name, p.slug, p.image
            FROM analytics_events a
            LEFT JOIN products p ON p.id = a.ref_id
            WHERE a.event_type = 'pageview' AND a.page_type = 'product'
              AND a.ref_id IS NOT NULL AND " . wa_range_where('a') . "
            GROUP BY a.ref_id, p.name, p.slug, p.image
            ORDER BY views DESC
            LIMIT {$limit}";
    $st = $pdo->prepare($sql);
    $st->execute([':from' => $from, ':to' => $to]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** Conversion funnel: unique sessions reaching each step. */
function wa_funnel(PDO $pdo, string $from, string $to): array {
    $sql = "SELECT
        COUNT(DISTINCT session_id) AS s_view,
        COUNT(DISTINCT CASE WHEN event_type = 'add_to_cart' THEN session_id END) AS s_cart,
        COUNT(DISTINCT CASE WHEN event_type IN ('begin_checkout','view_cart') THEN session_id END) AS s_checkout,
        COUNT(DISTINCT CASE WHEN event_type = 'purchase' THEN session_id END) AS s_purchase
      FROM analytics_events WHERE " . wa_range_where();
    $st = $pdo->prepare($sql);
    $st->execute([':from' => $from, ':to' => $to]);
    $r = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    return [
        ['key' => 'view',     'label' => 'Sessions',       'count' => (int) ($r['s_view'] ?? 0)],
        ['key' => 'cart',     'label' => 'Add to Cart',    'count' => (int) ($r['s_cart'] ?? 0)],
        ['key' => 'checkout', 'label' => 'Begin Checkout', 'count' => (int) ($r['s_checkout'] ?? 0)],
        ['key' => 'purchase', 'label' => 'Purchase',       'count' => (int) ($r['s_purchase'] ?? 0)],
    ];
}

/** Counts per click event_type (directions, add_to_cart, ...). */
function wa_event_counts(PDO $pdo, string $from, string $to): array {
    $sql = "SELECT event_type, COUNT(*) AS cnt
            FROM analytics_events
            WHERE event_type <> 'pageview' AND " . wa_range_where() . "
            GROUP BY event_type
            ORDER BY cnt DESC";
    $st = $pdo->prepare($sql);
    $st->execute([':from' => $from, ':to' => $to]);
    return $st->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Device split (mobile/tablet/desktop) over pageviews. */
function wa_device_split(PDO $pdo, string $from, string $to): array {
    $sql = "SELECT COALESCE(device,'unknown') AS device, COUNT(*) AS cnt
            FROM analytics_events
            WHERE event_type = 'pageview' AND " . wa_range_where() . "
            GROUP BY device ORDER BY cnt DESC";
    $st = $pdo->prepare($sql);
    $st->execute([':from' => $from, ':to' => $to]);
    return $st->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Top traffic sources (utm_source, else referrer host, else 'direct'). */
function wa_top_sources(PDO $pdo, string $from, string $to, int $limit = 10): array {
    $limit = max(1, min(50, $limit));
    $sql = "SELECT
                CASE
                    WHEN utm_source IS NOT NULL AND utm_source <> '' THEN utm_source
                    WHEN referrer IS NULL OR referrer = '' THEN 'direct'
                    ELSE SUBSTRING_INDEX(SUBSTRING_INDEX(REPLACE(REPLACE(referrer,'https://',''),'http://',''),'/',1),'?',1)
                END AS source,
                COUNT(*) AS cnt
            FROM analytics_events
            WHERE event_type = 'pageview' AND " . wa_range_where() . "
            GROUP BY source ORDER BY cnt DESC LIMIT {$limit}";
    $st = $pdo->prepare($sql);
    $st->execute([':from' => $from, ':to' => $to]);
    return $st->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Language split over pageviews. */
function wa_lang_split(PDO $pdo, string $from, string $to): array {
    $sql = "SELECT COALESCE(NULLIF(lang,''),'?') AS lang, COUNT(*) AS cnt
            FROM analytics_events
            WHERE event_type = 'pageview' AND " . wa_range_where() . "
            GROUP BY lang ORDER BY cnt DESC";
    $st = $pdo->prepare($sql);
    $st->execute([':from' => $from, ':to' => $to]);
    return $st->fetchAll(PDO::FETCH_KEY_PAIR);
}
