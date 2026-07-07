<?php
/**
 * Customer Experience Survey Campaign helpers.
 */

function survey_tables_exist(): bool {
    global $pdo;
    static $ok = null;
    if ($ok !== null) return $ok;
    try {
        $pdo->query("SELECT 1 FROM survey_campaigns LIMIT 1");
        $pdo->query("SELECT 1 FROM survey_questions LIMIT 1");
        $pdo->query("SELECT 1 FROM survey_sessions LIMIT 1");
        $pdo->query("SELECT 1 FROM survey_answers LIMIT 1");
        $ok = true;
    } catch (PDOException $e) {
        $ok = false;
    }
    return $ok;
}

function sv_get_active_campaign(string $slug): ?array {
    global $pdo;
    if (!survey_tables_exist()) return null;
    $stmt = $pdo->prepare(
        "SELECT * FROM survey_campaigns
          WHERE slug = ? AND is_active = 1
            AND (starts_at IS NULL OR starts_at <= NOW())
            AND (ends_at IS NULL OR ends_at >= NOW())
          LIMIT 1"
    );
    $stmt->execute([$slug]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function sv_get_campaign_by_id(int $id): ?array {
    global $pdo;
    if (!survey_tables_exist()) return null;
    $stmt = $pdo->prepare("SELECT * FROM survey_campaigns WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function sv_campaign_name(array $campaign, string $lang = 'en'): string {
    $col = 'name_' . $lang;
    if (!empty($campaign[$col])) return trim((string)$campaign[$col]);
    foreach (['en', 'th', 'cn'] as $fb) {
        $c = 'name_' . $fb;
        if (!empty($campaign[$c])) return trim((string)$campaign[$c]);
    }
    return (string)($campaign['slug'] ?? '');
}

function sv_reward_label(array $campaign, string $lang = 'en'): string {
    $col = 'reward_label_' . $lang;
    if (!empty($campaign[$col])) return trim((string)$campaign[$col]);
    foreach (['en', 'th', 'cn'] as $fb) {
        $c = 'reward_label_' . $fb;
        if (!empty($campaign[$c])) return trim((string)$campaign[$c]);
    }
    return '';
}

function sv_get_questions(int $campaignId): array {
    global $pdo;
    if (!survey_tables_exist()) return [];
    $stmt = $pdo->prepare(
        "SELECT * FROM survey_questions
          WHERE campaign_id = ?
          ORDER BY section_number ASC, sort_order ASC, question_number ASC"
    );
    $stmt->execute([$campaignId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function sv_questions_by_section(array $questions): array {
    $sections = [];
    foreach ($questions as $q) {
        $section = (int)$q['section_number'];
        if (!isset($sections[$section])) {
            $sections[$section] = [
                'number' => $section,
                'title' => $q['section_title_en'] ?? ('Section ' . $section),
                'questions' => [],
            ];
        }
        $sections[$section]['questions'][] = $q;
    }
    ksort($sections);
    return array_values($sections);
}

function sv_session_token(): string {
    if (!empty($_COOKIE['sv_session'])) {
        $tok = preg_replace('/[^a-f0-9\-]/', '', (string)$_COOKIE['sv_session']);
        if (strlen($tok) === 36) return $tok;
    }
    return sv_generate_uuid();
}

function sv_set_session_cookie(string $token): void {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    setcookie('sv_session', $token, [
        'expires' => time() + 86400 * 14,
        'path' => '/',
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax',
    ]);
}

function sv_generate_uuid(): string {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function sv_generate_reward_code(): string {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $code;
}

function sv_ip_hash(): string {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '';
    $ip = trim(explode(',', (string)$ip)[0]);
    return hash('sha256', $ip . 'sv_salt_2026');
}

function sv_detect_country(): string {
    $accept = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '';
    if (preg_match('/zh|cn/i', $accept)) return 'CN';
    if (preg_match('/ja/i', $accept)) return 'JP';
    if (preg_match('/ko/i', $accept)) return 'KR';
    if (preg_match('/th/i', $accept)) return 'TH';
    if (preg_match('/vi/i', $accept)) return 'VN';
    if (preg_match('/id/i', $accept)) return 'ID';
    if (preg_match('/ms/i', $accept)) return 'MY';
    if (preg_match('/en/i', $accept)) return 'US';
    return '';
}

function sv_country_code_from_answer(string $country): string {
    $map = [
        'Philippines' => 'PH',
        'China' => 'CN',
        'Thailand' => 'TH',
        'Europe' => 'EU',
        'Korea' => 'KR',
        'Japan' => 'JP',
        'Indonesia' => 'ID',
        'Malaysia' => 'MY',
        'Taiwan' => 'TW',
        'India' => 'IN',
        'Hong Kong' => 'HK',
        'Spain' => 'ES',
        'Vietnam' => 'VN',
        'USA' => 'US',
        'Myanmar' => 'MM',
    ];
    return $map[$country] ?? '';
}

function sv_get_or_create_session(string $token, int $campaignId, ?string $staffCode = null): ?array {
    global $pdo;
    if (!survey_tables_exist()) return null;

    $stmt = $pdo->prepare("SELECT * FROM survey_sessions WHERE session_token = ? LIMIT 1");
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) return $row;

    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    $now = date('Y-m-d H:i:s');
    $insert = $pdo->prepare(
        "INSERT INTO survey_sessions
            (session_token, campaign_id, staff_code, started_at, country_code, ip_hash, user_agent)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $insert->execute([
        $token,
        $campaignId,
        $staffCode !== '' ? $staffCode : null,
        $now,
        sv_detect_country() ?: null,
        sv_ip_hash(),
        $ua ?: null,
    ]);

    $id = (int)$pdo->lastInsertId();
    $stmt2 = $pdo->prepare("SELECT * FROM survey_sessions WHERE id = ? LIMIT 1");
    $stmt2->execute([$id]);
    return $stmt2->fetch(PDO::FETCH_ASSOC) ?: null;
}

function sv_get_session_by_token(string $token): ?array {
    global $pdo;
    if (!survey_tables_exist()) return null;
    $stmt = $pdo->prepare("SELECT * FROM survey_sessions WHERE session_token = ? LIMIT 1");
    $stmt->execute([$token]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function sv_clean_text($value, int $maxLen = 1000): string {
    $value = trim((string)$value);
    $value = preg_replace('/\s+/u', ' ', $value);
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLen);
    }
    return substr($value, 0, $maxLen);
}

function sv_normalize_answer($value, string $type) {
    if ($type === 'multi') {
        if (!is_array($value)) return [];
        $out = [];
        foreach ($value as $item) {
            $clean = sv_clean_text($item, 160);
            if ($clean !== '') $out[] = $clean;
        }
        return array_values(array_unique($out));
    }
    return sv_clean_text($value, $type === 'text' ? 2000 : 160);
}

function sv_save_answers(string $token, int $campaignId, array $answers, int $currentSection = 1): array {
    global $pdo;
    if (!survey_tables_exist()) return ['ok' => false, 'saved' => 0];

    $session = sv_get_or_create_session($token, $campaignId);
    if (!$session) return ['ok' => false, 'saved' => 0];
    $sessionId = (int)$session['id'];

    $questions = sv_get_questions($campaignId);
    $byId = [];
    foreach ($questions as $q) {
        $byId[(int)$q['id']] = $q;
    }

    $saved = 0;
    $upsert = $pdo->prepare(
        "INSERT INTO survey_answers (session_id, question_id, answer_json, followup_text, answered_at)
         VALUES (?, ?, ?, ?, NOW())
         ON DUPLICATE KEY UPDATE
            answer_json = VALUES(answer_json),
            followup_text = VALUES(followup_text),
            answered_at = VALUES(answered_at)"
    );

    foreach ($answers as $answer) {
        if (!is_array($answer)) continue;
        $questionId = (int)($answer['question_id'] ?? 0);
        if (!$questionId || empty($byId[$questionId])) continue;

        $question = $byId[$questionId];
        $type = (string)$question['question_type'];
        $value = sv_normalize_answer($answer['value'] ?? '', $type);
        if (($type === 'multi' && empty($value)) || ($type !== 'multi' && $value === '')) {
            continue;
        }
        $followup = sv_clean_text($answer['followup'] ?? '', 1000);
        $upsert->execute([
            $sessionId,
            $questionId,
            json_encode($value, JSON_UNESCAPED_UNICODE),
            $followup !== '' ? $followup : null,
        ]);
        $saved++;

        if ((int)$question['question_number'] === 1 && is_string($value)) {
            $code = sv_country_code_from_answer($value);
            $pdo->prepare("UPDATE survey_sessions SET country_code = ? WHERE id = ?")
                ->execute([$code ?: null, $sessionId]);
        }
    }

    $pdo->prepare("UPDATE survey_sessions SET current_section = GREATEST(current_section, ?) WHERE id = ?")
        ->execute([max(1, $currentSection), $sessionId]);

    return ['ok' => true, 'saved' => $saved, 'session_id' => $sessionId];
}

function sv_generate_and_save_reward_code(string $token, int $campaignId): array {
    global $pdo;
    if (!survey_tables_exist()) return ['ok' => false, 'error' => 'tables_missing'];

    $session = sv_get_session_by_token($token);
    if (!$session) return ['ok' => false, 'error' => 'session_not_found'];
    if ((int)$session['campaign_id'] !== $campaignId) return ['ok' => false, 'error' => 'campaign_mismatch'];
    if (!empty($session['reward_code'])) {
        return ['ok' => true, 'code' => $session['reward_code']];
    }

    $code = '';
    for ($attempts = 0; $attempts < 12; $attempts++) {
        $candidate = sv_generate_reward_code();
        $check = $pdo->prepare("SELECT id FROM survey_sessions WHERE reward_code = ? LIMIT 1");
        $check->execute([$candidate]);
        if (!$check->fetch()) {
            $code = $candidate;
            break;
        }
    }
    if ($code === '') return ['ok' => false, 'error' => 'code_generation_failed'];

    $now = date('Y-m-d H:i:s');
    $pdo->prepare(
        "UPDATE survey_sessions
            SET reward_code = ?, completed_at = COALESCE(completed_at, ?), is_complete = 1, current_section = 7
          WHERE session_token = ?"
    )->execute([$code, $now, $token]);

    return ['ok' => true, 'code' => $code];
}

function sv_finalize_session(string $token, int $campaignId): array {
    global $pdo;
    $campaign = sv_get_campaign_by_id($campaignId);
    if (!$campaign) return ['ok' => false, 'error' => 'invalid_campaign'];

    $rewardType = (string)($campaign['reward_type'] ?? 'claim_code');
    if ($rewardType === 'none') {
        $pdo->prepare("UPDATE survey_sessions SET completed_at = COALESCE(completed_at, NOW()), is_complete = 1, current_section = 7 WHERE session_token = ? AND campaign_id = ?")
            ->execute([$token, $campaignId]);
        return ['ok' => true, 'reward_type' => 'none', 'code' => ''];
    }
    if ($rewardType === 'coupon_code') {
        $code = trim((string)($campaign['coupon_code'] ?? ''));
        $pdo->prepare("UPDATE survey_sessions SET reward_code = ?, completed_at = COALESCE(completed_at, NOW()), is_complete = 1, current_section = 7 WHERE session_token = ? AND campaign_id = ?")
            ->execute([$code ?: null, $token, $campaignId]);
        return ['ok' => true, 'reward_type' => 'coupon_code', 'code' => $code];
    }

    $res = sv_generate_and_save_reward_code($token, $campaignId);
    $res['reward_type'] = 'claim_code';
    return $res;
}

function sv_session_payload_for_sheet(string $token): ?array {
    global $pdo;
    if (!survey_tables_exist()) return null;

    $stmt = $pdo->prepare(
        "SELECT s.*, c.slug AS campaign_slug, c.name_en AS campaign_name_en, c.name_th AS campaign_name_th
           FROM survey_sessions s
           JOIN survey_campaigns c ON c.id = s.campaign_id
          WHERE s.session_token = ?
          LIMIT 1"
    );
    $stmt->execute([$token]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$session) return null;

    $stmt2 = $pdo->prepare(
        "SELECT q.question_number, q.question_text_en, a.answer_json, a.followup_text
           FROM survey_answers a
           JOIN survey_questions q ON q.id = a.question_id
          WHERE a.session_id = ?
          ORDER BY q.question_number ASC"
    );
    $stmt2->execute([(int)$session['id']]);

    $answers = [];
    foreach ($stmt2->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $num = (int)$row['question_number'];
        $value = json_decode((string)$row['answer_json'], true);
        if (is_array($value)) {
            $value = implode(', ', array_map('strval', $value));
        }
        $answers['q' . $num] = (string)$value;
        if (!empty($row['followup_text'])) {
            $answers['q' . $num . '_followup'] = (string)$row['followup_text'];
        }
    }

    return [
        'submitted_at' => $session['completed_at'] ?: date('Y-m-d H:i:s'),
        'campaign' => $session['campaign_name_en'] ?: $session['campaign_slug'],
        'campaign_slug' => $session['campaign_slug'],
        'session_id' => (int)$session['id'],
        'session_token' => $session['session_token'],
        'staff_code' => $session['staff_code'] ?: '',
        'reward_code' => $session['reward_code'] ?: '',
        'country_code' => $session['country_code'] ?: '',
        'started_at' => $session['started_at'],
        'completed_at' => $session['completed_at'] ?: '',
        'answers' => $answers,
        // Flat fields for Google Apps Script appendRow convenience.
        'country' => $answers['q1'] ?? '',
        'first_time' => $answers['q2'] ?? '',
        'traveling_with' => $answers['q3'] ?? '',
        'favorite_products' => $answers['q4'] ?? '',
        'shopping_reasons' => $answers['q5'] ?? '',
        'time_in_store' => $answers['q6'] ?? '',
        'experience_ideas' => $answers['q7'] ?? '',
        'memorable_ideas' => $answers['q8'] ?? '',
        'impressed_store' => $answers['q9'] ?? '',
        'impressed_reason' => $answers['q9_followup'] ?? '',
        'shipping_interest' => $answers['q10'] ?? '',
        'delivery_services' => $answers['q11'] ?? '',
        'hotel_delivery_interest' => $answers['q12'] ?? '',
        'shopping_problems' => $answers['q13'] ?? '',
        'shipping_support' => $answers['q14'] ?? '',
        'live_watched' => $answers['q15'] ?? '',
        'live_platform' => $answers['q16'] ?? '',
        'live_interest' => $answers['q17'] ?? '',
        'live_content' => $answers['q18'] ?? '',
        'live_shipping_interest' => $answers['q19'] ?? '',
        'social_trigger' => $answers['q20'] ?? '',
        'social_platform' => $answers['q21'] ?? '',
        'missing_in_thai_souvenir' => $answers['q22'] ?? '',
        'dream_experience' => $answers['q23'] ?? '',
        'member_interest' => $answers['q24'] ?? '',
        'member_benefits' => $answers['q25'] ?? '',
        'member_channels' => $answers['q26'] ?? '',
        'after_return_online_interest' => $answers['q27'] ?? '',
    ];
}

function sv_send_to_google_sheet(string $token): array {
    global $pdo;
    $enabled = function_exists('setting') ? setting('survey_google_sheet_enabled', '0') : '0';
    $webhookUrl = function_exists('setting') ? trim((string)setting('survey_google_sheet_webhook_url', '')) : '';
    $secret = function_exists('setting') ? trim((string)setting('survey_google_sheet_secret', '')) : '';

    if ($enabled !== '1') return ['success' => false, 'skipped' => true, 'message' => 'Google Sheet sync disabled'];
    if ($webhookUrl === '') return ['success' => false, 'skipped' => true, 'message' => 'Google Sheet webhook URL not configured'];

    $payload = sv_session_payload_for_sheet($token);
    if (!$payload) return ['success' => false, 'message' => 'Survey session not found'];
    $payload['secret'] = $secret;

    $ch = curl_init($webhookUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err || $httpCode < 200 || $httpCode >= 300) {
        $msg = $err ?: ('HTTP ' . $httpCode . ': ' . substr((string)$response, 0, 500));
        $pdo->prepare("UPDATE survey_sessions SET sheet_sync_error = ? WHERE session_token = ?")
            ->execute([$msg, $token]);
        if (function_exists('setting')) {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('survey_google_sheet_last_error', ?) ON DUPLICATE KEY UPDATE setting_value = ?")
                ->execute([$msg, $msg]);
        }
        return ['success' => false, 'message' => $msg];
    }

    $decoded = json_decode((string)$response, true);
    if (is_array($decoded) && isset($decoded['ok']) && !$decoded['ok']) {
        $msg = (string)($decoded['error'] ?? 'Google Apps Script returned ok=false');
        $pdo->prepare("UPDATE survey_sessions SET sheet_sync_error = ? WHERE session_token = ?")
            ->execute([$msg, $token]);
        return ['success' => false, 'message' => $msg];
    }

    $pdo->prepare("UPDATE survey_sessions SET sheet_synced_at = NOW(), sheet_sync_error = NULL WHERE session_token = ?")
        ->execute([$token]);
    $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('survey_google_sheet_last_error', '') ON DUPLICATE KEY UPDATE setting_value = ''")
        ->execute();
    return ['success' => true, 'message' => 'Survey synced to Google Sheet'];
}
