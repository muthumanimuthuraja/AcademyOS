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

/* Theme persistence (Muthu 2026-12-21): one click sets light/dark,
   stays on ALL pages until toggle clicked again. brand-head inline
   script applies stored theme before CSS (no flash); this deferred
   script is the single click owner for #theme/[data-theme-toggle]. */
(() => {
  const root = document.documentElement;
  const stored = () => { try { return localStorage.getItem('academyos-theme'); } catch (e) { return null; } };
  const current = () => stored() === 'light' ? 'light' : (stored() === 'dark' ? 'dark' : (root.dataset.theme === 'light' ? 'light' : 'dark'));
  const buttons = () => document.querySelectorAll('#theme,[data-theme-toggle]');
  const apply = theme => {
    root.dataset.theme = theme;
    buttons().forEach(b => {
      b.textContent = theme === 'dark' ? 'Light mode' : 'Dark mode';
      b.setAttribute('aria-label', theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
      b.setAttribute('aria-pressed', theme === 'light' ? 'true' : 'false');
    });
  };
  apply(current());
  buttons().forEach(b => {
    if (b.dataset.themeBound === 'yes') return;
    b.dataset.themeBound = 'yes';
    b.addEventListener('click', () => {
      const next = current() === 'dark' ? 'light' : 'dark';
      try { localStorage.setItem('academyos-theme', next); } catch (e) {}
      apply(next);
    });
  });
  window.addEventListener('storage', e => {
    if (e.key === 'academyos-theme') apply(current());
  });
})();

/* Super Admin chips scrollspy: active chip solid violet */
(() => {
  const chips = [...document.querySelectorAll('.sa nav.chips a[href^="#"]')];
  if (!chips.length) return;
  const set = id => chips.forEach(c =>
    c.getAttribute('href') === '#' + id
      ? c.setAttribute('aria-current', 'true')
      : c.removeAttribute('aria-current'));
  const fromHash = () => {
    const id = location.hash.slice(1);
    if (chips.some(c => c.getAttribute('href') === '#' + id)) set(id);
  };
  let lockUntil=0; chips.forEach(c => c.addEventListener('click', () => { lockUntil=Date.now()+1500; set(c.getAttribute('href').slice(1)); }));
  addEventListener('hashchange', fromHash);
  const sections = chips.map(c => document.getElementById(c.getAttribute('href').slice(1))).filter(Boolean);
  if ('IntersectionObserver' in window && sections.length) {
    const io = new IntersectionObserver(es => {
      if (Date.now() < lockUntil) return; es.filter(e => e.isIntersecting).forEach(e => set(e.target.id));
    }, { rootMargin: '-20% 0px -70% 0px' });
    sections.forEach(s => io.observe(s));
  }
  fromHash();
  if (!document.querySelector('.sa nav.chips a[aria-current="true"]') && chips[0]) set(chips[0].getAttribute('href').slice(1));
})();


/* v104 readable tables 2027-01-01: wrap every table in a horizontally
   scrollable container so phone layouts keep normal horizontal columns
   instead of squeezing words into vertical letters. CSS in
   simplify-connect.css (.sc-table-scroll). Opt out per table with
   class="objective-table" or data-no-table-scroll. */
(() => {
    const wrapTable = (table) => {
        if (!table || table.closest('.sc-table-scroll')) return;
        if (table.classList.contains('objective-table')) return;
        if (table.hasAttribute('data-no-table-scroll')) return;
        const parent = table.parentNode;
        if (!parent) return;
        const overflowX = parent.nodeType === 1
            ? window.getComputedStyle(parent).overflowX
            : '';
        if (overflowX === 'auto' || overflowX === 'scroll') {
            parent.classList.add('sc-table-scroll');
            return;
        }
        const wrapper = document.createElement('div');
        wrapper.className = 'sc-table-scroll';
        parent.insertBefore(wrapper, table);
        wrapper.appendChild(table);
    };
    const wrapWithin = (root) => {
        if (!root || root.nodeType !== 1) return;
        if (root.tagName === 'TABLE') wrapTable(root);
        root.querySelectorAll('table').forEach(wrapTable);
    };
    const init = () => {
        document.querySelectorAll('table').forEach(wrapTable);
        if (!('MutationObserver' in window) || !document.body) return;
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach(wrapWithin);
            });
        });
        observer.observe(document.body, { childList: true, subtree: true });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
