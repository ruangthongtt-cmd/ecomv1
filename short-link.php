<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$slug = short_link_normalize_slug((string) ($_GET['slug'] ?? ''));
if ($slug === '' || !short_links_table_exists()) {
    http_response_code(404);
    echo 'Short link not found.';
    exit;
}

$st = $pdo->prepare('SELECT * FROM short_links WHERE slug = ? LIMIT 1');
$st->execute([$slug]);
$link = $st->fetch(PDO::FETCH_ASSOC);

if (!$link || (int) ($link['is_active'] ?? 0) !== 1) {
    http_response_code(404);
    echo 'Short link not found.';
    exit;
}

$expiresAt = trim((string) ($link['expires_at'] ?? ''));
if ($expiresAt !== '' && strtotime($expiresAt) !== false && strtotime($expiresAt) < time()) {
    http_response_code(410);
    echo 'Short link expired.';
    exit;
}

try {
    short_link_record_click($link);
} catch (Throwable $e) {
    // Tracking must never block the redirect.
}

$destination = short_link_destination_with_utm($link);
if (!short_link_is_safe_destination($destination)) {
    $destination = rtrim(baseUrl(), '/') . '/';
}

header('Cache-Control: no-store');
header('Location: ' . $destination, true, 302);
exit;
