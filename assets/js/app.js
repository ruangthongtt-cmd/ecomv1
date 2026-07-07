// ===== 100 Baht Shop Thailand - JavaScript =====

/** Path prefix for /api/* and assets; set by PHP (APP_WEB_BASE). Legacy XAMPP /project2 if unset. */
const BASE_URL =
    typeof window.APP_WEB_PATH === 'string'
        ? window.APP_WEB_PATH
        : window.location.pathname.includes('/project2')
          ? '/project2'
          : '';

function getCsrfToken() {
    const m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.getAttribute('content') || '' : '';
}

// --- Cart Functions ---
function cartApiUrl() {
    const base = (typeof BASE_URL === 'string' ? BASE_URL : '').replace(/\/$/, '');
    return (base || '') + '/api/cart.php';
}

function parseCartApiResponse(response, text) {
    let data = null;
    if (text) {
        try {
            data = JSON.parse(text);
        } catch (e) {
            /* non-JSON body (e.g. HTML error page) */
        }
    }
    if (data && typeof data === 'object') {
        return data;
    }
    const msg = response && response.ok
        ? 'Invalid server response'
        : 'Network error' + (response ? ' (HTTP ' + response.status + ')' : '');
    throw new Error(msg);
}

function addToCart(productId, quantity = 1, variantId = null, packId = null) {
    const csrf = getCsrfToken();
    if (!csrf) {
        showToast('Please refresh the page and try again', 'error');
        return;
    }
    const pid = parseInt(productId, 10);
    if (!pid || pid <= 0) {
        showToast('Invalid product', 'error');
        return;
    }
    const payload = { action: 'add', product_id: pid, quantity: parseInt(quantity, 10) || 1, csrf_token: csrf };
    if (variantId != null && parseInt(variantId, 10) > 0) payload.variant_id = parseInt(variantId, 10);
    if (packId != null && parseInt(packId, 10) > 0) payload.pack_id = parseInt(packId, 10);
    fetch(cartApiUrl(), {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-Token': csrf,
        },
        body: JSON.stringify(payload),
    })
    .then(r => r.text().then(text => parseCartApiResponse(r, text)))
    .then(data => {
        if (data.success) {
            updateCartBadge(data.cart_count);
            showToast(data.message || 'Added to cart!', 'success');
        } else {
            showToast(data.message || 'Error', 'error');
        }
    })
    .catch(err => showToast(err && err.message ? err.message : 'Network error', 'error'));
}

function updateCartBadge(count) {
    const display = count > 0 ? 'flex' : 'none';
    const label = count > 99 ? '99+' : String(count);
    document.querySelectorAll('#cart-badge, .cart-badge').forEach(badge => {
        badge.textContent = label;
        badge.style.display = display;
    });
    if (document.querySelectorAll('.cart-badge').length === 0 && count > 0) {
        const icon = document.querySelector('nav.fixed.bottom-0 a[href*="cart.php"] .fa-shopping-cart')
            || document.querySelector('header a[href*="cart.php"] .fa-shopping-cart');
        if (icon && icon.parentElement) {
            const parent = icon.parentElement;
            const badge = document.createElement('span');
            badge.className = 'cart-badge absolute -top-0.5 right-1 bg-brand-600 text-white text-[9px] font-bold rounded-full min-w-[16px] h-4 flex items-center justify-center px-1';
            badge.textContent = label;
            parent.style.position = 'relative';
            parent.insertBefore(badge, icon.nextSibling);
        }
    }
}

// --- Toast ---
function showToast(msg, type = 'success') {
    const existing = document.querySelectorAll('.cart-toast');
    existing.forEach(el => el.remove());
    
    const toast = document.createElement('div');
    toast.className = `cart-toast fixed top-20 right-4 z-[100] px-4 py-3 rounded-xl shadow-lg text-sm font-medium flex items-center gap-2 ${type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'}`;
    toast.innerHTML = `<i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i> ${msg}`;
    document.body.appendChild(toast);
    setTimeout(() => { toast.style.opacity = '0'; toast.style.transition = 'opacity 0.3s'; }, 2500);
    setTimeout(() => toast.remove(), 3000);
}

