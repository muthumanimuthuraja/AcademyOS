document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post' || form.dataset.freshToken === 'yes' || event.defaultPrevented) return;
    const tokenField = form.querySelector('input[name="_token"]');
    if (!tokenField) return;
    event.preventDefault();
    if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;
    const submitter = event.submitter;
    try {
        const response = await fetch('/session/token', {
            credentials: 'same-origin', cache: 'no-store', headers: {Accept: 'application/json'}
        });
        if (!response.ok) throw new Error('Session refresh failed');
        const data = await response.json();
        if (typeof data.token !== 'string' || !data.token) throw new Error('Session token unavailable');
        tokenField.value = data.token;
        form.dataset.freshToken = 'yes';
        form.requestSubmit(submitter || undefined);
    } catch (_) {
        let notice = form.querySelector('[data-session-error]');
        if (!notice) {
            notice = document.createElement('p');
            notice.dataset.sessionError = '';
            notice.setAttribute('role', 'alert');
            form.prepend(notice);
        }
        notice.textContent = 'Your connection or session could not be refreshed. Check your connection, then try again.';
    }
});

/* Cursor-follow blurred glow (Mimi hover effect, 2026-12-21).
   Fine pointer + motion-ok only; rAF-throttled; sets CSS vars
   consumed by the glass layer. No effect on exam logic. */
(() => {
  if (!window.matchMedia('(hover:hover) and (pointer:fine)').matches) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  let raf = 0, x = 0, y = 0, target = null;
  document.addEventListener('pointermove', event => {
    x = event.clientX; y = event.clientY; target = event.target;
    if (raf) return;
    raf = requestAnimationFrame(() => {
      raf = 0;
      document.body.classList.add('g-cursor-glow');
      document.body.style.setProperty('--gx', x + 'px');
      document.body.style.setProperty('--gy', y + 'px');
      const card = target && target.closest
        ? target.closest('section,.panel,.card,.workspace-tile') : null;
      if (card && !card.closest('.jee-question,.jee-options')) {
        const r = card.getBoundingClientRect();
        card.style.setProperty('--mx', (x - r.left) + 'px');
        card.style.setProperty('--my', (y - r.top) + 'px');
      }
    });
  }, { passive: true });
  document.addEventListener('pointerleave', () =>
    document.body.classList.remove('g-cursor-glow'));
})();
