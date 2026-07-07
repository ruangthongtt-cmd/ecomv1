<?php
/**
 * Backfill WebP cache for remote ERP product images.
 * CLI: php tools/cache-product-images.php
 * HTTP: /tools/cache-product-images.php?key=<cron_hub_tick_secret>
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ProductImageCache.php';

$cli = PHP_SAPI === 'cli';
if (!$cli) {
    $providedKey = (string) ($_GET['key'] ?? $_SERVER['HTTP_X_CRON_KEY'] ?? '');
    $expected = (string) setting('cron_hub_tick_secret', '');
    if ($expected === '' || !hash_equals($expected, $providedKey)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo "Forbidden — requires ?key=<cron_hub_tick_secret>.\n";
        exit(1);
    }
    @set_time_limit(900);
    @ignore_user_abort(true);
}

header('Content-Type: text/plain; charset=UTF-8');

if (!ImageOptimizer::isAvailable()) {
    echo "GD with WebP support is required.\n";
    exit(1);
}

$rows = $pdo->query(
    "SELECT DISTINCT image AS url FROM products WHERE image LIKE 'http%'
     UNION
     SELECT DISTINCT erp_image_url AS url FROM products WHERE erp_image_url LIKE 'http%'"
)->fetchAll(PDO::FETCH_COLUMN) ?: [];

$urls = [];
foreach ($rows as $url) {
    $url = trim((string) $url);
    if ($url !== '') {
        $urls[$url] = true;
    }
}

$warmed = 0;
$skipped = 0;
$errors = 0;

foreach (array_keys($urls) as $url) {
    foreach ([400, 800] as $size) {
        $rel = ProductImageCache::warm($url, $size);
        if ($rel !== null) {
            $warmed++;
            echo "OK    {$url} ({$size}) -> {$rel}\n";
        } else {
            $key = ProductImageCache::cacheKey($url, ProductImageCache::sizeBucket($size));
            $root = realpath(__DIR__ . '/..');
            $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ProductImageCache::CACHE_DIR . '/' . $key . '.webp');
            if (is_file($full)) {
                $skipped++;
            } else {
                $errors++;
                echo "FAIL  {$url} ({$size})\n";
            }
        }
    }
}

echo "\nDone: {$warmed} cached, {$skipped} already present, {$errors} error(s).\n";
