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
