<?php
if (session_status() === PHP_SESSION_NONE) {
    $sessionSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $sessionSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/ImageOptimizer.php';

if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

// --- Site Helpers ---

function setting($key, $default = '') {
    global $pdo;
    static $cache = [];
    if (empty($cache)) {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        while ($row = $stmt->fetch()) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $cache[$key] ?? $default;
}

// --- Storefront: Contact + Follow us (Settings-driven) ---

/**
 * Mailing/visit address for current storefront language (TH / EN / fallback).
 */
function storefront_contact_address(): string {
    $lc = 'en';
    if (function_exists('currentLang')) {
        $lc = (string) currentLang();
    } elseif (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['lang']) && in_array((string) $_SESSION['lang'], ['en', 'th', 'cn'], true)) {
        $lc = (string) $_SESSION['lang'];
    }
    $en = trim((string) setting('contact_address_en', ''));
    $th = trim((string) setting('contact_address_th', ''));
    if ($lc === 'th' && $th !== '') {
        return $th;
    }
    if ($lc === 'th' && $th === '' && $en !== '') {
        return $en;
    }
    if (($lc === 'en' || $lc === 'cn') && $en !== '') {
        return $en;
    }
    if ($en === '' && $th !== '') {
        return $th;
    }
    $legacy = trim((string) setting('address', ''));

    return $legacy !== '' ? $legacy : $en;
}

/** LINE Official Account add-friend / chat link, or empty. */
function storefront_line_oa_href(): string {
    $u = trim((string) setting('contact_line_oa_url', ''));
    if ($u !== '' && preg_match('#^https?://#i', $u)) {
        return $u;
    }
    $line = trim((string) setting('contact_line', ''));
    if ($line === '') {
        return '';
    }
    $id = ltrim($line, '@');
    if ($id === '') {
        return '';
    }

    return 'https://line.me/R/ti/p/@' . $id;
}

/** WhatsApp link from setting (https URL or phone with digits). */
function storefront_whatsapp_href(): string {
    $w = trim((string) setting('contact_whatsapp', ''));
    if ($w === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $w)) {
        return $w;
    }
    $digits = preg_replace('/\D+/', '', $w);
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0') && strlen($digits) >= 9) {
        $digits = '66' . substr($digits, 1);
    }

    return 'https://wa.me/' . $digits;
}

/**
 * Build href for the WeChat contact field: `https://` / `http://` URL, site path or Media path (see {@see storefront_asset_src}),
 * protocol-relative `//...`, or `weixin://` / `wechat://` deep links. Plain usernames (no path/URL) are not accepted — returns empty.
 */
function storefront_wechat_contact_href(string $raw): string {
    $raw = trim($raw);
    if ($raw === '' || $raw === '#') {
        return '';
    }
    if (preg_match('#^https?://#i', $raw)) {
        return $raw;
    }
    if (preg_match('#^weixin://#i', $raw) || preg_match('#^wechat://#i', $raw)) {
        return $raw;
    }
    if (str_starts_with($raw, '//') && strlen($raw) > 2) {
        return 'https:' . $raw;
    }
    if (str_starts_with($raw, '/') || str_contains($raw, '/')) {
        $out = storefront_asset_src($raw);
        return (preg_match('#^https?://#i', $out)) ? $out : '';
    }

    return '';
}

/**
 * @return list<array{id:string,href:string,icon_class:string,label_key:string}>
 */
function storefront_social_links(): array {
    $out = [];
    $add = static function (array &$out, string $id, string $href, string $iconClass, string $labelKey): void {
        $href = trim($href);
        if ($href === '' || $href === '#') {
            return;
        }
        if (!preg_match('#^https?://#i', $href) && !preg_match('#^weixin://#i', $href) && !preg_match('#^wechat://#i', $href)) {
            return;
        }
        $out[] = [
            'id' => $id,
            'href' => $href,
            'icon_class' => $iconClass,
            'label_key' => $labelKey,
        ];
    };

    // LINE + WhatsApp are shown as dedicated cards on contact.php (avoid duplicating in this list).

    $wx = storefront_wechat_contact_href((string) setting('contact_wechat', ''));
    if ($wx !== '') {
        $add($out, 'wechat', $wx, 'fab fa-weixin', 'contact_social_wechat');
    }

    $tt = trim((string) setting('contact_tiktok', ''));
    if ($tt !== '' && preg_match('#^https?://#i', $tt)) {
        $add($out, 'tiktok', $tt, 'fab fa-tiktok', 'contact_social_tiktok');
    }

    $fb = trim((string) setting('contact_facebook', ''));
    if ($fb !== '' && preg_match('#^https?://#i', $fb)) {
        $add($out, 'facebook', $fb, 'fab fa-facebook-f', 'contact_social_facebook');
    }

    $ig = trim((string) setting('contact_instagram', ''));
    if ($ig !== '' && preg_match('#^https?://#i', $ig)) {
        $add($out, 'instagram', $ig, 'fab fa-instagram', 'contact_social_instagram');
    }

    $yt = trim((string) setting('contact_youtube', ''));
    if ($yt !== '' && preg_match('#^https?://#i', $yt)) {
        $add($out, 'youtube', $yt, 'fab fa-youtube', 'contact_social_youtube');
    }

    $le = trim((string) setting('contact_lemon8', ''));
    if ($le !== '' && preg_match('#^https?://#i', $le)) {
        $add($out, 'lemon8', $le, 'fas fa-lemon', 'contact_social_lemon8');
    }

    $rn = trim((string) setting('contact_rednote', ''));
    if ($rn !== '' && preg_match('#^https?://#i', $rn)) {
        $add($out, 'rednote', $rn, 'fas fa-book', 'contact_social_rednote');
    }

    return $out;
}

/** `tel:` href for `contact_phone`, or empty. */
function storefront_contact_phone_tel_href(): string {
    $phone = trim((string) setting('contact_phone', ''));
    if ($phone === '') {
        return '';
    }
    if (str_starts_with($phone, '+')) {
        return 'tel:' . preg_replace('/[^\d+]+/', '', $phone);
    }

    return 'tel:' . preg_replace('/\D+/', '', $phone);
}

/**
 * All contact channels in Linktree order: call, email, LINE, WhatsApp, then `storefront_social_links()`.
 *
 * @return list<array{id:string,href:string,label_key:string,icon_class:string,accent:string}>
 */
function storefront_contact_linktree_items(): array {
    $out = [];
    $push = static function (string $id, string $href, string $labelKey, string $icon, string $accent) use (&$out): void {
        $href = trim($href);
        if ($href === '' || $href === '#') {
            return;
        }
        $out[] = [
            'id' => $id,
            'href' => $href,
            'label_key' => $labelKey,
            'icon_class' => $icon,
            'accent' => $accent,
        ];
    };
    $tel = storefront_contact_phone_tel_href();
    if ($tel !== '') {
        $push('phone', $tel, 'contact_linktree_call', 'fas fa-phone', 'phone');
    }
    $em = trim((string) setting('contact_email', ''));
    if ($em !== '') {
        $push('email', 'mailto:' . $em, 'contact_linktree_write_email', 'fas fa-envelope', 'email');
    }
    $line = storefront_line_oa_href();
    if ($line !== '') {
        $push('line', $line, 'contact_social_line_oa', 'fab fa-line', 'line');
    }
    $wa = storefront_whatsapp_href();
    if ($wa !== '') {
        $push('whatsapp', $wa, 'contact_social_whatsapp', 'fab fa-whatsapp', 'wa');
    }
    foreach (storefront_social_links() as $ch) {
        $id = (string) ($ch['id'] ?? 'social');
        $out[] = [
            'id' => $id,
            'href' => $ch['href'],
            'label_key' => $ch['label_key'],
            'icon_class' => $ch['icon_class'],
            'accent' => $id,
        ];
    }

    return $out;
}

/**
 * Tailwind classes for a Linktree-style button by accent.
 */
function storefront_linktree_accent_class(string $accent): string {
    return match ($accent) {
        'phone'     => 'bg-gradient-to-r from-sky-500 to-blue-600 text-white hover:from-sky-400 hover:to-blue-500 shadow-lg shadow-sky-500/25',
        'email'     => 'bg-gradient-to-r from-amber-500 to-orange-500 text-white hover:from-amber-400 hover:to-orange-400 shadow-lg shadow-amber-500/25',
        'line'      => 'bg-gradient-to-r from-[#06C755] to-emerald-600 text-white hover:from-[#05b04c] hover:to-emerald-500 shadow-lg shadow-emerald-500/25',
        'wa'        => 'bg-gradient-to-r from-emerald-500 to-green-600 text-white hover:from-emerald-400 hover:to-green-500 shadow-lg shadow-emerald-500/25',
        'wechat'    => 'bg-gradient-to-r from-green-500 to-teal-500 text-white hover:from-green-400 hover:to-teal-400 shadow-lg shadow-green-500/25',
        'tiktok'    => 'bg-gradient-to-r from-gray-900 via-rose-500 to-sky-500 text-white hover:opacity-95 shadow-lg shadow-gray-900/30',
        'facebook'  => 'bg-gradient-to-r from-[#1877F2] to-blue-700 text-white hover:from-blue-500 hover:to-blue-600 shadow-lg shadow-blue-500/25',
        'instagram' => 'bg-gradient-to-tr from-yellow-400 via-pink-500 to-purple-600 text-white hover:opacity-95 shadow-lg shadow-pink-500/25',
        'youtube'   => 'bg-gradient-to-r from-red-500 to-red-700 text-white hover:from-red-400 hover:to-red-600 shadow-lg shadow-red-500/25',
        'lemon8'    => 'bg-gradient-to-r from-lime-400 to-yellow-400 text-gray-900 hover:from-lime-300 hover:to-yellow-300 shadow-lg shadow-yellow-400/25',
        'rednote'   => 'bg-gradient-to-r from-rose-500 to-red-600 text-white hover:from-rose-400 hover:to-red-500 shadow-lg shadow-rose-500/25',
        'social'    => 'bg-gradient-to-r from-brand-500 to-brand-700 text-white hover:from-brand-400 hover:to-brand-600 shadow-lg shadow-brand-500/25',
        default     => 'bg-white border-2 border-gray-200 text-gray-900 shadow-sm',
    };
}

function currency($amount) {
    return '฿' . number_format($amount, 0);
}

function e($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = strtolower(trim($text, '-'));
    return preg_replace('~-+~', '-', $text);
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify($token) {
    return isset($_SESSION['csrf_token']) && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Echo hidden input for same-origin POST forms */
function csrf_field() {
    echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Safe HTML for bot/admin chat bubbles: newlines + **bold** + clickable http(s) links */
function format_chat_agent_message_html(string $message): string {
    $e = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $e = preg_replace('/\*\*([^*]+)\*\*/u', '<strong class="font-bold">$1</strong>', $e);
    $e = preg_replace_callback(
        '#\bhttps?://[^\s<]+#u',
        static function (array $m): string {
            $u = preg_replace('/[.,;:!?\'")\]]+$/u', '', $m[0]);

            return '<a href="' . $u . '" target="_blank" rel="noopener noreferrer" class="text-brand-600 underline break-all">'
                . $u . '</a>';
        },
        $e
    );

    return nl2br($e, false);
}

function baseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $base = APP_WEB_BASE === '' ? '' : rtrim(APP_WEB_BASE, '/');

    return $protocol . '://' . $_SERVER['HTTP_HOST'] . $base;
}

/** Full URL for a stored asset path or external URL (banners, etc.). Prefers WebP sibling when available. */
function storefront_asset_src(string $url): string {
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    $u = ImageOptimizer::resolveWebPath($url);
    $u = str_replace('\\', '/', $u);
    $u = ltrim($u, '/');
    $baseSeg = trim((string) (defined('APP_WEB_BASE') ? APP_WEB_BASE : ''), '/');
    if ($baseSeg !== '' && str_starts_with($u, $baseSeg . '/')) {
        $u = substr($u, strlen($baseSeg) + 1);
    }
    if (str_starts_with($u, 'project2/')) {
        $u = substr($u, strlen('project2/'));
    }

    return rtrim(baseUrl(), '/') . '/' . $u;
}

/** Cache-busting version for static CSS/JS under assets/. */
function asset_version(string $relativePath): string {
    $rel = ltrim(str_replace('\\', '/', $relativePath), '/');
    $full = __DIR__ . '/../' . $rel;
    if (is_file($full)) {
        return (string) filemtime($full);
    }

    return '1';
}

/** Combined Google Fonts URL for storefront (preset + Manrope/Be Vietnam Pro once). */
function storefront_combined_font_stylesheet_url(): ?string {
    $presets = storefront_font_presets();
    $key = storefront_font_key();
    $families = [];
    $google = $presets[$key]['google'] ?? null;
    if (is_string($google) && $google !== '') {
        $families[] = $google;
    }
    $families[] = 'Manrope:wght@700;800';
    $families[] = 'Be+Vietnam+Pro:wght@400;500';

    return 'https://fonts.googleapis.com/css2?family=' . implode('&family=', $families) . '&display=swap';
}

/** Font Awesome stylesheet — local copy when present, else CDN. */
function storefront_fontawesome_css_url(): string {
    $localCss = __DIR__ . '/../assets/vendor/fontawesome/css/all.min.css';
    $localFont = __DIR__ . '/../assets/vendor/fontawesome/webfonts/fa-solid-900.woff2';
    if (is_file($localCss) && is_file($localFont)) {
        return rtrim(baseUrl(), '/') . '/assets/vendor/fontawesome/css/all.min.css?v=' . asset_version('assets/vendor/fontawesome/css/all.min.css');
    }

    return 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css';
}

/** Whether a product image path/URL is safe to render as a category thumb. */
function category_product_image_is_usable(string $image): bool {
    $image = trim($image);
    if ($image === '') {
        return false;
    }
    if (preg_match('#^https?://#i', $image)) {
        return (bool) preg_match('#\.(jpe?g|png|webp|gif)(\?|#|$)#i', $image);
    }
    if (str_contains($image, '{') || str_contains($image, '}')) {
        return false;
    }

    return product_local_asset_web_path($image) !== null;
}

/** True when the current request is served over HTTPS (including behind a reverse proxy). */
function storefront_request_is_https(): bool {
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && (string) $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on') {
        return true;
    }

    return false;
}

/**
 * Absolute image URL for Open Graph / Facebook: resolves paths like storefront_asset_src,
 * and upgrades http→https when the site is served over HTTPS (recommended for og:image).
 */
function storefront_share_image_url(string $url): string {
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    $abs = preg_match('#^https?://#i', $url) ? $url : storefront_asset_src($url);
    if ($abs === '') {
        return '';
    }
    if (storefront_request_is_https() && str_starts_with(strtolower($abs), 'http://')) {
        return 'https://' . substr($abs, 7);
    }

    return $abs;
}

/** Full URL for storefront logo (setting site_logo_url or default assets/images/logo.png). */
function storefront_logo_url(): string {
    $u = trim(setting('site_logo_url', ''));
    if ($u !== '') {
        return storefront_asset_src($u);
    }

    return rtrim(baseUrl(), '/') . '/assets/images/logo.png';
}

/** Full URL for site favicon (setting site_favicon_url) or null if unset. */
function storefront_favicon_url(): ?string {
    $u = trim(setting('site_favicon_url', ''));
    if ($u === '') {
        return null;
    }

    return storefront_asset_src($u);
}

/**
 * Build shared WHERE clause + params for the admin products list / export.
 *
 * Accepts `$query` keys: `q` (search), `cat` (category id), `st` (status), `erp` (ERP series), `img` (empty|any = no image / has main image).
 * Returns `[whereSql, params]`. Caller should prefix tables using alias `p`.
 *
 * @param array<string,mixed> $query Usually `$_GET`.
 * @return array{0:string,1:list<mixed>}
 */
function admin_products_list_filter(array $query): array {
    $q = trim((string) ($query['q'] ?? ''));
    $cat = (int) ($query['cat'] ?? 0);
    $st = (string) ($query['st'] ?? '');
    $erp = strtolower(trim((string) ($query['erp'] ?? '')));
    if (!in_array($erp, ['', 'rt', 'sv', 'ts', 'pm', 'other', 'any', 'empty'], true)) {
        $erp = '';
    }
    $img = strtolower(trim((string) ($query['img'] ?? '')));
    if (!in_array($img, ['', 'empty', 'any'], true)) {
        $img = '';
    }

    $where = ' WHERE 1=1';
    $params = [];

    if ($q !== '') {
        $where .= ' AND (p.name LIKE ? OR p.slug LIKE ? OR IFNULL(p.erp_sku, \'\') LIKE ?)';
        $params[] = "%{$q}%";
        $params[] = "%{$q}%";
        $params[] = "%{$q}%";
    }
    if ($cat > 0) {
        $where .= ' AND p.category_id = ?';
        $params[] = $cat;
    }
    if ($st === 'active') {
        $where .= ' AND p.is_active = 1';
    } elseif ($st === 'inactive') {
        $where .= ' AND p.is_active = 0';
    } elseif ($st === 'featured') {
        $where .= ' AND p.is_featured = 1 AND p.is_active = 1';
    } elseif ($st === 'low') {
        $where .= ' AND p.stock < 10 AND p.is_active = 1';
    }
    if ($erp === 'any') {
        $where .= " AND p.erp_sku IS NOT NULL AND TRIM(p.erp_sku) <> ''";
    } elseif ($erp === 'empty') {
        $where .= " AND (p.erp_sku IS NULL OR TRIM(p.erp_sku) = '')";
    } elseif (in_array($erp, ['rt', 'sv', 'ts', 'pm'], true)) {
        $where .= ' AND UPPER(TRIM(p.erp_sku)) LIKE ?';
        $params[] = strtoupper($erp) . '%';
    } elseif ($erp === 'other') {
        $where .= " AND p.erp_sku IS NOT NULL AND TRIM(p.erp_sku) <> ''"
            . " AND UPPER(TRIM(p.erp_sku)) NOT LIKE 'RT%' AND UPPER(TRIM(p.erp_sku)) NOT LIKE 'SV%'"
            . " AND UPPER(TRIM(p.erp_sku)) NOT LIKE 'TS%' AND UPPER(TRIM(p.erp_sku)) NOT LIKE 'PM%'";
    }
    if ($img === 'any') {
        $where .= " AND p.image IS NOT NULL AND TRIM(p.image) <> ''";
    } elseif ($img === 'empty') {
        $where .= " AND (p.image IS NULL OR TRIM(p.image) = '')";
    }

    return [$where, $params];
}

// --- Admin panel UI typography (Settings → General: admin_font_family, admin_font_size_base) ---

/** Resolved admin font preset: inter|kanit|sarabun|prompt|noto_sans_thai|system */
function admin_ui_font_key(): string {
    $v = strtolower(trim(setting('admin_font_family', 'auto')));
    $allowed = ['auto', 'inter', 'kanit', 'sarabun', 'prompt', 'noto_sans_thai', 'system'];
    if (!in_array($v, $allowed, true)) {
        $v = 'auto';
    }
    if ($v === 'auto') {
        $lang = $_SESSION['admin_lang'] ?? 'th';

        return $lang === 'th' ? 'kanit' : 'inter';
    }

    return $v;
}

/** Google Fonts stylesheet URL for admin, or null when using system UI stack only. */
function admin_ui_font_stylesheet_url(): ?string {
    $key = admin_ui_font_key();
    $specs = [
        'inter'          => 'Inter:wght@300;400;500;600;700;800',
        'kanit'          => 'Kanit:wght@300;400;500;600;700',
        'sarabun'        => 'Sarabun:wght@300;400;500;600;700',
        'prompt'         => 'Prompt:wght@300;400;500;600;700',
        'noto_sans_thai' => 'Noto+Sans+Thai:wght@300;400;500;600;700',
    ];
    if (!isset($specs[$key])) {
        return null;
    }

    return 'https://fonts.googleapis.com/css2?family=' . $specs[$key] . '&display=swap';
}

function admin_ui_font_family_css(): string {
    $key = admin_ui_font_key();
    $map = [
        'inter'          => "'Inter', system-ui, sans-serif",
        'kanit'          => "'Kanit', system-ui, sans-serif",
        'sarabun'        => "'Sarabun', system-ui, sans-serif",
        'prompt'         => "'Prompt', system-ui, sans-serif",
        'noto_sans_thai' => "'Noto Sans Thai', system-ui, sans-serif",
        'system'         => "system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans Thai', sans-serif",
    ];

    return $map[$key] ?? $map['inter'];
}

function admin_ui_font_size_px(): int {
    $n = (int) setting('admin_font_size_base', 14);
    if ($n < 12) {
        $n = 12;
    }
    if ($n > 20) {
        $n = 20;
    }

    return $n;
}

// --- Storefront typography (Settings → General: storefront_font_family) ---

/**
 * Font presets for customer-facing site. Keys match setting storefront_font_family.
 *
 * @return array<string, array{google: ?string, css: string, tailwind: string}>
 */
function storefront_font_presets(): array {
    return [
        'kanit' => [
            'google'   => 'Kanit:wght@300;400;500;600;700;800;900',
            'css'      => "'Kanit', system-ui, sans-serif",
            'tailwind' => 'Kanit',
        ],
        'inter' => [
            'google'   => 'Inter:wght@300;400;500;600;700;800',
            'css'      => "'Inter', system-ui, sans-serif",
            'tailwind' => 'Inter',
        ],
        'sarabun' => [
            'google'   => 'Sarabun:wght@300;400;500;600;700',
            'css'      => "'Sarabun', system-ui, sans-serif",
            'tailwind' => 'Sarabun',
        ],
        'prompt' => [
            'google'   => 'Prompt:wght@300;400;500;600;700',
            'css'      => "'Prompt', system-ui, sans-serif",
            'tailwind' => 'Prompt',
        ],
        'noto_sans_thai' => [
            'google'   => 'Noto+Sans+Thai:wght@300;400;500;600;700',
            'css'      => "'Noto Sans Thai', system-ui, sans-serif",
            'tailwind' => 'Noto Sans Thai',
        ],
        'system' => [
            'google'   => null,
            'css'      => "system-ui, -apple-system, 'Segoe UI', Roboto, 'Noto Sans Thai', sans-serif",
            'tailwind' => 'system-ui',
        ],
    ];
}

/** Resolved storefront font key: kanit|inter|sarabun|prompt|noto_sans_thai|system */
function storefront_font_key(): string {
    $v = strtolower(trim(setting('storefront_font_family', '')));
    $presets = storefront_font_presets();

    return isset($presets[$v]) ? $v : 'kanit';
}

/** Google Fonts CSS URL for current storefront setting, or null for system stack. */
function storefront_font_stylesheet_url(): ?string {
    return storefront_font_stylesheet_url_for_key(storefront_font_key());
}

/** Google Fonts URL for a preset key (preview / JS). */
function storefront_font_stylesheet_url_for_key(string $key): ?string {
    $presets = storefront_font_presets();
    if (!isset($presets[$key])) {
        return null;
    }
    $g = $presets[$key]['google'];
    if ($g === null || $g === '') {
        return null;
    }

    return 'https://fonts.googleapis.com/css2?family=' . $g . '&display=swap';
}

function storefront_font_family_css(): string {
    $presets = storefront_font_presets();
    $key = storefront_font_key();

    return $presets[$key]['css'] ?? $presets['kanit']['css'];
}

function storefront_font_family_css_for_key(string $key): string {
    $presets = storefront_font_presets();

    return $presets[$key]['css'] ?? $presets['kanit']['css'];
}

/**
 * Tailwind fontFamily arrays for CDN config (heading + body).
 *
 * @return list<string>
 */
function storefront_font_tailwind_stack(): array {
    $presets = storefront_font_presets();
    $key = storefront_font_key();
    $tw = $presets[$key]['tailwind'] ?? 'Kanit';
    if ($key === 'system') {
        return ['system-ui', 'sans-serif'];
    }

    return [$tw, 'sans-serif'];
}

/**
 * Save uploaded storefront logo to assets/uploads/site/logo.{ext}. Returns relative web path or null.
 *
 * @param array<string, mixed> $file One $_FILES entry
 */
function save_site_logo_upload(array $file): ?string {
    if (empty($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
        return null;
    }
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return null;
    }
    $maxBytes = 2 * 1024 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size > $maxBytes) {
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']);
    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    if (!isset($map[$mime])) {
        return null;
    }
    $ext = $map[$mime];
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        return null;
    }
    $dir = $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'site';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return null;
    }
    foreach (glob($dir . DIRECTORY_SEPARATOR . 'logo.*') ?: [] as $old) {
        if (is_file($old)) {
            @unlink($old);
        }
    }
    $baseName = 'logo_' . time();
    $optimized = ImageOptimizer::saveUpload(
        $file,
        $dir,
        $baseName,
        ImageOptimizer::PROFILE_LOGO,
        'assets/uploads/site'
    );
    if ($optimized !== null) {
        return $optimized;
    }

    $dest = $dir . DIRECTORY_SEPARATOR . 'logo.' . $ext;
    if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
        return null;
    }

    return 'assets/uploads/site/logo.' . $ext;
}

