<?php
/**
 * Web path prefix for links (no trailing slash). '' = site at domain document root.
 *
 * Priority:
 * 1. config/app.local.php — return a string e.g. '/Phum' (recommended on shared hosting)
 * 2. Env APP_WEB_BASE
 * 3. Auto: project folder relative to DOCUMENT_ROOT (e.g. public_html/Phum → /Phum)
 * 4. Fallback /project2 (local XAMPP subfolder when detection fails)
 */
if (!defined('APP_WEB_BASE')) {
    $localFile = __DIR__ . '/app.local.php';
    if (is_readable($localFile)) {
        $v = require $localFile;
        if (is_string($v)) {
            $b = str_replace('\\', '/', trim($v));
            define('APP_WEB_BASE', ($b === '' || $b === '/') ? '' : '/' . trim($b, '/'));
        }
    }
}

if (!defined('APP_WEB_BASE')) {
    $fromEnv = getenv('APP_WEB_BASE');
    if (is_string($fromEnv) && $fromEnv !== '') {
        $b = str_replace('\\', '/', trim($fromEnv));
        define('APP_WEB_BASE', $b === '/' ? '' : '/' . trim($b, '/'));
    }
}

if (!defined('APP_WEB_BASE')) {
    $detected = '/project2';
    if (!empty($_SERVER['DOCUMENT_ROOT'])) {
        $docRoot = realpath($_SERVER['DOCUMENT_ROOT']);
        $projRoot = realpath(__DIR__ . '/..');
        if ($docRoot !== false && $projRoot !== false) {
            $docNorm = str_replace('\\', '/', $docRoot);
            $projNorm = str_replace('\\', '/', $projRoot);
            if ($projNorm === $docNorm) {
                $detected = '';
            } elseif (str_starts_with($projNorm, $docNorm . '/')) {
                $rel = substr($projNorm, strlen($docNorm) + 1);
                $rel = trim(str_replace('\\', '/', $rel), '/');
                $detected = $rel === '' ? '' : '/' . $rel;
            }
        }
    }
    define('APP_WEB_BASE', $detected);
}
