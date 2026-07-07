<?php
require_once __DIR__ . '/app.php';

$localFile = __DIR__ . '/database.local.php';
if (is_readable($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $host = $local['host'] ?? 'localhost';
        $dbname = $local['dbname'] ?? '100baht_shop';
        $username = $local['username'] ?? 'root';
        $password = $local['password'] ?? '';
        $charset = $local['charset'] ?? 'utf8mb4';
    } else {
        $host = getenv('DB_HOST') ?: 'localhost';
        $dbname = getenv('DB_NAME') ?: getenv('DB_DATABASE') ?: '100baht_shop';
        $username = getenv('DB_USER') ?: getenv('DB_USERNAME') ?: 'root';
        $password = getenv('DB_PASS') ?: getenv('DB_PASSWORD') ?: '';
        $charset = getenv('DB_CHARSET') ?: 'utf8mb4';
    }
} else {
    $host = getenv('DB_HOST') ?: 'localhost';
    $dbname = getenv('DB_NAME') ?: getenv('DB_DATABASE') ?: '100baht_shop';
    $username = getenv('DB_USER') ?: getenv('DB_USERNAME') ?: 'root';
    $password = getenv('DB_PASS') ?: getenv('DB_PASSWORD') ?: '';
    $charset = getenv('DB_CHARSET') ?: 'utf8mb4';
}

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset={$charset}",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    $hint = is_readable($localFile)
        ? ' Check config/database.local.php (host, dbname, username, password).'
        : ' Create config/database.local.php from database.example.php, or set DB_HOST/DB_NAME/DB_USER/DB_PASS.';
    die('Database connection failed.' . $hint . ' Import database.sql if the database is empty.');
}