/**
 * Save uploaded favicon to assets/uploads/site/favicon.{ext}. Returns relative web path or null.
 *
 * @param array<string, mixed> $file One $_FILES entry
 */
function save_site_favicon_upload(array $file): ?string {
    if (empty($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
        return null;
    }
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return null;
    }
    $maxBytes = 512 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size > $maxBytes) {
        return null;
    }
    $tmp = (string) $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $map = [
        'image/jpeg'               => 'jpg',
        'image/png'                => 'png',
        'image/gif'                => 'gif',
        'image/webp'               => 'webp',
        'image/vnd.microsoft.icon' => 'ico',
        'image/x-icon'             => 'ico',
    ];
    $ext = $map[$mime] ?? null;
    if ($ext === null) {
        $nameExt = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($nameExt === 'ico' && $size > 0) {
            $head = @file_get_contents($tmp, false, null, 0, 4);
            if ($head === "\x00\x00\x01\x00") {
                $ext = 'ico';
            }
        }
    }
    if ($ext === null) {
        return null;
    }
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        return null;
    }
    $dir = $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'site';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return null;
    }
    foreach (glob($dir . DIRECTORY_SEPARATOR . 'favicon.*') ?: [] as $old) {
        if (is_file($old)) {
            @unlink($old);
        }
    }
    $dest = $dir . DIRECTORY_SEPARATOR . 'favicon.' . $ext;
    if (!move_uploaded_file($tmp, $dest)) {
        return null;
    }

    return 'assets/uploads/site/favicon.' . $ext;
}

/**
 * Save PTN sale page hero banner to assets/uploads/site/ptn-hero.{ext}. Returns relative web path or null.
 *
 * @param array<string, mixed> $file One $_FILES entry
 */
function save_ptn_hero_banner_upload(array $file): ?string {
    if (empty($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
        return null;
    }
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return null;
    }
    $maxBytes = 2500 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size > $maxBytes) {
        return null;
    }
    $tmp = (string) $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $ext = $map[$mime] ?? null;
    if ($ext === null) {
        return null;
    }
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        return null;
    }
    $dir = $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'site';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return null;
    }
    foreach (glob($dir . DIRECTORY_SEPARATOR . 'ptn-hero.*') ?: [] as $old) {
        if (is_file($old)) {
            @unlink($old);
        }
    }
    $dest = $dir . DIRECTORY_SEPARATOR . 'ptn-hero.' . $ext;
    if (!move_uploaded_file($tmp, $dest)) {
        return null;
    }

    return 'assets/uploads/site/ptn-hero.' . $ext;
}

/**
 * Save an image for PTN Custom HTML block. Unique filename (does not replace hero).
 *
 * @param array<string, mixed> $file One $_FILES entry
 */
function save_ptn_custom_html_image_upload(array $file): ?string {
    if (empty($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
        return null;
    }
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return null;
    }
    $maxBytes = 2500 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size > $maxBytes) {
        return null;
    }
    $tmp = (string) $file['tmp_name'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp);
    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $ext = $map[$mime] ?? null;
    if ($ext === null) {
        return null;
    }
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        return null;
    }
    $dir = $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'site';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return null;
    }
    $base = 'ptn-block-' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = $dir . DIRECTORY_SEPARATOR . $base;
    if (!move_uploaded_file($tmp, $dest)) {
        return null;
    }

    return 'assets/uploads/site/' . $base;
}

/**
 * Parse PTN multi-banner URLs from settings (newline-separated or JSON array).
 *
 * @return list<string>
 */
function ptn_hero_parse_slide_paths(string $raw): array {
    $raw = trim($raw);
    if ($raw === '') {
        return [];
    }
    if ($raw[0] === '[') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $out = [];
            foreach ($decoded as $u) {
                $u = trim((string) $u);
                if ($u !== '') {
                    $out[] = $u;
                }
            }

            return $out;
        }
    }
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', $raw) as $line) {
        $line = trim($line);
        if ($line !== '') {
            $out[] = $line;
        }
    }

    return $out;
}

/**
 * Hero / banner copy for PTN sale page (settings: ptn_page_banner_url, ptn_page_banner_slides, title, subtitle, promo_tag).
 *
 * @return array{image_url:string, slides:list<string>, use_slider:bool, title:string, subtitle:string, badge:string}
 */
function ptnHeroConfig(): array {
    $paths = ptn_hero_parse_slide_paths((string) setting('ptn_page_banner_slides', ''));
    $slideUrls = [];
    foreach ($paths as $p) {
        $slideUrls[] = storefront_asset_src($p);
    }
    $raw = trim(setting('ptn_page_banner_url', ''));
    $imageFull = $raw !== '' ? storefront_asset_src($raw) : '';
    if ($slideUrls === [] && $imageFull !== '') {
        $slideUrls = [$imageFull];
    }
    $useSlider = count($slideUrls) > 1;

    return [
        'image_url'   => $slideUrls[0] ?? '',
        'slides'      => $slideUrls,
        'use_slider'  => $useSlider,
        'title'       => trim(setting('ptn_page_banner_title', '')) !== ''
            ? trim(setting('ptn_page_banner_title', ''))
            : '',
        'subtitle'    => trim(setting('ptn_page_banner_subtitle', '')) !== ''
            ? trim(setting('ptn_page_banner_subtitle', ''))
            : '',
        'badge'       => trim(setting('ptn_page_promo_tag', '')) !== ''
            ? trim(setting('ptn_page_promo_tag', ''))
            : '',
    ];
}

/**
 * Mid-page banner images for PTN (between Flash / Custom HTML and product list). Setting: ptn_mid_banner_slides.
 *
 * @return list<string> Resolved image URLs
 */
function ptn_mid_banner_slides(): array {
    $paths = ptn_hero_parse_slide_paths((string) setting('ptn_mid_banner_slides', ''));
    $out = [];
    foreach ($paths as $p) {
        $out[] = storefront_asset_src($p);
    }

    return $out;
}

/** Remove script tags from PTN custom HTML (admin-trusted markup for images/banners). */
function ptn_safe_custom_html(string $html): string {
    $html = preg_replace('#<script\b[^>]*>.*?</script>#is', '', $html);

    return trim($html);
}

/**
 * Rewrite relative asset URLs in custom HTML so images work from /ptn/ (and any subpath).
 * Leaves http(s) and data: URIs unchanged.
 */
function ptn_resolve_custom_html_asset_urls(string $html): string {
    return (string) preg_replace_callback(
        '#\bsrc\s*=\s*(["\'])([^"\']+)\1#i',
        static function (array $m): string {
            $u = trim($m[2]);
            if ($u === '' || preg_match('#^(?:https?:)?//#i', $u) || str_starts_with(strtolower($u), 'data:')) {
                return $m[0];
            }
            $resolved = storefront_asset_src($u);

            return 'src=' . $m[1] . $resolved . $m[1];
        },
        $html
    );
}

/** Non-empty sanitized custom HTML for PTN page, or empty string. */
function ptn_custom_html_fragment(): string {
    $raw = (string) setting('ptn_custom_html', '');
    if ($raw === '') {
        return '';
    }

    return ptn_resolve_custom_html_asset_urls(ptn_safe_custom_html($raw));
}

/**
 * @return array{enabled:bool, title:string, subtitle:string, end_at:string, end_ts:int|false, countdown_active:bool}
 */
function ptn_flash_config(): array {
    $enabled = trim((string) setting('ptn_flash_enabled', '')) === '1';
    $title = trim((string) setting('ptn_flash_title', ''));
    $subtitle = trim((string) setting('ptn_flash_subtitle', ''));
    $endAt = trim((string) setting('ptn_flash_end_at', ''));
    $endTs = $endAt !== '' ? strtotime($endAt) : false;
    $countdownActive = $endTs !== false && $endTs > time();

    return [
        'enabled'           => $enabled,
        'title'             => $title,
        'subtitle'          => $subtitle,
        'end_at'            => $endAt,
        'end_ts'            => $endTs,
        'countdown_active'  => $countdownActive,
    ];
}

/**
 * Parse PTN Flash Sale product IDs from admin (commas / newlines).
 *
 * @return list<int>
 */
function ptn_parse_flash_product_ids(string $raw): array {
    $raw = str_replace(["\r\n", "\r"], "\n", trim($raw));
    $raw = str_replace(',', "\n", $raw);
    $out = [];
    foreach (explode("\n", $raw) as $line) {
        $id = (int) trim($line);
        if ($id > 0 && !in_array($id, $out, true)) {
            $out[] = $id;
        }
    }

    return $out;
}

/**
 * Products for PTN Flash carousel (same shape as branch menu rows for pricing helpers).
 *
 * @param list<int> $ids
 * @return list<array<string, mixed>>
 */
function getPtnFlashProducts(array $ids): array {
    $ids = array_values(array_filter(array_map('intval', $ids), static fn ($x) => $x > 0));
    if ($ids === []) {
        return [];
    }
    $seen = [];
    $ordered = [];
    foreach ($ids as $id) {
        if (!isset($seen[$id])) {
            $seen[$id] = true;
            $ordered[] = $id;
        }
    }
    global $pdo;
    $placeholders = implode(',', array_fill(0, count($ordered), '?'));
    $fieldInts = implode(',', array_map('intval', $ordered));
    try {
        $sql = "SELECT p.*, dg.quantity AS deal_qty, dg.price AS deal_price, dg.badge_text, dg.badge_color, dg.id AS dg_id
            FROM products p
            LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id
            WHERE p.id IN ($placeholders) AND p.is_active = 1
            ORDER BY FIELD(p.id, $fieldInts)";
        $st = $pdo->prepare($sql);
        $st->execute($ordered);

        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}

/** Format stored datetime for &lt;input type="datetime-local"&gt; value. */
function ptn_datetime_local_input_value(string $stored): string {
    $stored = trim($stored);
    if ($stored === '') {
        return '';
    }
    $ts = strtotime($stored);
    if ($ts === false) {
        return '';
    }

    return date('Y-m-d\TH:i', $ts);
}

/**
 * Save live chat bot avatar to assets/uploads/site/chat-bot.{ext}. Returns relative web path or null.
 *
 * @param array<string, mixed> $file One $_FILES entry
 */
function save_livechat_bot_avatar_upload(array $file): ?string {
    if (empty($file['tmp_name']) || !is_uploaded_file((string) $file['tmp_name'])) {
        return null;
    }
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return null;
    }
    $maxBytes = 2 * 1024 * 1024;
    $size = (int) ($file['size'] ?? 0);
    if ($size > $maxBytes) {
        return null;
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']);
    $map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    if (!isset($map[$mime])) {
        return null;
    }
    $ext = $map[$mime];
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        return null;
    }
    $dir = $root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'site';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return null;
    }
    foreach (glob($dir . DIRECTORY_SEPARATOR . 'chat-bot.*') ?: [] as $old) {
        if (is_file($old)) {
            @unlink($old);
        }
    }
    $dest = $dir . DIRECTORY_SEPARATOR . 'chat-bot.' . $ext;
    if (!move_uploaded_file((string) $file['tmp_name'], $dest)) {
        return null;
    }

    return 'assets/uploads/site/chat-bot.' . $ext;
}

/** Display name for AI bot in live chat (storefront + admin). */
function livechat_bot_display_name(): string {
    $n = trim(setting('livechat_bot_name', ''));
    if ($n === '') {
        return 'น้องช้าง';
    }

    return $n;
}

/** Full URL for bot avatar, or empty string if none. */
function livechat_bot_avatar_src(): string {
    $u = trim(setting('livechat_bot_avatar_url', ''));
    if ($u === '') {
        return '';
    }

    return storefront_asset_src($u);
}

/**
 * If $image is a file under allowed asset dirs, return normalized web-relative path (forward slashes).
 */
function product_local_asset_web_path(string $image): ?string {
    $rel = str_replace('\\', '/', trim($image));
    if ($rel === '' || str_contains($rel, '..')) {
        return null;
    }
    $rel = ltrim($rel, '/');
    if (str_starts_with($rel, 'project2/')) {
        $rel = substr($rel, strlen('project2/'));
    }
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        return null;
    }
    $full = realpath($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));
    if ($full === false || !is_file($full)) {
        return null;
    }
    $allowed = [
        realpath($root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products'),
        realpath($root . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'products'),
    ];
    foreach ($allowed as $dir) {
        if ($dir !== false && str_starts_with($full, $dir . DIRECTORY_SEPARATOR)) {
            return str_replace('\\', '/', substr($full, strlen($root) + 1));
        }
    }

    return null;
}

/** Placeholder when product has no usable image. */
function product_image_placeholder(int $size = 400, string $label = ''): string {
    return rtrim(baseUrl(), '/') . '/assets/images/product-placeholder.svg';
}

/** Resolve product row image (falls back to erp_image_url when main image is empty). */
function product_image_for_row(array $product, int $size = 400): string {
    $image = trim((string) ($product['image'] ?? ''));
    if ($image === '') {
        $image = trim((string) ($product['erp_image_url'] ?? ''));
    }

    return productImage($image, $size);
}

function productImage($image, $size = 400) {
    $image = trim((string) $image);
    if ($image !== '' && (str_starts_with($image, 'http://') || str_starts_with($image, 'https://'))) {
        require_once __DIR__ . '/ProductImageCache.php';

        return ProductImageCache::url($image, $size);
    }
    if ($image) {
        $local = product_local_asset_web_path($image);
    if ($local !== null) {
        $local = ImageOptimizer::resolveWebPath($local);

        return rtrim(baseUrl(), '/') . '/' . $local;
    }
    }
    $basename = $image ? basename(str_replace('\\', '/', $image)) : '';
    $path = __DIR__ . '/../assets/images/products/' . $basename;
    if ($basename !== '' && file_exists($path)) {
        return rtrim(baseUrl(), '/') . '/assets/images/products/' . $basename;
    }

    $cdn = 'https://cdn.dummyjson.com/product-images';
    $imageMap = [
        'kitchen-spatula'   => "$cdn/kitchen-accessories/bamboo-spatula/1.webp",
        'kitchen-board'     => "$cdn/kitchen-accessories/chopping-board/1.webp",
        'kitchen-bowl'      => "$cdn/kitchen-accessories/plate/1.webp",
        'beauty-mask'       => "$cdn/skin-care/attitude-super-leaves-hand-soap/1.webp",
        'beauty-lipbalm'    => "$cdn/beauty/red-lipstick/1.webp",
        'beauty-sponge'     => "$cdn/beauty/eyeshadow-palette-with-mirror/1.webp",
        'phone-case'        => "$cdn/mobile-accessories/iphone-12-silicone-case-with-magsafe-plum/1.webp",
        'phone-cable'       => "$cdn/mobile-accessories/apple-iphone-charger/1.webp",
        'phone-stand'       => "$cdn/mobile-accessories/monopod/1.webp",
        'stationery-pen'    => "$cdn/kitchen-accessories/knife/1.webp",
        'stationery-notebook' => "$cdn/kitchen-accessories/lunch-box/1.webp",
        'stationery-sticky' => "$cdn/kitchen-accessories/citrus-squeezer-yellow/1.webp",
        'toys-puzzle'       => "$cdn/sports-accessories/baseball-ball/1.webp",
        'toys-spinner'      => "$cdn/sports-accessories/golf-ball/1.webp",
        'toys-balloon'      => "$cdn/sports-accessories/tennis-ball/1.webp",
        'snack-mango'       => "$cdn/groceries/kiwi/1.webp",
        'snack-coconut'     => "$cdn/groceries/strawberry/1.webp",
        'snack-crackers'    => "$cdn/groceries/rice/1.webp",
        'health-sanitizer'  => "$cdn/skin-care/olay-ultra-moisture-shea-butter-body-wash/1.webp",
        'health-oil'        => "$cdn/fragrances/dolce-shine-eau-de/1.webp",
        'health-patches'    => "$cdn/skin-care/vaseline-men-body-and-face-lotion/1.webp",
        'bath-toothbrush'   => "$cdn/kitchen-accessories/wooden-rolling-pin/1.webp",
        'bath-soapdish'     => "$cdn/kitchen-accessories/tray/1.webp",
        'bath-showercap'    => "$cdn/kitchen-accessories/glass/1.webp",
        'decor-candle'      => "$cdn/home-decoration/table-lamp/1.webp",
        'decor-frame'       => "$cdn/home-decoration/family-tree-photo-frame/1.webp",
        'decor-succulent'   => "$cdn/home-decoration/house-showpiece-plant/1.webp",
        'bag-tote'          => "$cdn/womens-bags/prada-women-bag/1.webp",
        'bag-cosmetic'      => "$cdn/womens-bags/white-faux-leather-backpack/1.webp",
        'bag-coinpurse'     => "$cdn/womens-bags/women-handbag-black/1.webp",
        'socks-ankle'       => "$cdn/mens-shoes/puma-future-rider-trainers/1.webp",
        'socks-bandana'     => "$cdn/mens-shirts/man-short-sleeve-shirt/1.webp",
        'socks-scrunchie'   => "$cdn/beauty/red-nail-polish/1.webp",
        'hair-clips'        => "$cdn/womens-jewellery/green-crystal-earring/1.webp",
        'hair-ties'         => "$cdn/womens-jewellery/tropical-earring/1.webp",
        'hair-headband'     => "$cdn/womens-jewellery/green-oval-earring/1.webp",
        'clean-cloth'       => "$cdn/kitchen-accessories/black-whisk/1.webp",
        'clean-sponge'      => "$cdn/kitchen-accessories/fine-mesh-strainer/1.webp",
        'clean-lint'        => "$cdn/kitchen-accessories/yellow-peeler/1.webp",
        'tool-screwdriver'  => "$cdn/kitchen-accessories/grater-black/1.webp",
        'tool-tape'         => "$cdn/kitchen-accessories/spice-rack/1.webp",
        'tool-cableties'    => "$cdn/kitchen-accessories/egg-slicer/1.webp",
        'pet-bowl'          => "$cdn/kitchen-accessories/silver-pot-with-glass-cap/1.webp",
        'pet-mouse'         => "$cdn/groceries/cat-food/1.webp",
        'pet-brush'         => "$cdn/groceries/dog-food/1.webp",
        'car-freshener'     => "$cdn/fragrances/calvin-klein-ck-one/1.webp",
        'car-mount'         => "$cdn/mobile-accessories/apple-magsafe-battery-pack/1.webp",
        'car-tissue'        => "$cdn/groceries/tissue-paper-box/1.webp",
        'garden-pot'        => "$cdn/home-decoration/plant-pot/1.webp",
        'garden-spray'      => "$cdn/groceries/water/1.webp",
        'garden-gloves'     => "$cdn/sports-accessories/baseball-glove/1.webp",
        'sport-band'        => "$cdn/sports-accessories/tennis-racket/1.webp",
        'sport-bottle'      => "$cdn/groceries/soft-drinks/1.webp",
        'sport-rope'        => "$cdn/sports-accessories/feather-shuttlecock/1.webp",
        'storage-container' => "$cdn/kitchen-accessories/boxed-blender/1.webp",
        'storage-divider'   => "$cdn/kitchen-accessories/mug-tree-stand/1.webp",
        'storage-vacuum'    => "$cdn/kitchen-accessories/microwave-oven/1.webp",
        'jewelry-bracelet'  => "$cdn/womens-watches/watch-gold-for-women/1.webp",
        'jewelry-earrings'  => "$cdn/womens-jewellery/green-crystal-earring/1.webp",
        'jewelry-necklace'  => "$cdn/womens-watches/rolex-datejust-women/1.webp",
        'sun-aviator'       => "$cdn/sunglasses/classic-sun-glasses/1.webp",
        'sun-sport'         => "$cdn/sunglasses/black-sun-glasses/1.webp",
        'sun-retro'         => "$cdn/sunglasses/green-and-black-glasses/1.webp",
        'travel-tag'        => "$cdn/womens-bags/women-handbag-black/1.webp",
        'travel-passport'   => "$cdn/womens-bags/women-handbag-black/1.webp",
        'travel-bottles'    => "$cdn/fragrances/gucci-bloom-eau-de/1.webp",
        'party-balloon'     => "$cdn/groceries/ice-cream/1.webp",
        'party-cups'        => "$cdn/kitchen-accessories/black-aluminium-cup/1.webp",
        'party-banner'      => "$cdn/home-decoration/decoration-swing/1.webp",
        'craft-tape'        => "$cdn/kitchen-accessories/red-tongs/1.webp",
        'craft-beads'       => "$cdn/groceries/mulberry/1.webp",
        'craft-stickers'    => "$cdn/kitchen-accessories/ice-cube-tray/1.webp",
        'elec-led'          => "$cdn/mobile-accessories/apple-homepod-mini-cosmic-grey/1.webp",
        'elec-mousepad'     => "$cdn/mobile-accessories/apple-airpower-wireless-charger/1.webp",
        'elec-cable'        => "$cdn/mobile-accessories/beats-flex-wireless-earphones/1.webp",
        'baby-bib'          => "$cdn/tops/blue-frock/1.webp",
        'baby-cup'          => "$cdn/kitchen-accessories/black-aluminium-cup/1.webp",
        'baby-socks'        => "$cdn/mens-shoes/nike-air-jordan-1-red-and-black/1.webp",
        'season-fan'        => "$cdn/mobile-accessories/selfie-lamp-with-iphone/1.webp",
        'season-towel'      => "$cdn/mens-shirts/man-plaid-shirt/1.webp",
        'season-ice'        => "$cdn/kitchen-accessories/ice-cube-tray/1.webp",
        'thai-keychain'     => "$cdn/womens-watches/iwc-ingenieur-automatic-steel/1.webp",
        'thai-silk'         => "$cdn/womens-dresses/corset-leather-with-skirt/1.webp",
        'thai-magnet'       => "$cdn/home-decoration/decoration-swing/1.webp",
        'basic-briefs'      => "$cdn/mens-shirts/man-plaid-shirt/1.webp",
        'basic-tank'        => "$cdn/mens-shirts/gigabyte-aorus-men-tshirt/1.webp",
        'basic-socks'       => "$cdn/mens-shoes/sports-sneakers-off-white-red/1.webp",
        'office-stapler'    => "$cdn/kitchen-accessories/fork/1.webp",
        'office-clips'      => "$cdn/kitchen-accessories/spoon/1.webp",
        'office-tabs'       => "$cdn/kitchen-accessories/slotted-turner/1.webp",
    ];

    $name = pathinfo($image, PATHINFO_FILENAME);
    if (isset($imageMap[$name])) {
        return $imageMap[$name];
    }

    $prefix = explode('-', $name)[0] ?? '';
    $fallbackByPrefix = [
        'kitchen'    => "$cdn/kitchen-accessories/pan/1.webp",
        'beauty'     => "$cdn/beauty/powder-canister/1.webp",
        'phone'      => "$cdn/mobile-accessories/apple-airpods/1.webp",
        'snack'      => "$cdn/groceries/honey-jar/1.webp",
        'health'     => "$cdn/fragrances/chanel-coco-noir-eau-de/1.webp",
        'bath'       => "$cdn/kitchen-accessories/carbon-steel-wok/1.webp",
        'decor'      => "$cdn/home-decoration/table-lamp/1.webp",
        'bag'        => "$cdn/womens-bags/prada-women-bag/1.webp",
        'sport'      => "$cdn/sports-accessories/basketball/1.webp",
        'jewelry'    => "$cdn/womens-jewellery/tropical-earring/1.webp",
        'sun'        => "$cdn/sunglasses/sunglasses/1.webp",
    ];
    if (isset($fallbackByPrefix[$prefix])) {
        return $fallbackByPrefix[$prefix];
    }

    return "https://dummyjson.com/image/{$size}x{$size}/f5f5f5/aaa?text=" . urlencode(str_replace('-', ' ', $name)) . "&fontSize=14";
}

