<?php
/**
 * sitemap.php — dynamic XML sitemap with hreflang alternates (th/en/cn).
 * Served at /sitemap.xml via .htaccess rewrite (or directly).
 */

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$baseUrl = rtrim(baseUrl(), '/');
$langs = ['th', 'en', 'cn'];

/**
 * Emit one <url> with hreflang alternates.
 * $loc is a path relative to the site root (e.g. "/products.php").
 */
function sm_url(string $loc, array $langs, string $baseUrl, ?string $lastmod = null, string $changefreq = 'weekly', string $priority = '0.6'): string {
    $abs = $baseUrl . $loc;
    $sep = strpos($loc, '?') !== false ? '&' : '?';
    $out  = "  <url>\n";
    $out .= '    <loc>' . htmlspecialchars($abs, ENT_QUOTES, 'UTF-8') . "</loc>\n";
    if ($lastmod) {
        $out .= '    <lastmod>' . htmlspecialchars($lastmod, ENT_QUOTES, 'UTF-8') . "</lastmod>\n";
    }
    $out .= '    <changefreq>' . $changefreq . "</changefreq>\n";
    $out .= '    <priority>' . $priority . "</priority>\n";
    foreach ($langs as $lc) {
        $alt = $baseUrl . $loc . $sep . 'lang=' . $lc;
        $out .= '    <xhtml:link rel="alternate" hreflang="' . $lc . '" href="' . htmlspecialchars($alt, ENT_QUOTES, 'UTF-8') . "\"/>\n";
    }
    $out .= '    <xhtml:link rel="alternate" hreflang="x-default" href="' . htmlspecialchars($abs, ENT_QUOTES, 'UTF-8') . "\"/>\n";
    $out .= "  </url>\n";

    return $out;
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

// --- Static pages ----------------------------------------------------------
$static = [
    ['/', 'daily', '1.0'],
    ['/products.php', 'daily', '0.9'],
    ['/wholesale.php', 'monthly', '0.6'],
    ['/locations.php', 'monthly', '0.6'],
    ['/news.php', 'weekly', '0.5'],
    ['/contact.php', 'monthly', '0.5'],
];
foreach ($static as $s) {
    echo sm_url($s[0], $langs, $baseUrl, null, $s[1], $s[2]);
}

// --- Categories ------------------------------------------------------------
try {
    foreach (getCategories(true) as $cat) {
        echo sm_url('/products.php?category=' . (int) $cat['id'], $langs, $baseUrl, null, 'weekly', '0.7');
    }
} catch (Throwable $e) {
}

// --- Products --------------------------------------------------------------
try {
    $st = $pdo->query("SELECT slug, created_at FROM products WHERE is_active = 1 AND slug IS NOT NULL AND slug <> '' ORDER BY id DESC LIMIT 5000");
    while ($p = $st->fetch(PDO::FETCH_ASSOC)) {
        $lm = !empty($p['created_at']) ? date('Y-m-d', strtotime((string) $p['created_at'])) : null;
        echo sm_url('/product-detail.php?slug=' . rawurlencode((string) $p['slug']), $langs, $baseUrl, $lm, 'weekly', '0.8');
    }
} catch (Throwable $e) {
}

// --- Posts -----------------------------------------------------------------
try {
    foreach (getPublishedPosts(null, 200) as $post) {
        if (empty($post['slug'])) {
            continue;
        }
        $lm = !empty($post['updated_at']) ? date('Y-m-d', strtotime((string) $post['updated_at'])) : null;
        echo sm_url('/post.php?slug=' . rawurlencode((string) $post['slug']), $langs, $baseUrl, $lm, 'monthly', '0.6');
    }
} catch (Throwable $e) {
}

// --- Store locations -------------------------------------------------------
try {
    if (store_locations_table_exists()) {
        $st = $pdo->query("SELECT slug, updated_at FROM store_locations WHERE is_active = 1 AND slug IS NOT NULL AND slug <> '' ORDER BY sort_order ASC, id ASC");
        while ($loc = $st->fetch(PDO::FETCH_ASSOC)) {
            $lm = !empty($loc['updated_at']) ? date('Y-m-d', strtotime((string) $loc['updated_at'])) : null;
            echo sm_url('/location.php?slug=' . rawurlencode((string) $loc['slug']), $langs, $baseUrl, $lm, 'monthly', '0.6');
        }
    }
} catch (Throwable $e) {
}

echo '</urlset>' . "\n";
