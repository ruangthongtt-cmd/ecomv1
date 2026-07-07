<?php
/**
 * Media library JSON API (admin only).
 *
 * Endpoints (POST unless noted):
 *  - GET  ?action=folders                  → { folders: [{ key, label, path }, ...] }
 *  - GET  ?action=list&folder=...&q=...    → { items: [...], folder, total }
 *  - POST action=upload  (file, folder, csrf_token) → { item }
 *  - POST action=delete  (folder, name, csrf_token) → { ok: true }
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

/**
 * Whitelist of upload sub-folders that the media library exposes.
 * Keys are short slugs used in API requests; `path` is under `assets/uploads/`.
 *
 * @return array<string, array{label:string, path:string}>
 */
function media_api_folders(): array {
    return [
        'products'        => ['label' => 'Products',        'path' => 'products'],
        'banners'         => ['label' => 'Banners',         'path' => 'banners'],
        'posts'           => ['label' => 'Posts (featured)', 'path' => 'posts'],
        'posts_editor'    => ['label' => 'Posts (inline images)', 'path' => 'posts/editor'],
        'store_locations' => ['label' => 'Store locations', 'path' => 'store_locations'],
        'site'            => ['label' => 'Site (logo/favicon/etc.)', 'path' => 'site'],
        'erp_products'    => ['label' => 'ERP imports',     'path' => 'erp_products'],
        'analytics'       => ['label' => 'Analytics imports', 'path' => 'analytics'],
    ];
}

function media_api_uploads_root(): string {
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        return '';
    }

    return $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads';
}

/**
 * @return array{key:string, label:string, fs:string, web:string}|null
 */
function media_api_resolve_folder(string $folderKey): ?array {
    $folders = media_api_folders();
    if (!isset($folders[$folderKey])) {
        return null;
    }
    $rel = $folders[$folderKey]['path'];
    if ($rel === '' || str_contains($rel, '..')) {
        return null;
    }
    $uploads = media_api_uploads_root();
    if ($uploads === '') {
        return null;
    }
    if (!is_dir($uploads . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
        @mkdir($uploads . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel), 0755, true);
    }
    $fs = realpath($uploads . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));
    if ($fs === false) {
        return null;
    }
    if (!str_starts_with($fs, $uploads . DIRECTORY_SEPARATOR) && $fs !== $uploads) {
        return null;
    }

    return [
        'key'   => $folderKey,
        'label' => $folders[$folderKey]['label'],
        'fs'    => $fs,
        'web'   => 'assets/uploads/' . $rel,
    ];
}

function media_api_is_image_ext(string $ext): bool {
    return in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true);
}

function media_api_sanitize_filename(string $name): string {
    $name = basename($name);
    $ext = pathinfo($name, PATHINFO_EXTENSION);
    $base = pathinfo($name, PATHINFO_FILENAME);
    $base = preg_replace('/[^A-Za-z0-9._-]+/', '-', $base);
    $base = trim($base, '.-_');
    if ($base === '') {
        $base = 'file';
    }
    $ext = preg_replace('/[^A-Za-z0-9]+/', '', $ext);

    return $ext === '' ? $base : $base . '.' . strtolower($ext);
}

/**
 * @param array{fs:string, web:string} $folder
 * @return array{name:string, web:string, url:string, size:int, modified:int, is_image:bool, ext:string}
 */
