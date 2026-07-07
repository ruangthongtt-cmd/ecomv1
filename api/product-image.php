<?php
declare(strict_types=1);

/**
 * On-demand ERP product image cache — fetches remote image once, stores WebP locally.
 * GET /api/product-image.php?k=<sha1>&w=400
 */
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/ProductImageCache.php';

$key = (string) ($_GET['k'] ?? '');
$bucket = (int) ($_GET['w'] ?? 400);

if (!preg_match('/^[a-f0-9]{40}$/', $key)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Bad request';
    exit;
}

@set_time_limit(30);

$rel = ProductImageCache::generate($key, $bucket);
if ($rel === null) {
    http_response_code(404);
    header('Cache-Control: no-store');
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Not found';
    exit;
}

header('Cache-Control: public, max-age=31536000, immutable');
header('Location: ' . rtrim(baseUrl(), '/') . '/' . $rel, true, 302);
exit;