// --- Mobile Menu ---
document.addEventListener('DOMContentLoaded', () => {
    const menuBtn = document.getElementById('mobile-menu-btn');
    const menu = document.getElementById('mobile-menu');
    const closeBtn = document.getElementById('mobile-menu-close');

    if (menuBtn && menu) {
        menuBtn.addEventListener('click', () => menu.classList.remove('hidden'));
        if (closeBtn) closeBtn.addEventListener('click', () => menu.classList.add('hidden'));
        menu.addEventListener('click', (e) => {
            if (e.target === menu) menu.classList.add('hidden');
        });
    }

    // Language dropdown (mobile)
    const langToggle = document.getElementById('lang-toggle');
    const langDropdown = document.getElementById('lang-dropdown');
    if (langToggle && langDropdown) {
        langToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            langDropdown.classList.toggle('hidden');
        });
        document.addEventListener('click', () => langDropdown.classList.add('hidden'));
    }

    // Hero Slider
    initHeroSlider();
    initHomePromoSlider();
    initHomeSlotImageSliders();
    initPtnHeroSlider();
    initPtnMidBannerSlider();

    // Scroll to top button
    initScrollTop();
});

// --- Hero Slider (mobile: swipe + slide track; desktop: fade) ---
function initHeroSlider() {
    const slides = document.querySelectorAll('.hero-slide');
    const dots = document.querySelectorAll('.slider-dot');
    const prevBtn = document.getElementById('slider-prev');
    const nextBtn = document.getElementById('slider-next');
    const track = document.getElementById('hero-slides-track');
    const container = document.querySelector('.hero-slides');

    if (slides.length === 0) return;

    let current = 0;
    let interval;
    let touchStartX = 0;
    let touchStartY = 0;
    let touchDeltaX = 0;
    let isDragging = false;
    let didSwipe = false;

    const isMobile = () => window.matchMedia('(max-width: 767px)').matches;

    function setTrackOffset(idx, pxOffset) {
        if (!track || !isMobile()) return;
        track.style.transform = `translateX(calc(-${idx * 100}% + ${pxOffset}px))`;
    }

    function goTo(idx, animate) {
        const n = slides.length;
        const i = ((idx % n) + n) % n;

        if (isMobile() && track) {
            track.style.transition = animate === false ? 'none' : '';
            setTrackOffset(i, 0);
            slides.forEach((s, j) => {
                s.classList.toggle('active', j === i);
                s.style.opacity = '1';
                s.style.pointerEvents = j === i ? 'auto' : 'none';
            });
        } else {
            slides.forEach((s, j) => {
                const on = j === i;
                s.classList.toggle('active', on);
                s.style.opacity = on ? '1' : '0';
                s.style.pointerEvents = on ? 'auto' : 'none';
            });
        }

        dots.forEach((d, j) => {
            d.classList.toggle('bg-white/90', j === i);
            d.classList.toggle('bg-white/35', j !== i);
        });
        current = i;
    }

    function next() { goTo(current + 1); }
    function prev() { goTo(current - 1); }

    function startAuto() {
        if (slides.length < 2) return;
        stopAuto();
        interval = setInterval(next, 5000);
    }
    function stopAuto() { clearInterval(interval); }

    if (nextBtn) nextBtn.addEventListener('click', () => { stopAuto(); next(); startAuto(); });
    if (prevBtn) prevBtn.addEventListener('click', () => { stopAuto(); prev(); startAuto(); });
    dots.forEach((dot) => {
        dot.addEventListener('click', () => { stopAuto(); goTo(parseInt(dot.dataset.slide, 10)); startAuto(); });
    });

    const touchTarget = container || track;
    if (touchTarget && slides.length > 1) {
        touchTarget.addEventListener('touchstart', (e) => {
            if (!isMobile()) return;
            touchStartX = e.touches[0].clientX;
            touchStartY = e.touches[0].clientY;
            touchDeltaX = 0;
            isDragging = true;
            didSwipe = false;
            stopAuto();
            if (track) track.style.transition = 'none';
        }, { passive: true });

        touchTarget.addEventListener('touchmove', (e) => {
            if (!isMobile() || !isDragging) return;
            const dx = e.touches[0].clientX - touchStartX;
            const dy = e.touches[0].clientY - touchStartY;
            if (Math.abs(dx) > Math.abs(dy) && Math.abs(dx) > 8) {
                touchDeltaX = dx;
                setTrackOffset(current, dx);
            }
        }, { passive: true });

        touchTarget.addEventListener('touchend', () => {
            if (!isMobile() || !isDragging) return;
            isDragging = false;
            if (track) track.style.transition = '';

            const threshold = 50;
            if (touchDeltaX < -threshold) {
                didSwipe = true;
                next();
            } else if (touchDeltaX > threshold) {
                didSwipe = true;
                prev();
            } else {
                goTo(current);
            }
            touchDeltaX = 0;
            startAuto();
        }, { passive: true });

        touchTarget.addEventListener('click', (e) => {
            if (didSwipe) {
                e.preventDefault();
                e.stopPropagation();
                didSwipe = false;
            }
        }, true);
    }

    window.addEventListener('resize', () => goTo(current));

    if (slides.length < 2) {
        slides[0].classList.add('active');
        slides[0].style.pointerEvents = 'auto';
        return;
    }

    goTo(0, false);
    startAuto();
}

