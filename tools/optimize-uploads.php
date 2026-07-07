<?php
/**
 * Backfill WebP optimization for existing uploads.
 * CLI: php tools/optimize-uploads.php
 * HTTP: /tools/optimize-uploads.php?key=<cron_hub_tick_secret>
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/ImageOptimizer.php';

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
    @set_time_limit(600);
    @ignore_user_abort(true);
}

header('Content-Type: text/plain; charset=UTF-8');

if (!ImageOptimizer::isAvailable()) {
    echo "GD with WebP support is required.\n";
    exit(1);
}

$root = realpath(__DIR__ . '/..');
if ($root === false) {
    echo "Project root not found.\n";
    exit(1);
}

/** @var list<array{dir:string, profile:string, glob:string}> */
$jobs = [
    ['dir' => 'assets/uploads/banners', 'profile' => ImageOptimizer::PROFILE_BANNER, 'glob' => '*'],
    ['dir' => 'assets/uploads/brochure', 'profile' => ImageOptimizer::PROFILE_BROCHURE, 'glob' => 'brochure_*'],
    ['dir' => 'assets/uploads/brochure', 'profile' => ImageOptimizer::PROFILE_BROCHURE_CTA, 'glob' => 'banner_*'],
    ['dir' => 'assets/uploads/posts', 'profile' => ImageOptimizer::PROFILE_POST, 'glob' => '*'],
    ['dir' => 'assets/uploads/site', 'profile' => ImageOptimizer::PROFILE_LOGO, 'glob' => 'logo*'],
];

$converted = 0;
$updated = 0;
$errors = 0;

foreach ($jobs as $job) {
    $absDir = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $job['dir']);
    if (!is_dir($absDir)) {
        continue;
    }
    foreach (glob($absDir . DIRECTORY_SEPARATOR . $job['glob']) ?: [] as $file) {
        if (!is_file($file)) {
            continue;
        }
        if (!preg_match('/\.(jpe?g|png)$/i', $file)) {
            continue;
        }
        $oldWeb = ImageOptimizer::absoluteToWebPath($file);
        if ($oldWeb === null) {
            continue;
        }
        $newWeb = ImageOptimizer::optimizeExistingFile($file, $job['profile'], true);
        if ($newWeb === null) {
            $errors++;
            echo "SKIP  {$oldWeb}\n";
            continue;
        }
        $converted++;
        echo "OK    {$oldWeb} -> {$newWeb}\n";

        // Update DB references
        $updates = [
            ['UPDATE banners SET image_url = ? WHERE image_url = ?', [$newWeb, $oldWeb]],
            ['UPDATE brochure_pages SET image_url = ? WHERE image_url = ?', [$newWeb, $oldWeb]],
            ['UPDATE posts SET featured_image = ? WHERE featured_image = ?', [$newWeb, $oldWeb]],
            ["UPDATE settings SET setting_value = ? WHERE setting_key IN ('site_logo_url','brochure_home_cta_image') AND setting_value = ?", [$newWeb, $oldWeb]],
        ];
        foreach ($updates as [$sql, $params]) {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $updated += $stmt->rowCount();
        }
    }
}

echo "\nDone: {$converted} file(s) converted, {$updated} DB row(s) updated, {$errors} error(s).\n";
