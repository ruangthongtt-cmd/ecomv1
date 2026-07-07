/*!
 * First-party analytics tracker for 100 Baht Shop.
 * Sends page views + click events to api/track.php via sendBeacon.
 * Buttons opt in with data-track="event_name" [data-track-id] [data-track-value].
 */
(function () {
  'use strict';

  // Respect Do Not Track.
  if (navigator.doNotTrack === '1' || window.doNotTrack === '1' || navigator.msDoNotTrack === '1') {
    return;
  }

  var base = (typeof window.APP_WEB_PATH === 'string' ? window.APP_WEB_PATH : '').replace(/\/$/, '');
  var ENDPOINT = base + '/api/track.php';
  var cfg = window.__ANALYTICS || {};

  function device() {
    var ua = navigator.userAgent || '';
    if (/iPad|Tablet|PlayBook|Silk|(Android(?!.*Mobile))/i.test(ua)) return 'tablet';
    if (/Mobile|iPhone|iPod|Android.*Mobile|Windows Phone|BlackBerry|Opera Mini/i.test(ua)) return 'mobile';
    return 'desktop';
  }

  function utm() {
    var p = new URLSearchParams(window.location.search);
    return {
      utm_source: p.get('utm_source') || '',
      utm_medium: p.get('utm_medium') || '',
      utm_campaign: p.get('utm_campaign') || ''
    };
  }

  function send(eventType, extra) {
    if (!eventType) return;
    var payload = Object.assign({
      event_type: eventType,
      page_path: window.location.pathname + window.location.search,
      page_type: cfg.pageType || 'other',
      ref_id: cfg.refId || 0,
      title: document.title || '',
      referrer: document.referrer || '',
      device: device(),
      lang: cfg.lang || ''
    }, utm(), extra || {});

    try {
      var blob = new Blob([JSON.stringify(payload)], { type: 'application/json' });
      if (navigator.sendBeacon && navigator.sendBeacon(ENDPOINT, blob)) return;
    } catch (e) { /* fall through */ }

    // Fallback for browsers without sendBeacon.
    try {
      fetch(ENDPOINT, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload),
        keepalive: true,
        credentials: 'same-origin'
      });
    } catch (e) { /* ignore */ }
  }

  // Expose for inline callers if needed.
  window.track = send;

  // ---- Page view -----------------------------------------------------------
  send('pageview');

  // Cart / checkout context events.
  if (cfg.pageType === 'cart') {
    send('view_cart');
  } else if (cfg.pageType === 'checkout') {
    send('begin_checkout');
  }

  // ---- Delegated click tracking -------------------------------------------
  document.addEventListener('click', function (ev) {
    var el = ev.target && ev.target.closest ? ev.target.closest('[data-track]') : null;
    if (!el) return;
    var name = el.getAttribute('data-track');
    if (!name) return;
    var extra = {};
    var id = el.getAttribute('data-track-id');
    var val = el.getAttribute('data-track-value');
    var label = el.getAttribute('data-track-label');
    if (id) extra.ref_id = parseInt(id, 10) || 0;
    if (val) extra.value = parseFloat(val) || 0;
    if (label) extra.meta = { label: label };
    send(name, extra);
  }, true);

  // ---- Cart abandonment hint ----------------------------------------------
  // On the cart page, flag an exit if the user leaves without checking out.
  if (cfg.pageType === 'cart') {
    var startedCheckout = false;
    document.addEventListener('click', function (ev) {
      var el = ev.target && ev.target.closest ? ev.target.closest('[data-track="begin_checkout"], a[href*="checkout"]') : null;
      if (el) startedCheckout = true;
    }, true);
    window.addEventListener('pagehide', function () {
      if (!startedCheckout) send('cart_exit');
    });
  }
})();
