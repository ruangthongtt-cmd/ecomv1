<?php
/**
 * api/track.php — First-party analytics beacon.
 *
 * Accepts POST JSON (or navigator.sendBeacon Blob) and records one event into
 * analytics_events. Manages the visitor (_vid, ~365d) and session (_sid, 30m
 * sliding) cookies. Privacy: only an ip_hash is stored, never the raw IP.
 *
 * Body: {
 *   event_type, page_path, page_type, ref_id, title, referrer,
 *   utm_source, utm_medium, utm_campaign, device, lang, value, meta
 * }
 * Response: { ok: true }  (always 200/204 to keep beacons cheap)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method_not_allowed']);
    exit;
}

// Honor the master switch early.
if (!analytics_enabled() || !analytics_table_exists()) {
    echo json_encode(['ok' => true, 'skipped' => 'disabled']);
    exit;
}

$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true);
if (!is_array($body)) {
    parse_str($raw, $body); // tolerate form-encoded beacons
}
$body = is_array($body) ? $body : [];

// Allowlisted event types.
$allowed = [
    'pageview', 'add_to_cart', 'buy_now', 'view_cart', 'begin_checkout',
    'purchase', 'click_directions', 'remove_from_cart', 'cart_exit',
    'search', 'click_phone', 'click_line', 'click_whatsapp', 'outbound',
];
$type = trim((string) ($body['event_type'] ?? ''));
if (!in_array($type, $allowed, true)) {
    echo json_encode(['ok' => false, 'error' => 'bad_event']);
    exit;
}

// --- Cookies: visitor (long) + session (sliding) ---------------------------
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
$newCookie = static function (string $name, string $value, int $maxAge) use ($secure): void {
    setcookie($name, $value, [
        'expires'  => time() + $maxAge,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => false, // JS reads these to keep the same id across pages
        'samesite' => 'Lax',
    ]);
};

$vid = preg_replace('/[^a-f0-9]/', '', (string) ($_COOKIE['_vid'] ?? ''));
if (strlen($vid) !== 32) {
    $vid = bin2hex(random_bytes(16));
    $newCookie('_vid', $vid, 86400 * 365);
}
$sid = preg_replace('/[^a-f0-9]/', '', (string) ($_COOKIE['_sid'] ?? ''));
if (strlen($sid) !== 32) {
    $sid = bin2hex(random_bytes(16));
}
// Always refresh the session cookie to keep the 30-minute window sliding.
$newCookie('_sid', $sid, 1800);

$ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');

analytics_record_event([
    'visitor_id'  => $vid,
    'session_id'  => $sid,
    'event_type'  => $type,
    'page_path'   => (string) ($body['page_path'] ?? '/'),
    'page_type'   => (string) ($body['page_type'] ?? ''),
    'ref_id'      => (int) ($body['ref_id'] ?? 0),
    'title'       => (string) ($body['title'] ?? ''),
    'referrer'    => (string) ($body['referrer'] ?? ''),
    'utm_source'  => (string) ($body['utm_source'] ?? ''),
    'utm_medium'  => (string) ($body['utm_medium'] ?? ''),
    'utm_campaign' => (string) ($body['utm_campaign'] ?? ''),
    'device'      => (string) ($body['device'] ?? analytics_device_from_ua($ua)),
    'lang'        => (string) ($body['lang'] ?? ''),
    'value'       => $body['value'] ?? null,
    'ip_hash'     => analytics_ip_hash(),
    'user_agent'  => $ua,
    'is_bot'      => analytics_is_bot($ua),
    'meta'        => isset($body['meta']) && is_array($body['meta']) ? $body['meta'] : null,
]);

echo json_encode(['ok' => true]);
