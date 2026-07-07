<?php
$pageTitle = 'Live Chat';
require_once __DIR__ . '/includes/header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
    } else {
    $postAction = $_POST['form_action'] ?? '';

    if ($postAction === 'reply') {
        $sessionId = trim($_POST['session_id']);
        $replyMsg  = trim($_POST['reply_message']);
        if ($sessionId && $replyMsg) {
            $stmt = $pdo->prepare("INSERT INTO chat_messages (session_id, message, sender) VALUES (?, ?, 'admin')");
            $stmt->execute([$sessionId, $replyMsg]);
            $message = 'Reply sent!';
        }
    }

    if ($postAction === 'mark_read') {
        $sessionId = trim($_POST['session_id']);
        $pdo->prepare("UPDATE chat_messages SET is_read = 1 WHERE session_id = ?")->execute([$sessionId]);
        $message = 'Marked as read.';
    }

    if ($postAction === 'delete_session') {
        $sessionId = trim($_POST['session_id']);
        $pdo->prepare("DELETE FROM chat_messages WHERE session_id = ?")->execute([$sessionId]);
        $message = 'Conversation deleted.';
    }

    if ($postAction === 'save_settings') {
        $mode = $_POST['livechat_reply_mode'] ?? 'human';
        if (!in_array($mode, ['human', 'ai'], true)) {
            $mode = 'human';
        }
        $settings = [
            'livechat_enabled'          => isset($_POST['livechat_enabled']) ? '1' : '0',
            'livechat_welcome_msg'      => trim($_POST['livechat_welcome_msg']),
            'livechat_offline_msg'      => trim($_POST['livechat_offline_msg']),
            'livechat_reply_mode'       => $mode,
            'livechat_ai_model'         => trim($_POST['livechat_ai_model'] ?? '') ?: 'gpt-4o-mini',
            'livechat_ai_system_prompt' => trim($_POST['livechat_ai_system_prompt'] ?? ''),
            'livechat_ai_use_store'     => isset($_POST['livechat_ai_use_store']) ? '1' : '0',
            'livechat_bot_name'         => trim($_POST['livechat_bot_name'] ?? ''),
        ];
        $newKey = trim($_POST['livechat_openai_api_key'] ?? '');
        if ($newKey !== '') {
            $settings['livechat_openai_api_key'] = $newKey;
        }
        if (!empty($_POST['livechat_bot_avatar_clear'])) {
            $settings['livechat_bot_avatar_url'] = '';
            $siteDir = realpath(__DIR__ . '/../assets/uploads/site');
            if ($siteDir !== false) {
                foreach (glob($siteDir . DIRECTORY_SEPARATOR . 'chat-bot.*') ?: [] as $old) {
                    if (is_file($old)) {
                        @unlink($old);
                    }
                }
            }
        } elseif (!empty($_FILES['livechat_bot_avatar']['tmp_name'])) {
            $saved = save_livechat_bot_avatar_upload($_FILES['livechat_bot_avatar']);
            if ($saved !== null) {
                $settings['livechat_bot_avatar_url'] = $saved;
            }
        }
        foreach ($settings as $key => $val) {
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
            $stmt->execute([$key, $val, $val]);
        }
        $message = 'Chat settings saved!';
    }
    }
}

