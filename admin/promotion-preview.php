<?php
/**
 * admin/promotion-preview.php — JSON live-preview endpoint for the
 * Promotion Engine form. Returns eligible products + GP%  without
 * touching the DB. Cached pool keeps subsequent calls fast.
 *
 * Inputs (GET):
 *   promo_price       (float, default 100)
 *   items_per_deal    (int,   default 3)
 *   min_gp_percent    (float, default 20)
 *
 *   --- source / filter ---
 *   source            ('top_sellers' default | 'erp_products')
 *   from              YYYY-MM-DD (default -30d)         top_sellers
 *   to                YYYY-MM-DD (default today)        top_sellers
 *   branch_id         int (optional)                    top_sellers
 *   min_price         float (default 0)
 *   abc               ('A'|'B'|'C'|'D'|'')
 *   include_raw       (0|1, default 0)
 *
 *   q                 (string, optional product search)
 *   limit             (int,   default 200)
 *   refresh           (0|1,   force re-fetch from ERP)
 *
 * Output:
 *   { ok: true, data: PromotionEngine::preview() result }
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/promotion_engine.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'auth_required']);
    exit;
}

$promoPrice = max(1.0, (float) ($_GET['promo_price'] ?? 100));
$items      = max(1, (int)   ($_GET['items_per_deal'] ?? 3));
$minGp      = max(0.0, min(100.0, (float) ($_GET['min_gp_percent'] ?? 20)));

$opts = [
    'source'      => (string) ($_GET['source'] ?? 'top_sellers'),
    'from'        => (string) ($_GET['from'] ?? ''),
    'to'          => (string) ($_GET['to'] ?? ''),
    'branch_id'   => (int)    ($_GET['branch_id'] ?? 0),
    'min_price'   => (float)  ($_GET['min_price'] ?? 0),
    'abc'         => (string) ($_GET['abc'] ?? ''),
    'include_raw' => ($_GET['include_raw'] ?? '0') === '1',
    'search'      => trim((string) ($_GET['q'] ?? '')),
    'limit'       => max(10, min(500, (int) ($_GET['limit'] ?? 200))),
    'refresh'     => ($_GET['refresh'] ?? '') === '1',
];

try {
    $engine = new PromotionEngine($pdo);
    $data = $engine->preview($promoPrice, $items, $minGp, $opts);
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