// --- Homepage promotion slider (#home-promo-slider, Admin → Banners position=promo) ---
function initHomePromoSlider() {
    const root = document.getElementById('home-promo-slider');
    if (!root) return;
    const slides = root.querySelectorAll('.home-promo-slide');
    const dots = root.querySelectorAll('.promo-slider-dot');
    const prevBtn = document.getElementById('promo-slider-prev');
    const nextBtn = document.getElementById('promo-slider-next');

    if (slides.length === 0) return;

    let current = 0;
    let interval;

    function goTo(idx) {
        const n = slides.length;
        const i = ((idx % n) + n) % n;
        slides.forEach((s, j) => {
            const on = j === i;
            s.style.opacity = on ? '1' : '0';
            s.style.pointerEvents = on ? 'auto' : 'none';
            s.style.zIndex = on ? '1' : '0';
        });
        dots.forEach((d, j) => {
            d.classList.toggle('bg-brand-600', j === i);
            d.classList.toggle('bg-gray-300', j !== i);
        });
        current = i;
    }

    function next() {
        goTo(current + 1);
    }
    function prev() {
        goTo(current - 1);
    }

    if (slides.length < 2) {
        slides.forEach((s) => {
            s.style.pointerEvents = 'auto';
            s.style.zIndex = '1';
        });
        return;
    }

    function startAuto() {
        interval = setInterval(next, 5500);
    }
    function stopAuto() {
        clearInterval(interval);
    }

    if (nextBtn) nextBtn.addEventListener('click', () => { stopAuto(); next(); startAuto(); });
    if (prevBtn) prevBtn.addEventListener('click', () => { stopAuto(); prev(); startAuto(); });
    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            stopAuto();
            goTo(parseInt(dot.dataset.promoSlide, 10));
            startAuto();
        });
    });

    let touchStartX = 0;
    root.addEventListener('touchstart', (e) => { touchStartX = e.touches[0].clientX; stopAuto(); }, { passive: true });
    root.addEventListener(
        'touchend',
        (e) => {
            const diff = touchStartX - e.changedTouches[0].clientX;
            if (Math.abs(diff) > 50) {
                diff > 0 ? next() : prev();
            }
            startAuto();
        },
        { passive: true }
    );

    goTo(0);
    startAuto();
}

// --- Homepage top / middle / bottom banner sliders ([data-home-slot-slider]) ---
function initHomeSlotImageSliders() {
    document.querySelectorAll('[data-home-slot-slider]').forEach((root) => {
        initHomeSlotImageSliderRoot(root);
    });
}

