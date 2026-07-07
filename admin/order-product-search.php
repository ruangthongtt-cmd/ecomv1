<?php
/**
 * admin/order-product-search.php — JSON product search for the
 * Manual Order Entry item picker (autocomplete).
 *
 * Inputs (GET): q (keyword), limit (default 15, max 30)
 * Output: { ok: true, data: [{ id, name, price, sku, image, stock }] }
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'auth_required']);
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
$limit = max(1, min(30, (int) ($_GET['limit'] ?? 15)));

if (mb_strlen($q) < 1) {
    echo json_encode(['ok' => true, 'data' => []]);
    exit;
}

try {
    $like = '%' . $q . '%';
    $sql = "SELECT id, name, price, erp_sku, barcode, image, stock
            FROM products
            WHERE is_active = 1
              AND (name LIKE ? OR erp_sku LIKE ? OR barcode LIKE ?)
            ORDER BY (name LIKE ?) DESC, name ASC
            LIMIT {$limit}";
    $st = $pdo->prepare($sql);
    $st->execute([$like, $like, $like, $q . '%']);

    $data = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $data[] = [
            'id'    => (int) $row['id'],
            'name'  => (string) $row['name'],
            'price' => (float) $row['price'],
            'sku'   => (string) ($row['erp_sku'] ?: $row['barcode'] ?: ''),
            'image' => (string) ($row['image'] ?? ''),
            'stock' => (int) $row['stock'],
        ];
    }
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
