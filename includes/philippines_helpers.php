<?php
/**
 * Philippines Ambassador Program — Phase 2 helpers.
 * Pattern follows includes/survey_helpers.php.
 */

function ph_tables_exist(): bool {
    global $pdo;
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $pdo->query('SELECT 1 FROM philippines_campaigns LIMIT 1');
        $pdo->query('SELECT 1 FROM philippines_creators LIMIT 1');
        $ok = true;
    } catch (PDOException $e) {
        $ok = false;
    }
    return $ok;
}

function ph_get_active_campaign(): ?array {
    global $pdo;
    if (!ph_tables_exist()) return null;
    $row = $pdo->query(
        "SELECT * FROM philippines_campaigns
          WHERE is_active = 1
            AND (starts_at IS NULL OR starts_at <= NOW())
            AND (ends_at   IS NULL OR ends_at   >= NOW())
          ORDER BY id DESC LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Returns $phCreators-compatible array from DB.
 * passport_unlocked / passport_locked are derived from stamps.
 */
function ph_load_creators(): array {
    global $pdo;
    if (!ph_tables_exist()) return [];

    $creators = $pdo->query(
        "SELECT * FROM philippines_creators WHERE is_active = 1 ORDER BY rank ASC, id ASC"
    )->fetchAll(PDO::FETCH_ASSOC);

    $locations = ph_load_passport_locations();

    foreach ($creators as &$c) {
        // Videos
        if (ph_videos_have_tiktok_column()) {
            $vStmt = $pdo->prepare(
                "SELECT id, title, thumb_url AS thumb, tiktok_url, is_featured, views FROM philippines_videos
                  WHERE creator_id = ? ORDER BY sort_order ASC, id ASC"
            );
        } else {
            $vStmt = $pdo->prepare(
                "SELECT id, title, thumb_url AS thumb, views FROM philippines_videos
                  WHERE creator_id = ? ORDER BY sort_order ASC, id ASC"
            );
        }
        $vStmt->execute([$c['id']]);
        $c['videos'] = ph_enrich_video_thumbs($vStmt->fetchAll(PDO::FETCH_ASSOC), true);

        // Passport stamps
        $sStmt = $pdo->prepare(
            "SELECT pl.name FROM philippines_passport_stamps ps
               JOIN philippines_passport_locations pl ON pl.id = ps.location_id
              WHERE ps.creator_id = ?"
        );
        $sStmt->execute([$c['id']]);
        $stamped = array_column($sStmt->fetchAll(PDO::FETCH_ASSOC), 'name');
        $c['passport_unlocked'] = $stamped;
        $c['passport_locked']   = array_values(array_diff($locations, $stamped));

        // Normalise badge (DB stores '' for none)
        if (!isset($c['badge'])) $c['badge'] = '';
    }
    unset($c);

    return $creators;
}

/** Returns $phStats-compatible array from DB campaign row. */
function ph_load_stats(): array {
    global $pdo;
    if (!ph_tables_exist()) return [];
    $row = $pdo->query("SELECT * FROM philippines_campaigns ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if (!$row) return [];
    return [
        ['icon' => 'group',       'value' => $row['stat_creators'], 'label' => 'CREATORS'],
        ['icon' => 'play_circle', 'value' => $row['stat_videos'],   'label' => 'VIDEOS'],
        ['icon' => 'visibility',  'value' => $row['stat_views'],    'label' => 'TOTAL VIEWS'],
        ['icon' => 'favorite',    'value' => $row['stat_likes'],    'label' => 'LIKES'],
    ];
}

/** Returns ordered array of passport location names. */
function ph_load_passport_locations(): array {
    global $pdo;
    if (!ph_tables_exist()) return [];
    return array_column(
        $pdo->query("SELECT name FROM philippines_passport_locations ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC),
        'name'
    );
}

/** Save (insert or update) a creator record. Returns the creator id. */
function ph_save_creator(array $data, int $id = 0): int {
    global $pdo;
    $fields = ['handle','name','city','avatar','bio','rank','badge','views','likes','shares',
                'video_count','total_views','total_likes','hof_views','followers','is_hof','is_active'];
    $clean = [];
    foreach ($fields as $f) {
        $clean[$f] = $data[$f] ?? null;
    }
    if ($id > 0) {
        $set = implode(', ', array_map(fn($f) => "`$f` = ?", $fields));
        $pdo->prepare("UPDATE philippines_creators SET $set WHERE id = ?")
            ->execute([...array_values($clean), $id]);
        return $id;
    }
    $cols = '`' . implode('`, `', $fields) . '`';
    $ph   = implode(', ', array_fill(0, count($fields), '?'));
    $pdo->prepare("INSERT INTO philippines_creators ($cols) VALUES ($ph)")->execute(array_values($clean));
    return (int) $pdo->lastInsertId();
}

/** Replace all videos for a creator. $videos = [ ['title','thumb_url','tiktok_url','is_featured','views'], ... ] */
function ph_save_videos(int $creatorId, array $videos): void {
    global $pdo;
    $pdo->prepare("DELETE FROM philippines_videos WHERE creator_id = ?")->execute([$creatorId]);
    $extended = ph_videos_have_tiktok_column();
    if ($extended) {
        $stmt = $pdo->prepare(
            "INSERT INTO philippines_videos (creator_id, title, thumb_url, tiktok_url, views, sort_order, is_featured) VALUES (?,?,?,?,?,?,?)"
        );
        foreach ($videos as $i => $v) {
            $tiktokUrl = ph_normalize_tiktok_url($v['tiktok_url'] ?? '') ?: null;
            $thumbUrl  = ph_resolve_video_thumb((string) ($v['thumb_url'] ?? ''), (string) ($tiktokUrl ?? ''));
            $stmt->execute([
                $creatorId,
                $v['title'] ?? '',
                $thumbUrl ?: null,
                $tiktokUrl,
                (int) ($v['views'] ?? 0),
                $i + 1,
                !empty($v['is_featured']) ? 1 : 0,
            ]);
        }
        return;
    }
    $stmt = $pdo->prepare(
        "INSERT INTO philippines_videos (creator_id, title, thumb_url, views, sort_order) VALUES (?,?,?,?,?)"
    );
    foreach ($videos as $i => $v) {
        $stmt->execute([
            $creatorId,
            $v['title'] ?? '',
            $v['thumb_url'] ?? '',
            (int) ($v['views'] ?? 0),
            $i + 1,
        ]);
    }
}

/** Validate and normalize a TikTok video URL. */
function ph_normalize_tiktok_url(string $url): string {
    $url = trim($url);
    if ($url === '') return '';
    if (!preg_match('~^https?://~i', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) return '';
    if (!preg_match('~tiktok\.com~i', $url)) return '';
    return $url;
}

/** Extract TikTok video ID from a URL (for embed data-video-id). */
function ph_tiktok_video_id(string $url): string {
    if (preg_match('~/video/(\d+)~', $url, $m)) return $m[1];
    return '';
}

/**
 * Fetch TikTok oEmbed metadata (thumbnail, title, author).
 * Uses TikTok public oEmbed — no API key required.
 */
function ph_fetch_tiktok_oembed(string $url): ?array {
    static $cache = [];
    $norm = ph_normalize_tiktok_url($url);
    if ($norm === '') return null;
    if (array_key_exists($norm, $cache)) return $cache[$norm];

    $api  = 'https://www.tiktok.com/oembed?url=' . rawurlencode($norm);
    $body = null;

    if (function_exists('curl_init')) {
        $ch = curl_init($api);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; PhilippinesCampaign/1.0)',
        ]);
        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 && is_string($raw)) $body = $raw;
    } else {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 10,
                'header'  => "User-Agent: Mozilla/5.0 (compatible; PhilippinesCampaign/1.0)\r\n",
            ],
        ]);
        $raw = @file_get_contents($api, false, $ctx);
        if ($raw !== false) $body = $raw;
    }

    $json   = is_string($body) ? json_decode($body, true) : null;
    $result = (is_array($json) && !empty($json['thumbnail_url'])) ? $json : null;
    $cache[$norm] = $result;
    return $result;
}

