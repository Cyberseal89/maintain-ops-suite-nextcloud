/**
 * OpsSuite — offline banner + service worker registration.
 * URLs are passed from PageController via data attributes on #ops-suite-wrapper,
 * so the template needs no inline script (and no CSP nonce).
 */
(function () {
'use strict';

function init() {
    var wrapper  = document.getElementById('ops-suite-wrapper');
    var banner   = document.getElementById('mos-offline-banner');
    var ageEl    = document.getElementById('mos-offline-age');
    if (!wrapper || !banner) return;
    var swUrl    = wrapper.getAttribute('data-sw-url') || '';
    var appScope = wrapper.getAttribute('data-app-scope') || '';

    function fmtAge(ts) {
        if (!ts) return '';
        var mins = Math.round((Date.now() - ts) / 60000);
        if (mins < 1) return 'synced just now';
        if (mins < 60) return 'last synced ' + mins + 'm ago';
        var hrs = Math.round(mins / 60);
        return 'last synced ' + hrs + 'h ago';
    }

    function getLastSync(cb) {
        if (!navigator.serviceWorker || !navigator.serviceWorker.controller) { cb(null); return; }
        var ch = new MessageChannel();
        ch.port1.onmessage = function(e) { cb(e.data); };
        navigator.serviceWorker.controller.postMessage('getLastSync', [ch.port2]);
    }

    function showBanner() {
        banner.style.display = 'block';
        document.body.style.paddingTop = '32px';
        getLastSync(function(ts) { if (ageEl) ageEl.textContent = fmtAge(ts); });
    }

    function hideBanner() {
        banner.style.display = 'none';
        document.body.style.paddingTop = '';
    }

    window.addEventListener('offline', showBanner);
    window.addEventListener('online',  function() {
        hideBanner();
        // Reload data silently when connection restores
        if (window.__mosRefreshData) window.__mosRefreshData();
    });

    if (!navigator.onLine) showBanner();

    // Register service worker
    if (swUrl && 'serviceWorker' in navigator) {
        navigator.serviceWorker.register(swUrl, { scope: appScope })
            .catch(function(e) { console.warn('[MOS SW]', e); });
    }
}

if (document.readyState !== 'loading') init();
else document.addEventListener('DOMContentLoaded', init);
})();
