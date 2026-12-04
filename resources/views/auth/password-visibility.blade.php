<button type="button" data-password-visibility="{{ $field ?? 'password' }}" hidden>Show password</button>
<script>
{
    const button = document.currentScript.previousElementSibling;
    const input = document.getElementById(button.dataset.passwordVisibility);
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.textContent = show ? 'Hide password' : 'Show password';
    });
}
</script>
