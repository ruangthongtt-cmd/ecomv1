<?php
$livechatBotName = livechat_bot_display_name();
$livechatBotAvatar = livechat_bot_avatar_src();

$chatContactPhone = trim(setting('contact_phone', ''));
$chatContactLine = trim(setting('contact_line', ''));
$chatContactEmail = trim(setting('contact_email', ''));
$chatContactUrl = rtrim(baseUrl(), '/') . '/contact.php';
$chatLineUrl = '';
if ($chatContactLine !== '') {
    if (preg_match('#^https?://#i', $chatContactLine)) {
        $chatLineUrl = $chatContactLine;
    } else {
        $chatLineUrl = 'https://line.me/R/ti/p/@' . ltrim($chatContactLine, '@');
    }
}
?>
<!-- Live Chat Widget -->
<div id="live-chat" class="fixed bottom-20 md:bottom-6 right-4 z-50 hidden" data-msg-cleared="<?= htmlspecialchars(t('chat_cleared'), ENT_QUOTES, 'UTF-8') ?>">
    <div class="w-80 max-w-[calc(100vw-2rem)] bg-white rounded-2xl shadow-2xl border border-gray-200 overflow-hidden flex flex-col" style="height: 420px;">
        <!-- Chat Header -->
        <div class="bg-brand-600 text-white px-4 py-3 flex items-center justify-between flex-shrink-0">
            <div class="flex items-center gap-2">
                <?php if ($livechatBotAvatar !== ''): ?>
                <div class="w-8 h-8 rounded-full overflow-hidden border border-white/30 flex-shrink-0 bg-white/10">
                    <img src="<?= htmlspecialchars($livechatBotAvatar) ?>" alt="" class="w-full h-full object-cover">
                </div>
                <?php else: ?>
                <div class="w-8 h-8 bg-white/20 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-headset"></i>
                </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="font-bold text-sm"><?= t('live_chat') ?></div>
                    <div class="text-white/70 text-[10px] flex items-center gap-1 truncate"><span class="w-1.5 h-1.5 bg-green-400 rounded-full inline-block flex-shrink-0"></span><span class="truncate"><?= e($livechatBotName) ?></span><span class="flex-shrink-0">· Online</span></div>
                </div>
            </div>
            <button type="button" onclick="toggleChat()" class="text-white/70 hover:text-white p-1" aria-label="Close"><i class="fas fa-times"></i></button>
        </div>

        <!-- Chat Messages -->
        <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50 min-h-0" id="chat-messages">
            <div class="flex gap-2">
                <?php if ($livechatBotAvatar !== ''): ?>
                <div class="w-7 h-7 rounded-full overflow-hidden border border-gray-200 flex-shrink-0 bg-white">
                    <img src="<?= htmlspecialchars($livechatBotAvatar) ?>" alt="" class="w-full h-full object-cover">
                </div>
                <?php else: ?>
                <div class="w-7 h-7 bg-brand-600 rounded-full flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-headset text-white text-xs"></i>
                </div>
                <?php endif; ?>
                <div class="bg-white rounded-2xl rounded-tl-none px-3 py-2 text-sm shadow-sm max-w-[80%]">
                    <?= t('chat_greeting') ?>
                </div>
            </div>
        </div>

        <div id="chat-contact-panel" class="hidden border-t border-gray-100 bg-amber-50/90 px-3 py-2.5 text-xs text-gray-700 space-y-1.5 flex-shrink-0">
            <div class="font-bold text-gray-800 flex items-center gap-1"><i class="fas fa-user-headset text-amber-600"></i> <?= t('chat_contact_title') ?></div>
            <a href="<?= htmlspecialchars($chatContactUrl) ?>" class="block text-brand-600 hover:underline font-medium"><?= t('chat_contact_page') ?></a>
            <?php if ($chatContactPhone !== ''): ?>
            <a href="tel:<?= preg_replace('/\s+/', '', $chatContactPhone) ?>" class="block text-brand-600 hover:underline"><i class="fas fa-phone mr-1"></i><?= htmlspecialchars($chatContactPhone) ?></a>
            <?php endif; ?>
            <?php if ($chatLineUrl !== ''): ?>
            <a href="<?= htmlspecialchars($chatLineUrl) ?>" target="_blank" rel="noopener" class="block text-[#06C755] hover:underline font-medium"><i class="fab fa-line mr-1"></i>LINE</a>
            <?php endif; ?>
            <?php if ($chatContactEmail !== ''): ?>
            <a href="mailto:<?= htmlspecialchars($chatContactEmail) ?>" class="block text-brand-600 hover:underline truncate"><i class="fas fa-envelope mr-1"></i><?= htmlspecialchars($chatContactEmail) ?></a>
            <?php endif; ?>
            <?php if ($chatContactPhone === '' && $chatLineUrl === '' && $chatContactEmail === ''): ?>
            <p class="text-gray-500"><?= t('chat_contact_page') ?></p>
            <?php endif; ?>
        </div>

        <div class="border-t border-gray-200 px-2 py-1.5 flex gap-1 flex-shrink-0 bg-gray-50/80">
            <button type="button" onclick="resetLiveChat()" class="flex-1 text-[11px] font-medium text-gray-600 hover:text-brand-600 hover:bg-white rounded-lg py-1.5 px-1 transition border border-transparent hover:border-gray-200">
                <i class="fas fa-rotate-left mr-0.5"></i><?= t('chat_clear') ?>
            </button>
            <button type="button" onclick="toggleChatContactPanel()" class="flex-1 text-[11px] font-medium text-gray-600 hover:text-amber-700 hover:bg-amber-50 rounded-lg py-1.5 px-1 transition border border-transparent hover:border-amber-200">
                <i class="fas fa-headset mr-0.5"></i><?= t('chat_contact_staff') ?>
            </button>
        </div>

        <!-- Chat Input -->
        <div class="border-t border-gray-200 p-3 flex-shrink-0 bg-white">
            <div class="flex gap-2">
                <input type="text" id="chat-input" placeholder="<?= t('type_message') ?>"
                    class="flex-1 border border-gray-200 rounded-full px-4 py-2 text-sm focus:outline-none focus:border-brand-500"
                    onkeydown="if(event.key==='Enter')sendChatMessage()">
                <button type="button" onclick="sendChatMessage()" class="bg-brand-600 hover:bg-brand-700 text-white w-9 h-9 rounded-full flex items-center justify-center transition">
                    <i class="fas fa-paper-plane text-sm"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<template id="livechat-greeting-template">
    <div class="flex gap-2">
        <?php if ($livechatBotAvatar !== ''): ?>
        <div class="w-7 h-7 rounded-full overflow-hidden border border-gray-200 flex-shrink-0 bg-white">
            <img src="<?= htmlspecialchars($livechatBotAvatar) ?>" alt="" class="w-full h-full object-cover">
        </div>
        <?php else: ?>
        <div class="w-7 h-7 bg-brand-600 rounded-full flex items-center justify-center flex-shrink-0">
            <i class="fas fa-headset text-white text-xs"></i>
        </div>
        <?php endif; ?>
        <div class="bg-white rounded-2xl rounded-tl-none px-3 py-2 text-sm shadow-sm max-w-[80%]"><?= htmlspecialchars(t('chat_greeting')) ?></div>
    </div>
</template>
<!-- Chat FAB (Desktop only, mobile uses bottom menu) -->
<script>
window.LIVECHAT_BOT_NAME = <?= json_encode($livechatBotName, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
window.LIVECHAT_BOT_AVATAR = <?= json_encode($livechatBotAvatar, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<button onclick="toggleChat()" id="chat-fab" class="hidden md:flex fixed bottom-6 right-6 z-50 bg-brand-600 hover:bg-brand-700 text-white w-14 h-14 rounded-full items-center justify-center shadow-lg transition-all hover:scale-110">
    <i class="fas fa-comment-dots text-xl"></i>
    <span class="absolute -top-1 -right-1 w-3 h-3 bg-green-400 rounded-full border-2 border-white"></span>
</button>