$sessions = $pdo->query("
    SELECT cm.session_id,
        MAX(cm.customer_name) as customer_name,
        MAX(cm.customer_email) as customer_email,
        MAX(cm.created_at) as last_message,
        COUNT(*) as msg_count,
        SUM(CASE WHEN cm.is_read = 0 AND cm.sender = 'customer' THEN 1 ELSE 0 END) as unread
    FROM chat_messages cm
    GROUP BY cm.session_id
    ORDER BY last_message DESC
")->fetchAll();

$activeSession = $_GET['session'] ?? '';
$chatMessages = [];
if ($activeSession) {
    $stmt = $pdo->prepare("SELECT * FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC");
    $stmt->execute([$activeSession]);
    $chatMessages = $stmt->fetchAll();
    $pdo->prepare("UPDATE chat_messages SET is_read = 1 WHERE session_id = ? AND sender = 'customer'")->execute([$activeSession]);
}

$tab = $_GET['tab'] ?? 'conversations';

$chatSettings = [];
$settingsRows = $pdo->query("SELECT setting_key, setting_value FROM settings WHERE setting_key LIKE 'livechat_%'")->fetchAll();
foreach ($settingsRows as $r) {
    $chatSettings[$r['setting_key']] = $r['setting_value'];
}
$hasOpenAiKey = !empty($chatSettings['livechat_openai_api_key']);
unset($chatSettings['livechat_openai_api_key']);
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>'));</script>
<?php endif; ?>

<!-- Tabs -->
<div class="flex items-center gap-2 mb-5">
    <a href="livechat.php" class="px-4 py-2 rounded-xl text-sm font-medium transition <?= $tab === 'conversations' && !$activeSession ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
        <i class="fas fa-comments mr-1"></i> Conversations
    </a>
    <a href="?tab=settings" class="px-4 py-2 rounded-xl text-sm font-medium transition <?= $tab === 'settings' ? 'bg-brand-600 text-white shadow' : 'bg-white text-gray-600 border hover:bg-gray-50' ?>">
        <i class="fas fa-cog mr-1"></i> Chat Settings
    </a>
</div>

<?php if ($tab === 'settings'): ?>
<!-- Chat Settings -->
<div class="max-w-2xl">
    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="save_settings">

        <div class="border border-amber-100 bg-amber-50/80 rounded-xl p-4 space-y-3">
            <h3 class="font-semibold text-gray-800 text-sm"><i class="fas fa-robot text-amber-600 mr-1"></i> บอท AI (หน้าร้าน)</h3>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">ชื่อที่แสดง (เช่น น้องช้าง)</label>
                <input type="text" name="livechat_bot_name" value="<?= htmlspecialchars($chatSettings['livechat_bot_name'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600"
                    placeholder="น้องช้าง">
                <p class="text-[11px] text-gray-500 mt-1">ว่างไว้ = ใช้ชื่อเริ่มต้น &quot;น้องช้าง&quot;</p>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">รูป Avatar (สี่เหลี่ยมจัตุรัส แนะนำ 256×256 px, JPG/PNG/WebP ไม่เกิน 2MB)</label>
                <?php
                $botAvRel = trim($chatSettings['livechat_bot_avatar_url'] ?? '');
                $botAvFull = $botAvRel !== '' ? storefront_asset_src($botAvRel) : '';
                ?>
                <?php if ($botAvFull !== ''): ?>
                <div class="flex items-center gap-3 mb-2">
                    <img src="<?= htmlspecialchars($botAvFull) ?>" alt="" class="w-14 h-14 rounded-full object-cover border border-gray-200">
                    <label class="flex items-center gap-2 text-xs text-gray-600 cursor-pointer">
                        <input type="checkbox" name="livechat_bot_avatar_clear" value="1" class="rounded text-red-600"> ลบรูป (ใช้ไอคอนเริ่มต้น)
                    </label>
                </div>
                <?php endif; ?>
                <input type="file" name="livechat_bot_avatar" accept="image/jpeg,image/png,image/gif,image/webp"
                    class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
            </div>
        </div>

        <label class="flex items-center gap-3 text-sm cursor-pointer bg-green-50 p-4 rounded-xl border border-green-100">
            <input type="checkbox" name="livechat_enabled" value="1" <?= ($chatSettings['livechat_enabled'] ?? '1') === '1' ? 'checked' : '' ?> class="rounded text-green-600 w-5 h-5">
            <div>
                <span class="font-semibold text-gray-800"><i class="fas fa-toggle-on text-green-500 mr-1"></i> Enable Live Chat</span>
                <p class="text-xs text-gray-500 mt-0.5">Show chat widget on the storefront</p>
            </div>
        </label>

        <div class="bg-violet-50 border border-violet-100 rounded-xl p-4 space-y-3">
            <div class="font-semibold text-gray-800 text-sm"><i class="fas fa-sliders-h text-violet-600 mr-1"></i> โหมดตอบแชท</div>
            <p class="text-xs text-gray-600">เลือกให้บอท (AI) ตอบอัตโนมัติทุกข้อความ หรือให้ทีมงานตอบผ่านแอดมิน — สลับได้ตลอด</p>
            <div class="flex flex-col sm:flex-row gap-3">
                <label class="flex items-start gap-2 cursor-pointer rounded-lg border-2 p-3 flex-1 transition <?= ($chatSettings['livechat_reply_mode'] ?? 'human') === 'ai' ? 'border-violet-500 bg-white' : 'border-transparent bg-white/60 hover:bg-white' ?>">
                    <input type="radio" name="livechat_reply_mode" value="ai" class="mt-1 text-violet-600" <?= ($chatSettings['livechat_reply_mode'] ?? 'human') === 'ai' ? 'checked' : '' ?>>
                    <div>
                        <span class="font-medium text-gray-800"><i class="fas fa-robot text-violet-600 mr-1"></i> AI ตอบอัตโนมัติ</span>
                        <p class="text-[11px] text-gray-500 mt-0.5">ลูกค้าส่งข้อความแล้วได้คำตอบจาก OpenAI ทันที — ไม่แจ้งเตือน LINE/อีเมลต่อข้อความลูกค้า (ลดสแปม)</p>
                    </div>
                </label>
                <label class="flex items-start gap-2 cursor-pointer rounded-lg border-2 p-3 flex-1 transition <?= ($chatSettings['livechat_reply_mode'] ?? 'human') !== 'ai' ? 'border-violet-500 bg-white' : 'border-transparent bg-white/60 hover:bg-white' ?>">
                    <input type="radio" name="livechat_reply_mode" value="human" class="mt-1 text-violet-600" <?= ($chatSettings['livechat_reply_mode'] ?? 'human') !== 'ai' ? 'checked' : '' ?>>
                    <div>
                        <span class="font-medium text-gray-800"><i class="fas fa-user-headset text-violet-600 mr-1"></i> คนตอบ (แอดมิน)</span>
                        <p class="text-[11px] text-gray-500 mt-0.5">ตอบจากหน้า Conversations — แจ้งเตือนตามการตั้งค่า LINE/อีเมล</p>
                    </div>
                </label>
            </div>
        </div>

        <div class="border border-gray-200 rounded-xl p-4 space-y-3 bg-gray-50/80">
            <h3 class="font-semibold text-gray-800 text-sm"><i class="fas fa-key text-amber-500 mr-1"></i> OpenAI (ใช้เมื่อโหมด AI)</h3>
            <p class="text-xs text-gray-500">ต้องมี <a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener" class="text-brand-600 hover:underline">API Key</a> — คีย์ไม่แสดงในหน้านี้อีกครั้งหลังบันทึก</p>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">API Key</label>
                <input type="password" name="livechat_openai_api_key" autocomplete="new-password"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600 font-mono"
                    placeholder="<?= $hasOpenAiKey ? '•••••••• (กรอกใหม่เพื่อเปลี่ยนคีย์)' : 'sk-...' ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">Model</label>
                <input type="text" name="livechat_ai_model" value="<?= htmlspecialchars($chatSettings['livechat_ai_model'] ?? 'gpt-4o-mini') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 font-mono" placeholder="gpt-4o-mini">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-600 mb-1">System prompt (บทบาทร้าน / นโยบาย)</label>
                <textarea name="livechat_ai_system_prompt" rows="5" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="ว่างไว้ = ใช้ค่าเริ่มต้นภาษาไทยสำหรับร้าน 100 Baht Shop"><?= htmlspecialchars($chatSettings['livechat_ai_system_prompt'] ?? '') ?></textarea>
            </div>
            <label class="flex items-start gap-3 text-sm cursor-pointer bg-white border border-gray-200 rounded-lg p-3">
                <input type="checkbox" name="livechat_ai_use_store" value="1" <?= ($chatSettings['livechat_ai_use_store'] ?? '1') === '1' ? 'checked' : '' ?> class="rounded text-violet-600 mt-0.5">
                <div>
                    <span class="font-medium text-gray-800"><i class="fas fa-database text-violet-500 mr-1"></i> ส่งข้อมูลร้านให้ AI (ยอดขาย / แนะนำ / ราคา)</span>
                    <p class="text-[11px] text-gray-500 mt-0.5">ดึงจากฐานข้อมูลทุกครั้งที่ตอบแชท: สินค้าขายดีเดือนนี้และ 30 วัน, โปรชุด, สินค้า Featured / New พร้อมราคาปลีก-ขายส่ง — ให้ AI ใช้เท่านั้น ไม่แต่งตัวเลขเอง</p>
                </div>
            </label>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-hand-wave text-yellow-500 mr-1"></i> Welcome Message</label>
            <textarea name="livechat_welcome_msg" rows="3" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600"><?= htmlspecialchars($chatSettings['livechat_welcome_msg'] ?? '') ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-moon text-indigo-500 mr-1"></i> Offline Message</label>
            <textarea name="livechat_offline_msg" rows="3" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600"><?= htmlspecialchars($chatSettings['livechat_offline_msg'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
            <i class="fas fa-save"></i> Save Settings
        </button>
    </form>
</div>

<?php elseif ($activeSession): ?>
<!-- Chat Conversation View -->
<div class="flex items-center gap-3 mb-4">
    <a href="livechat.php" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left"></i></a>
    <h2 class="font-bold text-gray-800 text-sm">
        <i class="fas fa-comments text-brand-600 mr-1"></i>
        Chat: <?= htmlspecialchars($chatMessages[0]['customer_name'] ?? $activeSession) ?>
    </h2>
    <?php if (!empty($chatMessages[0]['customer_email'])): ?>
    <span class="text-xs text-gray-400">&middot; <?= htmlspecialchars($chatMessages[0]['customer_email']) ?></span>
    <?php endif; ?>
</div>

<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden max-w-3xl">
    <div class="h-[400px] overflow-y-auto p-4 space-y-3 bg-gray-50" id="chatBox">
        <?php foreach ($chatMessages as $cm): ?>
        <div class="flex <?= $cm['sender'] !== 'customer' ? 'justify-end' : 'justify-start' ?>">
            <div class="max-w-[70%] <?= $cm['sender'] !== 'customer' ? 'bg-brand-600 text-white' : 'bg-white border border-gray-200 text-gray-800' ?> rounded-2xl px-4 py-2.5 text-sm shadow-sm">
                <?php if ($cm['sender'] === 'bot'):
                    $bn = livechat_bot_display_name();
                    $ba = livechat_bot_avatar_src();
                    ?>
                <div class="text-[10px] font-bold mb-0.5 <?= $cm['sender'] !== 'customer' ? 'text-red-200' : 'text-blue-500' ?> flex items-center gap-1.5">
                    <?php if ($ba !== ''): ?><img src="<?= htmlspecialchars($ba) ?>" alt="" class="w-4 h-4 rounded-full object-cover"><?php else: ?><i class="fas fa-robot mr-1"></i><?php endif; ?><?= htmlspecialchars($bn) ?>
                </div>
                <?php elseif ($cm['sender'] === 'admin'): ?>
                <div class="text-[10px] font-bold mb-0.5 text-red-200"><i class="fas fa-user-shield mr-1"></i>Admin</div>
                <?php endif; ?>
                <div class="leading-relaxed break-words [&_strong]:text-white"><?= $cm['sender'] === 'customer' ? nl2br(htmlspecialchars($cm['message'])) : format_chat_agent_message_html($cm['message']) ?></div>
                <div class="text-[10px] mt-1 <?= $cm['sender'] !== 'customer' ? 'text-white/60' : 'text-gray-400' ?>"><?= date('M j, H:i', strtotime($cm['created_at'])) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <form method="POST" class="p-3 border-t border-gray-200 flex gap-2">
        <?php csrf_field(); ?>
        <input type="hidden" name="form_action" value="reply">
        <input type="hidden" name="session_id" value="<?= htmlspecialchars($activeSession) ?>">
        <input type="text" name="reply_message" required placeholder="Type your reply..."
            class="flex-1 border border-gray-200 rounded-xl px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2">
            <i class="fas fa-paper-plane"></i> Send
        </button>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const c = document.getElementById('chatBox');
    if(c) c.scrollTop = c.scrollHeight;
});

