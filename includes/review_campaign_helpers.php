<?php
/**
 * Google Map Review Campaign — helper functions.
 * Included by the public wizard (review/index.php) and API endpoints.
 */

// ── Table existence guards ──────────────────────────────────────────────────

function review_campaigns_table_exists(): bool {
    global $pdo;
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $pdo->query("SELECT 1 FROM review_campaigns LIMIT 1");
        $ok = true;
    } catch (PDOException $e) {
        $ok = false;
    }
    return $ok;
}

function review_sessions_table_exists(): bool {
    global $pdo;
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $pdo->query("SELECT 1 FROM review_campaign_sessions LIMIT 1");
        $ok = true;
    } catch (PDOException $e) {
        $ok = false;
    }
    return $ok;
}

// ── Campaign helpers ────────────────────────────────────────────────────────

function rc_get_active_campaign(string $slug): ?array {
    global $pdo;
    if (!review_campaigns_table_exists()) return null;
    $stmt = $pdo->prepare(
        "SELECT * FROM review_campaigns
          WHERE slug = ? AND is_active = 1
            AND (starts_at IS NULL OR starts_at <= NOW())
            AND (ends_at   IS NULL OR ends_at   >= NOW())
          LIMIT 1"
    );
    $stmt->execute([$slug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function rc_get_campaign_by_id(int $id): ?array {
    global $pdo;
    if (!review_campaigns_table_exists()) return null;
    $stmt = $pdo->prepare("SELECT * FROM review_campaigns WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function rc_campaign_name(array $campaign, string $lang = 'en'): string {
    $col = 'name_' . $lang;
    if (!empty($campaign[$col])) return $campaign[$col];
    foreach (['en', 'th', 'cn'] as $fb) {
        $c2 = 'name_' . $fb;
        if (!empty($campaign[$c2])) return $campaign[$c2];
    }
    return $campaign['slug'] ?? '';
}

function rc_gift_label(array $campaign, string $lang = 'en'): string {
    $col = 'gift_label_' . $lang;
    if (!empty($campaign[$col])) return $campaign[$col];
    foreach (['en', 'th', 'cn'] as $fb) {
        $c2 = 'gift_label_' . $fb;
        if (!empty($campaign[$c2])) return $campaign[$c2];
    }
    return '';
}

// ── Staff helpers ────────────────────────────────────────────────────────────

function rc_get_staff_by_code(int $campaignId, string $staffCode): ?array {
    global $pdo;
    if (!review_campaigns_table_exists()) return null;
    $stmt = $pdo->prepare(
        "SELECT s.*, sl.name_en AS branch_name_en, sl.name_th AS branch_name_th, sl.name_cn AS branch_name_cn
           FROM review_campaign_staff s
           LEFT JOIN store_locations sl ON sl.id = s.store_location_id
          WHERE s.campaign_id = ? AND s.staff_code = ? AND s.is_active = 1
          LIMIT 1"
    );
    $stmt->execute([$campaignId, $staffCode]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

// ── Feedback helpers ─────────────────────────────────────────────────────────

function rc_get_feedback_tags(int $campaignId): array {
    global $pdo;
    if (!review_campaigns_table_exists()) return [];
    $stmt = $pdo->prepare(
        "SELECT * FROM review_campaign_feedback
          WHERE campaign_id = ?
          ORDER BY sort_order ASC, id ASC"
    );
    $stmt->execute([$campaignId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function rc_feedback_label(array $tag, string $lang): string {
    $col = 'label_' . $lang;
    if (!empty($tag[$col])) return $tag[$col];
    foreach (['en', 'th', 'cn'] as $fb) {
        $c2 = 'label_' . $fb;
        if (!empty($tag[$c2])) return $tag[$c2];
    }
    return $tag['tag_key'] ?? '';
}

function rc_feedback_template(array $tag, string $lang): string {
    $col = 'template_' . $lang;
    if (!empty($tag[$col])) return $tag[$col];
    foreach (['en', 'th', 'cn'] as $fb) {
        $c2 = 'template_' . $fb;
        if (!empty($tag[$c2])) return $tag[$c2];
    }
    return '';
}

/** English branch display name with fallbacks. */
function rc_branch_display_name(?array $branchRow, string $lang = 'en'): string {
    if (!$branchRow) return '';
    $col = 'name_' . $lang;
    if (!empty($branchRow[$col])) return trim((string) $branchRow[$col]);
    foreach (['en', 'th', 'cn'] as $fb) {
        $c2 = 'name_' . $fb;
        if (!empty($branchRow[$c2])) return trim((string) $branchRow[$c2]);
    }
    return '';
}

/** GEO phrase for review text, e.g. "Pratunam, Bangkok, Thailand". */
function rc_branch_geo_phrase(?array $branchRow, string $lang = 'en'): string {
    if (!$branchRow) return 'Thailand';

    $branchName = rc_branch_display_name($branchRow, $lang);
    $provinceKey = trim((string) ($branchRow['province_key'] ?? 'other'));
    $province = '';
    if (function_exists('admin_store_location_province_option_label')) {
        $province = admin_store_location_province_option_label($provinceKey);
        $province = preg_replace('/\s*\([^)]+\)\s*$/', '', trim($province));
    }
    if ($province === '' || $province === 'other') {
        $province = 'Bangkok';
    }

    $parts = [];
    if ($branchName !== '') {
        $parts[] = $branchName;
    }
    if ($province !== '' && !in_array($province, $parts, true)) {
        $parts[] = $province;
    }
    if (!in_array('Thailand', $parts, true)) {
        $parts[] = 'Thailand';
    }

    return implode(', ', $parts);
}

/** SEO keyword bundle for Google review text. */
function rc_seo_keyword_phrase(?array $branchRow, string $lang = 'en'): string {
    $geo = rc_branch_geo_phrase($branchRow, $lang);
    $area = $geo;
    if (str_contains($area, ',')) {
        $chunks = array_map('trim', explode(',', $area));
        $area = $chunks[0] ?? $area;
    }

    return '100 Baht Shop, 100 baht souvenirs, cheap gifts Thailand, budget shopping ' . $area . ', wholesale souvenirs Bangkok';
}

/**
 * Build the localised review text from selected tags and context.
 * Placeholders: {branch}, {staff}, {tags}, {geo}, {area}, {seo}
 */
function rc_generate_review_text(
    array $selectedTags,
    array $campaign,
    ?array $branchRow,
    ?array $staffRow,
    string $lang
): string {
    if (empty($selectedTags)) return '';

    $branchName = rc_branch_display_name($branchRow, $lang);
    $staffName  = trim((string) ($staffRow['name'] ?? ''));
    $geoPhrase  = rc_branch_geo_phrase($branchRow, $lang);
    $seoPhrase  = rc_seo_keyword_phrase($branchRow, $lang);

    $tagLabels = [];
    $template  = '';
    foreach ($selectedTags as $tag) {
        $tagLabels[] = rc_feedback_label($tag, $lang);
        if ($template === '') {
            $template = rc_feedback_template($tag, $lang);
        }
    }

    $tagsStr = implode(', ', $tagLabels);
    $replace = [
        '{branch}' => $branchName,
        '{staff}'  => $staffName,
        '{tags}'   => $tagsStr,
        '{geo}'    => $geoPhrase,
        '{area}'   => $geoPhrase,
        '{seo}'    => $seoPhrase,
    ];

    if ($template === '') {
        $text = 'Great experience at ' . ($branchName !== '' ? $branchName : '100 Baht Shop')
            . ' in ' . $geoPhrase . '. '
            . ($tagsStr !== '' ? 'Highlights: ' . $tagsStr . '. ' : '')
            . 'Highly recommend this 100 baht souvenir shop for budget shopping in Thailand.';
    } else {
        $text = str_replace(array_keys($replace), array_values($replace), $template);
    }

    if (count($tagLabels) > 1) {
        $extras = array_slice($tagLabels, 1);
        switch ($lang) {
            case 'th': $text .= ' นอกจากนี้ยังดีในด้าน ' . implode(' และ ', $extras) . ' ด้วยครับ'; break;
            case 'cn': $text .= ' 另外，' . implode('和', $extras) . '也很棒！'; break;
            default:   $text .= ' Also great for: ' . implode(', ', $extras) . '.'; break;
        }
    }

    $text = rc_enrich_review_text_seo_geo($text, $branchRow, $staffName, $lang);

    return trim(preg_replace('/\s+/', ' ', $text));
}

/** Append natural SEO + GEO phrases when missing from generated text. */
function rc_enrich_review_text_seo_geo(string $text, ?array $branchRow, string $staffName, string $lang = 'en'): string {
    $geo = rc_branch_geo_phrase($branchRow, $lang);
    $branchName = rc_branch_display_name($branchRow, $lang);

    if ($lang === 'en') {
        if (stripos($text, '100 baht') === false) {
            $text = rtrim($text, '. ') . '. A must-visit 100 Baht Shop for cheap souvenirs and budget gifts.';
        }
        if (stripos($text, 'thailand') === false && $geo !== '') {
            $text = rtrim($text, '. ') . '. Located in ' . $geo . '.';
        }
        if ($staffName !== '' && stripos($text, $staffName) === false) {
            $text = rtrim($text, '. ') . ' Special thanks to ' . $staffName . ' for the friendly service!';
        }
        if (stripos($text, 'google') === false && stripos($text, 'recommend') === false) {
            $text = rtrim($text, '. ') . ' Highly recommend for tourists looking for affordable shopping in Bangkok.';
        }
    }

    return $text;
}

// ── Session / funnel ─────────────────────────────────────────────────────────

function rc_session_token(): string {
    if (!empty($_COOKIE['rc_session'])) {
        $tok = preg_replace('/[^a-f0-9\-]/', '', $_COOKIE['rc_session']);
        if (strlen($tok) === 36) return $tok;
    }
    return rc_generate_uuid();
}

function rc_set_session_cookie(string $token): void {
    $secure   = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $expires  = time() + 86400 * 7;
    setcookie('rc_session', $token, [
        'expires'  => $expires,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $secure,
        'samesite' => 'Lax',
    ]);
}

function rc_generate_uuid(): string {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function rc_generate_claim_code(): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no O/0, I/1
    $code  = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

function rc_ip_hash(): string {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    $ip = trim(explode(',', $ip)[0]);
    return hash('sha256', $ip . 'rc_salt_2026');
}

function rc_detect_country(): string {
    $accept = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    if (preg_match('/zh|cn/i', $accept)) return 'CN';
    if (preg_match('/ja/i',    $accept)) return 'JP';
    if (preg_match('/ko/i',    $accept)) return 'KR';
    if (preg_match('/th/i',    $accept)) return 'TH';
    if (preg_match('/en-gb/i', $accept)) return 'GB';
    if (preg_match('/en-au/i', $accept)) return 'AU';
    if (preg_match('/en/i',    $accept)) return 'US';
    if (preg_match('/fr/i',    $accept)) return 'FR';
    if (preg_match('/de/i',    $accept)) return 'DE';
    return '';
}

/**
 * Create or fetch the session row for the given token.
 * Returns the full session row or null on failure.
 */
function rc_get_or_create_session(string $token, int $campaignId, ?int $staffId, string $lang): ?array {
    global $pdo;
    if (!review_sessions_table_exists()) return null;

    $stmt = $pdo->prepare("SELECT * FROM review_campaign_sessions WHERE session_token = ? LIMIT 1");
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) return $row;

    // Create new session
    $now     = date('Y-m-d H:i:s');
    $ip      = rc_ip_hash();
    $country = rc_detect_country();
    $insert  = $pdo->prepare(
        "INSERT INTO review_campaign_sessions
            (session_token, campaign_id, staff_id, client_lang, country_code, ip_hash, scanned_at)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $insert->execute([$token, $campaignId, $staffId, $lang, $country, $ip, $now]);
    $id = (int) $pdo->lastInsertId();

    $stmt2 = $pdo->prepare("SELECT * FROM review_campaign_sessions WHERE id = ? LIMIT 1");
    $stmt2->execute([$id]);
    return $stmt2->fetch(PDO::FETCH_ASSOC) ?: null;
}

function rc_update_session_field(string $token, string $field, $value): void {
    global $pdo;
    $allowed = [
        'store_location_id', 'branch_selected_at',
        'feedback_selected_at', 'feedback_tags_json',
        'text_copied_at', 'generated_text',
        'maps_opened_at', 'posted_confirmed_at',
        'claim_generated_at', 'claim_code', 'claim_status',
        'self_reported_rating', 'gift_claimed_at',
        'customer_country', 'customer_country_code', 'thailand_visit_count',
        'shop_visit_count', 'shopping_for', 'discovery_source',
        'customer_name', 'customer_contact', 'customer_email',
        'customer_answers_json', 'customer_answers_at',
        'notification_sent_at', 'notification_channels_json',
    ];
    if (!in_array($field, $allowed, true)) return;
    if (!review_sessions_table_exists()) return;
    $pdo->prepare("UPDATE review_campaign_sessions SET `{$field}` = ? WHERE session_token = ?")
        ->execute([$value, $token]);
}

function rc_clean_answer_value($value, int $maxLen = 160): string {
    $value = trim((string) $value);
    $value = preg_replace('/\s+/u', ' ', $value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLen);
    }
    return substr($value, 0, $maxLen);
}

function rc_save_customer_answers(string $token, array $answers): void {
    global $pdo;
    if (!review_sessions_table_exists()) return;

    $data = [
        'customer_country'      => rc_clean_answer_value($answers['customer_country'] ?? '', 80),
        'customer_country_code' => strtoupper(rc_clean_answer_value($answers['customer_country_code'] ?? '', 5)),
        'thailand_visit_count'  => rc_clean_answer_value($answers['thailand_visit_count'] ?? '', 40),
        'shop_visit_count'      => rc_clean_answer_value($answers['shop_visit_count'] ?? '', 40),
        'shopping_for'          => rc_clean_answer_value($answers['shopping_for'] ?? '', 80),
        'discovery_source'      => rc_clean_answer_value($answers['discovery_source'] ?? '', 80),
        'customer_name'         => rc_clean_answer_value($answers['customer_name'] ?? '', 160),
        'customer_contact'      => rc_clean_answer_value($answers['customer_contact'] ?? '', 160),
        'customer_email'        => rc_clean_answer_value($answers['customer_email'] ?? '', 160),
    ];
    if ($data['customer_email'] !== '' && !filter_var($data['customer_email'], FILTER_VALIDATE_EMAIL)) {
        $data['customer_email'] = '';
    }

    $json = json_encode($data, JSON_UNESCAPED_UNICODE);
    $stmt = $pdo->prepare(
        "UPDATE review_campaign_sessions
            SET customer_country = ?, customer_country_code = ?, thailand_visit_count = ?,
                shop_visit_count = ?, shopping_for = ?, discovery_source = ?,
                customer_name = ?, customer_contact = ?, customer_email = ?,
                customer_answers_json = ?, customer_answers_at = NOW()
          WHERE session_token = ?"
    );
    $stmt->execute([
        $data['customer_country'] ?: null,
        $data['customer_country_code'] ?: null,
        $data['thailand_visit_count'] ?: null,
        $data['shop_visit_count'] ?: null,
        $data['shopping_for'] ?: null,
        $data['discovery_source'] ?: null,
        $data['customer_name'] ?: null,
        $data['customer_contact'] ?: null,
        $data['customer_email'] ?: null,
        $json,
        $token,
    ]);
}

function rc_get_session_full_by_token(string $token): ?array {
    global $pdo;
    if (!review_sessions_table_exists()) return null;
    $stmt = $pdo->prepare(
        "SELECT s.*, c.slug AS campaign_slug, c.name_en AS campaign_name_en, c.name_th AS campaign_name_th,
                c.notify_on_claim, c.notify_telegram_enabled,
                st.name AS staff_name, st.staff_code,
                sl.name_en AS branch_name_en, sl.name_th AS branch_name_th
           FROM review_campaign_sessions s
           LEFT JOIN review_campaigns c ON c.id = s.campaign_id
           LEFT JOIN review_campaign_staff st ON st.id = s.staff_id
           LEFT JOIN store_locations sl ON sl.id = s.store_location_id
          WHERE s.session_token = ?
          LIMIT 1"
    );
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function rc_get_session_by_token(string $token): ?array {
    global $pdo;
    if (!review_sessions_table_exists()) return null;
    $stmt = $pdo->prepare("SELECT * FROM review_campaign_sessions WHERE session_token = ? LIMIT 1");
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function rc_get_session_by_claim_code(string $code): ?array {
    global $pdo;
    if (!review_sessions_table_exists()) return null;
    $stmt = $pdo->prepare("SELECT * FROM review_campaign_sessions WHERE claim_code = ? LIMIT 1");
    $stmt->execute([$code]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Claim code: generate unique code, expire old sessions, check rate limit.
 * Returns ['ok' => true, 'code' => '...'] or ['ok' => false, 'error' => '...'].
 */
function rc_generate_and_save_claim_code(string $token, int $campaignId, int $rating): array {
    global $pdo;
    if (!review_sessions_table_exists()) return ['ok' => false, 'error' => 'tables_missing'];

    $sess = rc_get_session_by_token($token);
    if (!$sess) return ['ok' => false, 'error' => 'session_not_found'];
    if ($sess['campaign_id'] != $campaignId) return ['ok' => false, 'error' => 'campaign_mismatch'];

    // Already claimed — return same code (idempotent)
    if (!empty($sess['claim_code']) && $sess['claim_status'] !== 'expired') {
        return ['ok' => true, 'code' => $sess['claim_code']];
    }

    // Expire old claims based on TTL
    $campaign = rc_get_campaign_by_id($campaignId);
    $ttl = (int) ($campaign['claim_code_ttl_hours'] ?? 24);

    // Rate limit: max 3 claim-code generations per IP per day
    $ipHash = rc_ip_hash();
    $count  = (int) $pdo->prepare(
        "SELECT COUNT(*) FROM review_campaign_sessions
          WHERE ip_hash = ? AND campaign_id = ? AND claim_generated_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)"
    )->execute([$ipHash, $campaignId]) ? $pdo->query(
        "SELECT COUNT(*) FROM review_campaign_sessions
          WHERE ip_hash = " . $pdo->quote($ipHash) . " AND campaign_id = $campaignId AND claim_generated_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)"
    )->fetchColumn() : 0;
    if ($count >= 3) return ['ok' => false, 'error' => 'rate_limit'];

    // Generate a unique claim code
    $code = '';
    for ($attempts = 0; $attempts < 10; $attempts++) {
        $candidate = rc_generate_claim_code();
        $existing  = $pdo->prepare("SELECT id FROM review_campaign_sessions WHERE claim_code = ?");
        $existing->execute([$candidate]);
        if (!$existing->fetch()) {
            $code = $candidate;
            break;
        }
    }
    if ($code === '') return ['ok' => false, 'error' => 'code_generation_failed'];

    $now = date('Y-m-d H:i:s');
    $pdo->prepare(
        "UPDATE review_campaign_sessions
            SET claim_code = ?, claim_status = 'pending', claim_generated_at = ?,
                posted_confirmed_at = COALESCE(posted_confirmed_at, ?),
                self_reported_rating = ?
          WHERE session_token = ?"
    )->execute([$code, $now, $now, $rating ?: null, $token]);

    return ['ok' => true, 'code' => $code];
}

// ── Google review URL for a branch ──────────────────────────────────────────

function rc_google_review_url_for_branch(array $branch): string {
    if (!empty($branch['google_review_url'])) {
        return $branch['google_review_url'];
    }
    $lat  = $branch['latitude']  ?? 0;
    $lng  = $branch['longitude'] ?? 0;
    if ($lat != 0 && $lng != 0) {
        return 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng;
    }
    $addr = $branch['address_en'] ?? $branch['address_th'] ?? '';
    if ($addr) {
        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode($addr);
    }
    return 'https://www.google.com/maps/';
}

// ── Lang helper for the wizard ───────────────────────────────────────────────

function rc_lang(): string {
    // Review campaign wizard defaults to English for international tourists.
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['th', 'en', 'cn'], true)) {
        return $_GET['lang'];
    }
    return 'en';
}