function media_api_describe(array $folder, string $filename): array {
    $abs = $folder['fs'] . DIRECTORY_SEPARATOR . $filename;
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $web = $folder['web'] . '/' . $filename;

    return [
        'name'     => $filename,
        'web'      => $web,
        'url'      => storefront_asset_src($web),
        'size'     => is_file($abs) ? (int) filesize($abs) : 0,
        'modified' => is_file($abs) ? (int) filemtime($abs) : 0,
        'is_image' => media_api_is_image_ext($ext),
        'ext'      => $ext,
    ];
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    if ($action === 'folders') {
        $out = [];
        foreach (media_api_folders() as $key => $info) {
            $out[] = [
                'key'   => $key,
                'label' => $info['label'],
                'path'  => 'assets/uploads/' . $info['path'],
            ];
        }
        echo json_encode(['folders' => $out]);
        exit;
    }

    if ($action === 'list') {
        $folderKey = trim((string) ($_GET['folder'] ?? $_POST['folder'] ?? ''));
        $folder = media_api_resolve_folder($folderKey);
        if ($folder === null) {
            http_response_code(400);
            echo json_encode(['error' => 'Unknown folder.']);
            exit;
        }
        $q = strtolower(trim((string) ($_GET['q'] ?? $_POST['q'] ?? '')));

        $items = [];
        $dh = @opendir($folder['fs']);
        if ($dh !== false) {
            while (($entry = readdir($dh)) !== false) {
                if ($entry === '.' || $entry === '..' || $entry === '.gitkeep') {
                    continue;
                }
                $abs = $folder['fs'] . DIRECTORY_SEPARATOR . $entry;
                if (!is_file($abs)) {
                    continue;
                }
                if ($q !== '' && !str_contains(strtolower($entry), $q)) {
                    continue;
                }
                $items[] = media_api_describe($folder, $entry);
            }
            closedir($dh);
        }
        usort($items, static fn ($a, $b): int => $b['modified'] <=> $a['modified']);

        echo json_encode([
            'folder' => $folder['key'],
            'web'    => $folder['web'],
            'total'  => count($items),
            'items'  => $items,
        ]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed.']);
        exit;
    }
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        echo json_encode(['error' => 'Invalid security token. Refresh and try again.']);
        exit;
    }

    if ($action === 'upload') {
        $folderKey = trim((string) ($_POST['folder'] ?? ''));
        $folder = media_api_resolve_folder($folderKey);
        if ($folder === null) {
            http_response_code(400);
            echo json_encode(['error' => 'Unknown folder.']);
            exit;
        }
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $err = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
            http_response_code(400);
            echo json_encode(['error' => $err === UPLOAD_ERR_NO_FILE ? 'No file received.' : 'Upload error (' . (int) $err . ').']);
            exit;
        }
        $file = $_FILES['file'];
        $allowedMime = [
            'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/svg+xml',
            'application/pdf',
            'text/csv', 'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'pdf', 'csv', 'xls', 'xlsx'];
        $maxSize = 10 * 1024 * 1024;

        if ($file['size'] > $maxSize) {
            http_response_code(400);
            echo json_encode(['error' => 'Max file size is 10MB.']);
            exit;
        }
        $mime = (string) ($file['type'] ?? '');
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt, true)) {
            http_response_code(400);
            echo json_encode(['error' => 'File type not allowed.']);
            exit;
        }
        if ($mime !== '' && !in_array($mime, $allowedMime, true)) {
            // Allow if extension is known even when browser reports generic MIME.
            if (!in_array($ext, $allowedExt, true)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid MIME type.']);
                exit;
            }
        }

        $clean = media_api_sanitize_filename($file['name']);
        $base = pathinfo($clean, PATHINFO_FILENAME);
        $finalName = $base . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $dest = $folder['fs'] . DIRECTORY_SEPARATOR . $finalName;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            http_response_code(500);
            echo json_encode(['error' => 'Could not save file.']);
            exit;
        }
        echo json_encode(['item' => media_api_describe($folder, $finalName)]);
        exit;
    }

    if ($action === 'delete') {
        $folderKey = trim((string) ($_POST['folder'] ?? ''));
        $name = trim((string) ($_POST['name'] ?? ''));
        $folder = media_api_resolve_folder($folderKey);
        if ($folder === null || $name === '' || $name === '.gitkeep' || str_contains($name, '/') || str_contains($name, '\\') || str_contains($name, '..')) {
            http_response_code(400);
            echo json_encode(['error' => 'Bad request.']);
            exit;
        }
        $abs = $folder['fs'] . DIRECTORY_SEPARATOR . basename($name);
        $real = realpath($abs);
        if ($real === false || !is_file($real) || !str_starts_with($real, $folder['fs'] . DIRECTORY_SEPARATOR)) {
            http_response_code(404);
            echo json_encode(['error' => 'File not found.']);
            exit;
        }
        if (!@unlink($real)) {
            http_response_code(500);
            echo json_encode(['error' => 'Could not delete file.']);
            exit;
        }
        echo json_encode(['ok' => true]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['error' => 'Unknown action.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error.']);
}
