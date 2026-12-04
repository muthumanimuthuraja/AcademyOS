<button type="button" data-password-visibility="{{ $field ?? 'password' }}" hidden aria-label="Show password" aria-pressed="false">Show</button>
<script>
{
    const button = document.currentScript.previousElementSibling;
    const input = document.getElementById(button.dataset.passwordVisibility);
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Hide' : 'Show';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        button.setAttribute('aria-pressed', String(show));
    });
}
</script>
