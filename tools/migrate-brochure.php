<?php
/**
 * One-time idempotent migration for E-Brochure (database_brochure.sql).
 * Run via browser or CLI, then delete from production.
 *
 * CLI: php tools/migrate-brochure.php
 */

declare(strict_types=1);

header('Content-Type: text/plain; charset=UTF-8');

require_once __DIR__ . '/../config/database.php';

$steps = [];

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `brochure_pages` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(200) NOT NULL DEFAULT '',
        `image_url` VARCHAR(500) NOT NULL,
        `alt_text` VARCHAR(300) NOT NULL DEFAULT '',
        `sort_order` INT NOT NULL DEFAULT 0,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY `idx_brochure_sort` (`sort_order`, `is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $steps[] = 'OK  brochure_pages table ready';

    $settings = [
        'brochure_enabled' => '1',
        'brochure_home_cta_enabled' => '1',
        'brochure_home_title' => 'E-Brochure',
        'brochure_home_subtitle' => 'เปิดแคตตาล็อกเต็มจอ 9:16 ดูโปรและหมวดสินค้า',
        'brochure_home_cta_image' => '',
    ];
    $stmt = $pdo->prepare('INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($settings as $key => $value) {
        $stmt->execute([$key, $value]);
    }
    $steps[] = 'OK  settings seeded (' . count($settings) . ' keys)';

    $pageCount = (int) $pdo->query('SELECT COUNT(*) FROM brochure_pages')->fetchColumn();
    if ($pageCount === 0) {
        $seed = [
            ['Cover', 'assets/brochure/cover.svg', '100 Baht Shop catalogue cover', 1],
            ['Deals', 'assets/brochure/deals.svg', 'Daily deals page', 2],
            ['Categories', 'assets/brochure/categories.svg', 'Shop by category', 3],
            ['How to order', 'assets/brochure/how-to-order.svg', 'How to order', 4],
            ['Shop now', 'assets/brochure/cta.svg', 'Scan and shop', 5],
        ];
        $insert = $pdo->prepare('INSERT INTO brochure_pages (title, image_url, alt_text, sort_order, is_active) VALUES (?,?,?,?,1)');
        foreach ($seed as $row) {
            $insert->execute($row);
        }
        $steps[] = 'OK  seeded ' . count($seed) . ' default brochure pages';
    } else {
        $steps[] = 'SKIP seed — brochure_pages already has ' . $pageCount . ' row(s)';
    }

    echo "E-Brochure migration complete\n\n";
    foreach ($steps as $line) {
        echo $line . "\n";
    }
    echo "\nDelete tools/migrate-brochure.php from production when done.\n";
    exit(0);
} catch (Throwable $e) {
    echo "FAIL: " . $e->getMessage() . "\n";
    if ($steps) {
        echo "\nCompleted before error:\n";
        foreach ($steps as $line) {
            echo "  $line\n";
        }
    }
    exit(1);
}
