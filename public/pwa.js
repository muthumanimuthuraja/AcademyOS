/* Simplify Connect PWA: service worker, install prompt, notifications.
   Never interrupts the live exam console. */
(function () {
  var inExam = /^\/(jee|neet)\/\d+\//.test(location.pathname);
  var swReady = null;
  if ('serviceWorker' in navigator) {
    swReady = navigator.serviceWorker.register('/sw.js').catch(function () { return null; });
  }
  var standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
  var dismissedAt = parseInt(localStorage.getItem('sc-install-dismissed-at') || '0', 10);
  var dismissFresh = dismissedAt && (Date.now() - dismissedAt) < 7 * 24 * 3600 * 1000;

  function banner(html) {
    if (inExam || standalone || dismissFresh || document.getElementById('sc-install-banner')) return null;
    var el = document.createElement('div');
    el.id = 'sc-install-banner';
    el.setAttribute('role', 'region'); el.setAttribute('aria-label', 'Install Simplify Connect app');
    el.style.cssText = 'position:fixed;left:12px;right:12px;bottom:12px;z-index:9999;display:flex;gap:12px;align-items:center;'
      + 'background:#131e34;color:#edf3ff;border:1px solid #33466f;border-radius:16px;padding:12px 14px;'
      + 'font:15px/1.4 system-ui,sans-serif;box-shadow:0 12px 32px rgba(0,0,0,.45)';
    el.innerHTML = '<img src="/icons/icon-192.png?v=3" alt="" width="44" height="44" style="border-radius:11px">'
      + '<div style="flex:1">' + html + '</div>'
      + '<button id="sc-install-no" aria-label="Dismiss" style="padding:10px 12px;border:1px solid #3b4a6b;border-radius:11px;background:transparent;color:#edf3ff;font:inherit;cursor:pointer">Later</button>';
    document.body.appendChild(el);
    document.getElementById('sc-install-no').addEventListener('click', function () {
      localStorage.setItem('sc-install-dismissed-at', String(Date.now())); removeEl(el);
    });
    return el;
  }

  var deferredPrompt = null;
  window.addEventListener('beforeinstallprompt', function (event) {
    event.preventDefault(); deferredPrompt = event;
    var el = banner('<strong>Install Simplify Connect</strong><br><span style="color:#b9c6e4">Add to home screen for one-tap exam entry.</span> '
      + '<button id="sc-install-yes" style="margin-top:6px;padding:9px 16px;border:0;border-radius:11px;background:#f47b36;color:#fff;font:inherit;font-weight:700;cursor:pointer">Install</button>');
    if (!el) return;
    document.getElementById('sc-install-yes').addEventListener('click', function () {
      removeEl(el); if (!deferredPrompt) return;
      deferredPrompt.prompt();
      deferredPrompt.userChoice.then(function () { deferredPrompt = null; });
    });
  });

  // iOS Safari has no beforeinstallprompt: show Share-sheet steps.
  var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
  if (isIos && !standalone) {
    window.addEventListener('load', function () {
      banner('<strong>Install Simplify Connect</strong><br><span style="color:#b9c6e4">Tap Share, then "Add to Home Screen".</span>');
    });
  }
  function removeEl(el) { if (el && el.parentNode) el.parentNode.removeChild(el); } function downloadShortcut() { var nl = String.fromCharCode(13, 10); var content = '[InternetShortcut]' + nl + 'URL=https://simplifyconnect.in/my-results' + nl + 'IconFile=https://simplifyconnect.in/icons/icon-192.png' + nl + 'IconIndex=0' + nl; try { var blob = new Blob([content], { type: 'application/internet-shortcut' }); if (window.navigator && window.navigator.msSaveBlob) { window.navigator.msSaveBlob(blob, 'Simplify Connect.url'); return; } var a = document.createElement('a'); a.href = window.URL.createObjectURL(blob); a.download = 'Simplify Connect.url'; document.body.appendChild(a); a.click(); removeEl(a); } catch (e) { window.location.href = 'data:application/internet-shortcut;charset=utf-8,' + encodeURIComponent(content); } } if (!isIos && !standalone) { window.addEventListener('load', function () { setTimeout(function () { if (deferredPrompt || document.getElementById('sc-install-banner')) return; var ua = navigator.userAgent || ''; var steps = 'Use your browser menu to add Simplify Connect to your home screen or favourites, or download the shortcut.'; if (/MSIE|Trident/i.test(ua)) steps = 'Internet Explorer cannot install apps. Download the Simplify Connect shortcut, or add this page to Favourites.'; else if (/Edg/i.test(ua)) steps = 'In Edge, open the ... menu, choose Apps, then Install this site as an app. Or download the shortcut.'; else if (/Firefox|FxiOS/i.test(ua)) steps = 'In Firefox, open the menu and choose Add to Home screen or Bookmark this page. Or download the shortcut.'; else if (/SamsungBrowser/i.test(ua)) steps = 'In Samsung Internet, open the menu and choose Add page to, then Home screen. Or download the shortcut.'; else if (/Safari/i.test(ua) && !/Chrome|Chromium|Edg/i.test(ua)) steps = 'In Safari, choose File, then Add to Dock, or bookmark this page. Or download the shortcut.'; banner('<strong>Install Simplify Connect</strong><br><span style="color:#b9c6e4">' + steps + '</span><br><button id="sc-install-download" style="margin-top:6px;padding:9px 16px;border:0;border-radius:11px;background:#f47b36;color:#fff;font:inherit;font-weight:700;cursor:pointer">Download shortcut</button>'); var d = document.getElementById('sc-install-download'); if (d) d.addEventListener('click', downloadShortcut); }, 3500); }); } window.addEventListener('appinstalled', function () {
    var el = document.getElementById('sc-install-banner'); if (el) removeEl(el);
  });

  /* Notifications: button injected on lobby/login only. */
  function vapidKey() {
    var m = document.querySelector('meta[name="vapid-public-key"]');
    return m && m.content ? m.content : null;
  }
  function urlB64ToUint8(base64) {
    var pad = '='.repeat((4 - base64.length % 4) % 4);
    var raw = atob((base64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(raw, function (c) { return c.charCodeAt(0); });
  }
  window.scEnableNotifications = function (btn) {
    if (!('Notification' in window) || !('serviceWorker' in navigator) || !('PushManager' in window)) {
      if (btn) btn.textContent = 'Notifications not supported on this browser'; return;
    }
    if (!vapidKey()) { if (btn) btn.textContent = 'Notifications coming soon'; return; }
    Notification.requestPermission().then(function (perm) {
      if (perm !== 'granted') { if (btn) btn.textContent = 'Notifications blocked in browser settings'; return; }
      return swReady.then(function (reg) {
        return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlB64ToUint8(vapidKey()) });
      }).then(function (sub) {
        var csrf = document.querySelector('meta[name="csrf-token"]');
        return fetch('/pwa/subscribe', { method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf ? csrf.content : '' },
          body: JSON.stringify(sub.toJSON()) });
      }).then(function (res) {
        if (!btn) return;
        if (res.ok) btn.textContent = '🔔 Notifications on';
        else if (res.status === 401) btn.textContent = 'Login first, then tap 🔔 alerts';
        else btn.textContent = 'Could not enable notifications';
      });
    }).catch(function () { if (btn) btn.textContent = 'Could not enable notifications'; });
  };
  if (!inExam && /^\/(jee|neet|mock-tests|login)\b/.test(location.pathname)) {
    window.addEventListener('load', function () {
      if (document.getElementById('sc-notify-btn')) return;
      var btn = document.createElement('button');
      btn.id = 'sc-notify-btn'; btn.type = 'button';
      btn.textContent = (window.Notification && Notification.permission === 'granted')
        ? '🔔 Notifications on' : '🔔 Exam & results alerts';
      btn.style.cssText = 'position:fixed;right:12px;bottom:84px;z-index:9998;padding:10px 14px;border:1px solid #33466f;'
        + 'border-radius:999px;background:#131e34;color:#edf3ff;font:600 14px system-ui,sans-serif;cursor:pointer;box-shadow:0 8px 24px rgba(0,0,0,.4)';
      btn.addEventListener('click', function () { window.scEnableNotifications(btn); });
      document.body.appendChild(btn);
    });
  }
})();
