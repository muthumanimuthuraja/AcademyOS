/* Simplify Connect PWA: service worker registration + install banner. */
(function () {
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/sw.js').catch(function () { /* offline support is optional */ });
    });
  }

  var deferredPrompt = null;
  window.addEventListener('beforeinstallprompt', function (event) {
    event.preventDefault();
    deferredPrompt = event;
    // Never interrupt a live exam console with an install banner.
    if (/^\/(jee|neet)\/\d+\//.test(location.pathname)) return;
    if (localStorage.getItem('sc-install-dismissed') === '1') return;
    if (document.getElementById('sc-install-banner')) return;

    var banner = document.createElement('div');
    banner.id = 'sc-install-banner';
    banner.setAttribute('role', 'region');
    banner.setAttribute('aria-label', 'Install Simplify Connect app');
    banner.style.cssText = 'position:fixed;left:12px;right:12px;bottom:12px;z-index:9999;display:flex;gap:12px;align-items:center;'
      + 'background:#131e34;color:#edf3ff;border:1px solid #5946d8;border-radius:16px;padding:12px 14px;'
      + 'font:15px/1.4 system-ui,sans-serif;box-shadow:0 12px 32px rgba(0,0,0,.45)';
    banner.innerHTML = '<img src="/icons/icon-192.png?v=3" alt="" width="44" height="44" style="border-radius:11px">'
      + '<div style="flex:1"><strong>Install Simplify Connect</strong><br>'
      + '<span style="color:#b9c6e4">Add to home screen for one-tap exam entry.</span></div>'
      + '<button id="sc-install-yes" style="padding:10px 16px;border:0;border-radius:11px;background:#5946d8;color:#fff;font:inherit;font-weight:700;cursor:pointer">Install</button>'
      + '<button id="sc-install-no" aria-label="Dismiss" style="padding:10px 12px;border:1px solid #3b4a6b;border-radius:11px;background:transparent;color:#edf3ff;font:inherit;cursor:pointer">Later</button>';
    document.body.appendChild(banner);

    document.getElementById('sc-install-yes').addEventListener('click', function () {
      banner.remove();
      if (!deferredPrompt) return;
      deferredPrompt.prompt();
      deferredPrompt.userChoice.then(function () { deferredPrompt = null; });
    });
    document.getElementById('sc-install-no').addEventListener('click', function () {
      localStorage.setItem('sc-install-dismissed', '1');
      banner.remove();
    });
  });

  window.addEventListener('appinstalled', function () {
    var banner = document.getElementById('sc-install-banner');
    if (banner) banner.remove();
  });
})();