/** Return thumbnail URL from TikTok oEmbed, or empty string. */
function ph_tiktok_thumbnail(string $tiktokUrl): string {
    $thumb = '';
    $data  = ph_fetch_tiktok_oembed($tiktokUrl);
    if (is_array($data)) {
        $thumb = trim((string) ($data['thumbnail_url'] ?? ''));
    }
    return $thumb !== '' ? $thumb : ph_scrape_tiktok_thumbnail($tiktokUrl);
}

/** Fallback: scrape cover image from TikTok page HTML (mobile UA). */
function ph_scrape_tiktok_thumbnail(string $tiktokUrl): string {
    static $cache = [];
    $norm = ph_normalize_tiktok_url($tiktokUrl);
    if ($norm === '') return '';
    if (isset($cache[$norm])) return $cache[$norm];

    $thumb = '';
    if (function_exists('curl_init')) {
        $ch = curl_init($norm);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
            CURLOPT_HTTPHEADER     => ['Accept-Language: en-US,en;q=0.9'],
        ]);
        $html = curl_exec($ch);
        curl_close($ch);
        if (is_string($html)) {
            $thumb = ph_extract_tiktok_cover_from_html($html);
        }
    }
    $cache[$norm] = $thumb;
    return $thumb;
}

/** Parse TikTok HTML/JSON for the first video cover image URL. */
function ph_extract_tiktok_cover_from_html(string $html): string {
    if (preg_match('/property=["\']og:image["\']\s+content=["\']([^"\']+)["\']/i', $html, $m)) {
        return trim(html_entity_decode($m[1], ENT_QUOTES));
    }
    if (preg_match('/<script id="__UNIVERSAL_DATA_FOR_REHYDRATION__"[^>]*>(.*?)<\/script>/s', $html, $m)) {
        $json = json_decode($m[1], true);
        if (is_array($json)) {
            $found = ph_find_tiktok_cover_in_data($json);
            if ($found !== '') return $found;
        }
    }
    if (preg_match('/"originCover"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/', $html, $m)) {
        $u = stripcslashes($m[1]);
        if (str_starts_with($u, 'http')) return $u;
    }
    if (preg_match('/"dynamicCover"\s*:\s*"((?:\\\\.|[^"\\\\])*)"/', $html, $m)) {
        $u = stripcslashes($m[1]);
        if (str_starts_with($u, 'http')) return $u;
    }
    return '';
}

