        </div>
        <footer class="p-4 text-center text-xs text-gray-400 border-t border-gray-200 bg-white">
            <i class="fas fa-shield-halved text-brand-600 mr-1"></i> &copy; <?= date('Y') ?> 100 Baht Shop Thailand - Admin Panel v2.0
        </footer>
    </div>
</div>

<script>
window.__ADMIN_BASE = <?= json_encode(adminBaseUrl()) ?>;
window.__CSRF = <?= json_encode(csrf_token()) ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?= siteUrl() ?>/assets/js/admin-media-picker.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/admin-media-picker.js') ?: time() ?>"></script>
<script>
// --- SweetAlert2 helpers (available across admin) ---
function swalToast(message, icon = 'success') {
    if (!window.Swal) { showToast(message, icon === 'error' ? 'error' : (icon === 'warning' ? 'warning' : 'success')); return; }
    Swal.fire({
        toast: true, position: 'top-end', icon: icon, title: message,
        showConfirmButton: false, timer: 3000, timerProgressBar: true,
        didOpen: (t) => { t.addEventListener('mouseenter', Swal.stopTimer); t.addEventListener('mouseleave', Swal.resumeTimer); }
    });
}
function swalError(message, title) {
    if (!window.Swal) { alert(message); return; }
    Swal.fire({ icon: 'error', title: title || 'Error', html: message, confirmButtonColor: '#dc2626' });
}
function swalSuccess(message, title) {
    if (!window.Swal) { showToast(message, 'success'); return; }
    Swal.fire({ icon: 'success', title: title || 'Success', text: message, confirmButtonColor: '#16a34a' });
}
function swalConfirm(opts) {
    if (!window.Swal) { return Promise.resolve(confirm(opts.text || opts.title || 'Are you sure?')); }
    return Swal.fire({
        icon: opts.icon || 'warning',
        title: opts.title || 'Are you sure?',
        text: opts.text || '',
        showCancelButton: true,
        confirmButtonText: opts.confirmText || 'Confirm',
        cancelButtonText: opts.cancelText || 'Cancel',
        confirmButtonColor: opts.confirmColor || '#dc2626',
        cancelButtonColor: '#6b7280',
        reverseButtons: true
    }).then((r) => r.isConfirmed);
}
</script>
<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    sidebar.classList.toggle('-translate-x-full');
    overlay.classList.toggle('hidden');
}

function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    const colors = { success: 'bg-green-500', error: 'bg-red-500', warning: 'bg-yellow-500', info: 'bg-blue-500' };
    const icons  = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
    toast.className = `fixed top-4 right-4 z-50 ${colors[type]} text-white px-5 py-3 rounded-xl shadow-2xl flex items-center gap-2 text-sm font-medium transition-all transform translate-x-full`;
    toast.innerHTML = `<i class="fas ${icons[type]}"></i> ${message}`;
    document.body.appendChild(toast);
    setTimeout(() => toast.classList.remove('translate-x-full'), 50);
    setTimeout(() => { toast.classList.add('translate-x-full'); setTimeout(() => toast.remove(), 300); }, 3000);
}

function confirmDelete(msg) {
    return confirm(msg || 'Are you sure you want to delete this item?');
}

// --- Chat Notification Polling ---
let lastKnownChatCount = <?= intval($unreadChatCount) ?>;

function playNotifSound() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        // Two-tone notification: ascending beep
        [600, 900].forEach((freq, i) => {
            const o = ctx.createOscillator();
            const g = ctx.createGain();
            o.connect(g); g.connect(ctx.destination);
            o.type = 'sine'; o.frequency.value = freq;
            g.gain.value = 0.15;
            o.start(ctx.currentTime + i * 0.15);
            o.stop(ctx.currentTime + i * 0.15 + 0.12);
        });
    } catch(e) {}
}

function pollChatUnread() {
    fetch('<?= adminBaseUrl() ?>/livechat_poll.php?count_unread=1')
    .then(r => r.json())
    .then(data => {
        const count = data.unread || 0;
        const hBadge = document.getElementById('header-chat-badge');
        const sBadge = document.getElementById('sidebar-chat-badge');

        if (count > 0) {
            if (hBadge) { hBadge.textContent = count; hBadge.classList.remove('hidden'); }
            if (sBadge) { sBadge.textContent = count; sBadge.classList.remove('hidden'); }
        } else {
            if (hBadge) hBadge.classList.add('hidden');
            if (sBadge) sBadge.classList.add('hidden');
        }

        if (count > lastKnownChatCount) {
            playNotifSound();
            showToast('💬 New chat message received!', 'info');
            if (Notification.permission === 'granted') {
                new Notification('100 Baht Shop - New Chat', { body: 'You have ' + count + ' unread message(s)', icon: '<?= htmlspecialchars(storefront_logo_url(), ENT_QUOTES, 'UTF-8') ?>' });
            }
        }
        lastKnownChatCount = count;
    })
    .catch(() => {});
}

if (Notification.permission === 'default') {
    Notification.requestPermission();
}

setInterval(pollChatUnread, 5000);
</script>
</body>
</html>
