<?php
/**
 * Notification System
 * - LINE Messaging API (push message / broadcast)
 * - Email via SMTP (Gmail) using cURL-based approach
 * - Browser notification handled in admin JS
 */

// ============================================================
// LINE Messaging API (replaces deprecated LINE Notify)
// ============================================================

function isValidLineId($id) {
    if (empty($id)) return false;
    // User ID starts with U, Group ID starts with C, Room ID starts with R — all + 32 hex
    return preg_match('/^[UCR][0-9a-f]{32}$/i', $id);
}

/** Strip BOM/whitespace from pasted LINE push targets (fixes common copy-paste issues). */
function normalizeLineTargetId($id) {
    $id = (string) $id;
    if ($id !== '' && strncmp($id, "\xEF\xBB\xBF", 3) === 0) {
        $id = substr($id, 3);
    }
    $id = preg_replace('/\s+/u', '', trim($id));

    return $id;
}

function getLineIdType($id) {
    if (empty($id)) return 'none';
    $first = strtoupper($id[0] ?? '');
    if ($first === 'U') return 'user';
    if ($first === 'C') return 'group';
    if ($first === 'R') return 'room';
    return 'unknown';
}

function sendLineMessage($message, $channelToken = null, $targetId = null) {
    global $pdo;

    $settings = getNotifySettings();
    if (!$channelToken) {
        $channelToken = $settings['notify_line_channel_token'] ?? '';
    }

    if (empty($channelToken)) return ['success' => false, 'message' => 'No LINE Channel Access Token configured'];

    if ($targetId !== null && $targetId !== '') {
        $targetId = normalizeLineTargetId((string) $targetId);
    } else {
        $targetId = null;
    }

    // Resolve target based on send_mode setting
    if (!$targetId) {
        $sendMode = $settings['notify_line_send_mode'] ?? 'broadcast';
        $groupId = normalizeLineTargetId($settings['notify_line_group_id'] ?? '');
        $userId = normalizeLineTargetId($settings['notify_line_user_id'] ?? '');

        if ($sendMode === 'group' && isValidLineId($groupId)) {
            $targetId = $groupId;
        } elseif ($sendMode === 'user' && isValidLineId($userId)) {
            $targetId = $userId;
        }
        // 'broadcast' mode → targetId stays null → will use broadcast API
    }

    // Validate target ID format if provided
    if (!empty($targetId) && !isValidLineId($targetId)) {
        $type = getLineIdType($targetId);
        return [
            'success' => false,
            'message' => "Invalid LINE ID format '{$targetId}'. "
                . "User ID starts with 'U', Group ID starts with 'C' — each followed by 32 hex characters. "
                . "Find them at LINE Developers Console."
        ];
    }

    $messages = [['type' => 'text', 'text' => $message]];

    if (!empty($targetId)) {
        $url = 'https://api.line.me/v2/bot/message/push';
        $body = json_encode(['to' => $targetId, 'messages' => $messages]);
        $idType = getLineIdType($targetId);
        $method = "push to {$idType}";
    } else {
        $url = 'https://api.line.me/v2/bot/message/broadcast';
        $body = json_encode(['messages' => $messages]);
        $method = 'broadcast';
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $channelToken,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) return ['success' => false, 'message' => 'cURL error: ' . $err];
    if ($httpCode !== 200) {
        $decoded = json_decode($response, true);
        $errMsg = $decoded['message'] ?? $response;
        return ['success' => false, 'message' => 'LINE API error (HTTP ' . $httpCode . '): ' . $errMsg];
    }

    return ['success' => true, 'message' => "LINE message sent via {$method}!"];
}

// ============================================================
// Telegram Bot API
// ============================================================

