{{-- Self-hosted KaTeX 0.19.1 (MIT, public/vendor/katex) so exam-day math
     never depends on a CDN; CDN is only a fallback if local files are missing. --}}
<link rel="stylesheet" href="/vendor/katex/katex-swap.min.css" onerror="this.onerror=null;this.href='https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/katex-swap.min.css'">
<script defer src="/vendor/katex/katex.min.js" onerror="var s=document.createElement('script');s.src='https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/katex.min.js';document.head.appendChild(s)"></script>
<script defer src="/vendor/katex/contrib/auto-render.min.js" onerror="var s=document.createElement('script');s.src='https://cdn.jsdelivr.net/npm/katex@0.19.1/dist/contrib/auto-render.min.js';document.head.appendChild(s)"></script>
<script>
// Shared KaTeX typesetting for every rich-content surface (exam console,
// JEE + NEET result Q-box dialogs, editor, import preview). Both tracks'
// markup must be covered: NEET dialogs use .neet-math, and selecting only
// .jee-math left raw \( ... \) LaTeX visible in the NEET review modal.
window.typesetMath = function (root) {
    if (!window.renderMathInElement) return;
    const scope = root && root.querySelectorAll ? root : document;
    const elements = [];
    if (scope.matches && scope.matches('.jee-math, .neet-math')) elements.push(scope);
    scope.querySelectorAll('.jee-math, .neet-math').forEach(element => elements.push(element));
    elements.forEach(element => {
        if (element.dataset.mathRendered === '1') return;
        window.renderMathInElement(element, {
            trust: false, throwOnError: false, maxExpand: 100, maxSize: 20,
            delimiters: [
                {left: '$$', right: '$$', display: true},
                {left: '\\[', right: '\\]', display: true},
                {left: '\\(', right: '\\)', display: false},
            ],
        });
        element.dataset.mathRendered = '1';
    });
};
document.addEventListener('DOMContentLoaded', () => window.typesetMath(document));
// Dialogs (result Q-box review) are hidden at page load; typeset again
// when one opens so its question/options/solution never show raw LaTeX.
document.addEventListener('click', event => {
    const opener = event.target.closest ? event.target.closest('[data-open]') : null;
    if (!opener) return;
    requestAnimationFrame(() => {
        document.querySelectorAll('dialog[open]').forEach(dialog => window.typesetMath(dialog));
    });
});
</script>