/** Recursively search decoded TikTok JSON for cover image URLs. */
function ph_find_tiktok_cover_in_data(array $node): string {
    $priority = ['originCover', 'dynamicCover', 'cover'];
    foreach ($priority as $key) {
        $v = ph_find_key_recursive($node, $key);
        if (is_string($v) && str_starts_with($v, 'http')) return $v;
    }
    return '';
}

function ph_find_key_recursive(array $node, string $key) {
    foreach ($node as $k => $v) {
        if ($k === $key) return $v;
        if (is_array($v)) {
            $found = ph_find_key_recursive($v, $key);
            if ($found !== null) return $found;
        }
    }
    return null;
}

/** TikTok embed v2 iframe URL for in-page preview when thumb is unavailable. */
function ph_tiktok_embed_url(string $tiktokUrl): string {
    $id = ph_tiktok_video_id($tiktokUrl);
    return $id !== '' ? 'https://www.tiktok.com/embed/v2/' . $id . '?lang=en' : '';
}

/** Use stored thumb, or auto-fetch from TikTok link when missing. */
function ph_resolve_video_thumb(string $thumb, string $tiktokUrl): string {
    $thumb = trim($thumb);
    if ($thumb !== '') return $thumb;
    $tiktokUrl = ph_normalize_tiktok_url($tiktokUrl);
    return $tiktokUrl !== '' ? ph_tiktok_thumbnail($tiktokUrl) : '';
}

/**
 * Fill missing thumbs from TikTok oEmbed.
 * When $persist is true and video rows have `id`, saves thumb_url to DB.
 */
function ph_enrich_video_thumbs(array $videos, bool $persist = false): array {
    global $pdo;
    foreach ($videos as &$v) {
        $thumb  = trim((string) ($v['thumb'] ?? $v['thumb_url'] ?? ''));
        $tiktok = ph_normalize_tiktok_url((string) ($v['tiktok_url'] ?? ''));
        if ($thumb !== '' || $tiktok === '') continue;

        $resolved = ph_tiktok_thumbnail($tiktok);
        if ($resolved === '') continue;

        $v['thumb']     = $resolved;
        $v['thumb_url'] = $resolved;

        if ($persist && !empty($v['id']) && ph_tables_exist()) {
            $pdo->prepare(
                "UPDATE philippines_videos SET thumb_url = ?
                  WHERE id = ? AND (thumb_url IS NULL OR thumb_url = '')"
            )->execute([$resolved, (int) $v['id']]);
        }
    }
    unset($v);
    return $videos;
}

/**
 * Videos for campaign homepage — featured first, then highest views.
 * Returns rows with creator handle/name/avatar attached.
 */
function ph_load_home_videos(int $limit = 8): array {
    global $pdo;
    if (!ph_tables_exist()) {
        return ph_home_videos_from_creators($GLOBALS['phCreators'] ?? [], $limit);
    }

    $limit = max(1, min(20, $limit));
    if (ph_videos_have_tiktok_column()) {
        $rows = $pdo->query(
            "SELECT v.id, v.title, v.thumb_url AS thumb, v.tiktok_url, v.views, v.is_featured,
                    c.handle, c.name AS creator_name, c.avatar
               FROM philippines_videos v
               JOIN philippines_creators c ON c.id = v.creator_id AND c.is_active = 1
              ORDER BY v.is_featured DESC, v.views DESC, v.sort_order ASC, v.id ASC
              LIMIT $limit"
        )->fetchAll(PDO::FETCH_ASSOC);
        return ph_enrich_video_thumbs($rows, true);
    }

    $rows = $pdo->query(
        "SELECT v.id, v.title, v.thumb_url AS thumb, v.views,
                c.handle, c.name AS creator_name, c.avatar
           FROM philippines_videos v
           JOIN philippines_creators c ON c.id = v.creator_id AND c.is_active = 1
          ORDER BY v.views DESC, v.sort_order ASC, v.id ASC
          LIMIT $limit"
    )->fetchAll(PDO::FETCH_ASSOC);
    return ph_enrich_video_thumbs($rows, true);
}

