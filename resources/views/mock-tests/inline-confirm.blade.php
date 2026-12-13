{{-- In-page confirmation (no native confirm() dialog, which some
     browsers/automation auto-dismiss). Forms/buttons opt in with
     data-inline-confirm="message"; Confirm re-submits the original
     form with its original submitter, so CSRF, routes and submitted
     name/value pairs are identical to a direct submit. --}}
<div id="inline-confirm" hidden>
    <div class="inline-confirm-backdrop" data-inline-confirm-cancel></div>
    <div class="inline-confirm-card" role="alertdialog" aria-modal="true"
         aria-labelledby="inline-confirm-title" aria-describedby="inline-confirm-message">
        <h2 id="inline-confirm-title">Please confirm</h2>
        <p id="inline-confirm-message"></p>
        <p class="inline-confirm-actions">
            <button type="button" id="inline-confirm-cancel" data-inline-confirm-cancel>Cancel</button>
            <button type="button" id="inline-confirm-yes">Confirm</button>
        </p>
    </div>
</div>
<style>
#inline-confirm { position:fixed; inset:0; z-index:200; display:grid; place-items:center; padding:1rem; }
#inline-confirm[hidden] { display:none; }
#inline-confirm .inline-confirm-backdrop { position:absolute; inset:0; background:rgba(10,14,28,.72); }
#inline-confirm .inline-confirm-card { position:relative; max-width:30rem; width:100%; background:#fff; color:#111;
    border-radius:.8rem; padding:1.2rem 1.4rem; box-shadow:0 1rem 3rem rgba(0,0,0,.35); }
#inline-confirm h2 { margin:.1rem 0 .5rem; font-size:1.15rem; }
#inline-confirm .inline-confirm-actions { display:flex; gap:.6rem; justify-content:flex-end; margin:1rem 0 0; }
#inline-confirm button { padding:.55rem 1.2rem; border-radius:.55rem; font:inherit; font-weight:700; cursor:pointer; }
#inline-confirm-yes { background:#14532d; color:#fff; border:0; }
#inline-confirm-cancel { background:#fff; color:#111; border:1px solid #8b82ac; }
#inline-confirm button:focus-visible { outline:3px solid #7661cc; outline-offset:2px; }
</style>
<script>
(function () {
    var box = document.getElementById('inline-confirm');
    if (!box || box.dataset.ready) return;
    box.dataset.ready = '1';
    var message = document.getElementById('inline-confirm-message');
    var yes = document.getElementById('inline-confirm-yes');
    var cancel = document.getElementById('inline-confirm-cancel');
    var pendingForm = null, pendingSubmitter = null, returnFocus = null;

    function close() {
        box.hidden = true;
        pendingForm = null; pendingSubmitter = null;
        if (returnFocus && returnFocus.focus) returnFocus.focus();
        returnFocus = null;
    }
    function open(form, submitter, text) {
        pendingForm = form; pendingSubmitter = submitter || null;
        returnFocus = submitter || document.activeElement;
        message.textContent = text;
        box.hidden = false;
        yes.focus();
    }
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.dataset.inlineConfirmed === '1') return;
        var submitter = event.submitter || null;
        var text = (submitter && submitter.dataset.inlineConfirm) || form.dataset.inlineConfirm;
        if (!text) return;
        event.preventDefault();
        open(form, submitter, text);
    }, true);
    yes.addEventListener('click', function () {
        var form = pendingForm, submitter = pendingSubmitter;
        box.hidden = true;
        pendingForm = null; pendingSubmitter = null; returnFocus = null;
        if (!form) return;
        form.dataset.inlineConfirmed = '1';
        if (form.requestSubmit) form.requestSubmit(submitter || undefined);
        else form.submit();
    });
    box.querySelectorAll('[data-inline-confirm-cancel]').forEach(function (el) {
        el.addEventListener('click', close);
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !box.hidden) close();
    });
})();
</script>
