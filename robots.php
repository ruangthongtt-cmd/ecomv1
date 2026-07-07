<?php
/**
 * robots.php — dynamic robots.txt.
 * Served at /robots.txt via .htaccess rewrite (or directly).
 * Uses the `seo_robots_txt` admin setting when present, else a sane default.
 */

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$baseUrl = rtrim(baseUrl(), '/');
$custom = trim((string) setting('seo_robots_txt', ''));

if ($custom !== '') {
    echo $custom . "\n";
    if (stripos($custom, 'sitemap:') === false) {
        echo 'Sitemap: ' . $baseUrl . "/sitemap.xml\n";
    }
    exit;
}

echo "User-agent: *\n";
echo "Allow: /\n";
echo "Disallow: /admin/\n";
echo "Disallow: /api/\n";
echo "Disallow: /cron/\n";
echo "Disallow: /config/\n";
echo "Disallow: /includes/\n";
echo "Disallow: /cart.php\n";
echo "Disallow: /checkout.php\n";
echo "Disallow: /login.php\n";
echo "Disallow: /register.php\n";
echo "Disallow: /*?*sort=\n";
echo "\n";
echo 'Sitemap: ' . $baseUrl . "/sitemap.xml\n";