// --- Category Functions ---

function getCategories($activeOnly = true) {
    global $pdo;
    $sql = "SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON c.id = p.category_id AND p.is_active = 1";
    if ($activeOnly) $sql .= " WHERE c.is_active = 1";
    $sql .= " GROUP BY c.id ORDER BY c.sort_order";
    $cats = $pdo->query($sql)->fetchAll();
    foreach ($cats as &$c) {
        if (!empty($c['icon']) && !str_contains($c['icon'], 'fas ') && !str_contains($c['icon'], 'fab ') && !str_contains($c['icon'], 'fa-solid ')) {
            $c['icon'] = 'fas ' . $c['icon'];
        }
    }
    unset($c);
    return $cats;
}

function getCategoryBySlug($slug) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

// --- Deal Group Functions ---

function getDealGroups() {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    global $pdo;
    $cache = $pdo->query("SELECT * FROM deal_groups WHERE is_active = 1 ORDER BY quantity")->fetchAll();

    return $cache;
}

function getDealGroup($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM deal_groups WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

// --- Product Functions ---

/**
 * Load one product with category/deal joins; retries with slimmer SQL if DB lacks name_cn / badge_color / categories.slug.
 *
 * @return ?array<string,mixed>
 */
function fetchProductWithJoins($slugOrId, string $lookupType = 'slug'): ?array {
    global $pdo;
    $whereCol = $lookupType === 'slug' ? 'p.slug = ?' : 'p.id = ?';
    $param = $lookupType === 'id' ? (int) $slugOrId : (string) $slugOrId;
    $queries = [
        "SELECT p.*, c.name as category_name, c.name_th as category_name_th, c.name_cn as category_name_cn, c.slug as category_slug,
            dg.name as deal_name, dg.quantity as deal_qty, dg.price as deal_price, dg.badge_text, dg.badge_color
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id
            WHERE {$whereCol}",
        "SELECT p.*, c.name as category_name, c.name_th as category_name_th, NULL AS category_name_cn, c.slug as category_slug,
            dg.name as deal_name, dg.quantity as deal_qty, dg.price as deal_price, dg.badge_text, NULL AS badge_color
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id
            WHERE {$whereCol}",
        "SELECT p.*, c.name as category_name, c.name_th as category_name_th, NULL AS category_name_cn, NULL AS category_slug,
            dg.name as deal_name, dg.quantity as deal_qty, dg.price as deal_price, dg.badge_text, NULL AS badge_color
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id
            WHERE {$whereCol}",
    ];
    foreach ($queries as $sql) {
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$param]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($row)) {
                return $row;
            }

            return null;
        } catch (PDOException $e) {
            continue;
        }
    }

    return null;
}

function getProducts($filters = []) {
    global $pdo;
    $where = ["p.is_active = 1"];
    $params = [];

    if (!empty($filters['category_id'])) {
        $where[] = "p.category_id = ?";
        $params[] = $filters['category_id'];
    }
    if (!empty($filters['deal_group_id'])) {
        $where[] = "p.deal_group_id = ?";
        $params[] = $filters['deal_group_id'];
    }
    if (!empty($filters['search'])) {
        $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
        $params[] = '%' . $filters['search'] . '%';
        $params[] = '%' . $filters['search'] . '%';
    }
    if (!empty($filters['featured'])) {
        $where[] = "p.is_featured = 1";
    }
    if (!empty($filters['new'])) {
        $where[] = "p.is_new = 1";
    }
    if (!empty($filters['min_price'])) {
        $where[] = "p.price >= ?";
        $params[] = $filters['min_price'];
    }
    if (!empty($filters['max_price'])) {
        $where[] = "p.price <= ?";
        $params[] = $filters['max_price'];
    }

    $orderBy = "p.is_featured DESC, p.created_at DESC";
    if (!empty($filters['sort'])) {
        switch ($filters['sort']) {
            case 'price_asc': $orderBy = "p.price ASC"; break;
            case 'price_desc': $orderBy = "p.price DESC"; break;
            case 'name_asc': $orderBy = "p.name ASC"; break;
            case 'newest': $orderBy = "p.created_at DESC"; break;
            case 'popular': $orderBy = "p.views DESC"; break;
        }
    }

    $limit = $filters['limit'] ?? 24;
    $offset = $filters['offset'] ?? 0;

    $whereStr = implode(' AND ', $where);
    $tail = " FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id 
            WHERE {$whereStr} ORDER BY {$orderBy} LIMIT {$limit} OFFSET {$offset}";
    $selectVariants = [
        'SELECT p.*, c.name as category_name, c.name_th as category_name_th, c.name_cn as category_name_cn, c.slug as category_slug, 
            dg.name as deal_name, dg.name_en as deal_name_en, dg.name_th as deal_name_th, dg.name_cn as deal_name_cn,
            dg.quantity as deal_qty, dg.price as deal_price,
            dg.badge_text, dg.badge_text_en, dg.badge_text_th, dg.badge_text_cn' . $tail,
        'SELECT p.*, c.name as category_name, c.name_th as category_name_th, NULL AS category_name_cn, c.slug as category_slug, 
            dg.name as deal_name, dg.quantity as deal_qty, dg.price as deal_price, dg.badge_text' . $tail,
        'SELECT p.*, c.name as category_name, c.name_th as category_name_th, NULL AS category_name_cn, NULL AS category_slug, 
            dg.name as deal_name, dg.quantity as deal_qty, dg.price as deal_price, dg.badge_text' . $tail,
    ];
    foreach ($selectVariants as $sql) {
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (PDOException $e) {
            continue;
        }
    }

    return [];
}

function countProducts($filters = []) {
    global $pdo;
    $where = ["p.is_active = 1"];
    $params = [];

    if (!empty($filters['category_id'])) {
        $where[] = "p.category_id = ?";
        $params[] = $filters['category_id'];
    }
    if (!empty($filters['deal_group_id'])) {
        $where[] = "p.deal_group_id = ?";
        $params[] = $filters['deal_group_id'];
    }
    if (!empty($filters['search'])) {
        $where[] = "(p.name LIKE ? OR p.description LIKE ?)";
        $params[] = '%' . $filters['search'] . '%';
        $params[] = '%' . $filters['search'] . '%';
    }

    $whereStr = implode(' AND ', $where);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products p WHERE {$whereStr}");
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

function getProduct($slug) {
    return fetchProductWithJoins($slug, 'slug');
}

function getProductById($id) {
    return fetchProductWithJoins($id, 'id');
}

function getRelatedProducts($categoryId, $excludeId, $limit = 4) {
    global $pdo;
    $seed = ((int) $categoryId * 7919) + ((int) $excludeId * 104729);
    $stmt = $pdo->prepare("SELECT p.*, dg.badge_text, dg.quantity as deal_qty, dg.price as deal_price 
            FROM products p LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id
            WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
            ORDER BY MOD(p.id * 2654435761 + ?, 1000000), p.views DESC LIMIT ?");
    $stmt->execute([$categoryId, $excludeId, $seed, $limit]);
    return $stmt->fetchAll();
}

function getProductBySlug($slug) {
    return getProduct($slug);
}

function getCategoryById($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/** Category label from product list row (category_name / _th / _cn). */
function product_row_category_label(array $row): string {
    $lang = function_exists('currentLang') ? currentLang() : 'en';
    if ($lang === 'th' && trim((string) ($row['category_name_th'] ?? '')) !== '') {
        return (string) $row['category_name_th'];
    }
    if ($lang === 'cn') {
        $nameCn = trim((string) ($row['category_name_cn'] ?? ''));
        $nameEn = trim((string) ($row['category_name'] ?? ''));
        $slug = function_exists('normalize_category_slug')
            ? normalize_category_slug((string) ($row['category_slug'] ?? ''))
            : strtolower(str_replace('_', '-', trim((string) ($row['category_slug'] ?? ''))));
        $fromSlug = ($slug !== '' && function_exists('category_cn_by_slug')) ? category_cn_by_slug($slug) : '';
        if ($nameCn !== '' && ($nameEn === '' || $nameCn !== $nameEn)) {
            return $nameCn;
        }
        if ($fromSlug !== '') {
            return $fromSlug;
        }
        if ($nameEn !== '' && function_exists('category_cn_by_english_name')) {
            $fb = category_cn_by_english_name($nameEn);
            if ($fb !== '') {
                return $fb;
            }
        }

        return $nameEn;
    }

    return (string) ($row['category_name'] ?? '');
}

/** Category label for current storefront language (en / th / cn). */
function category_display_name(array $cat): string {
    $lang = function_exists('currentLang') ? currentLang() : 'en';
    if ($lang === 'th' && trim((string) ($cat['name_th'] ?? '')) !== '') {
        return (string) $cat['name_th'];
    }
    if ($lang === 'cn') {
        $nameCn = trim((string) ($cat['name_cn'] ?? ''));
        $nameEn = trim((string) ($cat['name'] ?? ''));
        $slug = function_exists('normalize_category_slug')
            ? normalize_category_slug((string) ($cat['slug'] ?? ''))
            : strtolower(str_replace('_', '-', trim((string) ($cat['slug'] ?? ''))));
        $fromSlug = ($slug !== '' && function_exists('category_cn_by_slug')) ? category_cn_by_slug($slug) : '';
        if ($nameCn !== '' && ($nameEn === '' || $nameCn !== $nameEn)) {
            return $nameCn;
        }
        if ($fromSlug !== '') {
            return $fromSlug;
        }
        if ($nameEn !== '' && function_exists('category_cn_by_english_name')) {
            $fb = category_cn_by_english_name($nameEn);
            if ($fb !== '') {
                return $fb;
            }
        }

        return $nameEn;
    }

    return (string) ($cat['name'] ?? '');
}

/** Category circular thumb: DB image_url, else assets/categories/{slug}.{webp,jpg,png}. */
function category_thumb_image(array $cat): string {
    $custom = trim((string) ($cat['image_url'] ?? ''));
    if ($custom !== '') {
        return $custom;
    }
    $slug = trim((string) ($cat['slug'] ?? ''));
    if ($slug === '') {
        return '';
    }
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        return '';
    }
    foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
        $rel = 'assets/categories/' . $slug . '.' . $ext;
        $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
        if (is_file($full)) {
            return $rel;
        }
    }

    return '';
}

/** First product image per category for homepage thumbs (featured → popular → newest). */
function batch_category_product_thumbs(array $categoryIds): array {
    global $pdo;
    $ids = array_values(array_unique(array_filter(array_map('intval', $categoryIds))));
    if (empty($ids)) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $sql = "SELECT category_id, image FROM products
            WHERE is_active = 1 AND category_id IN ({$placeholders})
              AND image IS NOT NULL AND TRIM(image) != ''
            ORDER BY is_featured DESC, views DESC, id ASC";
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
    $map = [];
    foreach ($rows as $row) {
        $cid = (int) ($row['category_id'] ?? 0);
        if ($cid > 0 && !isset($map[$cid])) {
            $img = trim((string) ($row['image'] ?? ''));
            if (category_product_image_is_usable($img)) {
                $map[$cid] = $img;
            }
        }
    }

    return $map;
}

/** Site title in header by language (optional site_name_th / site_name_cn in settings). */
function storefront_display_site_name(): string {
    $lang = function_exists('currentLang') ? currentLang() : 'en';
    $default = trim(setting('site_name', '')) !== '' ? trim(setting('site_name', '')) : '100 Baht Shop';
    if ($lang === 'th') {
        $t = trim(setting('site_name_th', ''));

        return $t !== '' ? $t : $default;
    }
    if ($lang === 'cn') {
        $t = trim(setting('site_name_cn', ''));
        if ($t !== '') {
            return $t;
        }

        return function_exists('t') ? t('header_site_name_cn_fallback') : $default;
    }

    return $default;
}

/** Site tagline in header by language. */
function storefront_display_site_tagline(): string {
    $lang = function_exists('currentLang') ? currentLang() : 'en';
    $base = trim(setting('site_tagline', ''));
    if ($lang === 'th') {
        $t = trim(setting('site_tagline_th', ''));
        if ($t !== '') {
            return $t;
        }
    }
    if ($lang === 'cn') {
        $t = trim(setting('site_tagline_cn', ''));
        if ($t !== '') {
            return $t;
        }
        if ($base !== '') {
            return $base;
        }

        return function_exists('t') ? t('header_tagline_cn_fallback') : '';
    }
    if ($base !== '') {
        return $base;
    }

    return function_exists('t') ? t('header_shop_subtitle') : '';
}

function getFeaturedProducts($limit = 8) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT p.*, dg.badge_text, dg.quantity as deal_qty, dg.price as deal_price
            FROM products p LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id
            WHERE p.is_active = 1 AND p.is_featured = 1 ORDER BY p.views DESC, p.created_at DESC LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

function getNewProducts($limit = 8) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT p.*, dg.badge_text, dg.quantity as deal_qty, dg.price as deal_price
            FROM products p LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id
            WHERE p.is_active = 1 AND p.is_new = 1 ORDER BY p.created_at DESC LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

function getProductsByDeal($dealGroupId, $limit = 8) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT p.*, dg.badge_text, dg.quantity as deal_qty, dg.price as deal_price
            FROM products p LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id
            WHERE p.is_active = 1 AND p.deal_group_id = ? ORDER BY p.views DESC, p.created_at DESC LIMIT ?");
    $stmt->execute([$dealGroupId, $limit]);
    return $stmt->fetchAll();
}

/** Homepage: load products for multiple deal groups in one query (falls back per-deal on older MySQL). */
function getProductsByDealBatch(array $dealGroupIds, int $limit = 8): array {
    global $pdo;
    $dealGroupIds = array_values(array_unique(array_filter(array_map('intval', $dealGroupIds))));
    if ($dealGroupIds === []) {
        return [];
    }
    $result = [];
    foreach ($dealGroupIds as $dgId) {
        $result[$dgId] = [];
    }
    $placeholders = implode(',', array_fill(0, count($dealGroupIds), '?'));
    $sql = "SELECT * FROM (
            SELECT p.*, dg.badge_text, dg.quantity AS deal_qty, dg.price AS deal_price,
                   ROW_NUMBER() OVER (PARTITION BY p.deal_group_id ORDER BY p.views DESC, p.created_at DESC) AS rn
            FROM products p
            LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id
            WHERE p.is_active = 1 AND p.deal_group_id IN ({$placeholders})
        ) ranked WHERE rn <= ?";
    try {
        $params = array_merge($dealGroupIds, [$limit]);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $dgId = (int) ($row['deal_group_id'] ?? 0);
            unset($row['rn']);
            if ($dgId > 0 && isset($result[$dgId])) {
                $result[$dgId][] = $row;
            }
        }
    } catch (Throwable $e) {
        foreach ($dealGroupIds as $dgId) {
            $result[$dgId] = getProductsByDeal($dgId, $limit);
        }
    }

    return $result;
}

function incrementViews($productId) {
    global $pdo;
    $pdo->prepare("UPDATE products SET views = views + 1 WHERE id = ?")->execute([$productId]);
}

// --- Cart line keys: "123", "123_456" (product_variant), or "123_456_789" (with pack) ---

function cartLineKey($productId, $variantId = 0, $packId = 0) {
    $productId = (int) $productId;
    $variantId = (int) $variantId;
    $packId = (int) $packId;
    if ($packId > 0) {
        return $productId . '_' . max(0, $variantId) . '_' . $packId;
    }
    if ($variantId > 0) {
        return $productId . '_' . $variantId;
    }

    return (string) $productId;
}

/** @return array{0:int,1:int,2:int} [productId, variantId, packId] */
function parseCartLineKey($key) {
    $key = (string) $key;
    if (preg_match('/^(\d+)_(\d+)_(\d+)$/', $key, $m)) {
        return [(int) $m[1], (int) $m[2], (int) $m[3]];
    }
    if (preg_match('/^(\d+)_(\d+)$/', $key, $m)) {
        return [(int) $m[1], (int) $m[2], 0];
    }
    if (ctype_digit($key)) {
        return [(int) $key, 0, 0];
    }

    return [0, 0, 0];
}