function sendTelegramMessage($message, $botToken = null, $chatId = null) {
    $settings = getNotifySettings();
    $botToken = $botToken ?: ($settings['notify_telegram_bot_token'] ?? '');
    $chatId = $chatId ?: ($settings['notify_telegram_chat_id'] ?? '');
    $botToken = trim((string) $botToken);
    $chatId = trim((string) $chatId);

    if ($botToken === '' || $chatId === '') {
        return ['success' => false, 'message' => 'Telegram Bot Token or Chat ID not configured'];
    }

    $url = 'https://api.telegram.org/bot' . rawurlencode($botToken) . '/sendMessage';
    $body = http_build_query([
        'chat_id' => $chatId,
        'text' => $message,
        'parse_mode' => 'HTML',
        'disable_web_page_preview' => '1',
    ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) return ['success' => false, 'message' => 'Telegram cURL error: ' . $err];
    if ($httpCode !== 200) {
        $decoded = json_decode((string) $response, true);
        return ['success' => false, 'message' => 'Telegram API error: ' . ($decoded['description'] ?? $response)];
    }
    return ['success' => true, 'message' => 'Telegram message sent'];
}

// ============================================================
// Email via Gmail SMTP (using cURL + base64)
// ============================================================

function sendEmailNotify($subject, $body, $toEmail = null) {
    $settings = getNotifySettings();
    $toEmail = $toEmail ?: ($settings['notify_email_address'] ?? '');
    if (empty($toEmail)) return ['success' => false, 'message' => 'No email configured'];

    $smtpHost = $settings['notify_smtp_host'] ?? '';
    $smtpPort = intval($settings['notify_smtp_port'] ?? 587);
    $smtpUser = $settings['notify_smtp_user'] ?? '';
    $smtpPass = $settings['notify_smtp_pass'] ?? '';

    // If SMTP is configured, use it
    if (!empty($smtpHost) && !empty($smtpUser) && !empty($smtpPass)) {
        return sendSmtpEmail($smtpHost, $smtpPort, $smtpUser, $smtpPass, $toEmail, $subject, $body);
    }

    // Fallback: try PHP mail()
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: 100 Baht Shop <noreply@100bahtshop.com>\r\n";

    $htmlBody = wrapEmailHtml($subject, $body);
    $sent = @mail($toEmail, $subject, $htmlBody, $headers);
    return $sent
        ? ['success' => true, 'message' => 'Email sent to ' . $toEmail]
        : ['success' => false, 'message' => 'PHP mail() failed. Please configure SMTP settings for reliable email delivery.'];
}

function sendSmtpEmail($host, $port, $user, $pass, $to, $subject, $bodyHtml) {
    $htmlBody = wrapEmailHtml($subject, $bodyHtml);

    $boundary = md5(uniqid());
    $message = "From: 100 Baht Shop <{$user}>\r\n"
        . "To: {$to}\r\n"
        . "Subject: {$subject}\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "\r\n"
        . $htmlBody;

    $errno = 0;
    $errstr = '';
    $secure = ($port == 465) ? 'ssl' : 'tls';
    $prefix = ($port == 465) ? 'ssl://' : '';

    $socket = @fsockopen($prefix . $host, $port, $errno, $errstr, 10);
    if (!$socket) return ['success' => false, 'message' => "Cannot connect to SMTP: {$errstr} ({$errno})"];

    $resp = smtpRead($socket);

    // EHLO
    smtpCmd($socket, "EHLO localhost");

    // STARTTLS for port 587
    if ($port == 587) {
        smtpCmd($socket, "STARTTLS");
        stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        smtpCmd($socket, "EHLO localhost");
    }

    // AUTH LOGIN
    smtpCmd($socket, "AUTH LOGIN");
    smtpCmd($socket, base64_encode($user));
    $authResp = smtpCmd($socket, base64_encode($pass));
    if (strpos($authResp, '235') === false && strpos($authResp, '334') === false) {
        fclose($socket);
        return ['success' => false, 'message' => 'SMTP auth failed. Check username/password. If using Gmail, use App Password.'];
    }

    smtpCmd($socket, "MAIL FROM:<{$user}>");
    smtpCmd($socket, "RCPT TO:<{$to}>");
    smtpCmd($socket, "DATA");
    fwrite($socket, $message . "\r\n.\r\n");
    $dataResp = smtpRead($socket);
    smtpCmd($socket, "QUIT");
    fclose($socket);

    if (strpos($dataResp, '250') !== false) {
        return ['success' => true, 'message' => 'Email sent to ' . $to . ' via SMTP'];
    }
    return ['success' => false, 'message' => 'SMTP send failed: ' . $dataResp];
}

function smtpCmd($socket, $cmd) {
    fwrite($socket, $cmd . "\r\n");
    return smtpRead($socket);
}

function smtpRead($socket) {
    $data = '';
    while ($line = fgets($socket, 512)) {
        $data .= $line;
        if (substr($line, 3, 1) == ' ') break;
    }
    return $data;
}

function wrapEmailHtml($subject, $body) {
    return '<div style="font-family:sans-serif;max-width:500px;margin:0 auto;padding:20px;background:#f9f9f9;border-radius:12px;">'
        . '<div style="background:#E30613;color:white;padding:15px 20px;border-radius:8px;margin-bottom:15px;">'
        . '<h2 style="margin:0;font-size:16px;">' . htmlspecialchars($subject) . '</h2></div>'
        . '<div style="background:white;padding:15px 20px;border-radius:8px;border:1px solid #eee;">'
        . $body
        . '</div>'
        . '<p style="text-align:center;color:#999;font-size:11px;margin-top:15px;">100 Baht Shop Thailand</p>'
        . '</div>';
}

// ============================================================
// Helper: load notification settings
// ============================================================

function getNotifySettings() {
    global $pdo;
    static $cache = null;
    if ($cache !== null) return $cache;

    $cache = [];
    $rows = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'notify_%'")->fetchAll();
    foreach ($rows as $r) $cache[$r['setting_key']] = $r['setting_value'];
    return $cache;
}

// ============================================================
// High-level notification triggers
// ============================================================

function notifyNewChat($customerName, $message) {
    $settings = getNotifySettings();
    if (($settings['notify_on_chat'] ?? '1') !== '1') return;

    $name = $customerName ?: 'Guest';
    $msgPreview = mb_substr($message, 0, 100);

    // LINE Messaging API
    if (($settings['notify_line_enabled'] ?? '0') === '1' && !empty($settings['notify_line_channel_token'])) {
        $lineMsg = "💬 New Chat Message\n"
            . "👤 From: {$name}\n"
            . "📝 {$msgPreview}\n"
            . "🕐 " . date('H:i d/m/Y');
        sendLineMessage($lineMsg);
    }

    // Email
    if (($settings['notify_email_enabled'] ?? '0') === '1' && !empty($settings['notify_email_address'])) {
        $emailBody = '<p><strong>From:</strong> ' . htmlspecialchars($name) . '</p>'
            . '<p><strong>Message:</strong></p>'
            . '<p style="background:#f0f0f0;padding:10px;border-radius:6px;">' . nl2br(htmlspecialchars($message)) . '</p>'
            . '<p style="color:#999;font-size:12px;">Received at ' . date('Y-m-d H:i:s') . '</p>';
        sendEmailNotify('New Chat from ' . $name, $emailBody);
    }
}

/**
 * @param array<string, mixed> $opts Optional: branch_code, line_extra, cart_items, phone (for LINE summary)
 */
function notifyNewOrder($orderNumber, $customerName, $total, array $opts = []) {
    $settings = getNotifySettings();
    if (($settings['notify_on_order'] ?? '1') !== '1') {
        return;
    }

    $branchCode = strtolower(trim((string) ($opts['branch_code'] ?? 'main')));
    if ($branchCode === '') {
        $branchCode = 'main';
    }
    $extra = trim((string) ($opts['line_extra'] ?? ''));
    $phone = trim((string) ($opts['phone'] ?? ''));

    if (($settings['notify_line_enabled'] ?? '0') === '1' && !empty($settings['notify_line_channel_token'])) {
        $prefix = $branchCode !== 'main' ? '[' . strtoupper($branchCode) . '] ' : '';
        $lineMsg = $prefix . "🛒 New Order!\n\n"
            . "Order Number: {$orderNumber}\n"
            . 'Name: ' . $customerName . "\n"
            . 'Phone number: ' . ($phone !== '' ? $phone : '—') . "\n"
            . 'Total: ฿' . number_format($total) . "\n";
        if ($extra !== '') {
            $lineMsg .= 'Location / note: ' . $extra . "\n";
        }
        $items = $opts['cart_items'] ?? null;
        if (is_array($items) && $items !== []) {
            $lines = [];
            $n = 0;
            foreach ($items as $row) {
                if ($n >= 5) {
                    break;
                }
                $name = (string) ($row['name'] ?? '');
                $q = (int) ($row['cart_qty'] ?? $row['quantity'] ?? 0);
                if ($name !== '' && $q > 0) {
                    $lines[] = '· ' . $name . ' x' . $q;
                    $n++;
                }
            }
            if ($lines !== []) {
                $lineMsg .= "\nItems:\n" . implode("\n", $lines);
                if (count($items) > 5) {
                    $lineMsg .= "\n…";
                }
            }
        }
        $lineMsg .= "\n\nTime: " . date('H:i d/m/Y');

        $ptnGroup = normalizeLineTargetId($settings['notify_line_group_id_ptn'] ?? '');
        if ($branchCode === 'ptn' && $ptnGroup !== '' && isValidLineId($ptnGroup)) {
            $ptnResult = sendLineMessage($lineMsg, null, $ptnGroup);
            if (empty($ptnResult['success'])) {
                // Push to PTN group failed (e.g. bot not in group, revoked ID) — use default routing
                sendLineMessage($lineMsg);
            }
        } else {
            sendLineMessage($lineMsg);
        }
    }

    if (($settings['notify_email_enabled'] ?? '0') === '1' && !empty($settings['notify_email_address'])) {
        $emailBody = '<p><strong>Order Number:</strong> ' . htmlspecialchars($orderNumber) . '</p>'
            . '<p><strong>Name:</strong> ' . htmlspecialchars($customerName) . '</p>'
            . ($phone !== '' ? '<p><strong>Phone number:</strong> ' . htmlspecialchars($phone) . '</p>' : '')
            . '<p><strong>Total:</strong> ฿' . number_format($total) . '</p>';
        sendEmailNotify('New Order #' . $orderNumber, $emailBody);
    }
}

function notifyReviewCampaignClaim(array $session): array {
    global $pdo;
    $settings = getNotifySettings();
    if (($settings['notify_on_review_claim'] ?? '1') !== '1') {
        return [];
    }
    if (($session['notify_on_claim'] ?? '1') === '0') {
        return [];
    }

    $campaign = trim((string)($session['campaign_name_en'] ?? $session['campaign_name_th'] ?? $session['campaign_slug'] ?? 'Google Review Campaign'));
    $branch = trim((string)($session['branch_name_en'] ?? $session['branch_name_th'] ?? '—'));
    $staff = trim((string)($session['staff_name'] ?? $session['staff_code'] ?? '—'));
    $code = trim((string)($session['claim_code'] ?? '—'));
    $rating = (int)($session['self_reported_rating'] ?? 0);
    $country = trim((string)($session['customer_country'] ?? $session['country_code'] ?? '—'));
    $thVisits = trim((string)($session['thailand_visit_count'] ?? '—'));
    $shopVisits = trim((string)($session['shop_visit_count'] ?? '—'));
    $source = trim((string)($session['discovery_source'] ?? '—'));
    $shoppingFor = trim((string)($session['shopping_for'] ?? '—'));
    $contact = trim((string)($session['customer_contact'] ?? $session['customer_email'] ?? ''));

    $lineMsg = "⭐ New Google Review Claim\n\n"
        . "Campaign: {$campaign}\n"
        . "Branch: {$branch}\n"
        . "Staff: {$staff}\n"
        . "Claim Code: {$code}\n"
        . "Rating: " . ($rating > 0 ? str_repeat('★', $rating) : '—') . "\n"
        . "Country: {$country}\n"
        . "Thailand visits: {$thVisits}\n"
        . "Shop visits: {$shopVisits}\n"
        . "Shopping for: {$shoppingFor}\n"
        . "Found us: {$source}\n"
        . ($contact !== '' ? "Contact: {$contact}\n" : '')
        . "\nTime: " . date('H:i d/m/Y');

    $emailBody = '<p><strong>Campaign:</strong> ' . htmlspecialchars($campaign) . '</p>'
        . '<p><strong>Branch:</strong> ' . htmlspecialchars($branch) . '</p>'
        . '<p><strong>Staff:</strong> ' . htmlspecialchars($staff) . '</p>'
        . '<p><strong>Claim Code:</strong> <span style="font-size:20px;font-weight:bold;color:#E30613;">' . htmlspecialchars($code) . '</span></p>'
        . '<p><strong>Rating:</strong> ' . htmlspecialchars($rating > 0 ? str_repeat('★', $rating) : '—') . '</p>'
        . '<p><strong>Country:</strong> ' . htmlspecialchars($country) . '</p>'
        . '<p><strong>Thailand visits:</strong> ' . htmlspecialchars($thVisits) . '</p>'
        . '<p><strong>Shop visits:</strong> ' . htmlspecialchars($shopVisits) . '</p>'
        . '<p><strong>Shopping for:</strong> ' . htmlspecialchars($shoppingFor) . '</p>'
        . '<p><strong>Found us:</strong> ' . htmlspecialchars($source) . '</p>'
        . ($contact !== '' ? '<p><strong>Contact:</strong> ' . htmlspecialchars($contact) . '</p>' : '')
        . '<p style="color:#999;font-size:12px;">' . date('Y-m-d H:i:s') . '</p>';

    $sent = [];
    if (($settings['notify_line_enabled'] ?? '0') === '1' && !empty($settings['notify_line_channel_token'])) {
        $r = sendLineMessage($lineMsg);
        if (!empty($r['success'])) $sent[] = 'line';
    }
    if (($settings['notify_email_enabled'] ?? '0') === '1' && !empty($settings['notify_email_address'])) {
        $r = sendEmailNotify('New Google Review Claim: ' . $code, $emailBody);
        if (!empty($r['success'])) $sent[] = 'email';
    }
    $telegramCampaignEnabled = (string)($session['notify_telegram_enabled'] ?? '0') === '1';
    if (($settings['notify_telegram_enabled'] ?? '0') === '1' && $telegramCampaignEnabled) {
        $telegramMsg = '<b>New Google Review Claim</b>' . "\n\n"
            . 'Campaign: ' . htmlspecialchars($campaign) . "\n"
            . 'Branch: ' . htmlspecialchars($branch) . "\n"
            . 'Staff: ' . htmlspecialchars($staff) . "\n"
            . 'Claim Code: <b>' . htmlspecialchars($code) . "</b>\n"
            . 'Rating: ' . htmlspecialchars($rating > 0 ? str_repeat('★', $rating) : '—') . "\n"
            . 'Country: ' . htmlspecialchars($country) . "\n"
            . 'Thailand visits: ' . htmlspecialchars($thVisits) . "\n"
            . 'Shop visits: ' . htmlspecialchars($shopVisits) . "\n"
            . 'Found us: ' . htmlspecialchars($source);
        $r = sendTelegramMessage($telegramMsg);
        if (!empty($r['success'])) $sent[] = 'telegram';
    }

    if (!empty($session['id'])) {
        $pdo->prepare("UPDATE review_campaign_sessions SET notification_sent_at = NOW(), notification_channels_json = ? WHERE id = ?")
            ->execute([json_encode($sent), (int)$session['id']]);
    }

    return $sent;
}

/**
 * Email the customer their order summary (uses same SMTP as admin notifications).
 */
function notifyCustomerOrderConfirmation($customerEmail, $customerName, $orderNumber, $total, $cartItems, $shippingCost = 0, $isInternational = false) {
    if (empty($customerEmail) || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
        return;
    }
    $settings = getNotifySettings();
    if (($settings['notify_customer_order_email'] ?? '1') !== '1') {
        return;
    }

    $rows = '';
    foreach ($cartItems as $item) {
        $q = (int) ($item['cart_qty'] ?? $item['quantity'] ?? 1);
        $rows .= '<tr><td>' . htmlspecialchars($item['name'] ?? '') . '</td><td style="text-align:center">' . $q
            . '</td><td style="text-align:right">฿' . number_format($item['price'] ?? 0) . '</td></tr>';
    }

    if ($isInternational) {
        $shopEmail = trim((string) setting('contact_email', ''));
        $shopWa = trim((string) setting('contact_whatsapp', ''));
        $subject = 'Order received — we will contact you — ' . $orderNumber;
        $body = '<p>Hi ' . htmlspecialchars($customerName) . ',</p>'
            . '<p>Thank you for your international order. We have received:</p>'
            . '<p><strong>' . htmlspecialchars($orderNumber) . '</strong></p>'
            . '<table style="border-collapse:collapse;width:100%;max-width:480px" cellpadding="8">'
            . '<thead><tr style="background:#f3f4f6"><th align="left">Item</th><th>Qty</th><th align="right">Price</th></tr></thead>'
            . '<tbody>' . $rows . '</tbody></table>'
            . '<p>Product subtotal: ฿' . number_format($total - $shippingCost) . '<br>'
            . 'Shipping: to be confirmed<br>'
            . '<strong>Estimated total: ฿' . number_format($total) . '</strong> (final amount may change after shipping quote)</p>'
            . '<p><strong>What happens next?</strong></p>'
            . '<ul>'
            . '<li>Our team will review your order within 24–48 hours.</li>'
            . '<li>We will confirm your shipping address and send a shipping quote.</li>'
            . '<li>We will share international payment options (bank transfer, PayPal, etc.).</li>'
            . '</ul>'
            . '<p>You do <strong>not</strong> need to pay via Thai PromptPay or cash on delivery.</p>';
        if ($shopEmail !== '' || $shopWa !== '') {
            $body .= '<p>Questions? Contact us:';
            if ($shopEmail !== '') {
                $body .= ' <a href="mailto:' . htmlspecialchars($shopEmail) . '">' . htmlspecialchars($shopEmail) . '</a>';
            }
            if ($shopWa !== '') {
                $body .= ($shopEmail !== '' ? ' · ' : ' ') . 'WhatsApp ' . htmlspecialchars($shopWa);
            }
            $body .= '</p>';
        }
    } else {
        $subject = 'Order received — ' . $orderNumber;
        $body = '<p>Hi ' . htmlspecialchars($customerName) . ',</p>'
            . '<p>Thank you for your order. We have received:</p>'
            . '<p><strong>' . htmlspecialchars($orderNumber) . '</strong></p>'
            . '<table style="border-collapse:collapse;width:100%;max-width:480px" cellpadding="8">'
            . '<thead><tr style="background:#f3f4f6"><th align="left">Item</th><th>Qty</th><th align="right">Price</th></tr></thead>'
            . '<tbody>' . $rows . '</tbody></table>'
            . '<p>Shipping: ฿' . number_format($shippingCost) . '<br>'
            . '<strong>Total: ฿' . number_format($total) . '</strong></p>'
            . '<p style="color:#666;font-size:12px">You can track your order on our website.</p>';
    }

    $smtpHost = $settings['notify_smtp_host'] ?? '';
    $smtpPort = (int) ($settings['notify_smtp_port'] ?? 587);
    $smtpUser = $settings['notify_smtp_user'] ?? '';
    $smtpPass = $settings['notify_smtp_pass'] ?? '';
    if (!empty($smtpHost) && !empty($smtpUser) && !empty($smtpPass)) {
        sendSmtpEmail($smtpHost, $smtpPort, $smtpUser, $smtpPass, $customerEmail, $subject, $body);

        return;
    }

    $headers = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\n"
        . 'From: 100 Baht Shop <noreply@100bahtshop.local>' . "\r\n";
    @mail($customerEmail, $subject, wrapEmailHtml($subject, $body), $headers);
}

// ============================================================
// Admin → customer order emails
// ============================================================

function order_customer_email_smtp_ready(): bool {
    $settings = getNotifySettings();
    $smtpHost = trim((string) ($settings['notify_smtp_host'] ?? ''));
    $smtpUser = trim((string) ($settings['notify_smtp_user'] ?? ''));
    $smtpPass = trim((string) ($settings['notify_smtp_pass'] ?? ''));

    return $smtpHost !== '' && $smtpUser !== '' && $smtpPass !== '';
}

/** @return array<string, array{label:string, lang:string, subject:string, body:string}> */
function order_email_templates(): array {
    return [
        'intl_awaiting' => [
            'label' => 'Intl — Awaiting confirmation (EN)',
            'lang' => 'en',
            'subject' => 'Your order {{order_number}} — 100 Baht Shop',
            'body' => "Hi {{customer_name}},\n\n"
                . "Thank you for your order {{order_number}}.\n\n"
                . "We are preparing an international shipping quote for delivery to {{country}}. "
                . "Could you please confirm:\n"
                . "1. Full shipping address (including postal code)\n"
                . "2. Phone number for courier contact\n\n"
                . "We will reply within 24–48 hours with shipping cost and payment options.\n\n"
                . "Order total (products + estimated shipping): ฿{{total}}\n"
                . "Shipping: to be confirmed\n\n"
                . "Best regards,\n100 Baht Shop Team\n{{shop_email}}",
        ],
        'intl_shipping_quote' => [
            'label' => 'Intl — Shipping quote ready (EN)',
            'lang' => 'en',
            'subject' => 'Shipping quote for order {{order_number}}',
            'body' => "Hi {{customer_name}},\n\n"
                . "Your shipping quote for order {{order_number}} is ready.\n\n"
                . "Products: ฿{{subtotal}}\n"
                . "International shipping: ฿{{shipping_cost}}\n"
                . "Grand total: ฿{{grand_total}}\n\n"
                . "Payment instructions:\n{{payment_instructions}}\n\n"
                . "Please complete payment by {{valid_until}} so we can ship your order.\n\n"
                . "If you have any questions, reply to this email or contact us on WhatsApp: {{shop_whatsapp}}\n\n"
                . "Best regards,\n100 Baht Shop Team\n{{shop_email}}",
        ],
        'intl_payment_reminder' => [
            'label' => 'Intl — Payment reminder (EN)',
            'lang' => 'en',
            'subject' => 'Payment reminder — order {{order_number}}',
            'body' => "Hi {{customer_name}},\n\n"
                . "This is a friendly reminder about your order {{order_number}} (total ฿{{total}}).\n\n"
                . "We have not received payment yet. Please let us know if you need help with international transfer or PayPal.\n\n"
                . "Payment instructions:\n{{payment_instructions}}\n\n"
                . "Best regards,\n100 Baht Shop Team\n{{shop_email}}",
        ],
        'th_order_followup' => [
            'label' => 'TH — ติดตามออเดอร์',
            'lang' => 'th',
            'subject' => 'ออเดอร์ {{order_number}} — 100 Baht Shop',
            'body' => "สวัสดีค่ะคุณ {{customer_name}}\n\n"
                . "ขอบคุณสำหรับออเดอร์ {{order_number}}\n\n"
                . "ยอดรวม ฿{{total}}\n"
                . "สถานะ: {{status}}\n\n"
                . "หากมีคำถามหรือต้องการแก้ไขที่อยู่จัดส่ง กรุณาตอบกลับอีเมลนี้ค่ะ\n\n"
                . "100 Baht Shop\n{{shop_email}}",
        ],
        'custom' => [
            'label' => 'Custom (blank)',
            'lang' => 'en',
            'subject' => 'Regarding your order {{order_number}}',
            'body' => "Hi {{customer_name}},\n\n\n\nBest regards,\n100 Baht Shop Team",
        ],
    ];
}

function order_email_default_template_key(array $order): string {
    return order_is_international_order($order)
        ? 'intl_awaiting'
        : 'th_order_followup';
}

/** @param array<string, mixed> $order */
function order_email_merge_placeholders(string $text, array $order, array $extra = []): string {
    $shopEmail = trim((string) setting('contact_email', ''));
    $shopWa = trim((string) setting('contact_whatsapp', ''));
    $subtotal = (float) ($order['subtotal'] ?? 0);
    $shippingCost = (float) ($extra['shipping_cost'] ?? $order['shipping_cost'] ?? 0);
    $total = (float) ($order['total'] ?? 0);
    $grandTotal = isset($extra['grand_total']) && $extra['grand_total'] !== ''
        ? (float) $extra['grand_total']
        : ($subtotal + $shippingCost);

    $vars = [
        '{{order_number}}' => (string) ($order['order_number'] ?? ''),
        '{{customer_name}}' => (string) ($order['customer_name'] ?? ''),
        '{{customer_email}}' => (string) ($order['customer_email'] ?? ''),
        '{{customer_phone}}' => (string) ($order['customer_phone'] ?? ''),
        '{{country}}' => (string) ($order['shipping_country'] ?? ''),
        '{{total}}' => number_format($total),
        '{{subtotal}}' => number_format($subtotal),
        '{{shipping_cost}}' => number_format($shippingCost),
        '{{grand_total}}' => number_format($grandTotal),
        '{{status}}' => ucfirst((string) ($order['status'] ?? 'pending')),
        '{{shop_email}}' => $shopEmail !== '' ? $shopEmail : 'info@100bahtshop.com',
        '{{shop_whatsapp}}' => $shopWa !== '' ? $shopWa : '(see our website)',
        '{{payment_instructions}}' => trim((string) ($extra['payment_instructions'] ?? 'We will send payment details separately.')),
        '{{valid_until}}' => trim((string) ($extra['valid_until'] ?? date('j M Y', strtotime('+7 days')))),
    ];

    return str_replace(array_keys($vars), array_values($vars), $text);
}

/** @param array<string, mixed> $order @return array{subject:string, body_plain:string} */
function order_email_render_template(string $templateKey, array $order, array $extra = []): array {
    $templates = order_email_templates();
    $tpl = $templates[$templateKey] ?? $templates['custom'];

    return [
        'subject' => order_email_merge_placeholders($tpl['subject'], $order, $extra),
        'body_plain' => order_email_merge_placeholders($tpl['body'], $order, $extra),
    ];
}

function order_email_plain_to_html(string $plain): string {
    return nl2br(htmlspecialchars($plain, ENT_QUOTES, 'UTF-8'));
}

/**
 * Send email from admin to customer about an order; logs result.
 *
 * @param array<string, mixed> $order
 * @return array{success:bool, message:string}
 */
function notifyOrderEmailToCustomer(array $order, string $toEmail, string $subject, string $bodyPlain, ?int $adminId, ?string $templateKey = null): array {
    order_emails_ensure_table();

    $toEmail = trim($toEmail);
    if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'message' => 'Invalid customer email.'];
    }

    $orderId = (int) ($order['id'] ?? 0);
    if ($orderId <= 0) {
        return ['success' => false, 'message' => 'Invalid order.'];
    }

    if (order_email_count_today($orderId) >= 10) {
        return ['success' => false, 'message' => 'Daily email limit reached for this order (10). Try again tomorrow or use mailto.'];
    }

    $subject = trim($subject);
    if ($subject === '') {
        return ['success' => false, 'message' => 'Subject is required.'];
    }

    $bodyPlain = trim($bodyPlain);
    if ($bodyPlain === '') {
        return ['success' => false, 'message' => 'Message is required.'];
    }

    $bodyHtml = order_email_plain_to_html($bodyPlain);
    $result = ['success' => false, 'message' => 'SMTP not configured.'];

    if (order_customer_email_smtp_ready()) {
        $settings = getNotifySettings();
        $result = sendSmtpEmail(
            (string) $settings['notify_smtp_host'],
            (int) ($settings['notify_smtp_port'] ?? 587),
            (string) $settings['notify_smtp_user'],
            (string) $settings['notify_smtp_pass'],
            $toEmail,
            $subject,
            $bodyHtml
        );
    } else {
        $wrapped = wrapEmailHtml($subject, $bodyHtml);
        $headers = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\n"
            . "From: 100 Baht Shop <noreply@100bahtshop.local>\r\n";
        $sent = @mail($toEmail, $subject, $wrapped, $headers);
        $result = $sent
            ? ['success' => true, 'message' => 'Email sent via PHP mail(). Configure SMTP in Settings for reliable delivery.']
            : ['success' => false, 'message' => 'SMTP not configured and PHP mail() failed. Set up SMTP in Admin → Settings.'];
    }

    global $pdo;
    try {
        $st = $pdo->prepare('INSERT INTO order_email_log (order_id, admin_id, template_key, recipient_email, subject, body_html, status, error_message)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([
            $orderId,
            $adminId ?: null,
            $templateKey !== '' && $templateKey !== 'custom' ? $templateKey : null,
            $toEmail,
            mb_substr($subject, 0, 255),
            $bodyHtml,
            !empty($result['success']) ? 'sent' : 'failed',
            empty($result['success']) ? mb_substr((string) ($result['message'] ?? ''), 0, 500) : null,
        ]);
    } catch (Throwable $e) {
        // log failure must not block response
    }

    if (!empty($result['success'])) {
        logOrderActivity($orderId, $adminId, 'note_added', null, null, 'Email sent to customer: ' . mb_substr($subject, 0, 200));
    }

    return $result;
}