function initHomeSlotImageSliderRoot(root) {
    const slides = root.querySelectorAll('.home-slot-banner-slide');
    const dots = root.querySelectorAll('[data-home-slot-dot]');
    const prevBtn = root.querySelector('[data-home-slot-prev]');
    const nextBtn = root.querySelector('[data-home-slot-next]');

    if (slides.length === 0) return;

    let current = 0;
    let interval;

    function goTo(idx) {
        const n = slides.length;
        const i = ((idx % n) + n) % n;
        slides.forEach((s, j) => {
            const on = j === i;
            s.style.opacity = on ? '1' : '0';
            s.style.pointerEvents = on ? 'auto' : 'none';
            s.style.zIndex = on ? '1' : '0';
        });
        dots.forEach((d) => {
            const j = parseInt(d.getAttribute('data-home-slot-dot'), 10);
            d.classList.toggle('bg-brand-600', j === i);
            d.classList.toggle('bg-gray-300', j !== i);
        });
        current = i;
    }

    function next() {
        goTo(current + 1);
    }
    function prev() {
        goTo(current - 1);
    }

    if (slides.length < 2) {
        slides.forEach((s) => {
            s.style.pointerEvents = 'auto';
            s.style.zIndex = '1';
        });
        return;
    }

    function startAuto() {
        interval = setInterval(next, 5500);
    }
    function stopAuto() {
        clearInterval(interval);
    }

    if (nextBtn) nextBtn.addEventListener('click', () => { stopAuto(); next(); startAuto(); });
    if (prevBtn) prevBtn.addEventListener('click', () => { stopAuto(); prev(); startAuto(); });
    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            stopAuto();
            goTo(parseInt(dot.getAttribute('data-home-slot-dot'), 10));
            startAuto();
        });
    });

    let touchStartX = 0;
    root.addEventListener('touchstart', (e) => { touchStartX = e.touches[0].clientX; stopAuto(); }, { passive: true });
    root.addEventListener(
        'touchend',
        (e) => {
            const diff = touchStartX - e.changedTouches[0].clientX;
            if (Math.abs(diff) > 50) {
                diff > 0 ? next() : prev();
            }
            startAuto();
        },
        { passive: true }
    );

    goTo(0);
    startAuto();
}

// --- PTN page hero slider (scoped to #ptn-hero-slider) ---
function initPtnHeroSlider() {
    const root = document.getElementById('ptn-hero-slider');
    if (!root) return;
    const slides = root.querySelectorAll('.ptn-hero-slide');
    const dots = root.querySelectorAll('.ptn-slider-dot');
    const prevBtn = document.getElementById('ptn-slider-prev');
    const nextBtn = document.getElementById('ptn-slider-next');
    if (slides.length < 2) return;

    let current = 0;
    let interval;

    function goTo(idx) {
        const n = slides.length;
        const i = ((idx % n) + n) % n;
        slides.forEach((s, j) => {
            s.classList.toggle('opacity-100', j === i);
            s.classList.toggle('opacity-0', j !== i);
        });
        dots.forEach((d, j) => {
            d.classList.toggle('bg-white/80', j === i);
            d.classList.toggle('bg-white/30', j !== i);
        });
        current = i;
    }

    function next() {
        goTo(current + 1);
    }
    function prev() {
        goTo(current - 1);
    }

    function startAuto() {
        interval = setInterval(next, 5500);
    }
    function stopAuto() {
        clearInterval(interval);
    }

    if (nextBtn) nextBtn.addEventListener('click', () => { stopAuto(); next(); startAuto(); });
    if (prevBtn) prevBtn.addEventListener('click', () => { stopAuto(); prev(); startAuto(); });
    dots.forEach(dot => {
        dot.addEventListener('click', () => {
            stopAuto();
            goTo(parseInt(dot.getAttribute('data-ptn-slide'), 10) || 0);
            startAuto();
        });
    });

    root.addEventListener('touchstart', (e) => { root._ptnTx = e.touches[0].clientX; stopAuto(); }, { passive: true });
    root.addEventListener('touchend', (e) => {
        if (root._ptnTx === undefined) return;
        const diff = root._ptnTx - e.changedTouches[0].clientX;
        if (Math.abs(diff) > 50) diff > 0 ? next() : prev();
        startAuto();
        root._ptnTx = undefined;
    }, { passive: true });

    startAuto();
}

