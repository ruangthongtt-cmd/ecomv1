<?php
/**
 * Server readiness check: PHP version + required extensions.
 * Run once after upload (browser or CLI), then delete this file from production.
 *
 * CLI: php tools/server-check.php
 */

declare(strict_types=1);

header('Content-Type: text/plain; charset=UTF-8');

$minPhp = '8.0.0';
$ok = true;
$ver = PHP_VERSION;
if (version_compare($ver, $minPhp, '<')) {
    $ok = false;
}

echo "PHP version: {$ver}\n";
echo $ok ? "OK (>= {$minPhp})\n" : "FAIL — need PHP >= {$minPhp}\n\n";

$required = [
    'pdo_mysql' => 'Database (PDO MySQL)',
    'curl'      => 'API / live chat',
    'fileinfo'  => 'Upload MIME detection',
    'mbstring'  => 'UTF-8 / multilingual',
    'json'      => 'JSON API',
    'openssl'   => 'HTTPS / API TLS',
];

$optional = [
    'zip' => 'Spreadsheet export (PhpSpreadsheet)',
    'gd'  => 'Some image handling',
];

echo "\n-- Required extensions --\n";
foreach ($required as $ext => $note) {
    $loaded = extension_loaded($ext);
    echo ($loaded ? '[OK] ' : '[!!] ') . "{$ext} — {$note}\n";
    if (!$loaded) {
        $ok = false;
    }
}

echo "\n-- Optional extensions --\n";
foreach ($optional as $ext => $note) {
    echo (extension_loaded($ext) ? '[OK] ' : '[--] ') . "{$ext} — {$note}\n";
}

echo "\n" . ($ok ? 'Result: READY (fix any [!!] above before go-live).' : 'Result: NOT READY — install missing extensions.') . "\n";
echo "\nDelete tools/server-check.php when done.\n";

exit($ok ? 0 : 1);