/** @return list<array<string,mixed>> */
function getProductVariants($productId, $activeOnly = true) {
    global $pdo;
    try {
        $sql = 'SELECT * FROM product_variants WHERE product_id = ?';
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= ' ORDER BY sort_order ASC, id ASC';
        $st = $pdo->prepare($sql);
        $st->execute([(int) $productId]);

        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}

/** @return list<array<string,mixed>> */
function getProductImages($productId) {
    global $pdo;
    try {
        $st = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC');
        $st->execute([(int) $productId]);

        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}

function productRowHasVariants($productId) {
    static $cache = [];
    $productId = (int) $productId;
    if (isset($cache[$productId])) {
        return $cache[$productId];
    }
    global $pdo;
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM product_variants WHERE product_id = ? AND is_active = 1');
        $st->execute([$productId]);
        $n = (int) $st->fetchColumn();
    } catch (Throwable $e) {
        $n = 0;
    }
    $cache[$productId] = $n > 0;

    return $cache[$productId];
}

function getEffectiveStockForProduct($productId) {
    $productId = (int) $productId;
    if (productRowHasVariants($productId)) {
        global $pdo;
        try {
            $st = $pdo->prepare('SELECT COALESCE(SUM(stock),0) FROM product_variants WHERE product_id = ? AND is_active = 1');
            $st->execute([$productId]);

            return (int) $st->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
    global $pdo;
    $st = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
    $st->execute([$productId]);
    $r = $st->fetch();

    return $r ? (int) $r['stock'] : 0;
}

/**
 * Batch stock lookup for product grids (homepage etc.) — avoids N+1 queries per card.
 *
 * @param list<int> $productIds
 * @return array<int, int> product_id => effective stock
 */
function batchEffectiveStockForProducts(array $productIds): array {
    $productIds = array_values(array_unique(array_filter(array_map('intval', $productIds))));
    if ($productIds === []) {
        return [];
    }

    global $pdo;
    $result = array_fill_keys($productIds, 0);
    $place = implode(',', array_fill(0, count($productIds), '?'));

    $withVariants = [];
    try {
        $st = $pdo->prepare(
            "SELECT product_id, COALESCE(SUM(stock), 0) AS stock_sum
             FROM product_variants WHERE is_active = 1 AND product_id IN ($place)
             GROUP BY product_id"
        );
        $st->execute($productIds);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $pid = (int) ($row['product_id'] ?? 0);
            if ($pid > 0) {
                $withVariants[$pid] = true;
                $result[$pid] = (int) ($row['stock_sum'] ?? 0);
            }
        }
    } catch (Throwable $e) {
        // product_variants table may be missing on old DBs
    }

    $needProductStock = array_values(array_diff($productIds, array_keys($withVariants)));
    if ($needProductStock !== []) {
        $place2 = implode(',', array_fill(0, count($needProductStock), '?'));
        $st = $pdo->prepare("SELECT id, stock FROM products WHERE id IN ($place2)");
        $st->execute($needProductStock);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $result[(int) ($row['id'] ?? 0)] = (int) ($row['stock'] ?? 0);
        }
    }

    return $result;
}

/**
 * Attach precomputed effective_stock to product rows for _product_card.php.
 *
 * @param list<array<string,mixed>> $products
 * @param array<int, int> $stockMap
 */
function applyBatchStockToProducts(array &$products, array $stockMap): void {
    foreach ($products as &$product) {
        $id = (int) ($product['id'] ?? 0);
        if ($id > 0 && isset($stockMap[$id])) {
            $product['effective_stock'] = $stockMap[$id];
        }
    }
    unset($product);
}

function resolveDefaultVariantId($productId) {
    $vars = getProductVariants($productId);

    return !empty($vars) ? (int) $vars[0]['id'] : 0;
}

/** @return ?array<string,mixed> */
function fetchVariantRow($variantId, $productId) {
    global $pdo;
    try {
        $st = $pdo->prepare('SELECT * FROM product_variants WHERE id = ? AND product_id = ? AND is_active = 1');
        $st->execute([(int) $variantId, (int) $productId]);
        $r = $st->fetch(PDO::FETCH_ASSOC);

        return $r ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

// --- Product Packs (selling units: single / strip / box / case / ...) -------

function product_packs_table_exists() {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    global $pdo;
    try {
        $st = $pdo->query("SHOW TABLES LIKE 'product_packs'");
        $cached = (bool) $st->fetchColumn();
    } catch (Throwable $e) {
        $cached = false;
    }

    return $cached;
}

function order_items_has_pack_columns() {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    global $pdo;
    try {
        $st = $pdo->query("SHOW COLUMNS FROM order_items LIKE 'pack_id'");
        $cached = (bool) $st->fetchColumn();
    } catch (Throwable $e) {
        $cached = false;
    }

    return $cached;
}

/** @return list<array<string,mixed>> */
function getProductPacks($productId, $activeOnly = true) {
    if (!product_packs_table_exists()) {
        return [];
    }
    global $pdo;
    try {
        $sql = 'SELECT * FROM product_packs WHERE product_id = ?';
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= ' ORDER BY sort_order ASC, id ASC';
        $st = $pdo->prepare($sql);
        $st->execute([(int) $productId]);

        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function productRowHasPacks($productId) {
    static $cache = [];
    $productId = (int) $productId;
    if (isset($cache[$productId])) {
        return $cache[$productId];
    }
    if (!product_packs_table_exists()) {
        $cache[$productId] = false;

        return false;
    }
    global $pdo;
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM product_packs WHERE product_id = ? AND is_active = 1');
        $st->execute([$productId]);
        $n = (int) $st->fetchColumn();
    } catch (Throwable $e) {
        $n = 0;
    }
    $cache[$productId] = $n > 0;

    return $cache[$productId];
}

/** @return ?array<string,mixed> */
function fetchPackRow($packId, $productId) {
    if (!product_packs_table_exists()) {
        return null;
    }
    global $pdo;
    try {
        $st = $pdo->prepare('SELECT * FROM product_packs WHERE id = ? AND product_id = ? AND is_active = 1');
        $st->execute([(int) $packId, (int) $productId]);
        $r = $st->fetch(PDO::FETCH_ASSOC);

        return $r ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/** Return default pack for display; prefers is_default=1, falls back to first active row. */
function resolveDefaultPackId($productId) {
    $packs = getProductPacks($productId);
    if (empty($packs)) {
        return 0;
    }
    foreach ($packs as $p) {
        if ((int) $p['is_default'] === 1) {
            return (int) $p['id'];
        }
    }

    return (int) $packs[0]['id'];
}

/**
 * Pack label for admin/UI display, e.g. "แผง 6 ซอง (×6)".
 */
function pack_display_label(array $pack): string {
    $label = trim((string) ($pack['label'] ?? ''));
    $size = max(1, (int) ($pack['pack_size'] ?? 1));
    if ($label === '') {
        $unit = trim((string) ($pack['pack_unit'] ?? ''));
        $label = $unit !== '' ? ($unit . ' ' . $size) : ('x' . $size);
    }

    return $label;
}

// --- Cart Functions ---

function getCart() {
    return $_SESSION['cart'] ?? [];
}

/** Clamp cart quantities to current stock; remove invalid lines */
function syncCartWithStock() {
    $cart = getCart();
    if (empty($cart)) {
        return;
    }
    foreach ($cart as $key => $qty) {
        [$pid, $vid, $packId] = parseCartLineKey($key);
        if ($pid < 1) {
            unset($_SESSION['cart'][$key]);

            continue;
        }
        global $pdo;
        $st = $pdo->prepare('SELECT is_active FROM products WHERE id = ?');
        $st->execute([$pid]);
        $p = $st->fetch();
        if (!$p || !(int) $p['is_active']) {
            unset($_SESSION['cart'][$key]);

            continue;
        }
        $packSize = 1;
        if ($packId > 0) {
            $pk = fetchPackRow($packId, $pid);
            if (!$pk) {
                unset($_SESSION['cart'][$key]);

                continue;
            }
            $packSize = max(1, (int) $pk['pack_size']);
        }
        if ($vid > 0) {
            $v = fetchVariantRow($vid, $pid);
            if (!$v || (int) $v['stock'] <= 0) {
                unset($_SESSION['cart'][$key]);

                continue;
            }
            $stockBase = (int) $v['stock'];
        } else {
            if (productRowHasVariants($pid)) {
                unset($_SESSION['cart'][$key]);

                continue;
            }
            $st2 = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
            $st2->execute([$pid]);
            $r = $st2->fetch();
            if (!$r || (int) $r['stock'] <= 0) {
                unset($_SESSION['cart'][$key]);

                continue;
            }
            $stockBase = (int) $r['stock'];
        }
        $maxPacks = intdiv($stockBase, $packSize);
        if ($maxPacks < 1) {
            unset($_SESSION['cart'][$key]);

            continue;
        }
        if ((int) $qty > $maxPacks) {
            $_SESSION['cart'][$key] = $maxPacks;
        }
    }
}

/**
 * @param null|int $variantId pass null to auto-pick first variant when product has variants
 * @param null|int $packId    pass null to auto-pick default pack when product has packs
 *
 * @return array{success:bool, error?:string, capped?:bool}
 */
function addToCart($productId, $qty = 1, $variantId = null, $packId = null) {
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    $productId = (int) $productId;
    $qty = max(1, (int) $qty);
    global $pdo;
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([$productId]);
    $product = $st->fetch(PDO::FETCH_ASSOC);
    if (!$product || !(int) $product['is_active']) {
        return ['success' => false, 'error' => 'product_unavailable'];
    }
    $vid = $variantId === null ? 0 : (int) $variantId;
    if (productRowHasVariants($productId)) {
        if ($vid <= 0) {
            $vid = resolveDefaultVariantId($productId);
        }
        if ($vid <= 0) {
            return ['success' => false, 'error' => 'out_of_stock'];
        }
        $v = fetchVariantRow($vid, $productId);
        if (!$v) {
            return ['success' => false, 'error' => 'product_unavailable'];
        }
        $stockBase = (int) $v['stock'];
    } else {
        $vid = 0;
        $stockBase = (int) $product['stock'];
    }

    $packIdResolved = $packId === null ? 0 : (int) $packId;
    $packSize = 1;
    if (productRowHasPacks($productId)) {
        if ($packIdResolved <= 0) {
            $packIdResolved = resolveDefaultPackId($productId);
        }
        if ($packIdResolved > 0) {
            $pk = fetchPackRow($packIdResolved, $productId);
            if (!$pk) {
                return ['success' => false, 'error' => 'product_unavailable'];
            }
            $packSize = max(1, (int) $pk['pack_size']);
        }
    } else {
        $packIdResolved = 0;
    }

    $maxPacks = intdiv($stockBase, $packSize);
    if ($maxPacks < 1) {
        return ['success' => false, 'error' => 'out_of_stock'];
    }
    $key = cartLineKey($productId, $vid, $packIdResolved);
    $current = (int) ($_SESSION['cart'][$key] ?? 0);
    $newQty = $current + $qty;
    if ($newQty > $maxPacks) {
        $_SESSION['cart'][$key] = $maxPacks;

        return ['success' => true, 'capped' => true];
    }
    $_SESSION['cart'][$key] = $newQty;

    return ['success' => true];
}

/**
 * @param string|int $cartKey session key e.g. 12 or "12_3"
 *
 * @return array{success:bool, error?:string, capped?:bool}
 */
function updateCart($cartKey, $qty) {
    $qty = (int) $qty;
    $cartKey = (string) $cartKey;
    if ($qty <= 0) {
        removeFromCart($cartKey);

        return ['success' => true];
    }
    [$pid, $vid, $packId] = parseCartLineKey($cartKey);
    global $pdo;
    $st = $pdo->prepare('SELECT is_active FROM products WHERE id = ?');
    $st->execute([$pid]);
    $p = $st->fetch();
    if (!$p || !(int) $p['is_active']) {
        removeFromCart($cartKey);

        return ['success' => false, 'error' => 'out_of_stock'];
    }
    $packSize = 1;
    if ($packId > 0) {
        $pk = fetchPackRow($packId, $pid);
        if (!$pk) {
            removeFromCart($cartKey);

            return ['success' => false, 'error' => 'out_of_stock'];
        }
        $packSize = max(1, (int) $pk['pack_size']);
    }
    if ($vid > 0) {
        $v = fetchVariantRow($vid, $pid);
        if (!$v || (int) $v['stock'] <= 0) {
            removeFromCart($cartKey);

            return ['success' => false, 'error' => 'out_of_stock'];
        }
        $stockBase = (int) $v['stock'];
    } else {
        if (productRowHasVariants($pid)) {
            removeFromCart($cartKey);

            return ['success' => false, 'error' => 'out_of_stock'];
        }
        $st2 = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
        $st2->execute([$pid]);
        $r = $st2->fetch();
        if (!$r || (int) $r['stock'] <= 0) {
            removeFromCart($cartKey);

            return ['success' => false, 'error' => 'out_of_stock'];
        }
        $stockBase = (int) $r['stock'];
    }
    $maxPacks = intdiv($stockBase, $packSize);
    if ($maxPacks < 1) {
        removeFromCart($cartKey);

        return ['success' => false, 'error' => 'out_of_stock'];
    }
    $final = min($qty, $maxPacks);
    $_SESSION['cart'][$cartKey] = $final;

    return ['success' => true, 'capped' => $final < $qty];
}

function removeFromCart($cartKey) {
    unset($_SESSION['cart'][(string) $cartKey]);
}

function clearCart() {
    $_SESSION['cart'] = [];
}

/**
 * @param array<string, int> $cart map cart_line_key => qty
 * @return list<array<string, mixed>>
 */
function getCartItemsFromMap(array $cart): array {
    if (empty($cart)) {
        return [];
    }

    global $pdo;
    $items = [];
    foreach ($cart as $key => $qty) {
        [$pid, $vid, $packId] = parseCartLineKey((string) $key);
        if ($pid < 1) {
            continue;
        }
        $st = $pdo->prepare("SELECT p.*, dg.quantity as deal_qty, dg.price as deal_price, dg.badge_text, dg.id as dg_id
            FROM products p LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id WHERE p.id = ?");
        $st->execute([$pid]);
        $product = $st->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            continue;
        }
        $line = $product;
        $line['cart_qty'] = (int) $qty;
        $line['variant_id'] = $vid;
        $line['pack_id'] = $packId;
        $line['pack_size'] = 1;
        $line['pack_label'] = null;
        $line['pack_unit'] = null;
        $line['cart_line_key'] = (string) $key;
        $productName = localized_field($product, 'name');
        $line['name'] = $productName;
        $basePrice = (float) $product['price'];
        if ($vid > 0) {
            $v = fetchVariantRow($vid, $pid);
            if (!$v) {
                continue;
            }
            $variantLabel = localized_field($v, 'label');
            $line['price'] = $basePrice + (float) $v['price_adjust'];
            $line['name'] = $productName . ' — ' . $variantLabel;
            $line['sku'] = $v['sku'] ?? null;
            $line['stock'] = (int) $v['stock'];
        } else {
            if (productRowHasVariants($pid)) {
                continue;
            }
            $line['price'] = $basePrice;
            $line['stock'] = (int) $product['stock'];
            $line['sku'] = null;
        }
        if ($packId > 0) {
            $pk = fetchPackRow($packId, $pid);
            if (!$pk) {
                continue;
            }
            $packSize = max(1, (int) $pk['pack_size']);
            $packLabel = localized_field($pk, 'label');
            $packUnit = localized_field($pk, 'pack_unit');
            $line['pack_id'] = (int) $pk['id'];
            $line['pack_size'] = $packSize;
            $line['pack_label'] = $packLabel;
            $line['pack_unit'] = $packUnit;
            // Pack price is absolute (overrides any variant/base price).
            $line['price'] = (float) $pk['price'];
            // Append pack label to cart line name for clarity.
            $line['name'] = $line['name'] . ' · ' . $packLabel;
            // Stock is tracked in base units; expose "pack stock" to UI.
            $line['stock'] = intdiv((int) $line['stock'], $packSize);
        }
        $items[] = $line;
    }

    return $items;
}

function getCartItems() {
    return getCartItemsFromMap(getCart());
}

/**
 * @param list<array<string, mixed>> $items lines from getCartItems / getCartItemsFromMap
 * @return array{items: array, subtotal: float, savings: float, total: float, count: int}
 */
function calculateCartTotalsFromLineItems(array $items) {
    if (empty($items)) {
        return ['items' => [], 'subtotal' => 0, 'savings' => 0, 'total' => 0, 'count' => 0];
    }

    $dealGroups = [];
    $noDealItems = [];

    foreach ($items as $item) {
        if ($item['dg_id'] && $item['deal_qty'] > 1) {
            $dgId = $item['dg_id'];
            if (!isset($dealGroups[$dgId])) {
                $dealGroups[$dgId] = ['deal_qty' => $item['deal_qty'], 'deal_price' => $item['deal_price'], 'badge' => $item['badge_text'], 'items' => []];
            }
            $dealGroups[$dgId]['items'][] = $item;
        } else {
            $noDealItems[] = $item;
        }
    }

    $subtotal = 0;
    $savings = 0;
    $processedItems = [];
    $totalCount = 0;

    foreach ($dealGroups as $dgId => $group) {
        $totalQtyInGroup = 0;
        foreach ($group['items'] as $item) {
            $totalQtyInGroup += $item['cart_qty'];
        }

        $dealSets = floor($totalQtyInGroup / $group['deal_qty']);
        $remainder = $totalQtyInGroup % $group['deal_qty'];

        $dealTotal = $dealSets * $group['deal_price'];
        $regularTotal = 0;
        foreach ($group['items'] as $item) {
            $regularTotal += $item['cart_qty'] * $item['price'];
        }

        $remainderCost = 0;
        $remainingToAssign = $remainder;
        $sortedItems = $group['items'];
        usort($sortedItems, function($a, $b) { return $a['price'] - $b['price']; });
        foreach ($sortedItems as $item) {
            if ($remainingToAssign <= 0) break;
            $take = min($remainingToAssign, $item['cart_qty']);
            $remainderCost += $take * $item['price'];
            $remainingToAssign -= $take;
        }

        $finalGroupTotal = $dealTotal + $remainderCost;
        $groupSavings = $regularTotal - $finalGroupTotal;

        foreach ($group['items'] as $item) {
            $item['deal_info'] = $group['badge'];
            $item['deal_sets'] = $dealSets;
            $item['effective_total'] = ($item['cart_qty'] / $totalQtyInGroup) * $finalGroupTotal;
            $item['regular_total'] = $item['cart_qty'] * $item['price'];
            $processedItems[] = $item;
            $totalCount += $item['cart_qty'];
        }

        $subtotal += $finalGroupTotal;
        $savings += max(0, $groupSavings);
    }

    foreach ($noDealItems as $item) {
        $item['deal_info'] = null;
        $item['effective_total'] = $item['cart_qty'] * $item['price'];
        $item['regular_total'] = $item['effective_total'];
        $processedItems[] = $item;
        $subtotal += $item['effective_total'];
        $totalCount += $item['cart_qty'];
    }

    return [
        'items' => $processedItems,
        'subtotal' => $subtotal,
        'savings' => $savings,
        'total' => $subtotal,
        'count' => $totalCount
    ];
}

function calculateCartTotals() {
    return calculateCartTotalsFromLineItems(getCartItems());
}

/** Pratunam QR branch code (orders.branch_code, branch_menu_items.branch_code) */
function branchCodePtn(): string {
    return 'ptn';
}

/** @return array<string, int> */
function getBranchCart(string $branchCode): array {
    if (!isset($_SESSION['branch_carts']) || !is_array($_SESSION['branch_carts'])) {
        return [];
    }

    $c = $_SESSION['branch_carts'][$branchCode] ?? [];
    if (!is_array($c)) {
        return [];
    }

    /** @var array<string, int> $out */
    $out = [];
    foreach ($c as $k => $qty) {
        $out[(string) $k] = (int) $qty;
    }

    return $out;
}

/** @param array<string, int> $cart */
function setBranchCart(string $branchCode, array $cart): void {
    if (!isset($_SESSION['branch_carts']) || !is_array($_SESSION['branch_carts'])) {
        $_SESSION['branch_carts'] = [];
    }
    $_SESSION['branch_carts'][$branchCode] = $cart;
}

function clearBranchCart(string $branchCode): void {
    if (isset($_SESSION['branch_carts'][$branchCode])) {
        unset($_SESSION['branch_carts'][$branchCode]);
    }
}

function productInBranchMenu(string $branchCode, int $productId): bool {
    global $pdo;
    if ($productId < 1) {
        return false;
    }
    try {
        $st = $pdo->prepare('SELECT 1 FROM branch_menu_items WHERE branch_code = ? AND product_id = ? AND is_active = 1 LIMIT 1');
        $st->execute([$branchCode, $productId]);

        return (bool) $st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}

function syncBranchCartWithStock(string $branchCode): void {
    $cart = getBranchCart($branchCode);
    if (empty($cart)) {
        return;
    }
    foreach ($cart as $key => $qty) {
        [$pid, $vid] = parseCartLineKey((string) $key);
        if ($pid < 1) {
            unset($cart[$key]);

            continue;
        }
        global $pdo;
        $st = $pdo->prepare('SELECT is_active FROM products WHERE id = ?');
        $st->execute([$pid]);
        $p = $st->fetch();
        if (!$p || !(int) $p['is_active']) {
            unset($cart[$key]);

            continue;
        }
        if (!productInBranchMenu($branchCode, $pid)) {
            unset($cart[$key]);

            continue;
        }
        if ($vid > 0) {
            $v = fetchVariantRow($vid, $pid);
            if (!$v || (int) $v['stock'] <= 0) {
                unset($cart[$key]);

                continue;
            }
            $stock = (int) $v['stock'];
        } else {
            if (productRowHasVariants($pid)) {
                unset($cart[$key]);

                continue;
            }
            $st2 = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
            $st2->execute([$pid]);
            $r = $st2->fetch();
            if (!$r || (int) $r['stock'] <= 0) {
                unset($cart[$key]);

                continue;
            }
            $stock = (int) $r['stock'];
        }
        if ((int) $qty > $stock) {
            $cart[$key] = $stock;
        }
    }
    setBranchCart($branchCode, $cart);
}

/**
 * @return array{success:bool, error?:string, capped?:bool}
 */
function addToBranchCart(string $branchCode, $productId, $qty = 1, $variantId = null) {
    $productId = (int) $productId;
    $qty = max(1, (int) $qty);
    if (!productInBranchMenu($branchCode, $productId)) {
        return ['success' => false, 'error' => 'not_in_menu'];
    }
    global $pdo;
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([$productId]);
    $product = $st->fetch(PDO::FETCH_ASSOC);
    if (!$product || !(int) $product['is_active']) {
        return ['success' => false, 'error' => 'product_unavailable'];
    }
    $vid = $variantId === null ? 0 : (int) $variantId;
    if (productRowHasVariants($productId)) {
        if ($vid <= 0) {
            $vid = resolveDefaultVariantId($productId);
        }
        if ($vid <= 0) {
            return ['success' => false, 'error' => 'out_of_stock'];
        }
        $v = fetchVariantRow($vid, $productId);
        if (!$v) {
            return ['success' => false, 'error' => 'product_unavailable'];
        }
        $stock = (int) $v['stock'];
        $key = cartLineKey($productId, $vid);
    } else {
        $vid = 0;
        $stock = (int) $product['stock'];
        $key = cartLineKey($productId, 0);
    }
    if ($stock <= 0) {
        return ['success' => false, 'error' => 'out_of_stock'];
    }
    $cart = getBranchCart($branchCode);
    $current = (int) ($cart[$key] ?? 0);
    $newQty = $current + $qty;
    if ($newQty > $stock) {
        $cart[$key] = $stock;
        setBranchCart($branchCode, $cart);

        return ['success' => true, 'capped' => true];
    }
    $cart[$key] = $newQty;
    setBranchCart($branchCode, $cart);

    return ['success' => true];
}

/**
 * @return array{success:bool, error?:string, capped?:bool}
 */
function updateBranchCart(string $branchCode, $cartKey, $qty) {
    $qty = (int) $qty;
    $cartKey = (string) $cartKey;
    $cart = getBranchCart($branchCode);
    if ($qty <= 0) {
        unset($cart[$cartKey]);
        setBranchCart($branchCode, $cart);

        return ['success' => true];
    }
    [$pid, $vid] = parseCartLineKey($cartKey);
    global $pdo;
    $st = $pdo->prepare('SELECT is_active FROM products WHERE id = ?');
    $st->execute([$pid]);
    $p = $st->fetch();
    if (!$p || !(int) $p['is_active'] || !productInBranchMenu($branchCode, $pid)) {
        unset($cart[$cartKey]);
        setBranchCart($branchCode, $cart);

        return ['success' => false, 'error' => 'out_of_stock'];
    }
    if ($vid > 0) {
        $v = fetchVariantRow($vid, $pid);
        if (!$v || (int) $v['stock'] <= 0) {
            unset($cart[$cartKey]);
            setBranchCart($branchCode, $cart);

            return ['success' => false, 'error' => 'out_of_stock'];
        }
        $stock = (int) $v['stock'];
    } else {
        if (productRowHasVariants($pid)) {
            unset($cart[$cartKey]);
            setBranchCart($branchCode, $cart);

            return ['success' => false, 'error' => 'out_of_stock'];
        }
        $st2 = $pdo->prepare('SELECT stock FROM products WHERE id = ?');
        $st2->execute([$pid]);
        $r = $st2->fetch();
        if (!$r || (int) $r['stock'] <= 0) {
            unset($cart[$cartKey]);
            setBranchCart($branchCode, $cart);

            return ['success' => false, 'error' => 'out_of_stock'];
        }
        $stock = (int) $r['stock'];
    }
    $final = min($qty, $stock);
    $cart[$cartKey] = $final;
    setBranchCart($branchCode, $cart);

    return ['success' => true, 'capped' => $final < $qty];
}

function getBranchCartItems(string $branchCode): array {
    return getCartItemsFromMap(getBranchCart($branchCode));
}

function calculateBranchCartTotals(string $branchCode): array {
    return calculateCartTotalsFromLineItems(getBranchCartItems($branchCode));
}

function getBranchCartCount(string $branchCode): int {
    return array_sum(getBranchCart($branchCode));
}

/** @return list<array<string, mixed>> */
function getBranchMenuProducts(string $branchCode): array {
    global $pdo;
    try {
        $st = $pdo->prepare(
            'SELECT p.*, bmi.sort_order AS branch_sort, dg.quantity AS deal_qty, dg.price AS deal_price, dg.badge_text, dg.id AS dg_id
             FROM branch_menu_items bmi
             INNER JOIN products p ON p.id = bmi.product_id
             LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id
             WHERE bmi.branch_code = ? AND bmi.is_active = 1 AND p.is_active = 1
             ORDER BY bmi.sort_order ASC, p.name ASC'
        );
        $st->execute([$branchCode]);

        return $st->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}

function branchPtnStorefrontUrl(): string {
    return rtrim(baseUrl(), '/') . '/ptn/';
}

/**
 * Price lines for PTN list UI: retail per piece, deal bundle, wholesale.
 *
 * @param array<string, mixed> $p Product row from getBranchMenuProducts (includes deal_qty, deal_price, etc.)
 * @return array{unit:float, unit_label:string, promo_line:?string, wholesale_line:?string}
 */
function ptnProductPriceLines(array $p): array {
    if (!function_exists('t')) {
        require_once __DIR__ . '/lang.php';
    }

    $pid = (int) ($p['id'] ?? 0);
    $base = (float) ($p['price'] ?? 0);
    $unit = $base;
    $onePiece = '1 ' . t('piece');
    $unitLabel = $onePiece;

    $variants = getProductVariants($pid);
    if (!empty($variants)) {
        $pick = null;
        foreach ($variants as $v) {
            if ((int) ($v['stock'] ?? 0) > 0) {
                $pick = $v;
                break;
            }
        }
        if ($pick === null) {
            $pick = $variants[0];
        }
        $unit = $base + (float) ($pick['price_adjust'] ?? 0);
        if (count($variants) > 1) {
            $unitLabel = $onePiece . ' (' . (string) ($pick['label'] ?? '') . ')';
        }
    }

    $promoLine = null;
    $dq = (int) ($p['deal_qty'] ?? 0);
    $dp = isset($p['deal_price']) ? (float) $p['deal_price'] : 0.0;
    if ($dq > 1 && $dp > 0) {
        $promoLine = $dq . ' ' . t('pieces') . ' ฿' . number_format($dp, 0);
        if (!empty($p['badge_text'])) {
            $promoLine .= ' · ' . trim((string) $p['badge_text']);
        }
    }

    $wholesaleLine = null;
    $wp = $p['wholesale_price'] ?? null;
    if ($wp !== null && $wp !== '' && (float) $wp > 0) {
        $wmin = max(0, (int) ($p['wholesale_min_qty'] ?? 0));
        $wholesaleLine = '฿' . number_format((float) $wp, 0) . ' / ' . t('piece');
        if ($wmin > 0) {
            $wholesaleLine .= ' · ' . sprintf(t('ptn_wholesale_min'), $wmin, t('pieces'));
        }
        $wholesaleLine .= ' · ' . t('ptn_wholesale_suffix');
    }

    return [
        'unit'            => $unit,
        'unit_label'      => $unitLabel,
        'promo_line'      => $promoLine,
        'wholesale_line'  => $wholesaleLine,
    ];
}

function getCartCount() {
    $cart = getCart();
    return array_sum($cart);
}

// --- Order Functions ---

require_once __DIR__ . '/notify.php';

function generateOrderNumber() {
    return '100B-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}

/**
 * @return array{ok:bool, order_id?:int, order_number?:string, errors?:string[]}
 */
function createOrder($orderNumber, $customerId, $data, $cartItems, $cartTotals, $shippingCost) {
    global $pdo;

    $branchCode = trim((string) ($data['branch_code'] ?? 'main'));
    if ($branchCode === '') {
        $branchCode = 'main';
    }

    $address = ($data['address'] ?? '') . ', ' . ($data['city'] ?? '') . ' ' . ($data['postal'] ?? '');
    $couponDiscount = $cartTotals['coupon_discount'] ?? 0;
    $totalDiscount = ($cartTotals['savings'] ?? 0) + $couponDiscount;
    $total = $cartTotals['total'] - $couponDiscount + $shippingCost;

    $notes = $data['notes'] ?? '';
    if (!empty($cartTotals['coupon_code'])) {
        $notes = 'Coupon: ' . $cartTotals['coupon_code'] . ' (-฿' . number_format($couponDiscount) . ')' . ($notes ? "\n" . $notes : '');
    }

    orders_ensure_delivery_columns();
    $deliveryType = order_normalize_delivery_type($data['delivery_type'] ?? order_default_delivery_type((string) ($data['country'] ?? '')));
    $hotelName = trim((string) ($data['hotel_name'] ?? ''));
    $hotelCheckIn = trim((string) ($data['hotel_check_in'] ?? ''));
    $hotelRoom = trim((string) ($data['hotel_room'] ?? ''));

    if ($deliveryType === 'hotel') {
        $hotelNote = '[HOTEL] Hotel: ' . ($hotelName !== '' ? $hotelName : '(not specified)');
        if ($hotelCheckIn !== '') {
            $hotelNote .= ' | Check-in: ' . $hotelCheckIn;
        }
        if ($hotelRoom !== '') {
            $hotelNote .= ' | Room: ' . $hotelRoom;
        }
        $notes = $hotelNote . ($notes ? "\n" . $notes : '');
    }

    $isInternational = order_uses_international_flow((string) ($data['country'] ?? ''), $deliveryType);
    if ($isInternational) {
        $pref = order_normalize_preferred_contact($data['preferred_contact'] ?? 'email');
        $intlNote = '[INTL] Awaiting team contact. Preferred contact: ' . ucfirst($pref) . '.';
        $notes = $intlNote . ($notes ? "\n" . $notes : '');
    }

    $shippingMethod = $deliveryType === 'hotel' ? 'hotel' : ($deliveryType === 'international' ? 'international' : 'standard');

    $pdo->beginTransaction();
    try {
        foreach ($cartItems as $item) {
            $pid = (int) ($item['product_id'] ?? $item['id'] ?? 0);
            $qty = (int) ($item['quantity'] ?? $item['cart_qty'] ?? 1);
            $vid = (int) ($item['variant_id'] ?? 0);
            $packSize = max(1, (int) ($item['pack_size'] ?? 1));
            if ($pid < 1 || $qty < 1) {
                continue;
            }
            $baseUnits = $qty * $packSize;
            if ($vid > 0) {
                $u = $pdo->prepare('UPDATE product_variants SET stock = stock - ? WHERE id = ? AND product_id = ? AND stock >= ? AND is_active = 1');
                $u->execute([$baseUnits, $vid, $pid, $baseUnits]);
            } else {
                $u = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ? AND is_active = 1');
                $u->execute([$baseUnits, $pid, $baseUnits]);
            }
            if ($u->rowCount() !== 1) {
                $pdo->rollBack();
                $label = $item['name'] ?? ('#' . $pid);

                return ['ok' => false, 'errors' => ["Insufficient stock for: {$label}"]];
            }
        }

        $hasDeliveryCols = orders_has_delivery_columns();
        if ($hasDeliveryCols) {
            $stmt = $pdo->prepare('INSERT INTO orders (order_number, branch_code, customer_id, customer_name, customer_email, customer_phone,
                shipping_address, shipping_country, delivery_type, hotel_name, hotel_check_in, hotel_room, shipping_method, shipping_cost, subtotal, discount, total,
                payment_method, notes, is_wholesale) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([
                $orderNumber, $branchCode, $customerId, $data['name'], $data['email'], $data['phone'] ?? '',
                $address, $data['country'] ?? '', $deliveryType,
                $deliveryType === 'hotel' && $hotelName !== '' ? $hotelName : null,
                $deliveryType === 'hotel' && $hotelCheckIn !== '' ? $hotelCheckIn : null,
                $deliveryType === 'hotel' && $hotelRoom !== '' ? $hotelRoom : null,
                $shippingMethod,
                $shippingCost, $cartTotals['subtotal'], $totalDiscount,
                $total, $data['payment_method'] ?? 'bank_transfer', $notes, 0,
            ]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO orders (order_number, branch_code, customer_id, customer_name, customer_email, customer_phone,
                shipping_address, shipping_country, shipping_method, shipping_cost, subtotal, discount, total,
                payment_method, notes, is_wholesale) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $orderNumber, $branchCode, $customerId, $data['name'], $data['email'], $data['phone'] ?? '',
                $address, $data['country'] ?? '', $shippingMethod,
                $shippingCost, $cartTotals['subtotal'], $totalDiscount,
                $total, $data['payment_method'] ?? 'bank_transfer', $notes, 0,
            ]);
        }

        $orderId = (int) $pdo->lastInsertId();

        // Use pack-aware INSERT if columns exist, otherwise fall back to the legacy columns.
        $orderItemsHasPackCols = order_items_has_pack_columns();
        if ($orderItemsHasPackCols) {
            $stmtItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, deal_applied, subtotal, variant_id, variant_label, sku, pack_id, pack_label, pack_size) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
        } else {
            $stmtItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, deal_applied, subtotal, variant_id, variant_label, sku) VALUES (?,?,?,?,?,?,?,?,?,?)');
        }

        foreach ($cartItems as $item) {
            $pid = (int) ($item['product_id'] ?? $item['id'] ?? 0);
            $qty = (int) ($item['quantity'] ?? $item['cart_qty'] ?? 1);
            if ($pid < 1 || $qty < 1) {
                continue;
            }
            $sub = $item['subtotal'] ?? ($qty * $item['price']);
            $vid = (int) ($item['variant_id'] ?? 0);
            $vlabel = null;
            $sku = $item['sku'] ?? null;
            if ($vid > 0) {
                $vr = fetchVariantRow($vid, $pid);
                if ($vr) {
                    $vlabel = $vr['label'] ?? null;
                    $sku = $sku ?? ($vr['sku'] ?? null);
                }
            }
            $packId = (int) ($item['pack_id'] ?? 0);
            $packLabel = $item['pack_label'] ?? null;
            $packSize = max(1, (int) ($item['pack_size'] ?? 1));
            $params = [
                $orderId, $pid, $item['name'], $qty,
                $item['price'], $item['badge_text'] ?? null, $sub,
                $vid > 0 ? $vid : null, $vlabel, $sku,
            ];
            if ($orderItemsHasPackCols) {
                $params[] = $packId > 0 ? $packId : null;
                $params[] = $packLabel;
                $params[] = $packSize;
            }
            $stmtItem->execute($params);
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();

        return ['ok' => false, 'errors' => ['Order failed: ' . $e->getMessage()]];
    }

    try {
        $lineExtra = trim((string) ($data['line_notify_extra'] ?? ''));
        notifyNewOrder($orderNumber, $data['name'], $total, [
            'branch_code'   => $branchCode,
            'line_extra'    => $lineExtra,
            'cart_items'    => $cartItems,
            'phone'         => trim((string) ($data['phone'] ?? '')),
        ]);
    } catch (Exception $e) {
    }

    try {
        notifyCustomerOrderConfirmation($data['email'], $data['name'], $orderNumber, $total, $cartItems, $shippingCost, $isInternational);
    } catch (Exception $e) {
    }

    try {
        track_event_server('purchase', [
            'page_type' => 'checkout',
            'ref_id'    => $orderId,
            'value'     => $total,
            'meta'      => ['order_number' => $orderNumber, 'items' => count($cartItems)],
        ]);
    } catch (Throwable $e) {
    }

    return ['ok' => true, 'order_id' => $orderId, 'order_number' => $orderNumber];
}

/**
 * Whether the orders table has the manual-order columns (source_channel etc.).
 * Cached for the request.
 */
function orders_has_manual_columns(): bool {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    global $pdo;
    try {
        $st = $pdo->query("SHOW COLUMNS FROM orders LIKE 'source_channel'");
        $cached = (bool) $st->fetchColumn();
    } catch (Throwable $e) {
        $cached = false;
    }

    return $cached;
}

/** Whether the order_activity_log table exists. Cached for the request. */
function order_activity_log_exists(): bool {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    global $pdo;
    try {
        $st = $pdo->query("SHOW TABLES LIKE 'order_activity_log'");
        $cached = (bool) $st->fetchColumn();
    } catch (Throwable $e) {
        $cached = false;
    }

    return $cached;
}

/** Whether order_items has the price-override columns. Cached for the request. */
function order_items_has_override_columns(): bool {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    global $pdo;
    try {
        $st = $pdo->query("SHOW COLUMNS FROM order_items LIKE 'unit_price_original'");
        $cached = (bool) $st->fetchColumn();
    } catch (Throwable $e) {
        $cached = false;
    }

    return $cached;
}

/**
 * Append an entry to the order activity log. No-op if the table is missing.
 */
function logOrderActivity(int $orderId, ?int $adminId, string $action, ?string $from = null, ?string $to = null, ?string $note = null): void {
    if (!order_activity_log_exists()) {
        return;
    }
    global $pdo;
    try {
        $st = $pdo->prepare('INSERT INTO order_activity_log (order_id, admin_id, action, from_value, to_value, note) VALUES (?,?,?,?,?,?)');
        $st->execute([
            $orderId,
            $adminId ?: null,
            $action,
            $from !== null ? mb_substr($from, 0, 255) : null,
            $to !== null ? mb_substr($to, 0, 255) : null,
            $note,
        ]);
    } catch (Throwable $e) {
        // logging must never break the main flow
    }
}

/**
 * Create an order manually from the back office (multi-channel).
 *
 * Unlike createOrder(), this:
 *   - does NOT deduct website stock (POS / in-store handles inventory)
 *   - allows per-item price overrides with an audit trail
 *   - records the source channel + reference + creating admin
 *
 * @param array $data {
 *   source_channel, source_reference, branch_code,
 *   customer_id?, customer_name, customer_email, customer_phone,
 *   shipping_country, shipping_address, shipping_method, shipping_cost,
 *   discount, manual_discount_reason, payment_method, payment_status,
 *   status, tracking_number, notes, save_as_customer
 * }
 * @param array $items list of {
 *   product_id, product_name, quantity, unit_price,
 *   unit_price_original?, price_override_reason?, sku?
 * }
 * @return array{ok:bool, order_id?:int, order_number?:string, errors?:string[]}
 */
function createManualOrder(array $data, array $items, int $adminId): array {
    global $pdo;

    $validChannels = ['online','line','whatsapp','facebook','instagram','tiktok','shopee','lazada','phone','walkin','other'];
    $validStatuses = ['pending','confirmed','processing','shipped','delivered','cancelled'];
    $validPayments = ['pending','paid','failed','refunded'];

    $channel = in_array($data['source_channel'] ?? '', $validChannels, true) ? $data['source_channel'] : 'other';
    $status  = in_array($data['status'] ?? '', $validStatuses, true) ? $data['status'] : 'confirmed';
    $payment = in_array($data['payment_status'] ?? '', $validPayments, true) ? $data['payment_status'] : 'pending';

    $branchCode = trim((string) ($data['branch_code'] ?? 'main')) ?: 'main';
    $customerName = trim((string) ($data['customer_name'] ?? ''));
    if ($customerName === '') {
        return ['ok' => false, 'errors' => ['Customer name is required.']];
    }

    // Normalize + validate items.
    $clean = [];
    $subtotal = 0.0;
    foreach ($items as $it) {
        $pid = (int) ($it['product_id'] ?? 0);
        $qty = (int) ($it['quantity'] ?? 0);
        $price = (float) ($it['unit_price'] ?? 0);
        if ($pid < 1 || $qty < 1) {
            continue;
        }
        $lineSub = round($price * $qty, 2);
        $origRaw = $it['unit_price_original'] ?? null;
        $orig = ($origRaw === null || $origRaw === '') ? null : (float) $origRaw;
        $reason = trim((string) ($it['price_override_reason'] ?? ''));
        $clean[] = [
            'product_id' => $pid,
            'product_name' => trim((string) ($it['product_name'] ?? ('#' . $pid))),
            'quantity' => $qty,
            'unit_price' => $price,
            'unit_price_original' => $orig,
            'price_override_reason' => $reason !== '' ? $reason : null,
            'sku' => trim((string) ($it['sku'] ?? '')) ?: null,
            'subtotal' => $lineSub,
        ];
        $subtotal += $lineSub;
    }
    if (empty($clean)) {
        return ['ok' => false, 'errors' => ['At least one product is required.']];
    }

    $shippingCost = max(0.0, (float) ($data['shipping_cost'] ?? 0));
    $discount = max(0.0, (float) ($data['discount'] ?? 0));
    $total = max(0.0, round($subtotal + $shippingCost - $discount, 2));

    $orderNumber = generateOrderNumber();
    $email = trim((string) ($data['customer_email'] ?? ''));
    $phone = trim((string) ($data['customer_phone'] ?? ''));
    $country = trim((string) ($data['shipping_country'] ?? ''));
    $address = trim((string) ($data['shipping_address'] ?? ''));
    $shippingMethod = trim((string) ($data['shipping_method'] ?? 'standard')) ?: 'standard';
    $paymentMethod = trim((string) ($data['payment_method'] ?? 'cash')) ?: 'cash';
    $tracking = trim((string) ($data['tracking_number'] ?? ''));
    $notes = trim((string) ($data['notes'] ?? ''));
    $discountReason = trim((string) ($data['manual_discount_reason'] ?? ''));
    $sourceReference = trim((string) ($data['source_reference'] ?? ''));
    $customerId = (int) ($data['customer_id'] ?? 0) ?: null;

    $hasManualCols = orders_has_manual_columns();
    $hasOverrideCols = order_items_has_override_columns();
    $hasPackCols = order_items_has_pack_columns();

    $pdo->beginTransaction();
    try {
        // Optionally save a new customer (requires an email because of UNIQUE/NOT NULL).
        if (!$customerId && !empty($data['save_as_customer']) && $email !== '') {
            $exists = $pdo->prepare('SELECT id FROM customers WHERE email = ? LIMIT 1');
            $exists->execute([$email]);
            $foundId = (int) $exists->fetchColumn();
            if ($foundId > 0) {
                $customerId = $foundId;
            } else {
                $parts = preg_split('/\s+/', $customerName, 2);
                $first = $parts[0] ?? $customerName;
                $last = $parts[1] ?? '';
                $randomPass = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
                $insCust = $pdo->prepare('INSERT INTO customers (first_name, last_name, email, password, phone, country, address) VALUES (?,?,?,?,?,?,?)');
                $insCust->execute([$first, $last, $email, $randomPass, $phone ?: null, $country ?: null, $address ?: null]);
                $customerId = (int) $pdo->lastInsertId();
            }
        }

        // Build orders INSERT depending on whether the manual columns exist.
        if ($hasManualCols) {
            $stmt = $pdo->prepare("INSERT INTO orders
                (order_number, branch_code, source_channel, source_reference, is_manual, created_by_admin_id,
                 customer_id, customer_name, customer_email, customer_phone,
                 shipping_address, shipping_country, shipping_method, shipping_cost,
                 subtotal, discount, manual_discount_reason, total,
                 status, payment_method, payment_status, notes, tracking_number, is_wholesale)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $orderNumber, $branchCode, $channel, $sourceReference ?: null, 1, $adminId ?: null,
                $customerId, $customerName, $email, $phone ?: null,
                $address, $country, $shippingMethod, $shippingCost,
                $subtotal, $discount, $discountReason ?: null, $total,
                $status, $paymentMethod, $payment, $notes ?: null, $tracking ?: null, 0,
            ]);
        } else {
            // Fallback for DBs that have not run the migration yet.
            $stmt = $pdo->prepare("INSERT INTO orders
                (order_number, branch_code, customer_id, customer_name, customer_email, customer_phone,
                 shipping_address, shipping_country, shipping_method, shipping_cost,
                 subtotal, discount, total, status, payment_method, payment_status, notes, tracking_number, is_wholesale)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([
                $orderNumber, $branchCode, $customerId, $customerName, $email, $phone ?: null,
                $address, $country, $shippingMethod, $shippingCost,
                $subtotal, $discount, $total, $status, $paymentMethod, $payment, $notes ?: null, $tracking ?: null, 0,
            ]);
        }

        $orderId = (int) $pdo->lastInsertId();

        // Build the order_items INSERT.
        $cols = ['order_id','product_id','product_name','quantity','unit_price','deal_applied','subtotal','sku'];
        if ($hasOverrideCols) {
            array_splice($cols, 5, 0, ['unit_price_original','price_override_reason']);
        }
        if ($hasPackCols) {
            $cols[] = 'pack_size';
        }
        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $stmtItem = $pdo->prepare('INSERT INTO order_items (' . implode(',', $cols) . ') VALUES (' . $placeholders . ')');

        foreach ($clean as $row) {
            $params = [
                $orderId, $row['product_id'], $row['product_name'], $row['quantity'], $row['unit_price'],
            ];
            if ($hasOverrideCols) {
                $params[] = $row['unit_price_original'];
                $params[] = $row['price_override_reason'];
            }
            $params[] = null; // deal_applied
            $params[] = $row['subtotal'];
            $params[] = $row['sku'];
            if ($hasPackCols) {
                $params[] = 1;
            }
            $stmtItem->execute($params);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();

        return ['ok' => false, 'errors' => ['Order failed: ' . $e->getMessage()]];
    }

    logOrderActivity(
        $orderId,
        $adminId,
        'created',
        null,
        $orderNumber,
        'Channel: ' . $channel . ($notes !== '' ? ' · ' . $notes : '')
    );

    // Notify admins (LINE/Email) — never break on failure.
    try {
        notifyNewOrder($orderNumber, $customerName, $total, [
            'branch_code' => $branchCode,
            'cart_items'  => array_map(fn ($r) => [
                'name' => $r['product_name'],
                'quantity' => $r['quantity'],
                'price' => $r['unit_price'],
            ], $clean),
            'phone'       => $phone,
            'line_extra'  => 'Manual order via ' . strtoupper($channel),
        ]);
    } catch (Throwable $e) {
    }

    return ['ok' => true, 'order_id' => $orderId, 'order_number' => $orderNumber];
}

/**
 * Update an existing order from the back office (manual editor).
 *
 * Like createManualOrder() this does NOT manage website stock — inventory for
 * these channels is handled outside the site (POS). It replaces all line items
 * and recomputes totals.
 *
 * @return array{ok:bool, order_id?:int, order_number?:string, errors?:string[]}
 */
function updateManualOrder(int $orderId, array $data, array $items, int $adminId): array {
    global $pdo;

    if ($orderId < 1) {
        return ['ok' => false, 'errors' => ['Invalid order.']];
    }

    $existing = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $existing->execute([$orderId]);
    $order = $existing->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        return ['ok' => false, 'errors' => ['Order not found.']];
    }

    $validChannels = ['online','line','whatsapp','facebook','instagram','tiktok','shopee','lazada','phone','walkin','other'];
    $validStatuses = ['pending','confirmed','processing','shipped','delivered','cancelled'];
    $validPayments = ['pending','paid','failed','refunded'];

    $channel = in_array($data['source_channel'] ?? '', $validChannels, true) ? $data['source_channel'] : ($order['source_channel'] ?? 'other');
    $status  = in_array($data['status'] ?? '', $validStatuses, true) ? $data['status'] : 'confirmed';
    $payment = in_array($data['payment_status'] ?? '', $validPayments, true) ? $data['payment_status'] : 'pending';

    $branchCode = trim((string) ($data['branch_code'] ?? 'main')) ?: 'main';
    $customerName = trim((string) ($data['customer_name'] ?? ''));
    if ($customerName === '') {
        return ['ok' => false, 'errors' => ['Customer name is required.']];
    }

    // Normalize + validate items.
    $clean = [];
    $subtotal = 0.0;
    foreach ($items as $it) {
        $pid = (int) ($it['product_id'] ?? 0);
        $qty = (int) ($it['quantity'] ?? 0);
        $price = (float) ($it['unit_price'] ?? 0);
        if ($pid < 1 || $qty < 1) {
            continue;
        }
        $lineSub = round($price * $qty, 2);
        $origRaw = $it['unit_price_original'] ?? null;
        $orig = ($origRaw === null || $origRaw === '') ? null : (float) $origRaw;
        $reason = trim((string) ($it['price_override_reason'] ?? ''));
        $clean[] = [
            'product_id' => $pid,
            'product_name' => trim((string) ($it['product_name'] ?? ('#' . $pid))),
            'quantity' => $qty,
            'unit_price' => $price,
            'unit_price_original' => $orig,
            'price_override_reason' => $reason !== '' ? $reason : null,
            'sku' => trim((string) ($it['sku'] ?? '')) ?: null,
            'subtotal' => $lineSub,
        ];
        $subtotal += $lineSub;
    }
    if (empty($clean)) {
        return ['ok' => false, 'errors' => ['At least one product is required.']];
    }

    $shippingCost = max(0.0, (float) ($data['shipping_cost'] ?? 0));
    $discount = max(0.0, (float) ($data['discount'] ?? 0));
    $total = max(0.0, round($subtotal + $shippingCost - $discount, 2));

    $email = trim((string) ($data['customer_email'] ?? ''));
    $phone = trim((string) ($data['customer_phone'] ?? ''));
    $country = trim((string) ($data['shipping_country'] ?? ''));
    $address = trim((string) ($data['shipping_address'] ?? ''));
    $shippingMethod = trim((string) ($data['shipping_method'] ?? 'standard')) ?: 'standard';
    $paymentMethod = trim((string) ($data['payment_method'] ?? 'cash')) ?: 'cash';
    $tracking = trim((string) ($data['tracking_number'] ?? ''));
    $notes = trim((string) ($data['notes'] ?? ''));
    $discountReason = trim((string) ($data['manual_discount_reason'] ?? ''));
    $sourceReference = trim((string) ($data['source_reference'] ?? ''));
    $customerId = (int) ($data['customer_id'] ?? 0) ?: null;

    $hasManualCols = orders_has_manual_columns();
    $hasOverrideCols = order_items_has_override_columns();
    $hasPackCols = order_items_has_pack_columns();

    $oldStatus = $order['status'] ?? '';
    $oldPayment = $order['payment_status'] ?? '';
    $orderNumber = (string) $order['order_number'];

    $pdo->beginTransaction();
    try {
        if (!$customerId && !empty($data['save_as_customer']) && $email !== '') {
            $exists = $pdo->prepare('SELECT id FROM customers WHERE email = ? LIMIT 1');
            $exists->execute([$email]);
            $foundId = (int) $exists->fetchColumn();
            if ($foundId > 0) {
                $customerId = $foundId;
            } else {
                $parts = preg_split('/\s+/', $customerName, 2);
                $first = $parts[0] ?? $customerName;
                $last = $parts[1] ?? '';
                $randomPass = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
                $insCust = $pdo->prepare('INSERT INTO customers (first_name, last_name, email, password, phone, country, address) VALUES (?,?,?,?,?,?,?)');
                $insCust->execute([$first, $last, $email, $randomPass, $phone ?: null, $country ?: null, $address ?: null]);
                $customerId = (int) $pdo->lastInsertId();
            }
        }

        if ($hasManualCols) {
            $stmt = $pdo->prepare("UPDATE orders SET
                branch_code = ?, source_channel = ?, source_reference = ?,
                customer_id = ?, customer_name = ?, customer_email = ?, customer_phone = ?,
                shipping_address = ?, shipping_country = ?, shipping_method = ?, shipping_cost = ?,
                subtotal = ?, discount = ?, manual_discount_reason = ?, total = ?,
                status = ?, payment_method = ?, payment_status = ?, notes = ?, tracking_number = ?
                WHERE id = ?");
            $stmt->execute([
                $branchCode, $channel, $sourceReference ?: null,
                $customerId, $customerName, $email, $phone ?: null,
                $address, $country, $shippingMethod, $shippingCost,
                $subtotal, $discount, $discountReason ?: null, $total,
                $status, $paymentMethod, $payment, $notes ?: null, $tracking ?: null,
                $orderId,
            ]);
        } else {
            $stmt = $pdo->prepare("UPDATE orders SET
                branch_code = ?, customer_id = ?, customer_name = ?, customer_email = ?, customer_phone = ?,
                shipping_address = ?, shipping_country = ?, shipping_method = ?, shipping_cost = ?,
                subtotal = ?, discount = ?, total = ?,
                status = ?, payment_method = ?, payment_status = ?, notes = ?, tracking_number = ?
                WHERE id = ?");
            $stmt->execute([
                $branchCode, $customerId, $customerName, $email, $phone ?: null,
                $address, $country, $shippingMethod, $shippingCost,
                $subtotal, $discount, $total,
                $status, $paymentMethod, $payment, $notes ?: null, $tracking ?: null,
                $orderId,
            ]);
        }

        // Replace line items.
        $pdo->prepare('DELETE FROM order_items WHERE order_id = ?')->execute([$orderId]);

        $cols = ['order_id','product_id','product_name','quantity','unit_price','deal_applied','subtotal','sku'];
        if ($hasOverrideCols) {
            array_splice($cols, 5, 0, ['unit_price_original','price_override_reason']);
        }
        if ($hasPackCols) {
            $cols[] = 'pack_size';
        }
        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $stmtItem = $pdo->prepare('INSERT INTO order_items (' . implode(',', $cols) . ') VALUES (' . $placeholders . ')');

        foreach ($clean as $row) {
            $params = [
                $orderId, $row['product_id'], $row['product_name'], $row['quantity'], $row['unit_price'],
            ];
            if ($hasOverrideCols) {
                $params[] = $row['unit_price_original'];
                $params[] = $row['price_override_reason'];
            }
            $params[] = null; // deal_applied
            $params[] = $row['subtotal'];
            $params[] = $row['sku'];
            if ($hasPackCols) {
                $params[] = 1;
            }
            $stmtItem->execute($params);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();

        return ['ok' => false, 'errors' => ['Update failed: ' . $e->getMessage()]];
    }

    logOrderActivity($orderId, $adminId, 'edited', null, $orderNumber, 'Order edited');
    if ($oldStatus !== $status) {
        logOrderActivity($orderId, $adminId, 'status_change', $oldStatus, $status);
    }
    if ($oldPayment !== $payment) {
        logOrderActivity($orderId, $adminId, 'payment_update', $oldPayment, $payment);
    }

    return ['ok' => true, 'order_id' => $orderId, 'order_number' => $orderNumber];
}

/** Return reserved stock when order is cancelled (once). Safe if `stock_returned` column missing (no-op). */
function restoreOrderStock($orderId) {
    global $pdo;
    $orderId = (int) $orderId;
    try {
        $o = $pdo->prepare('SELECT stock_returned FROM orders WHERE id = ?');
        $o->execute([$orderId]);
        $row = $o->fetch();
        if (!$row || (int) $row['stock_returned'] === 1) {
            return;
        }
        $hasPack = order_items_has_pack_columns();
        $sel = $hasPack
            ? 'SELECT product_id, quantity, variant_id, pack_size FROM order_items WHERE order_id = ?'
            : 'SELECT product_id, quantity, variant_id FROM order_items WHERE order_id = ?';
        $items = $pdo->prepare($sel);
        $items->execute([$orderId]);
        foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $oi) {
            $q = (int) $oi['quantity'];
            $pid = (int) $oi['product_id'];
            $vid = (int) ($oi['variant_id'] ?? 0);
            $packSize = $hasPack ? max(1, (int) ($oi['pack_size'] ?? 1)) : 1;
            $baseUnits = $q * $packSize;
            if ($vid > 0) {
                try {
                    $pdo->prepare('UPDATE product_variants SET stock = stock + ? WHERE id = ?')->execute([$baseUnits, $vid]);
                } catch (Throwable $e) {
                }
            } else {
                $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')->execute([$baseUnits, $pid]);
            }
        }
        $pdo->prepare('UPDATE orders SET stock_returned = 1 WHERE id = ?')->execute([$orderId]);
    } catch (Throwable $e) {
        // e.g. column stock_returned not migrated yet
    }
}

/**
 * When un-cancelling an order, deduct stock again if it was previously returned.
 *
 * @return array{ok:bool, message?:string}
 */
function deductOrderStockForReactivate($orderId) {
    global $pdo;
    $orderId = (int) $orderId;
    try {
        $o = $pdo->prepare('SELECT stock_returned FROM orders WHERE id = ?');
        $o->execute([$orderId]);
        $row = $o->fetch();
        if (!$row || (int) $row['stock_returned'] === 0) {
            return ['ok' => true];
        }
        $hasPack = order_items_has_pack_columns();
        $sel = $hasPack
            ? 'SELECT product_id, quantity, product_name, variant_id, pack_size FROM order_items WHERE order_id = ?'
            : 'SELECT product_id, quantity, product_name, variant_id FROM order_items WHERE order_id = ?';
        $items = $pdo->prepare($sel);
        $items->execute([$orderId]);
        $pdo->beginTransaction();
        try {
            foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $oi) {
                $qty = (int) $oi['quantity'];
                $pid = (int) $oi['product_id'];
                $vid = (int) ($oi['variant_id'] ?? 0);
                $packSize = $hasPack ? max(1, (int) ($oi['pack_size'] ?? 1)) : 1;
                $baseUnits = $qty * $packSize;
                if ($vid > 0) {
                    $u = $pdo->prepare('UPDATE product_variants SET stock = stock - ? WHERE id = ? AND product_id = ? AND stock >= ? AND is_active = 1');
                    $u->execute([$baseUnits, $vid, $pid, $baseUnits]);
                } else {
                    $u = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ? AND is_active = 1');
                    $u->execute([$baseUnits, $pid, $baseUnits]);
                }
                if ($u->rowCount() !== 1) {
                    $pdo->rollBack();

                    return ['ok' => false, 'message' => 'Cannot re-activate: insufficient stock for ' . ($oi['product_name'] ?? 'item')];
                }
            }
            $pdo->prepare('UPDATE orders SET stock_returned = 0 WHERE id = ?')->execute([$orderId]);
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();

            return ['ok' => false, 'message' => $e->getMessage()];
        }
    } catch (Throwable $e) {
        return ['ok' => true];
    }

    return ['ok' => true];
}

// --- Coupon Functions ---

function validateCoupon($code, $cartTotal) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE code = ? AND is_active = 1");
    $stmt->execute([strtoupper(trim($code))]);
    $coupon = $stmt->fetch();

    if (!$coupon) return ['valid' => false, 'error' => 'coupon_invalid'];
    if ($coupon['start_date'] && date('Y-m-d') < $coupon['start_date']) return ['valid' => false, 'error' => 'coupon_not_started'];
    if ($coupon['end_date'] && date('Y-m-d') > $coupon['end_date']) return ['valid' => false, 'error' => 'coupon_expired'];
    if ($coupon['max_uses'] !== null && $coupon['used_count'] >= $coupon['max_uses']) return ['valid' => false, 'error' => 'coupon_used_up'];
    if ($cartTotal < $coupon['min_order']) return ['valid' => false, 'error' => 'coupon_min_order', 'min_order' => $coupon['min_order']];

    $discount = 0;
    if ($coupon['discount_type'] === 'percentage') {
        $discount = round($cartTotal * $coupon['discount_value'] / 100, 2);
    } else {
        $discount = min($coupon['discount_value'], $cartTotal);
    }

    return [
        'valid' => true,
        'coupon' => $coupon,
        'discount' => $discount,
        'label' => $coupon['discount_type'] === 'percentage'
            ? $coupon['discount_value'] . '%'
            : '฿' . number_format($coupon['discount_value'])
    ];
}

function applyCouponToSession($code) {
    $cartTotals = calculateCartTotals();
    $result = validateCoupon($code, $cartTotals['total']);
    if ($result['valid']) {
        $_SESSION['coupon_code'] = strtoupper(trim($code));
        $_SESSION['coupon_discount'] = $result['discount'];
    }
    return $result;
}

function removeCouponFromSession() {
    unset($_SESSION['coupon_code'], $_SESSION['coupon_discount']);
}

function getSessionCoupon() {
    if (empty($_SESSION['coupon_code'])) return null;
    $cartTotals = calculateCartTotals();
    $result = validateCoupon($_SESSION['coupon_code'], $cartTotals['total']);
    if (!$result['valid']) {
        removeCouponFromSession();
        return null;
    }
    $_SESSION['coupon_discount'] = $result['discount'];
    return $result;
}

function incrementCouponUsage($code) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?");
    $stmt->execute([strtoupper(trim($code))]);
}

function getAvailableCoupons() {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    global $pdo;
    $cache = $pdo->query("SELECT * FROM coupons WHERE is_active = 1
        AND (start_date IS NULL OR start_date <= CURDATE())
        AND (end_date IS NULL OR end_date >= CURDATE())
        AND (max_uses IS NULL OR used_count < max_uses)
        ORDER BY discount_value DESC")->fetchAll();

    return $cache;
}

// --- Shipping Functions ---

function getShippingZones() {
    global $pdo;
    return $pdo->query("SELECT * FROM shipping_zones WHERE is_active = 1 ORDER BY base_rate")->fetchAll();
}

function calculateShipping($zoneId, $weightGrams) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM shipping_zones WHERE id = ?");
    $stmt->execute([$zoneId]);
    $zone = $stmt->fetch();
    if (!$zone) return 0;

    $weightKg = max(0.5, ceil($weightGrams / 1000 * 2) / 2);
    return $zone['base_rate'] + ($weightKg * $zone['per_kg_rate']);
}

// --- Wholesale Functions ---

function getWholesaleTiers() {
    return [
        ['min' => 50, 'max' => 99, 'discount' => 10, 'label' => '50-99 pcs'],
        ['min' => 100, 'max' => 499, 'discount' => 20, 'label' => '100-499 pcs'],
        ['min' => 500, 'max' => 999, 'discount' => 30, 'label' => '500-999 pcs'],
        ['min' => 1000, 'max' => null, 'discount' => 40, 'label' => '1,000+ pcs'],
    ];
}

function getWholesaleDiscount($qty) {
    $tiers = getWholesaleTiers();
    foreach (array_reverse($tiers) as $tier) {
        if ($qty >= $tier['min']) return $tier['discount'];
    }
    return 0;
}

// --- Auth & international order helpers ---

function auth_safe_redirect_path(string $path): string {
    $path = trim($path);
    if ($path === '' || str_contains($path, '://') || str_starts_with($path, '//') || str_contains($path, '..')) {
        return 'account.php';
    }
    $path = ltrim(str_replace('\\', '/', $path), '/');
    if (!preg_match('#^[a-z0-9_./-]+\.php$#i', $path)) {
        return 'account.php';
    }

    return $path;
}

function auth_redirect_url(string $path): string {
    return rtrim(baseUrl(), '/') . '/' . auth_safe_redirect_path($path);
}

function customers_ensure_contact_columns(): bool {
    global $pdo;
    try {
        $st = $pdo->query("SHOW COLUMNS FROM `customers` LIKE 'preferred_contact'");
        if (!$st || !$st->fetch()) {
            $pdo->exec("ALTER TABLE `customers` ADD COLUMN `preferred_contact` VARCHAR(20) NULL DEFAULT 'email' COMMENT 'email|whatsapp|line' AFTER `phone`");
        }

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function order_is_international(string $country): bool {
    $c = strtolower(trim($country));
    if ($c === '') {
        return false;
    }

    return !in_array($c, ['thailand', 'th', 'ไทย', 'ประเทศไทย'], true);
}

function order_delivery_type_options(): array {
    return [
        'home' => [
            'label' => 'Home / Address in Thailand',
            'subtitle' => 'Domestic delivery — QR, bank transfer, COD',
            'icon' => 'fas fa-home',
        ],
        'hotel' => [
            'label' => 'Hotel in Thailand',
            'subtitle' => 'Deliver to your hotel — QR or bank transfer',
            'icon' => 'fas fa-hotel',
        ],
        'international' => [
            'label' => 'Ship internationally',
            'subtitle' => 'Outside Thailand — team will send quote & payment details',
            'icon' => 'fas fa-globe-americas',
        ],
    ];
}

function order_normalize_delivery_type(?string $value): string {
    $value = strtolower(trim((string) $value));

    return array_key_exists($value, order_delivery_type_options()) ? $value : 'home';
}

function order_default_delivery_type(string $country): string {
    return order_is_international($country) ? 'international' : 'home';
}

function order_uses_international_flow(string $country, string $deliveryType): bool {
    if ($deliveryType === 'international') {
        return true;
    }

    return order_is_international($country);
}

function order_delivery_type_label(string $type): string {
    $opts = order_delivery_type_options();

    return $opts[$type]['label'] ?? ucfirst($type);
}

/** @param list<array<string, mixed>> $zones */
function order_shipping_zones_for_delivery(string $deliveryType, array $zones): array {
    if ($deliveryType === 'international') {
        $filtered = array_values(array_filter($zones, static function ($z) {
            $name = strtolower((string) ($z['zone_name'] ?? ''));
            $countries = strtolower((string) ($z['countries'] ?? ''));

            return !str_contains($name, 'thailand') && !str_contains($countries, 'thailand');
        }));

        return $filtered !== [] ? $filtered : $zones;
    }

    $filtered = array_values(array_filter($zones, static function ($z) {
        $name = strtolower((string) ($z['zone_name'] ?? ''));
        $countries = strtolower((string) ($z['countries'] ?? ''));

        return str_contains($name, 'thailand') || str_contains($countries, 'thailand');
    }));

    return $filtered !== [] ? $filtered : $zones;
}

/** @param array<string, array{enabled:bool,label:string,subtitle:string,icon:string,box:string,color:string}> $options */
function order_payment_options_for_checkout(string $country, string $deliveryType, array $options): array {
    if (order_uses_international_flow($country, $deliveryType)) {
        return order_payment_options_for_country($country, $options);
    }

    if ($deliveryType === 'hotel') {
        if (isset($options['cod'])) {
            $options['cod']['enabled'] = false;
        }
        if (isset($options['qr_code'])) {
            $options['qr_code']['subtitle'] = 'PromptPay — pay before hotel delivery';
        }
        if (isset($options['bank_transfer'])) {
            $options['bank_transfer']['subtitle'] = 'Pay before we deliver to your hotel';
        }
    }

    return array_filter($options, static fn ($opt) => !empty($opt['enabled']));
}

function order_get_delivery_type(array $order): string {
    if (isset($order['delivery_type']) && trim((string) $order['delivery_type']) !== '') {
        return order_normalize_delivery_type($order['delivery_type']);
    }
    $notes = (string) ($order['notes'] ?? '');
    if (str_contains($notes, '[HOTEL]')) {
        return 'hotel';
    }
    if (str_contains($notes, '[INTL]')) {
        return 'international';
    }

    return order_default_delivery_type((string) ($order['shipping_country'] ?? ''));
}

function order_is_international_order(array $order): bool {
    return order_uses_international_flow(
        (string) ($order['shipping_country'] ?? ''),
        order_get_delivery_type($order)
    );
}

function orders_has_delivery_columns(): bool {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    global $pdo;
    try {
        $st = $pdo->query("SHOW COLUMNS FROM orders LIKE 'delivery_type'");
        $cached = (bool) $st->fetchColumn();
    } catch (Throwable $e) {
        $cached = false;
    }

    return $cached;
}

function orders_ensure_delivery_columns(): bool {
    global $pdo;
    try {
        $st = $pdo->query("SHOW COLUMNS FROM orders LIKE 'delivery_type'");
        if (!$st || !$st->fetch()) {
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `delivery_type` VARCHAR(20) NULL DEFAULT 'home' AFTER `shipping_country`");
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `hotel_name` VARCHAR(255) NULL AFTER `delivery_type`");
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `hotel_check_in` DATE NULL AFTER `hotel_name`");
            $pdo->exec("ALTER TABLE `orders` ADD COLUMN `hotel_room` VARCHAR(50) NULL AFTER `hotel_check_in`");
        }

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function order_preferred_contact_options(): array {
    return [
        'email' => 'Email',
        'whatsapp' => 'WhatsApp',
        'line' => 'LINE',
    ];
}

function order_normalize_preferred_contact(?string $value): string {
    $value = strtolower(trim((string) $value));

    return array_key_exists($value, order_preferred_contact_options()) ? $value : 'email';
}

/** @param array<string, array{enabled:bool,label:string,subtitle:string,icon:string,box:string,color:string}> $options */
function order_payment_options_for_country(string $country, array $options): array {
    if (!order_is_international($country)) {
        return $options;
    }

    $options['pending_contact'] = [
        'enabled' => true,
        'label' => 'Awaiting confirmation',
        'subtitle' => 'Our team will contact you with shipping & payment details',
        'icon' => 'fas fa-envelope-open-text',
        'box' => 'bg-amber-100',
        'color' => 'text-amber-700',
    ];

    foreach (['cod', 'qr_code', 'credit_card'] as $hide) {
        if (isset($options[$hide])) {
            $options[$hide]['enabled'] = false;
        }
    }

    if (isset($options['bank_transfer'])) {
        $options['bank_transfer']['subtitle'] = 'We will send international payment instructions';
    }

    return array_filter($options, static fn ($opt) => !empty($opt['enabled']));
}

function order_whatsapp_href(string $phone): string {
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        $digits = '66' . substr($digits, 1);
    }

    return 'https://wa.me/' . $digits;
}

function order_mailto_href(string $email, string $orderNumber): string {
    $subject = rawurlencode('Your order ' . $orderNumber . ' — 100 Baht Shop');

    return 'mailto:' . rawurlencode(trim($email)) . '?subject=' . $subject;
}

function customers_has_preferred_contact_column(): bool {
    global $pdo;
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    customers_ensure_contact_columns();
    try {
        $st = $pdo->query("SHOW COLUMNS FROM `customers` LIKE 'preferred_contact'");
        $cached = $st && (bool) $st->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $cached = false;
    }

    return $cached;
}

/** @return array<string, mixed>|null */
function orders_fetch_for_admin_view(int $orderId): ?array {
    global $pdo;
    $prefCol = customers_has_preferred_contact_column() ? ', c.preferred_contact' : '';
    $sql = "SELECT o.*, c.first_name, c.last_name, c.phone AS cust_phone{$prefCol}
            FROM orders o
            LEFT JOIN customers c ON o.customer_id = c.id
            WHERE o.id = ?";
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $stmt = $pdo->prepare('SELECT o.*, c.first_name, c.last_name, c.phone AS cust_phone
            FROM orders o
            LEFT JOIN customers c ON o.customer_id = c.id
            WHERE o.id = ?');
        $stmt->execute([$orderId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$row) {
        return null;
    }
    if (!array_key_exists('preferred_contact', $row)) {
        $row['preferred_contact'] = null;
    }

    return $row;
}

function order_emails_ensure_table(): bool {
    global $pdo;
    try {
        $pdo->query('SELECT 1 FROM order_email_log LIMIT 1');

        return true;
    } catch (Throwable $e) {
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS `order_email_log` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `order_id` INT UNSIGNED NOT NULL,
                `admin_id` INT UNSIGNED NULL DEFAULT NULL,
                `template_key` VARCHAR(50) NULL DEFAULT NULL,
                `recipient_email` VARCHAR(255) NOT NULL,
                `subject` VARCHAR(255) NOT NULL,
                `body_html` MEDIUMTEXT NOT NULL,
                `status` ENUM('sent','failed') NOT NULL DEFAULT 'sent',
                `error_message` VARCHAR(500) NULL DEFAULT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_order_email_log_order` (`order_id`),
                KEY `idx_order_email_log_created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            return true;
        } catch (Throwable $e2) {
            return false;
        }
    }
}

/** @return list<array<string, mixed>> */
function get_order_email_log(int $orderId, int $limit = 20): array {
    global $pdo;
    if (!order_emails_ensure_table()) {
        return [];
    }
    $limit = max(1, min(50, $limit));
    try {
        $st = $pdo->prepare("SELECT l.*, a.name AS admin_name FROM order_email_log l
            LEFT JOIN admin_users a ON l.admin_id = a.id
            WHERE l.order_id = ? ORDER BY l.created_at DESC LIMIT {$limit}");
        $st->execute([$orderId]);

        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }
}

function order_email_count_today(int $orderId): int {
    global $pdo;
    if (!order_emails_ensure_table()) {
        return 0;
    }
    $st = $pdo->prepare("SELECT COUNT(*) FROM order_email_log WHERE order_id = ? AND created_at >= CURDATE()");
    $st->execute([$orderId]);

    return (int) $st->fetchColumn();
}

function registerCustomer($data) {
    global $pdo;
    customers_ensure_contact_columns();
    $hash = password_hash($data['password'], PASSWORD_DEFAULT);
    $preferred = order_normalize_preferred_contact($data['preferred_contact'] ?? 'email');
    try {
        $stmt = $pdo->prepare('INSERT INTO customers (first_name, last_name, email, password, phone, preferred_contact, country) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([
            $data['first_name'],
            $data['last_name'],
            $data['email'],
            $hash,
            $data['phone'] ?? '',
            $preferred,
            $data['country'] ?? '',
        ]);

        return ['success' => true, 'id' => $pdo->lastInsertId()];
    } catch (PDOException $e) {
        if ((int) $e->getCode() === 23000) {
            return ['success' => false, 'error' => 'Email already registered'];
        }

        return ['success' => false, 'error' => 'Registration failed'];
    }
}

function loginCustomer($email, $password) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $customer = $stmt->fetch();
    if ($customer && password_verify($password, $customer['password'])) {
        $_SESSION['customer_id'] = $customer['id'];
        $_SESSION['customer_name'] = $customer['first_name'] . ' ' . $customer['last_name'];
        $_SESSION['customer_email'] = $customer['email'];
        return true;
    }
    return false;
}

function isLoggedIn() {
    return isset($_SESSION['customer_id']);
}

function getCustomer() {
    if (!isLoggedIn()) return null;
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$_SESSION['customer_id']]);
    return $stmt->fetch();
}

function getCustomerOrders() {
    if (!isLoggedIn()) return [];
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? OR customer_email = ? ORDER BY created_at DESC");
    $stmt->execute([$_SESSION['customer_id'], $_SESSION['customer_email']]);
    return $stmt->fetchAll();
}

function getOrderByNumber($orderNumber) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
    $stmt->execute([$orderNumber]);
    return $stmt->fetch();
}

function getOrderItems($orderId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

function payment_gateway_enabled(): bool {
    return setting('payment_gateway_enabled', '0') === '1';
}

function payment_gateway_provider(): string {
    $provider = strtolower(trim(setting('payment_gateway_provider', 'kbank')));
    return in_array($provider, ['kbank', 'ttb'], true) ? $provider : 'kbank';
}

function payment_gateway_mode(): string {
    $mode = strtolower(trim(setting('payment_gateway_mode', 'sandbox')));
    return $mode === 'production' ? 'production' : 'sandbox';
}

/** @param array<string,mixed> $payload */
function payment_json_payload(array $payload): string {
    return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
}

/**
 * @param array<string,mixed> $order
 * @return array<string,mixed>|null
 */
function create_payment_transaction(array $order, string $provider, string $method = 'gateway'): ?array {
    global $pdo;
    $provider = strtolower(trim($provider));
    $nowRef = 'PG-' . strtoupper($provider !== '' ? $provider : 'GW') . '-' . date('YmdHis') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
    $payload = [
        'foundation_only' => true,
        'provider' => $provider,
        'mode' => payment_gateway_mode(),
        'order_number' => $order['order_number'] ?? '',
        'created_by' => 'checkout',
    ];
    $stmt = $pdo->prepare('INSERT INTO payment_transactions
        (order_id, order_number, provider, payment_method, amount, currency, status, gateway_reference, request_payload)
        VALUES (?,?,?,?,?,?,?,?,?)');
    $stmt->execute([
        (int) ($order['id'] ?? 0),
        (string) ($order['order_number'] ?? ''),
        $provider,
        $method,
        (float) ($order['total'] ?? 0),
        'THB',
        'created',
        $nowRef,
        payment_json_payload($payload),
    ]);

    return get_payment_transaction_by_id((int) $pdo->lastInsertId());
}

/** @return array<string,mixed>|null */
function get_payment_transaction_by_id(int $id): ?array {
    global $pdo;
    try {
        $stmt = $pdo->prepare('SELECT * FROM payment_transactions WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/** @return array<string,mixed>|null */
function get_payment_transaction_by_order($orderIdOrNumber): ?array {
    global $pdo;
    try {
        if (is_numeric($orderIdOrNumber)) {
            $stmt = $pdo->prepare('SELECT * FROM payment_transactions WHERE order_id = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([(int) $orderIdOrNumber]);
        } else {
            $stmt = $pdo->prepare('SELECT * FROM payment_transactions WHERE order_number = ? ORDER BY id DESC LIMIT 1');
            $stmt->execute([(string) $orderIdOrNumber]);
        }
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable $e) {
        return null;
    }
}

/** @param array<string,mixed> $fields */
function update_payment_transaction_status(int $transactionId, string $status, array $fields = []): bool {
    global $pdo;
    $allowed = ['created', 'pending', 'paid', 'failed', 'cancelled', 'expired'];
    if (!in_array($status, $allowed, true)) {
        $status = 'pending';
    }
    $sets = ['status = ?'];
    $params = [$status];
    foreach (['gateway_transaction_id', 'response_payload', 'callback_payload'] as $col) {
        if (array_key_exists($col, $fields)) {
            $sets[] = $col . ' = ?';
            $params[] = is_array($fields[$col]) ? payment_json_payload($fields[$col]) : $fields[$col];
        }
    }
    if ($status === 'paid') {
        $sets[] = 'paid_at = COALESCE(paid_at, NOW())';
    }
    $params[] = $transactionId;
    $stmt = $pdo->prepare('UPDATE payment_transactions SET ' . implode(', ', $sets) . ' WHERE id = ?');
    return $stmt->execute($params);
}

/** @param array<string,mixed> $payload @param array<string,string> $headers */
function log_payment_callback(?int $transactionId, string $provider, array $payload, array $headers, string $status = 'received', string $message = ''): int {
    global $pdo;
    $stmt = $pdo->prepare('INSERT INTO payment_callback_logs
        (transaction_id, provider, event_type, headers_json, payload, signature_valid, processing_status, processing_message)
        VALUES (?,?,?,?,?,?,?,?)');
    $stmt->execute([
        $transactionId,
        strtolower(trim($provider)),
        (string) ($payload['event_type'] ?? $payload['event'] ?? ''),
        payment_json_payload($headers),
        payment_json_payload($payload),
        null,
        $status,
        $message,
    ]);

    return (int) $pdo->lastInsertId();
}

function logoutCustomer() {
    unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email']);
}

function getActiveBannersGrouped(): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }

    global $pdo;
    try {
        $rows = $pdo->query(
            "SELECT * FROM banners
             WHERE is_active = 1
               AND (start_date IS NULL OR start_date <= CURDATE())
               AND (end_date IS NULL OR end_date >= CURDATE())
             ORDER BY position, sort_order"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $cache = [];

        return $cache;
    }

    $grouped = [];
    foreach ($rows as $b) {
        if (!empty($b['image_url'])) {
            $b['image_url'] = storefront_asset_src($b['image_url']);
        }
        $pos = (string) ($b['position'] ?? 'hero');
        $grouped[$pos][] = $b;
    }

    $cache = $grouped;

    return $cache;
}

function getActiveBanners($position = 'hero') {
    $grouped = getActiveBannersGrouped();

    return $grouped[$position] ?? [];
}

// --- CMS posts (news / PR / SEO) — requires `posts` table (see database_posts.sql) ---

/** Whether the `posts` table exists (migration may not have been run). */
function posts_table_exists(): bool {
    global $pdo;
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $pdo->query('SELECT 1 FROM posts LIMIT 1');
        $cache = true;
    } catch (Throwable $e) {
        $cache = false;
    }

    return $cache;
}

/** Whether `posts.nearby_store_slugs` exists (migration `database_posts_nearby_stores.sql` may not have been run). */
function posts_nearby_store_slugs_column_exists(bool $refresh = false): bool {
    global $pdo;
    static $cache = null;
    if ($refresh) {
        $cache = null;
    }
    if ($cache !== null) {
        return $cache;
    }
    if (!posts_table_exists()) {
        $cache = false;

        return $cache;
    }
    try {
        $st = $pdo->query("SHOW COLUMNS FROM `posts` LIKE 'nearby_store_slugs'");
        $cache = $st && $st->fetch(PDO::FETCH_ASSOC) !== false;
    } catch (Throwable $e) {
        $cache = false;
    }

    return $cache;
}

/**
 * Ensure `posts.nearby_store_slugs` exists (ALTER once). Returns false only if table missing or ALTER failed.
 */
function posts_ensure_nearby_store_slugs_column(): bool {
    global $pdo;
    if (!posts_table_exists()) {
        return false;
    }
    if (posts_nearby_store_slugs_column_exists()) {
        return true;
    }
    try {
        $pdo->exec("ALTER TABLE `posts` ADD COLUMN `nearby_store_slugs` TEXT NULL COMMENT 'JSON array of store_locations.slug (display order)' AFTER `featured_image`");
    } catch (Throwable $e) {
        // Duplicate column / incompatible schema — re-check
    }

    return posts_nearby_store_slugs_column_exists(true);
}

/**
 * Localized field from a post row (title, excerpt, body) with fallback en → th → cn.
 *
 * @param 'title'|'excerpt'|'body' $field
 */
function post_localized_field(array $post, string $field, ?string $lang = null): string {
    if (!function_exists('currentLang')) {
        require_once __DIR__ . '/lang.php';
    }
    $lang = $lang ?? currentLang();
    $try = [$lang, 'en', 'th', 'cn'];
    $try = array_unique($try);
    foreach ($try as $lc) {
        $k = $field . '_' . $lc;
        if (!empty($post[$k]) && trim((string) $post[$k]) !== '') {
            return (string) $post[$k];
        }
    }

    return '';
}

/** Sanitize HTML body for storage/display (admin input). */
function sanitize_post_html(?string $html): string {
    $html = (string) $html;
    if ($html === '') {
        return '';
    }
    $autoload = dirname(__DIR__) . '/vendor/autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
    }
    if (class_exists('HTMLPurifier')) {
        $config = HTMLPurifier_Config::createDefault();
        $purifier = new HTMLPurifier($config);

        return $purifier->purify($html);
    }

    return htmlspecialchars(strip_tags($html), ENT_QUOTES, 'UTF-8');
}

/**
 * @return list<array<string,mixed>>
 */
function getPublishedPosts(?string $type = null, int $limit = 50, int $offset = 0): array {
    global $pdo;
    if (!posts_table_exists()) {
        return [];
    }
    $limit = max(1, min(200, $limit));
    $offset = max(0, $offset);
    $sql = "SELECT * FROM posts WHERE status = 'published' AND (published_at IS NULL OR published_at <= NOW())";
    $params = [];
    if ($type !== null && $type !== '') {
        $sql .= ' AND type = ?';
        $params[] = $type;
    }
    $sql .= ' ORDER BY COALESCE(published_at, created_at) DESC, id DESC LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    $st = $pdo->prepare($sql);
    $st->execute($params);

    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** @return array<string,mixed>|null */
function getPostBySlugPublished(string $slug): ?array {
    global $pdo;
    if (!posts_table_exists()) {
        return null;
    }
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }
    $st = $pdo->prepare("SELECT * FROM posts WHERE slug = ? AND status = 'published' AND (published_at IS NULL OR published_at <= NOW()) LIMIT 1");
    $st->execute([$slug]);
    $r = $st->fetch(PDO::FETCH_ASSOC);

    return $r ?: null;
}

/**
 * Decode `posts.nearby_store_slugs` JSON into a list of store slugs.
 *
 * @return list<string>
 */
function post_nearby_store_slugs_from_json($raw): array {
    if ($raw === null || $raw === '') {
        return [];
    }
    // MySQL JSON columns (or some PDO setups) may return an array already — do not cast to string.
    if (is_array($raw)) {
        $decoded = $raw;
    } else {
        $s = trim((string) $raw);
        if (str_starts_with($s, "\xEF\xBB\xBF")) {
            $s = substr($s, 3);
        }
        if ($s === '') {
            return [];
        }
        $decoded = json_decode($s, true);
        if (!is_array($decoded)) {
            return [];
        }
    }
    $out = [];
    foreach ($decoded as $item) {
        if (is_string($item) && ($t = trim($item)) !== '') {
            $out[] = $t;
        } elseif (is_int($item) || is_float($item)) {
            $t = trim((string) $item);
            if ($t !== '') {
                $out[] = $t;
            }
        }
    }

    return array_values(array_unique($out));
}

/**
 * Order selected slugs by each store's sort_order / id (same as locations list).
 *
 * @param list<string> $slugs
 * @param list<array<string,mixed>> $activeLocations from getActiveStoreLocations()
 * @return list<string>
 */
function post_sort_nearby_store_slugs_by_location_order(array $slugs, array $activeLocations): array {
    $order = [];
    foreach ($activeLocations as $row) {
        $slug = trim((string) ($row['slug'] ?? ''));
        if ($slug === '') {
            continue;
        }
        $order[$slug] = [(int) ($row['sort_order'] ?? 0), (int) ($row['id'] ?? 0)];
    }
    $slugs = array_values(array_unique(array_filter(array_map('trim', $slugs))));
    usort($slugs, static function ($a, $b) use ($order): int {
        $oa = $order[$a] ?? [PHP_INT_MAX, 0];
        $ob = $order[$b] ?? [PHP_INT_MAX, 0];
        if ($oa[0] !== $ob[0]) {
            return $oa[0] <=> $ob[0];
        }

        return $oa[1] <=> $ob[1];
    });

    return $slugs;
}

/**
 * Active store rows for given slugs, in the same order as $slugs.
 *
 * @param list<string> $slugs
 * @return list<array<string,mixed>>
 */
function getPublishedStoreLocationsBySlugsOrdered(array $slugs): array {
    global $pdo;
    if (!store_locations_table_exists() || $slugs === []) {
        return [];
    }
    $slugs = array_values(array_unique(array_filter(array_map('trim', $slugs))));
    if ($slugs === []) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($slugs), '?'));
    $sql = 'SELECT * FROM store_locations WHERE is_active = 1 AND slug IN (' . $placeholders . ')';
    $st = $pdo->prepare($sql);
    $st->execute($slugs);
    // Case-insensitive map: PHP array keys are case-sensitive; DB collation may still differ from JSON bytes.
    $bySlugLower = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $sk = trim((string) ($row['slug'] ?? ''));
        if ($sk !== '') {
            $bySlugLower[strtolower($sk)] = $row;
        }
    }
    $out = [];
    foreach ($slugs as $s) {
        $k = strtolower(trim($s));
        if ($k !== '' && isset($bySlugLower[$k])) {
            $out[] = $bySlugLower[$k];
        }
    }

    return $out;
}

/** URL-safe slug; if title has no Latin letters, uses post-xxxx prefix. */
function admin_slug_from_title(string $title): string {
    $title = trim($title);
    $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $title);
    if ($ascii !== false) {
        $title = $ascii;
    }
    $s = strtolower($title);
    $s = preg_replace('/[^a-z0-9\s-]+/', '', $s);
    $s = preg_replace('/\s+/', '-', $s);
    $s = preg_replace('/-+/', '-', $s);
    $s = trim($s, '-');
    if ($s === '') {
        $s = 'post-' . bin2hex(random_bytes(4));
    }

    return substr($s, 0, 200);
}

/** Ensure `slug` is unique in `posts` (appends -2, -3, …). */
function admin_post_unique_slug(string $slug, ?int $excludeId = null): string {
    global $pdo;
    $slug = trim($slug);
    if ($slug === '') {
        $slug = 'post-' . bin2hex(random_bytes(4));
    }
    $base = substr($slug, 0, 200);
    $n = 0;
    do {
        $try = $n === 0 ? $base : $base . '-' . $n;
        $sql = 'SELECT id FROM posts WHERE slug = ?';
        $params = [$try];
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $st = $pdo->prepare($sql);
        $st->execute($params);
        if (!$st->fetch()) {
            return $try;
        }
        $n++;
    } while ($n < 1000);

    return $base . '-' . bin2hex(random_bytes(3));
}

// --- Store locations (Our Stores) — requires `store_locations` (see database_store_locations.sql) ---

function store_locations_table_exists(): bool {
    global $pdo;
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $pdo->query('SELECT 1 FROM store_locations LIMIT 1');
        $cache = true;
    } catch (Throwable $e) {
        $cache = false;
    }

    return $cache;
}

/** @return list<string> Fallback when `store_location_provinces` is missing or empty */
function store_location_province_keys_fallback(): array {
    return ['bangkok', 'chiang_mai', 'phuket', 'pattaya', 'hua_hin', 'krabi', 'nong_khai', 'trang', 'other'];
}

function store_location_provinces_table_exists(): bool {
    global $pdo;
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $pdo->query('SELECT 1 FROM store_location_provinces LIMIT 1');
        $cache = true;
    } catch (Throwable $e) {
        $cache = false;
    }

    return $cache;
}

/**
 * All province slugs in sort order (validation, admin dropdown for `province_key`).
 *
 * @return list<string>
 */
function store_location_province_keys(): array {
    global $pdo;
    if (!store_location_provinces_table_exists()) {
        return store_location_province_keys_fallback();
    }
    try {
        $st = $pdo->query('SELECT slug FROM store_location_provinces ORDER BY sort_order ASC, id ASC');
        $rows = $st ? $st->fetchAll(PDO::FETCH_COLUMN) : [];
        if (!empty($rows)) {
            return array_map('strval', $rows);
        }
    } catch (Throwable $e) {
    }

    return store_location_province_keys_fallback();
}

/**
 * Active provinces for storefront filter sidebar.
 *
 * @return list<array<string,mixed>>
 */
function getStoreLocationProvincesForFilter(): array {
    global $pdo;
    if (!store_location_provinces_table_exists()) {
        return [];
    }
    try {
        $st = $pdo->query('SELECT slug, name_en, name_th, name_cn FROM store_location_provinces WHERE is_active = 1 ORDER BY sort_order ASC, id ASC');

        return $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Sidebar nav items: first row is "all" (empty slug).
 *
 * @return list<array{slug:string,label:string}>
 */
function getStoreLocationProvinceNavItems(): array {
    if (!function_exists('t')) {
        require_once __DIR__ . '/lang.php';
    }
    $out = [['slug' => '', 'label' => t('loc_province_all')]];
    $rows = getStoreLocationProvincesForFilter();
    if (!empty($rows)) {
        foreach ($rows as $r) {
            $out[] = ['slug' => (string) ($r['slug'] ?? ''), 'label' => location_localized_field($r, 'name')];
        }

        return $out;
    }
    foreach (store_location_province_keys_fallback() as $k) {
        $out[] = ['slug' => $k, 'label' => t('loc_province_' . $k)];
    }

    return $out;
}

/** Localized label for a `province_key` / slug (DB first, then lang keys). */
function store_location_province_label(string $slug): string {
    $slug = trim($slug);
    if ($slug === '') {
        $slug = 'other';
    }
    if (!function_exists('currentLang')) {
        require_once __DIR__ . '/lang.php';
    }
    global $pdo;
    if (store_location_provinces_table_exists()) {
        try {
            $st = $pdo->prepare('SELECT name_en, name_th, name_cn FROM store_location_provinces WHERE slug = ? LIMIT 1');
            $st->execute([$slug]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return location_localized_field($row, 'name');
            }
        } catch (Throwable $e) {
        }
    }

    if (!function_exists('t')) {
        require_once __DIR__ . '/lang.php';
    }

    return t('loc_province_' . $slug);
}

/** English label + slug for admin dropdowns (avoids needing storefront `t()` in admin). */
function admin_store_location_province_option_label(string $slug): string {
    global $pdo;
    $slug = trim($slug);
    if ($slug === '') {
        return '';
    }
    if (store_location_provinces_table_exists()) {
        try {
            $st = $pdo->prepare('SELECT slug, name_en FROM store_location_provinces WHERE slug = ? LIMIT 1');
            $st->execute([$slug]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $ne = trim((string) ($row['name_en'] ?? ''));

                return $ne !== '' ? $ne . ' (' . $row['slug'] . ')' : (string) $row['slug'];
            }
        } catch (Throwable $e) {
        }
    }

    return $slug;
}

/**
 * @param 'name'|'address'|'directions'|'body' $field
 */
function location_localized_field(array $row, string $field, ?string $lang = null): string {
    if (!function_exists('currentLang')) {
        require_once __DIR__ . '/lang.php';
    }
    $lang = $lang ?? currentLang();
    $try = [$lang, 'en', 'th', 'cn'];
    $try = array_unique($try);
    foreach ($try as $lc) {
        $k = $field . '_' . $lc;
        if (!empty($row[$k]) && trim((string) $row[$k]) !== '') {
            return (string) $row[$k];
        }
    }

    return '';
}

/**
 * Generic per-field multilingual resolver for any CMS row.
 *
 * Tries `{$field}_{currentLang}`, then falls through en/th/cn, and finally
 * returns the legacy column value (e.g. `$row['name']`). This lets admin
 * tables grow multilingual columns incrementally without breaking rows
 * where only the legacy single-language value is filled in.
 *
 * Example:
 *   echo e(localized_field($product, 'name'));
 *   echo nl2br(e(localized_field($product, 'description'))); // includes legacy `description` when *_lang empty
 *   // Public product page text: use product_description_for_storefront() to never expose legacy/ERP `description`
 *
 * @param array<string,mixed> $row       DB row as associative array
 * @param string              $field     Base field name (e.g. 'name', 'description', 'title')
 * @param string|null         $lang      Force a specific lang (en|th|cn); defaults to currentLang()
 * @param string|null         $legacyCol Legacy column name if different from $field (e.g. 'title')
 */
function localized_field(array $row, string $field, ?string $lang = null, ?string $legacyCol = null): string {
    if (!function_exists('currentLang')) {
        require_once __DIR__ . '/lang.php';
    }
    $lang = $lang ?? currentLang();
    $try = array_unique([$lang, 'en', 'th', 'cn']);
    foreach ($try as $lc) {
        $k = $field . '_' . $lc;
        if (isset($row[$k]) && trim((string) $row[$k]) !== '') {
            return (string) $row[$k];
        }
    }
    $legacyCol = $legacyCol ?? $field;
    if (isset($row[$legacyCol]) && trim((string) $row[$legacyCol]) !== '') {
        return (string) $row[$legacyCol];
    }

    return '';
}

/**
 * Product description for the storefront: only `description_en` / `description_th` / `description_cn`
 * (current language first, then en → th → cn). Never uses the legacy `description` column,
 * which is often internal/ERP data.
 */
function product_description_for_storefront(array $row, ?string $lang = null): string {
    if (!function_exists('currentLang')) {
        require_once __DIR__ . '/lang.php';
    }
    $lang = $lang ?? currentLang();
    $try = array_unique([$lang, 'en', 'th', 'cn']);
    foreach ($try as $lc) {
        $k = 'description_' . $lc;
        if (isset($row[$k]) && trim((string) $row[$k]) !== '') {
            return (string) $row[$k];
        }
    }

    return '';
}

/** @return list<string> */
function store_location_gallery_urls(?string $galleryJson): array {
    $a = json_decode((string) ($galleryJson ?? ''), true);
    if (!is_array($a)) {
        return [];
    }
    $out = [];
    foreach ($a as $v) {
        $s = trim((string) $v);
        if ($s !== '') {
            $out[] = $s;
        }
    }

    return $out;
}

/**
 * @return list<array<string,mixed>>
 */
function getActiveStoreLocations(?string $provinceKey = null): array {
    global $pdo;
    if (!store_locations_table_exists()) {
        return [];
    }
    $sql = 'SELECT * FROM store_locations WHERE is_active = 1';
    $params = [];
    if ($provinceKey !== null && $provinceKey !== '') {
        $sql .= ' AND province_key = ?';
        $params[] = $provinceKey;
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';
    $st = $pdo->prepare($sql);
    $st->execute($params);

    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** @return array<string,mixed>|null */
function getStoreLocationBySlugPublished(string $slug): ?array {
    global $pdo;
    if (!store_locations_table_exists()) {
        return null;
    }
    $slug = trim($slug);
    if ($slug === '') {
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM store_locations WHERE slug = ? AND is_active = 1 LIMIT 1');
    $st->execute([$slug]);
    $r = $st->fetch(PDO::FETCH_ASSOC);

    return $r ?: null;
}

/** Google Maps JavaScript API key for storefront (browser). */
function storefront_google_maps_api_key(): string {
    return trim((string) setting('google_maps_browser_key', ''));
}

/** Extract src URL from pasted iframe HTML or return trimmed URL. */
function admin_parse_google_maps_embed_input(string $raw): string {
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    if (preg_match('#\bsrc\s*=\s*["\']([^"\']+)#i', $raw, $m)) {
        return trim(html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    return $raw;
}

/** Allow only https Google Maps embed / maps URLs (defense in depth). */
function storefront_google_maps_embed_src_is_allowed(string $url): bool {
    $url = trim($url);
    if ($url === '' || strlen($url) > 8192) {
        return false;
    }
    if (!preg_match('#^https://#i', $url)) {
        return false;
    }
    if (stripos($url, '/maps') === false) {
        return false;
    }
    $host = parse_url($url, PHP_URL_HOST);
    if ($host === false || $host === null || $host === '') {
        return false;
    }
    $host = strtolower($host);

    return (bool) preg_match('/(^|\.)google\.(com|co\.th|com\.hk|co\.jp)$/i', $host)
        || $host === 'maps.google.com';
}

/**
 * Try to read latitude/longitude embedded in a Google Maps share/embed URL (pb= protobuf text often contains !3d / !4d).
 *
 * @return array{lat: float, lng: float}|null
 */
function admin_extract_lat_lng_from_google_maps_embed(string $url): ?array {
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    $s = rawurldecode($url);
    if ($s === '') {
        $s = $url;
    }

    $try = static function (float $lat, float $lng): ?array {
        if (!admin_store_location_coords_plausible($lat, $lng)) {
            return null;
        }

        return ['lat' => $lat, 'lng' => $lng];
    };

    // Typical in maps/embed?pb=... : !3dLAT!4dLNG
    if (preg_match('/!3d(-?\d+\.?\d*)!4d(-?\d+\.?\d*)/', $s, $m)) {
        $r = $try((float) $m[1], (float) $m[2]);
        if ($r !== null) {
            return $r;
        }
    }
    // Alternate: !2dLNG!3dLAT
    if (preg_match('/!2d(-?\d+\.?\d*)!3d(-?\d+\.?\d*)/', $s, $m)) {
        $r = $try((float) $m[2], (float) $m[1]);
        if ($r !== null) {
            return $r;
        }
    }
    // Place preview: @lat,lng,zoom
    if (preg_match('/@(-?\d+\.?\d*),(-?\d+\.?\d*)(?:\d|,|z|\s|$)/', $s, $m)) {
        $r = $try((float) $m[1], (float) $m[2]);
        if ($r !== null) {
            return $r;
        }
    }
    // query q=lat,lng or q=lat%2Clng
    if (preg_match('/[?&]q=(-?\d+\.?\d*)(?:,|%2[Cc])(-?\d+\.?\d*)/i', $s, $m)) {
        $r = $try((float) $m[1], (float) $m[2]);
        if ($r !== null) {
            return $r;
        }
    }

    return null;
}

function admin_store_location_coords_plausible(float $lat, float $lng): bool {
    if (abs($lat) < 1e-8 && abs($lng) < 1e-8) {
        return false;
    }
    if (abs($lat) > 90 || abs($lng) > 180) {
        return false;
    }

    return true;
}

/** Ensure `slug` is unique in `store_locations`. */
function admin_store_location_unique_slug(string $slug, ?int $excludeId = null): string {
    global $pdo;
    if (!store_locations_table_exists()) {
        return $slug;
    }
    $slug = trim($slug);
    if ($slug === '') {
        $slug = 'location-' . bin2hex(random_bytes(4));
    }
    $base = substr($slug, 0, 200);
    $n = 0;
    do {
        $try = $n === 0 ? $base : $base . '-' . $n;
        $sql = 'SELECT id FROM store_locations WHERE slug = ?';
        $params = [$try];
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $st = $pdo->prepare($sql);
        $st->execute($params);
        if (!$st->fetch()) {
            return $try;
        }
        $n++;
    } while ($n < 1000);

    return $base . '-' . bin2hex(random_bytes(3));
}

function admin_normalize_store_province_slug(string $raw): string {
    $s = strtolower(trim($raw));
    $s = preg_replace('/[^a-z0-9_]+/', '_', $s);
    $s = trim($s, '_');
    if ($s === '') {
        $s = 'area';
    }

    return substr($s, 0, 64);
}

function admin_store_location_province_unique_slug(string $slug, ?int $excludeId = null): string {
    global $pdo;
    if (!store_location_provinces_table_exists()) {
        return admin_normalize_store_province_slug($slug);
    }
    $slug = admin_normalize_store_province_slug($slug);
    $base = $slug;
    $n = 0;
    do {
        $try = $n === 0 ? $base : $base . '_' . $n;
        $sql = 'SELECT id FROM store_location_provinces WHERE slug = ?';
        $params = [$try];
        if ($excludeId !== null && $excludeId > 0) {
            $sql .= ' AND id != ?';
            $params[] = $excludeId;
        }
        $st = $pdo->prepare($sql);
        $st->execute($params);
        if (!$st->fetch()) {
            return $try;
        }
        $n++;
    } while ($n < 1000);

    return $base . '_' . bin2hex(random_bytes(2));
}

// ===========================================================================
// Web Analytics (first-party) — see database_web_analytics.sql
// ===========================================================================

/** Master on/off switch (Admin setting). */
function analytics_enabled(): bool {
    return (string) setting('analytics_enabled', '1') === '1';
}

/** Whether the analytics_events table exists. Cached for the request. */
function analytics_table_exists(): bool {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    global $pdo;
    try {
        $cached = (bool) $pdo->query("SHOW TABLES LIKE 'analytics_events'")->fetchColumn();
    } catch (Throwable $e) {
        $cached = false;
    }

    return $cached;
}

/** Hashed client IP (no raw IP is ever stored). */
function analytics_ip_hash(): string {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    $ip = trim(explode(',', (string) $ip)[0]);

    return hash('sha256', $ip . '|analytics_salt_2026');
}

/** Heuristic bot detection from the User-Agent string. */
function analytics_is_bot(string $ua): bool {
    if ($ua === '') {
        return true;
    }

    return (bool) preg_match('/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|embedly|quora|pinterest|vkshare|whatsapp|telegram|google-?(read|site|page)|lighthouse|headless|monitor|uptime|curl|wget|python-requests|axios|go-http/i', $ua);
}

/** Bucket a User-Agent into mobile / tablet / desktop. */
function analytics_device_from_ua(string $ua): string {
    if (preg_match('/iPad|Tablet|PlayBook|Silk|(Android(?!.*Mobile))/i', $ua)) {
        return 'tablet';
    }
    if (preg_match('/Mobile|iPhone|iPod|Android.*Mobile|Windows Phone|BlackBerry|Opera Mini/i', $ua)) {
        return 'mobile';
    }

    return 'desktop';
}

/**
 * Central insert for an analytics event. No-op when disabled / table missing.
 * Never throws — analytics must not break a page.
 *
 * @param array $e {
 *   visitor_id, session_id, event_type (required), page_path,
 *   page_type?, ref_id?, title?, referrer?, utm_source?, utm_medium?,
 *   utm_campaign?, device?, lang?, country_code?, value?, is_bot?, meta?
 * }
 */
function analytics_record_event(array $e): void {
    if (!analytics_enabled() || !analytics_table_exists()) {
        return;
    }
    $type = trim((string) ($e['event_type'] ?? ''));
    $vid  = preg_replace('/[^a-f0-9]/', '', (string) ($e['visitor_id'] ?? ''));
    $sid  = preg_replace('/[^a-f0-9]/', '', (string) ($e['session_id'] ?? ''));
    if ($type === '' || $vid === '' || $sid === '') {
        return;
    }
    $device = in_array($e['device'] ?? '', ['mobile', 'tablet', 'desktop'], true) ? $e['device'] : null;
    $meta = $e['meta'] ?? null;
    if (is_array($meta)) {
        $meta = $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE);
    }
    $cut = static fn ($v, int $n) => $v === null || $v === '' ? null : mb_substr((string) $v, 0, $n);

    global $pdo;
    try {
        $st = $pdo->prepare(
            'INSERT INTO analytics_events
                (visitor_id, session_id, event_type, page_path, page_type, ref_id, title,
                 referrer, utm_source, utm_medium, utm_campaign, device, lang, country_code,
                 ip_hash, user_agent, is_bot, value, meta_json)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
        );
        $st->execute([
            $vid,
            $sid,
            $cut($type, 40),
            $cut($e['page_path'] ?? '/', 255) ?? '/',
            $cut($e['page_type'] ?? null, 40),
            isset($e['ref_id']) && (int) $e['ref_id'] > 0 ? (int) $e['ref_id'] : null,
            $cut($e['title'] ?? null, 255),
            $cut($e['referrer'] ?? null, 255),
            $cut($e['utm_source'] ?? null, 80),
            $cut($e['utm_medium'] ?? null, 80),
            $cut($e['utm_campaign'] ?? null, 80),
            $device,
            $cut($e['lang'] ?? null, 5),
            $cut($e['country_code'] ?? null, 2),
            $e['ip_hash'] ?? analytics_ip_hash(),
            $cut($e['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? null), 255),
            !empty($e['is_bot']) ? 1 : 0,
            isset($e['value']) && $e['value'] !== '' ? (float) $e['value'] : null,
            $meta,
        ]);
    } catch (Throwable $ex) {
        // swallow — analytics is best-effort
    }
}

/**
 * Fire an event from server-side code (e.g. a confirmed purchase).
 * Reads the visitor/session cookies set by the JS tracker.
 */
function track_event_server(string $type, array $opts = []): void {
    $vid = preg_replace('/[^a-f0-9]/', '', (string) ($_COOKIE['_vid'] ?? ''));
    $sid = preg_replace('/[^a-f0-9]/', '', (string) ($_COOKIE['_sid'] ?? ''));
    if ($vid === '' || $sid === '') {
        return; // no client session — nothing to attribute to
    }
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    analytics_record_event(array_merge([
        'visitor_id' => $vid,
        'session_id' => $sid,
        'event_type' => $type,
        'page_path'  => $_SERVER['REQUEST_URI'] ?? '/',
        'device'     => analytics_device_from_ua($ua),
        'user_agent' => $ua,
        'is_bot'     => analytics_is_bot($ua),
        'lang'       => function_exists('currentLang') ? currentLang() : null,
    ], $opts));
}

// ===========================================================================
// Short Links + UTM Builder — see database_short_links.sql
// ===========================================================================

function short_links_table_exists(): bool {
    global $pdo;
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    try {
        $cached = (bool) $pdo->query("SHOW TABLES LIKE 'short_links'")->fetchColumn();
    } catch (Throwable $e) {
        $cached = false;
    }

    return $cached;
}

function short_link_clicks_table_exists(): bool {
    global $pdo;
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    try {
        $cached = (bool) $pdo->query("SHOW TABLES LIKE 'short_link_clicks'")->fetchColumn();
    } catch (Throwable $e) {
        $cached = false;
    }

    return $cached;
}

function short_links_ensure_tables(): bool {
    global $pdo;
    try {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `short_links` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `slug` VARCHAR(80) NOT NULL,
                `title` VARCHAR(160) NOT NULL,
                `destination_url` TEXT NOT NULL,
                `utm_source` VARCHAR(80) NULL,
                `utm_medium` VARCHAR(80) NULL,
                `utm_campaign` VARCHAR(80) NULL,
                `utm_content` VARCHAR(80) NULL,
                `utm_term` VARCHAR(80) NULL,
                `notes` TEXT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `expires_at` DATETIME NULL,
                `created_by` INT NULL,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_short_links_slug` (`slug`),
                KEY `idx_short_links_active` (`is_active`, `expires_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `short_link_clicks` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `short_link_id` INT UNSIGNED NOT NULL,
                `visitor_id` CHAR(32) NULL,
                `session_id` CHAR(32) NULL,
                `ip_hash` CHAR(64) NULL,
                `user_agent` VARCHAR(255) NULL,
                `device` ENUM('mobile','tablet','desktop') NULL,
                `referrer` VARCHAR(255) NULL,
                `is_bot` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_slc_link_time` (`short_link_id`, `created_at`),
                KEY `idx_slc_visitor` (`visitor_id`),
                CONSTRAINT `fk_slc_short_link` FOREIGN KEY (`short_link_id`) REFERENCES `short_links` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function short_link_normalize_slug(string $slug): string {
    $slug = strtolower(trim($slug));
    $slug = preg_replace('/[^a-z0-9_-]+/', '-', $slug) ?: '';
    $slug = trim($slug, '-_');

    return substr($slug, 0, 80);
}

function short_link_reserved_slugs(): array {
    return [
        'admin', 'api', 'assets', 'config', 'cron', 'deploy', 'includes',
        'tools', 'vendor', 'sitemap', 'robots', 'login', 'logout',
    ];
}

function short_link_slug_available(string $slug, int $ignoreId = 0): bool {
    global $pdo;
    $slug = short_link_normalize_slug($slug);
    if ($slug === '' || in_array($slug, short_link_reserved_slugs(), true) || !short_links_table_exists()) {
        return false;
    }
    $st = $pdo->prepare('SELECT id FROM short_links WHERE slug = ? LIMIT 1');
    $st->execute([$slug]);
    $id = (int) ($st->fetchColumn() ?: 0);

    return $id === 0 || $id === $ignoreId;
}

function short_link_make_unique_slug(string $seed, int $ignoreId = 0): string {
    $base = short_link_normalize_slug($seed);
    if ($base === '') {
        $base = bin2hex(random_bytes(3));
    }
    $base = substr($base, 0, 68);
    $try = $base;
    $n = 2;
    while (!short_link_slug_available($try, $ignoreId)) {
        $try = $base . '-' . $n;
        $n++;
        if ($n > 999) {
            return $base . '-' . bin2hex(random_bytes(3));
        }
    }

    return $try;
}

function short_link_is_safe_destination(string $url): bool {
    $url = trim($url);
    if ($url === '' || preg_match('/[\r\n]/', $url)) {
        return false;
    }
    if (str_starts_with($url, '/')) {
        return !str_starts_with($url, '//') && !str_contains($url, '..');
    }
    if (!preg_match('#^https?://#i', $url)) {
        return false;
    }
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    $current = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $allowed = array_filter(array_map('trim', explode(',', (string) setting('short_links_allowed_hosts', ''))));
    $allowed[] = $current;

    return in_array($host, array_unique($allowed), true);
}

function short_link_absolute_url(string $slug): string {
    return rtrim(baseUrl(), '/') . '/s/' . rawurlencode(short_link_normalize_slug($slug));
}

function short_link_destination_with_utm(array $link): string {
    $dest = trim((string) ($link['destination_url'] ?? ''));
    if ($dest === '') {
        return rtrim(baseUrl(), '/') . '/';
    }
    if (str_starts_with($dest, '/')) {
        $dest = rtrim(baseUrl(), '/') . $dest;
    }
    $parts = parse_url($dest);
    if ($parts === false) {
        return rtrim(baseUrl(), '/') . '/';
    }
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }
    foreach (['source', 'medium', 'campaign', 'content', 'term'] as $key) {
        $dbKey = 'utm_' . $key;
        $val = trim((string) ($link[$dbKey] ?? ''));
        if ($val !== '') {
            $query[$dbKey] = $val;
        }
    }
    $path = ($parts['path'] ?? '') !== '' ? $parts['path'] : '/';
    $rebuilt = '';
    if (!empty($parts['scheme']) && !empty($parts['host'])) {
        $rebuilt .= $parts['scheme'] . '://' . $parts['host'];
        if (!empty($parts['port'])) {
            $rebuilt .= ':' . $parts['port'];
        }
    }
    $rebuilt .= $path;
    if ($query) {
        $rebuilt .= '?' . http_build_query($query);
    }
    if (!empty($parts['fragment'])) {
        $rebuilt .= '#' . $parts['fragment'];
    }

    return $rebuilt;
}

function short_link_record_click(array $link): void {
    if (!short_link_clicks_table_exists()) {
        return;
    }
    global $pdo;
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $setCookie = static function (string $name, string $value, int $maxAge) use ($secure): void {
        setcookie($name, $value, [
            'expires' => time() + $maxAge,
            'path' => '/',
            'secure' => $secure,
            'httponly' => false,
            'samesite' => 'Lax',
        ]);
    };
    $vid = preg_replace('/[^a-f0-9]/', '', (string) ($_COOKIE['_vid'] ?? ''));
    if (strlen($vid) !== 32) {
        $vid = bin2hex(random_bytes(16));
        $setCookie('_vid', $vid, 86400 * 365);
    }
    $sid = preg_replace('/[^a-f0-9]/', '', (string) ($_COOKIE['_sid'] ?? ''));
    if (strlen($sid) !== 32) {
        $sid = bin2hex(random_bytes(16));
    }
    $setCookie('_sid', $sid, 1800);
    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $ref = substr((string) ($_SERVER['HTTP_REFERER'] ?? ''), 0, 255);
    $st = $pdo->prepare(
        'INSERT INTO short_link_clicks
            (short_link_id, visitor_id, session_id, ip_hash, user_agent, device, referrer, is_bot)
         VALUES (?,?,?,?,?,?,?,?)'
    );
    $st->execute([
        (int) $link['id'],
        $vid,
        $sid,
        analytics_ip_hash(),
        substr($ua, 0, 255),
        analytics_device_from_ua($ua),
        $ref !== '' ? $ref : null,
        analytics_is_bot($ua) ? 1 : 0,
    ]);
}

// --- E-Brochure (see database_brochure.sql) ---

function brochure_pages_table_exists(): bool {
    global $pdo;
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    try {
        $pdo->query('SELECT 1 FROM brochure_pages LIMIT 1');
        $cache = true;
    } catch (Throwable $e) {
        $cache = false;
    }

    return $cache;
}

/** Active brochure pages for storefront viewer, ordered. */
function getBrochurePages(bool $activeOnly = true): array {
    global $pdo;
    if (!brochure_pages_table_exists()) {
        return [];
    }
    $sql = 'SELECT id, title, image_url, alt_text, sort_order, is_active FROM brochure_pages';
    if ($activeOnly) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';

    try {
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        return [];
    }

    $pages = [];
    foreach ($rows as $row) {
        $src = trim((string) ($row['image_url'] ?? ''));
        if ($src === '') {
            continue;
        }
        $alt = trim((string) ($row['alt_text'] ?? ''));
        if ($alt === '') {
            $alt = trim((string) ($row['title'] ?? 'Brochure page'));
        }
        $pages[] = [
            'id' => (int) ($row['id'] ?? 0),
            'title' => trim((string) ($row['title'] ?? '')),
            'src' => $src,
            'alt' => $alt,
        ];
    }

    return $pages;
}

function brochure_is_enabled(): bool {
    if (!brochure_pages_table_exists()) {
        return true;
    }

    return setting('brochure_enabled', '1') === '1';
}

function brochure_home_cta_visible(): bool {
    if (!brochure_is_enabled()) {
        return false;
    }
    if (brochure_pages_table_exists() && setting('brochure_home_cta_enabled', '1') !== '1') {
        return false;
    }
    $pages = getBrochurePages(true);
    if (!empty($pages)) {
        return true;
    }

    return !brochure_pages_table_exists();
}

function brochure_home_cta_title(): string {
    return function_exists('t') ? t('brochure_cta_title') : 'E-Brochure';
}

function brochure_home_cta_subtitle(): string {
    return function_exists('t') ? t('brochure_cta_subtitle') : 'Full-screen catalogue';
}

/** Homepage CTA banner: admin upload → first brochure page → empty (gradient fallback). */
function brochure_home_cta_image_url(): string {
    $custom = trim((string) setting('brochure_home_cta_image', ''));
    if ($custom !== '') {
        return $custom;
    }
    $pages = getBrochurePages(true);
    if (!empty($pages[0]['src'])) {
        return $pages[0]['src'];
    }

    return '';
}

/** Fallback pages when DB table missing or empty. */
function getBrochurePagesFallback(): array {
    return [
        ['src' => 'assets/brochure/cover.svg', 'alt' => '100 Baht Shop catalogue cover', 'title' => 'Cover'],
        ['src' => 'assets/brochure/deals.svg', 'alt' => 'Daily deals page', 'title' => 'Deals'],
        ['src' => 'assets/brochure/categories.svg', 'alt' => 'Shop by category', 'title' => 'Categories'],
        ['src' => 'assets/brochure/how-to-order.svg', 'alt' => 'How to order', 'title' => 'How to order'],
        ['src' => 'assets/brochure/cta.svg', 'alt' => 'Scan and shop', 'title' => 'Shop now'],
    ];
}

function resolveBrochureViewerPages(): array {
    if (!brochure_is_enabled()) {
        return [];
    }
    $pages = getBrochurePages(true);
    if (!empty($pages)) {
        return $pages;
    }

    return getBrochurePagesFallback();
}