// --- PTN mid-page banner (between Flash and product list) ---
function initPtnMidBannerSlider() {
    const root = document.getElementById('ptn-mid-banner-slider');
    if (!root) return;
    const slides = root.querySelectorAll('.ptn-mid-banner-slide');
    const dots = root.querySelectorAll('.ptn-mid-slider-dot');
    const prevBtn = document.getElementById('ptn-mid-slider-prev');
    const nextBtn = document.getElementById('ptn-mid-slider-next');
    if (slides.length < 2) return;

    let current = 0;
    let interval;

    function goTo(idx) {
        const n = slides.length;
        const i = ((idx % n) + n) % n;
        slides.forEach((s, j) => {
            s.classList.toggle('opacity-100', j === i);
            s.classList.toggle('opacity-0', j !== i);
        });
        dots.forEach((d, j) => {
            d.classList.toggle('bg-white/85', j === i);
            d.classList.toggle('bg-white/35', j !== i);
        });
        current = i;
    }

    function next() {
        goTo(current + 1);
    }
    function prev() {
        goTo(current - 1);
    }

    function startAuto() {
        interval = setInterval(next, 5500);
    }
    function stopAuto() {
        clearInterval(interval);
    }

    if (nextBtn) nextBtn.addEventListener('click', () => { stopAuto(); next(); startAuto(); });
    if (prevBtn) prevBtn.addEventListener('click', () => { stopAuto(); prev(); startAuto(); });
    dots.forEach((dot) => {
        dot.addEventListener('click', () => {
            stopAuto();
            goTo(parseInt(dot.getAttribute('data-mid-slide'), 10) || 0);
            startAuto();
        });
    });

    root.addEventListener('touchstart', (e) => { root._midTx = e.touches[0].clientX; stopAuto(); }, { passive: true });
    root.addEventListener('touchend', (e) => {
        if (root._midTx === undefined) return;
        const diff = root._midTx - e.changedTouches[0].clientX;
        if (Math.abs(diff) > 50) diff > 0 ? next() : prev();
        startAuto();
        root._midTx = undefined;
    }, { passive: true });

    startAuto();
}

// --- Scroll to Top ---
function initScrollTop() {
    const btn = document.createElement('button');
    btn.id = 'scroll-top-btn';
    btn.className = 'fixed bottom-20 md:bottom-20 right-4 z-40 w-10 h-10 bg-gray-800 hover:bg-gray-700 text-white rounded-full shadow-lg items-center justify-center transition-all hidden';
    btn.innerHTML = '<i class="fas fa-chevron-up"></i>';
    btn.style.display = 'none';
    btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
    document.body.appendChild(btn);

    window.addEventListener('scroll', () => {
        btn.style.display = window.scrollY > 300 ? 'flex' : 'none';
    });
}

// --- Live Chat ---
let chatLastId = 0;
let chatPollTimer = null;
let chatOpen = false;
/** Server message ids already drawn (avoids duplicate bot when poll + send both return the same row). */
let chatRenderedIds = new Set();
let chatSendBusy = false;

function tryAppendServerChatBubble(msgId, text, sender) {
    const id = parseInt(msgId, 10);
    if (!id || Number.isNaN(id)) {
        return false;
    }
    if (chatRenderedIds.has(id)) {
        return false;
    }
    chatRenderedIds.add(id);
    appendChatBubble(text, sender);
    return true;
}