let adminChatLastId = <?= !empty($chatMessages) ? max(array_column($chatMessages, 'id')) : 0 ?>;
const adminChatSession = '<?= addslashes($activeSession) ?>';

function pollAdminChat() {
    fetch('livechat_poll.php?session=' + encodeURIComponent(adminChatSession) + '&last_id=' + adminChatLastId)
    .then(r => r.json())
    .then(data => {
        if (!data.messages || !data.messages.length) return;
        const box = document.getElementById('chatBox');
        data.messages.forEach(m => {
            const div = document.createElement('div');
            div.className = 'flex ' + (m.sender !== 'customer' ? 'justify-end' : 'justify-start');
            let label = '';
            if (m.sender === 'bot') label = '<div class="text-[10px] font-bold mb-0.5 text-red-200"><i class="fas fa-robot mr-1"></i>Bot</div>';
            else if (m.sender === 'admin') label = '<div class="text-[10px] font-bold mb-0.5 text-red-200"><i class="fas fa-user-shield mr-1"></i>Admin</div>';
            const cls = m.sender !== 'customer' ? 'bg-brand-600 text-white' : 'bg-white border border-gray-200 text-gray-800';
            const timeCls = m.sender !== 'customer' ? 'text-white/60' : 'text-gray-400';
            const bodyCls = m.sender === 'customer' ? '' : 'leading-relaxed break-words [&_strong]:text-white';
            const bodyHtml = m.sender === 'customer' ? escapeHtmlAdminCustomer(m.message) : formatAdminAgentBubbleHtml(m.message);
            div.innerHTML = `<div class="max-w-[70%] ${cls} rounded-2xl px-4 py-2.5 text-sm shadow-sm">${label}<div class="${bodyCls}">${bodyHtml}</div><div class="text-[10px] mt-1 ${timeCls}">${m.time}</div></div>`;
            box.appendChild(div);
            adminChatLastId = Math.max(adminChatLastId, parseInt(m.id));
        });
        box.scrollTop = box.scrollHeight;
    })
    .catch(() => {});
}

