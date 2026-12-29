<style>
.password-toggle{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:40px;margin:8px 0 0;padding:7px 12px;border:1px solid #a9b3c7;border-radius:999px;background:transparent;color:inherit;font:inherit;font-size:.88rem;font-weight:700;cursor:pointer;box-shadow:none}
.password-toggle:hover{border-color:#6654d0;background:#6654d012}
.password-toggle:focus-visible{outline:3px solid #8a7df0;outline-offset:2px}
.password-toggle svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.password-toggle[hidden]{display:none}
</style>
<button class="password-toggle" type="button" data-password-visibility="{{ $field ?? 'password' }}" hidden aria-label="Show password" aria-pressed="false">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
    <span>Show password</span>
</button>
<script>
{
    const button = document.currentScript.previousElementSibling;
    const input = document.getElementById(button.dataset.passwordVisibility);
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.querySelector('span').textContent = show ? 'Hide password' : 'Show password';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.setAttribute('aria-pressed', String(show));
    });
}
</script>