function toggleChat() {
    const chat = document.getElementById('live-chat');
    const fab = document.getElementById('chat-fab');
    if (!chat) return;
    
    const isHidden = chat.classList.contains('hidden');
    chat.classList.toggle('hidden');
    chatOpen = isHidden;
    if (fab) fab.style.display = isHidden ? 'none' : 'flex';
    
    if (isHidden) {
        loadChatHistory();
        startChatPolling();
        const input = document.getElementById('chat-input');
        if (input) setTimeout(() => input.focus(), 100);
    } else {
        stopChatPolling();
        const cp = document.getElementById('chat-contact-panel');
        if (cp) cp.classList.add('hidden');
    }
}

function toggleChatContactPanel() {
    const p = document.getElementById('chat-contact-panel');
    if (!p) return;
    p.classList.toggle('hidden');
}

function resetLiveChat() {
    fetch(BASE_URL + '/api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'reset' })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) return;
        chatRenderedIds.clear();
        chatLastId = 0;
        const messages = document.getElementById('chat-messages');
        const panel = document.getElementById('chat-contact-panel');
        if (panel) panel.classList.add('hidden');
        if (messages) {
            messages.innerHTML = '';
            const tpl = document.getElementById('livechat-greeting-template');
            if (tpl && tpl.content) {
                messages.appendChild(tpl.content.cloneNode(true));
            }
        }
        const chatRoot = document.getElementById('live-chat');
        const clearedMsg = chatRoot && chatRoot.dataset.msgCleared ? chatRoot.dataset.msgCleared : 'OK';
        showToast(clearedMsg, 'success');
    })
    .catch(() => {});
}

function sendChatMessage() {
    const input = document.getElementById('chat-input');
    const messages = document.getElementById('chat-messages');
    if (!input || !messages || !input.value.trim() || chatSendBusy) return;

    const text = input.value.trim();
    input.value = '';

    appendChatBubble(text, 'customer');
    chatSendBusy = true;

    fetch(BASE_URL + '/api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'send', message: text })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success && data.message_id) {
            const mid = parseInt(data.message_id, 10);
            if (mid) {
                chatLastId = Math.max(chatLastId, mid);
            }
        }
        if (data.bot_reply && data.bot_reply.message) {
            const bid = parseInt(data.bot_reply.id, 10);
            tryAppendServerChatBubble(data.bot_reply.id, data.bot_reply.message, 'bot');
            if (bid) {
                chatLastId = Math.max(chatLastId, bid);
            }
        }
    })
    .catch(() => {})
    .finally(() => {
        chatSendBusy = false;
    });
}

function chatBotAvatarBubbleHtml() {
    const av = typeof window.LIVECHAT_BOT_AVATAR === 'string' ? window.LIVECHAT_BOT_AVATAR.trim() : '';
    if (av) {
        return '<img src="' + escapeHtml(av) + '" alt="" class="w-7 h-7 rounded-full object-cover flex-shrink-0 border border-gray-200 bg-white" width="28" height="28" loading="lazy">';
    }
    return '<div class="w-7 h-7 bg-red-600 rounded-full flex items-center justify-center flex-shrink-0"><i class="fas fa-headset text-white text-xs"></i></div>';
}

function appendChatBubble(text, sender) {
    const messages = document.getElementById('chat-messages');
    if (!messages) return;
    const div = document.createElement('div');

    if (sender === 'customer') {
        div.className = 'flex gap-2 justify-end';
        div.innerHTML = `<div class="bg-blue-500 text-white rounded-2xl rounded-tr-none px-3 py-2 text-sm max-w-[80%]">${escapeHtml(text)}</div>`;
    } else {
        const botName = (typeof window.LIVECHAT_BOT_NAME === 'string' && window.LIVECHAT_BOT_NAME.trim())
            ? window.LIVECHAT_BOT_NAME.trim()
            : 'Bot';
        const avatarLeft = sender === 'bot' ? chatBotAvatarBubbleHtml()
            : '<div class="w-7 h-7 bg-red-600 rounded-full flex items-center justify-center flex-shrink-0"><i class="fas fa-headset text-white text-xs"></i></div>';
        const label = sender === 'admin'
            ? '<div class="text-[10px] font-bold mb-0.5 text-brand-600"><i class="fas fa-user-shield mr-1"></i>Admin</div>'
            : '<div class="text-[10px] font-bold mb-0.5 text-blue-500">' + escapeHtml(botName) + '</div>';
        div.className = 'flex gap-2';
        div.innerHTML = avatarLeft + '<div class="bg-white rounded-2xl rounded-tl-none px-3 py-2.5 text-sm shadow-sm max-w-[85%] min-w-0">' + label + '<div class="chat-agent-body leading-relaxed break-words text-[13px] text-gray-800">' + formatAgentMessageHtml(text) + '</div></div>';
    }
    messages.appendChild(div);
    messages.scrollTop = messages.scrollHeight;
}

