<?php
/**
 * TinyMCE image upload (admin only). Returns JSON { "location": "https://..." } or { "error": "..." }.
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid security token. Refresh the page and try again.']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $err = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
    echo json_encode(['error' => $err === UPLOAD_ERR_NO_FILE ? 'No file received.' : 'Upload error (' . (int) $err . ').']);
    exit;
}

$file = $_FILES['file'];
$allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
$maxSize = 5 * 1024 * 1024;

if (!in_array($file['type'], $allowedMime, true)) {
    echo json_encode(['error' => 'Use JPG, PNG, WEBP, or GIF only.']);
    exit;
}
if ($file['size'] > $maxSize) {
    echo json_encode(['error' => 'Max file size is 5MB.']);
    exit;
}

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
    echo json_encode(['error' => 'Invalid file extension.']);
    exit;
}

$uploadDir = __DIR__ . '/../assets/uploads/posts/editor/';
$uploadWebRel = 'assets/uploads/posts/editor/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$newName = 'img_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
if (!move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
    echo json_encode(['error' => 'Could not save file on server.']);
    exit;
}

$fullUrl = rtrim(baseUrl(), '/') . '/' . $uploadWebRel . $newName;
echo json_encode(['location' => $fullUrl]);