function escapeHtmlAdminCustomer(t) {
    const d = document.createElement('div');
    d.textContent = t;
    return d.innerHTML.replace(/\n/g, '<br>');
}
function formatAdminAgentBubbleHtml(t) {
    const d = document.createElement('div');
    d.textContent = t;
    let s = d.innerHTML;
    s = s.replace(/\*\*([^*]+)\*\*/g, '<strong class="font-bold">$1</strong>');
    s = s.replace(/\n/g, '<br>');
    return s;
}

setInterval(pollAdminChat, 3000);
</script>

<?php else: ?>
<!-- Conversations List -->
<div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                    <th class="text-left px-4 py-3 font-medium text-gray-500"><i class="fas fa-user mr-1"></i> Customer</th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500 hidden md:table-cell"><i class="fas fa-comment mr-1"></i> Messages</th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500"><i class="fas fa-bell mr-1"></i> Unread</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell"><i class="fas fa-clock mr-1"></i> Last Message</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php if (empty($sessions)): ?>
                <tr><td colspan="5" class="px-4 py-12 text-center text-gray-400"><i class="fas fa-comments text-4xl mb-3 block text-gray-300"></i>No chat conversations yet</td></tr>
                <?php else: ?>
                <?php foreach ($sessions as $s): ?>
                <tr class="hover:bg-gray-50 transition <?= $s['unread'] > 0 ? 'bg-blue-50/50' : '' ?>">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-brand-600 to-orange-500 flex items-center justify-center text-white text-xs font-bold shadow">
                                <?= strtoupper(substr($s['customer_name'] ?? '?', 0, 1)) ?>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-800"><?= htmlspecialchars($s['customer_name'] ?: 'Unknown') ?></div>
                                <div class="text-[11px] text-gray-400"><?= htmlspecialchars($s['customer_email'] ?: $s['session_id']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-center hidden md:table-cell">
                        <span class="bg-gray-100 px-2 py-0.5 rounded-full text-xs font-medium text-gray-600"><?= $s['msg_count'] ?></span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        <?php if ($s['unread'] > 0): ?>
                        <span class="bg-brand-600 text-white text-xs font-bold rounded-full px-2 py-0.5"><?= $s['unread'] ?></span>
                        <?php else: ?>
                        <span class="text-gray-300">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-400 hidden md:table-cell"><?= date('M j, Y H:i', strtotime($s['last_message'])) ?></td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-1">
                            <a href="?session=<?= urlencode($s['session_id']) ?>" class="p-2 text-brand-600 hover:text-brand-800 transition" title="Open"><i class="fas fa-eye"></i></a>
                            <form method="POST" class="inline" onsubmit="return confirmDelete('Delete this conversation?')">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="form_action" value="delete_session">
                                <input type="hidden" name="session_id" value="<?= htmlspecialchars($s['session_id']) ?>">
                                <button type="submit" class="p-2 text-gray-400 hover:text-red-500 transition" title="Delete"><i class="fas fa-trash-alt"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if (!$activeSession && $tab !== 'settings'): ?>
<script>
setTimeout(() => setInterval(() => location.reload(), 10000), 5000);
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
