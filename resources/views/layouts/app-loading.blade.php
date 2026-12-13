{{-- Branded calm first-load splash: paints instantly with the page,
     fades out as soon as the page is ready, once per app session.
     Never included on the live exam console. --}}
<div id="sc-loading" role="status" aria-label="Simplify Connect is loading">
    <div class="sc-loading-orb" aria-hidden="true"></div>
    <img class="sc-loading-logo" src="/icons/logo-splash.png?v=3" alt="" width="168" height="168">
    <div class="sc-loading-name">Simplify Connect</div>
    <div class="sc-loading-tag">Breathe in slowly… breathe out slowly. You are ready.</div>
    <div class="sc-loading-bar" aria-hidden="true"><span></span></div>
</div>
<noscript><style>#sc-loading{display:none!important}</style></noscript>
<style>
#sc-loading{position:fixed;inset:0;z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;padding:24px;text-align:center;background:radial-gradient(ellipse at 85% 5%,#263968 0,transparent 42%),radial-gradient(ellipse at 10% 85%,#28205e 0,transparent 46%),#0b142b;color:#edf3ff;font:16px/1.5 system-ui,sans-serif;opacity:1;transition:opacity .45s ease}
#sc-loading.sc-loading-done{opacity:0;pointer-events:none}
#sc-loading.sc-loading-skip{display:none}
.sc-loading-orb{position:absolute;width:min(62vw,340px);aspect-ratio:1;border-radius:50%;background:radial-gradient(circle at 35% 32%,#9fc7ffcc,#5946d866 55%,transparent 72%);filter:blur(6px);animation:sc-breathe 4s ease-in-out infinite}
.sc-loading-logo{position:relative;width:min(42vw,168px);height:auto;filter:drop-shadow(0 0 26px #2f62dc99) drop-shadow(0 18px 34px #000a);animation:sc-breathe 4s ease-in-out infinite}
.sc-loading-name{position:relative;font-size:1.55rem;font-weight:800;letter-spacing:-.02em}
.sc-loading-tag{position:relative;color:#b9c6e4;font-size:.95rem}
.sc-loading-bar{position:relative;width:min(220px,60vw);height:5px;border-radius:99px;background:#26365c;overflow:hidden}
.sc-loading-bar span{display:block;height:100%;width:42%;border-radius:99px;background:linear-gradient(90deg,#5946d8,#f47b36);animation:sc-shimmer 1.15s ease-in-out infinite}
@keyframes sc-breathe{0%,100%{transform:scale(1)}50%{transform:scale(1.07)}}
@keyframes sc-shimmer{0%{transform:translateX(-110%)}100%{transform:translateX(260%)}}
@media(prefers-reduced-motion:reduce){#sc-loading{transition:none}.sc-loading-orb,.sc-loading-logo,.sc-loading-bar span{animation:none}}
</style>
<script>
(function () {
    var el = document.getElementById('sc-loading');
    if (!el) return;
    // Splash only on the first page of an app session, never on every tap.
    try {
        if (sessionStorage.getItem('sc-splash-shown') === '1') { el.classList.add('sc-loading-skip'); return; }
        sessionStorage.setItem('sc-splash-shown', '1');
    } catch (e) { /* storage unavailable: still show once, then fade */ }
    var started = Date.now(), hidden = false;
    function hide() {
        if (hidden) return;
        hidden = true;
        // Brief minimum so it reads as a calm splash, not a flash;
        // content is already rendered underneath, so nothing is delayed.
        var wait = Math.max(0, 420 - (Date.now() - started));
        setTimeout(function () {
            el.classList.add('sc-loading-done');
            setTimeout(function () { el.remove(); }, 500);
        }, wait);
    }
    if (document.readyState === 'complete' || document.readyState === 'interactive') hide();
    else document.addEventListener('DOMContentLoaded', hide);
    setTimeout(hide, 1600); // failsafe: never trap the student behind the splash
})();
</script>