/** Build homepage video list from in-memory creator arrays (mock fallback). */
function ph_home_videos_from_creators(array $creators, int $limit = 8): array {
    $all = [];
    foreach ($creators as $c) {
        foreach ($c['videos'] ?? [] as $v) {
            $all[] = [
                'title'        => $v['title'] ?? '',
                'thumb'        => $v['thumb'] ?? ($v['thumb_url'] ?? ''),
                'tiktok_url'   => $v['tiktok_url'] ?? '',
                'views'        => (int) ($v['views'] ?? 0),
                'is_featured'  => (int) ($v['is_featured'] ?? 0),
                'handle'       => $c['handle'] ?? '',
                'creator_name' => $c['name'] ?? '',
                'avatar'       => $c['avatar'] ?? '',
            ];
        }
    }
    usort($all, static function ($a, $b) {
        $feat = ($b['is_featured'] ?? 0) <=> ($a['is_featured'] ?? 0);
        return $feat !== 0 ? $feat : (($b['views'] ?? 0) <=> ($a['views'] ?? 0));
    });
    $all = array_slice($all, 0, max(1, $limit));
    return ph_enrich_video_thumbs($all, false);
}

/** Check whether tiktok_url column exists (graceful before patch migration). */
function ph_videos_have_tiktok_column(): bool {
    global $pdo;
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $pdo->query('SELECT tiktok_url FROM philippines_videos LIMIT 1');
        $ok = true;
    } catch (PDOException $e) {
        $ok = false;
    }
    return $ok;
}

/** Set passport stamps for a creator. $locationNames = ['Pratunam', ...] */
function ph_save_passport_stamps(int $creatorId, array $locationNames): void {
    global $pdo;
    $pdo->prepare("DELETE FROM philippines_passport_stamps WHERE creator_id = ?")->execute([$creatorId]);
    if (empty($locationNames)) return;
    $placeholders = implode(',', array_fill(0, count($locationNames), '?'));
    $locations = $pdo->prepare(
        "SELECT id FROM philippines_passport_locations WHERE name IN ($placeholders)"
    );
    $locations->execute($locationNames);
    $stmt = $pdo->prepare(
        "INSERT IGNORE INTO philippines_passport_stamps (creator_id, location_id) VALUES (?,?)"
    );
    foreach ($locations->fetchAll(PDO::FETCH_COLUMN) as $locId) {
        $stmt->execute([$creatorId, $locId]);
    }
}

/** Re-order all creators by views DESC and update rank column. */
function ph_reorder_ranks(): void {
    global $pdo;
    $creators = $pdo->query(
        "SELECT id FROM philippines_creators WHERE is_active = 1 ORDER BY views DESC"
    )->fetchAll(PDO::FETCH_COLUMN);
    $stmt = $pdo->prepare("UPDATE philippines_creators SET rank = ? WHERE id = ?");
    foreach ($creators as $rank => $id) {
        $stmt->execute([$rank + 1, $id]);
    }
}

/** Save a new application. Returns insert id. */
function ph_save_application(array $data): int {
    global $pdo;
    $pdo->prepare(
        "INSERT INTO philippines_applications
           (handle, name, city, phone, email, source, message, ip_hash)
         VALUES (?,?,?,?,?,?,?,?)"
    )->execute([
        $data['handle']  ?? '',
        $data['name']    ?? '',
        $data['city']    ?? '',
        $data['phone']   ?? null,
        $data['email']   ?? null,
        $data['source']  ?? null,
        $data['message'] ?? null,
        $data['ip_hash'] ?? null,
    ]);
    return (int) $pdo->lastInsertId();
}

/** Approve an application (and optionally auto-create creator stub). */
function ph_approve_application(int $appId, int $adminId, string $note = ''): void {
    global $pdo;
    $pdo->prepare(
        "UPDATE philippines_applications
            SET status = 'approved', admin_note = ?, reviewed_by = ?, reviewed_at = NOW()
          WHERE id = ?"
    )->execute([$note, $adminId, $appId]);
}

function ph_reject_application(int $appId, int $adminId, string $note = ''): void {
    global $pdo;
    $pdo->prepare(
        "UPDATE philippines_applications
            SET status = 'rejected', admin_note = ?, reviewed_by = ?, reviewed_at = NOW()
          WHERE id = ?"
    )->execute([$note, $adminId, $appId]);
}
