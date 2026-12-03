<style>
.jee-surface{--jee-purple:#5946d8;--jee-green:#08765b;--jee-red:#b32f46;--jee-amber:#865410;--jee-blue:#225bbb;color:var(--ink)}
.jee-surface .jee-hero{background:radial-gradient(ellipse at 82% 20%, #54328799, transparent 58%), linear-gradient(125deg,#142744,#202248 58%,#2b1640);border:1px solid #56578c;border-top-color:#aa8dfd;color:#fff;padding:clamp(20px,5vw,48px);border-radius:22px;margin-bottom:20px}
.jee-hero p{color:#f1ecff;margin:8px 0 0}
.jee-console{display:grid;grid-template-columns:minmax(0,1fr) minmax(230px,300px);gap:16px;align-items:start}
.jee-question,.jee-options label,.jee-result-play{overflow-wrap:anywhere}
.jee-question h2:focus{outline:none}
.jee-options label{display:flex;align-items:center;gap:12px;padding:10px 14px;min-height:48px;border:1px solid var(--line);border-radius:10px;cursor:pointer}
.jee-options label:has(input:checked){border-color:var(--accent);box-shadow:inset 0 0 0 1px var(--accent)}
.jee-console button,.jee-result-play button{min-height:44px}
.jee-palette{display:grid;grid-template-columns:repeat(auto-fill,minmax(44px,1fr));gap:6px}
.jee-palette button{background:var(--panel);border:1px solid var(--line);color:var(--ink);padding:5px;min-height:44px}
.jee-palette button[aria-current=true]{outline:2px solid var(--accent);outline-offset:1px}
.jee-palette button[data-state=answered],.jee-result-play [data-state=correct],.jee-result-play [data-level=strong]{background:#d0faec;color:#064e3b}
.jee-palette button[data-state=review]{background:#e9e2ff;color:#4326a6}
.jee-result-play [data-state=wrong],.jee-result-play [data-level=weak]{background:#ffe1e8;color:#81192e}
.jee-result-play [data-state=omitted],.jee-result-play [data-level=moderate]{background:#ffefce;color:#6e410b}
.jee-tabs button[aria-pressed=true]{border-color:var(--accent);box-shadow:inset 0 0 0 1px var(--accent)}
.jee-clock{font-size:1.5rem;font-variant-numeric:tabular-nums;font-weight:800}
.jee-stats strong{display:block;font-size:1.35rem}
.jee-topic{padding:10px;border-radius:10px;overflow-wrap:anywhere}
.jee-topic a{color:inherit}
.jee-dialog{border:1px solid var(--line);background:var(--panel);color:var(--ink);border-radius:16px;padding:22px;width:min(680px,calc(100% - 32px));max-height:85vh}
.jee-dialog::backdrop{background:#111827a0}
.jee-dialog header{display:flex;justify-content:space-between;gap:10px;align-items:start}
.jee-legend{font-size:.94rem;color:var(--muted)}
.jee-surface [hidden]{display:none!important}
@media(max-width:960px){.jee-console{grid-template-columns:1fr}}
@media(prefers-reduced-motion:no-preference){.jee-options label,.jee-palette button{transition:background-color .15s ease,border-color .15s ease}}
html[data-theme=dark] .sc-workspace .jee-palette button,
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state] { background:var(--panel);color:var(--ink); }
html[data-theme=dark] .sc-workspace .jee-palette button[data-state=answered],
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state=correct] { background:#144838;color:#b7fae4; }
html[data-theme=dark] .sc-workspace .jee-palette button[data-state=review] { background:#493375;color:#eee3ff; }
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state=wrong] { background:#642339;color:#ffe1e8; }
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state=omitted] { background:#56391d;color:#ffefce; }
</style>