function loadChatHistory() {
    fetch(BASE_URL + '/api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'history' })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success || !data.messages.length) return;
        const messages = document.getElementById('chat-messages');
        if (!messages) return;
        const greeting = messages.firstElementChild;
        messages.innerHTML = '';
        if (greeting) messages.appendChild(greeting);

        chatRenderedIds.clear();
        chatLastId = 0;
        data.messages.forEach(m => {
            const mid = parseInt(m.id, 10);
            if (mid) {
                chatRenderedIds.add(mid);
            }
            appendChatBubble(m.message, m.sender);
            chatLastId = Math.max(chatLastId, mid || 0);
        });
    })
    .catch(() => {});
}

function pollChatMessages() {
    if (!chatOpen) return;
    fetch(BASE_URL + '/api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'fetch', last_id: chatLastId })
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success || !data.messages) return;
        data.messages.forEach(m => {
            const mid = parseInt(m.id, 10);
            if (m.sender !== 'customer') {
                if (tryAppendServerChatBubble(m.id, m.message, m.sender)) {
                    chatNewMsgSound();
                }
            }
            chatLastId = Math.max(chatLastId, mid || 0);
        });
    })
    .catch(() => {});
}

function startChatPolling() {
    stopChatPolling();
    chatPollTimer = setInterval(pollChatMessages, 3000);
}

function stopChatPolling() {
    if (chatPollTimer) {
        clearInterval(chatPollTimer);
        chatPollTimer = null;
    }
}

function chatNewMsgSound() {
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const o = ctx.createOscillator();
        const g = ctx.createGain();
        o.connect(g); g.connect(ctx.destination);
        o.type = 'sine'; o.frequency.value = 800;
        g.gain.value = 0.1;
        o.start(); o.stop(ctx.currentTime + 0.15);
    } catch(e) {}
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/** Bot/admin: linkify URLs, then escape remainder via text nodes is wrong — escape all then linkify &amp; back for href */
function formatAgentMessageHtml(text) {
    if (text == null) return '';
    let s = escapeHtml(String(text));
    s = s.replace(/\*\*([^*]+)\*\*/g, '<strong class="font-semibold text-gray-900">$1</strong>');
    s = s.replace(/\b(https?:\/\/[^\s<>"']+)/gi, (url) => {
        const tail = url.match(/[.,;:!?'")\]]+$/);
        const extra = tail ? tail[0] : '';
        const core = tail ? url.slice(0, -extra.length) : url;
        const href = core.replace(/&amp;/g, '&');
        return '<a href="' + core + '" target="_blank" rel="noopener noreferrer" class="text-brand-600 underline break-all">' + core + '</a>' + extra;
    });
    s = s.replace(/\n/g, '<br>');
    return s;
}

/** Homepage: load ERP top sellers section after first paint. */
function initHomeTopSellers() {
    const mount = document.getElementById('home-top-sellers-mount');
    if (!mount) return;
    const url = mount.getAttribute('data-endpoint');
    if (!url) return;

    fetch(url, { credentials: 'same-origin' })
        .then((r) => (r.ok ? r.text() : ''))
        .then((html) => {
            if (html && html.trim()) {
                mount.innerHTML = html;
            } else {
                mount.remove();
            }
        })
        .catch(() => mount.remove())
        .finally(() => mount.removeAttribute('aria-busy'));
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initHomeTopSellers);
} else {
    initHomeTopSellers();
}
