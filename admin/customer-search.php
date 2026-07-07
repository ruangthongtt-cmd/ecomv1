<?php
/**
 * admin/customer-search.php — JSON customer search for the
 * Manual Order Entry customer picker (autocomplete).
 *
 * Inputs (GET): q (keyword), limit (default 10, max 20)
 * Output: { ok: true, data: [{ id, name, first_name, last_name, email, phone, country, address }] }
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
$limit = max(1, min(20, (int) ($_GET['limit'] ?? 10)));

if (mb_strlen($q) < 1) {
    echo json_encode(['ok' => true, 'data' => []]);
    exit;
}

try {
    $like = '%' . $q . '%';
    $sql = "SELECT id, first_name, last_name, email, phone, country, address
            FROM customers
            WHERE (first_name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR email LIKE ?
                   OR CONCAT(first_name, ' ', last_name) LIKE ?)
            ORDER BY first_name ASC, last_name ASC
            LIMIT {$limit}";
    $st = $pdo->prepare($sql);
    $st->execute([$like, $like, $like, $like, $like]);

    $data = [];
    while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
        $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
        $data[] = [
            'id'         => (int) $row['id'],
            'name'       => $name,
            'first_name' => (string) ($row['first_name'] ?? ''),
            'last_name'  => (string) ($row['last_name'] ?? ''),
            'email'      => (string) ($row['email'] ?? ''),
            'phone'      => (string) ($row['phone'] ?? ''),
            'country'    => (string) ($row['country'] ?? ''),
            'address'    => (string) ($row['address'] ?? ''),
        ];
    }
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
