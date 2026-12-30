<style>
.neet-surface{--neet-purple:#5946d8;--neet-green:#08765b;--neet-red:#b32f46;--neet-amber:#865410;--neet-blue:#225bbb;color:var(--ink)}
.neet-surface .neet-empty-state{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:18px;padding:clamp(18px,3vw,28px);border:1px solid var(--line);border-radius:16px;background:linear-gradient(135deg,var(--panel),color-mix(in srgb,var(--accent) 8%,var(--panel)));list-style:none}
.neet-empty-state h2{margin:0 0 6px;font-size:1.15rem}
.neet-empty-state p{max-width:680px;margin:0 0 8px;color:var(--muted)}
.neet-empty-state small{display:block;color:var(--muted);font-size:.86rem}
.neet-empty-state form{margin:0}
.neet-empty-state button{min-height:48px;padding:11px 16px;border:0;border-radius:11px;background:var(--accent);color:#fff;font:inherit;font-weight:700;cursor:pointer}
.neet-empty-state button:hover{filter:brightness(1.08)}
.neet-empty-state button:focus-visible{outline:3px solid var(--ink);outline-offset:3px}
@media(max-width:600px){.neet-empty-state{align-items:stretch}.neet-empty-state form,.neet-empty-state button{width:100%}}
.neet-surface .neet-hero{background:radial-gradient(ellipse at 82% 20%, #293e7099, transparent 58%), linear-gradient(125deg,#142744,#111d38 58%,#151c39);border:1px solid #34466a;border-top:3px solid #ff892f;color:#fff;padding:clamp(20px,5vw,48px);border-radius:22px;margin-bottom:20px}
.neet-hero p{color:#f1ecff;margin:8px 0 0}
.neet-console{display:grid;grid-template-columns:minmax(0,1fr) minmax(230px,300px);gap:16px;align-items:start}
.neet-question,.neet-options label,.neet-result-play{overflow-wrap:anywhere}
.neet-question h2:focus{outline:none}
.neet-options label{display:flex;align-items:center;gap:12px;padding:10px 14px;min-height:48px;border:1px solid var(--line);border-radius:10px;cursor:pointer}
.neet-options label:has(input:checked){border-color:var(--accent);box-shadow:inset 0 0 0 1px var(--accent)}
.neet-console button,.neet-result-play button{min-height:44px}
.neet-palette{display:grid;grid-template-columns:repeat(auto-fill,minmax(44px,1fr));gap:6px}
.neet-palette button{background:var(--panel);border:1px solid var(--line);color:var(--ink);padding:5px;min-height:44px}
.neet-palette button[aria-current=true]{outline:2px solid var(--accent);outline-offset:1px}
.neet-palette button[data-state=answered],.neet-result-play [data-state=correct]{background:#d0faec;color:#064e3b}
.neet-palette button[data-state=review]{background:#e9e2ff;color:#4326a6}
<style>
.neet-result-play [data-state=wrong]{background:#ffe1e8;color:#81192e}
<style>
.neet-result-play [data-state=omitted]{background:#ffefce;color:#6e410b}
.result-legend{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 14px}.result-legend span{display:inline-flex;align-items:center;gap:7px;padding:5px 10px;border:1px solid var(--line);border-radius:999px;background:var(--panel);color:var(--ink);font-size:.82rem;font-weight:700}.result-legend i{width:9px;height:9px;border-radius:50%;background:#94a3b8}.result-legend span[data-state=correct] i{background:#58dfb4}.result-legend span[data-state=wrong] i{background:#ff82ac}.result-legend span[data-state=omitted] i{background:#ffc070}
.neet-tabs button[aria-pressed=true]{border-color:var(--accent);box-shadow:inset 0 0 0 1px var(--accent)}
.neet-clock{font-size:1.5rem;font-variant-numeric:tabular-nums;font-weight:800}
.neet-stats strong{display:block;font-size:1.35rem}
.neet-topic{padding:10px;border-radius:10px;overflow-wrap:anywhere}
.neet-topic a{color:inherit}
.neet-dialog{border:1px solid #536b96;background:linear-gradient(145deg,#1b2b4bee,#151b38e8);color:#f3f6ff;border-radius:18px;padding:22px;width:min(680px,calc(100% - 32px));max-height:85vh;overflow:auto;box-shadow:0 24px 90px #05081588,inset 0 1px 0 #9ddaff22;-webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px)}
.neet-dialog::backdrop{background:radial-gradient(circle at 50% 35%,#57449c55,transparent 45%),#060b18cc;backdrop-filter:blur(7px)}
.neet-dialog p{color:#cbd8ee}.neet-dialog h2,.neet-dialog h3{color:#fff}
html[data-theme=light] .neet-dialog{background:linear-gradient(145deg,#fff,#f3ecff);color:#221945;border-color:#d8c9ee}
.neet-dialog header{display:flex;justify-content:space-between;gap:10px;align-items:start}
.neet-dialog button:focus-visible{outline:3px solid #8bd6ff;outline-offset:3px}
.neet-dialog li{margin:.55rem 0}
.neet-legend{font-size:.94rem;color:var(--muted)}
.neet-surface [hidden]{display:none!important}
@media(max-width:960px){.neet-console{grid-template-columns:1fr}}
@media(max-width:600px){.neet-dialog{padding:18px;width:calc(100% - 20px);border-radius:15px}.neet-dialog header{position:sticky;top:-18px;padding:4px 0 12px;background:linear-gradient(#1b2b4b,#1b2b4b00);z-index:1}}
@media(prefers-reduced-motion:no-preference){.neet-options label,.neet-palette button{transition:background-color .15s ease,border-color .15s ease}}
html[data-theme=dark] .sc-workspace .neet-palette button,
html[data-theme=dark] .sc-workspace .neet-result-play button[data-state] { background:var(--panel);color:var(--ink); }
html[data-theme=dark] .sc-workspace .neet-palette button[data-state=answered],
html[data-theme=dark] .sc-workspace .neet-result-play button[data-state=correct] { background:#144838;color:#b7fae4; }
html[data-theme=dark] .sc-workspace .neet-palette button[data-state=review] { background:#493375;color:#eee3ff; }
html[data-theme=dark] .sc-workspace .neet-result-play button[data-state=wrong] { background:#642339;color:#ffe1e8; }
html[data-theme=dark] .sc-workspace .neet-result-play button[data-state=omitted] { background:#56391d;color:#ffefce; }
html[data-theme=dark] .sc-workspace .neet-result-play button[data-state=correct] { background:linear-gradient(145deg,#1b594b,#123c35);border-color:#58dfb4;color:#d8fff1; }
html[data-theme=dark] .sc-workspace .neet-result-play button[data-state=wrong] { background:linear-gradient(145deg,#6c2943,#482033);border-color:#ff82ac;color:#ffe8f0; }
html[data-theme=dark] .sc-workspace .neet-result-play button[data-state=omitted] { background:linear-gradient(145deg,#68451f,#4a3118);border-color:#ffc070;color:#fff0d0; }
<style>
.neet-result-play [data-state=correct],.neet-result-play [data-state=wrong],.neet-result-play [data-state=omitted] { box-shadow:inset 0 2px 8px #fff2; transition:transform .18s ease,box-shadow .18s ease,filter .18s ease; }
<style>
.neet-result-play [data-state=correct]:hover,.neet-result-play [data-state=wrong]:hover,.neet-result-play [data-state=omitted]:hover { transform:translateY(-2px); filter:brightness(1.12); box-shadow:0 0 0 3px #ffffff22,0 8px 18px #05081555; }
/* Focused, responsive NEET exam console */
body:has(.neet-exam-shell) { background:#0b1020; }
body:has(.neet-exam-shell) .shell { grid-template-columns:minmax(0,1fr); min-height:100vh; }
body:has(.neet-exam-shell) .sidebar,
body:has(.neet-exam-shell) .topbar { display:none; }
body:has(.neet-exam-shell) main { width:100%; max-width:none; margin:0; padding:0; }
.neet-exam-shell {
    --exam-bg:#0b1020; --exam-panel:#111a2e; --exam-raised:#18243d;
    --exam-border:#2b3955; --exam-ink:#edf3ff; --exam-muted:#9eacc8;
    --exam-blue:#8bd6ff; --exam-violet:#b6a2ff;
    min-height:100vh; padding:0 22px 32px; color:var(--exam-ink);
    background:radial-gradient(ellipse at 50% -15%,#29244e 0%,transparent 49%),var(--exam-bg);
    font:15px/1.55 Inter,system-ui,sans-serif;
}
.neet-exam-header {
    min-height:82px; width:min(1440px,100%); margin:auto; display:grid;
    grid-template-columns:200px minmax(0,1fr) auto; align-items:center; gap:26px;
    border-bottom:1px solid var(--exam-border);
}
.neet-brand { display:inline-flex; align-items:center; width:max-content; max-width:100%; padding:5px 10px; background:#fff; border:1px solid #d6e2f8; border-radius:11px; }
.neet-brand img { display:block; width:154px; max-width:100%; height:auto; }
.neet-exam-context { min-width:0; display:grid; gap:3px; }
.neet-exam-context strong { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:1rem; letter-spacing:-.015em; }
.neet-exam-context span { display:flex; align-items:center; gap:9px; color:var(--exam-muted); font-size:.82rem; }
.neet-exam-context i { width:3px;height:3px;border-radius:50%;background:#7484a5; }
.neet-timer-card { min-width:154px; padding:8px 14px; display:flex; align-items:center; justify-content:space-between; gap:15px; background:linear-gradient(140deg,#1c2641,#171b35); border:1px solid #47426c; border-radius:13px; }
.neet-phase { color:#dacfff; font-size:.74rem; line-height:1.2; max-width:94px; }
.neet-clock { color:#fff; font-size:1.55rem; font-weight:750; line-height:1; font-variant-numeric:tabular-nums; letter-spacing:-.045em; }
.neet-main { width:min(1280px,100%); margin:20px auto 0; }
.neet-progress-row { display:grid; grid-template-columns:auto auto minmax(100px,1fr); align-items:center; gap:13px; margin:0 auto 17px; color:var(--exam-muted); font-size:.8rem; }
.neet-progress-row strong { color:#e6edff; font-size:.8rem; font-weight:650; }
.neet-progress-track { height:5px; overflow:hidden; border-radius:6px; background:#202b43; }
.neet-progress-track span { display:block; width:0; height:100%; border-radius:inherit; background:linear-gradient(90deg,#8b7bff,#7dd5ff); transition:width .2s ease; }
.neet-console { display:grid; grid-template-columns:minmax(0,1fr) 286px; gap:16px; align-items:start; }
.neet-exam-shell .neet-stage,.neet-exam-shell .neet-navigator {
    min-width:0; margin:0; padding:24px; border:1px solid var(--exam-border);
    border-radius:19px; color:var(--exam-ink); background:linear-gradient(160deg,#131e34,#101828);
    box-shadow:0 12px 40px #03071455;
}
.neet-exam-shell .neet-tabs { display:flex; gap:8px; margin:0 0 27px; padding-bottom:17px; border-bottom:1px solid #25324a; }
.neet-subject-tab { display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:7px 12px;border:1px solid transparent;border-radius:10px;background:transparent;color:#aebbd3;font:inherit;font-weight:650;cursor:pointer; }
.neet-subject-tab:hover { background:#1a2640;color:#fff; }
.neet-subject-tab[aria-pressed=true] { color:#eff4ff;background:#242545;border-color:#5e5489;box-shadow:inset 0 0 18px #826fe31c; }
.neet-subject-dot { width:8px;height:8px;border-radius:50%;background:#74819a; }
.neet-subject-tab[aria-pressed=true] .neet-subject-dot { background:#a899ff;box-shadow:0 0 10px #a899ff99; }
.neet-subject-tab:nth-child(2)[aria-pressed=true] .neet-subject-dot { background:#6fdbbb;box-shadow:0 0 10px #6fdbbb99; }
.neet-subject-tab:nth-child(3)[aria-pressed=true] .neet-subject-dot { background:#8bd6ff;box-shadow:0 0 10px #8bd6ff99; }
.neet-question { min-height:410px; }
.neet-question-meta { display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:20px; }
.neet-question-number { color:var(--exam-violet);font-size:.8rem;font-weight:750;letter-spacing:.025em; }
.neet-subject-tag,.neet-kind-tag { padding:4px 9px;border:1px solid #31415f;border-radius:99px;color:#bfcae0;background:#151f34;font-size:.73rem; }
.neet-prompt-heading { position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0; }
.neet-question-copy { margin:0 0 24px;color:#eef3ff;font-size:clamp(1.08rem,2vw,1.33rem);line-height:1.72;white-space:pre-wrap; }
.neet-answer-set { margin:0;padding:0;border:0;min-width:0; }
.neet-answer-set legend { margin-bottom:11px;color:var(--exam-muted);font-size:.81rem;font-weight:650; }
.neet-options { display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px; }
.neet-exam-shell .neet-option { min-width:0;min-height:58px;display:flex;align-items:center;gap:12px;padding:12px 14px;border:1px solid #34435f;border-radius:12px;background:#131e33;color:#e6edfb;cursor:pointer;overflow:hidden;transition:border-color .16s,background .16s,transform .16s; }
.neet-exam-shell .neet-option:hover { border-color:#6978a1;background:#192641;transform:translateY(-1px); }
.neet-exam-shell .neet-option:has(input:checked) { border-color:#a899ff;background:#282542;box-shadow:inset 0 0 0 1px #a899ff55; }
.neet-option input { accent-color:#a899ff;flex:0 0 auto;width:17px;height:17px; }
.neet-option-letter { width:28px;height:28px;flex:0 0 auto;display:grid;place-items:center;border:1px solid #455574;border-radius:8px;color:#b8c6df;font-size:.78rem;font-weight:750; }
.neet-option:has(input:checked) .neet-option-letter { border-color:#a899ff;color:#eee9ff;background:#494074; }
.neet-option-copy { min-width:0;line-height:1.55; }
.neet-numeric-label { display:block;margin-bottom:7px;color:var(--exam-muted);font-size:.82rem; }
.neet-exam-shell .neet-numeric-input { width:min(100%,360px)!important;min-height:52px;padding:12px 15px!important;border:1px solid #435473!important;border-radius:12px!important;background:#101a2d!important;color:#f2f5ff!important;font:inherit; }
.neet-exam-shell .neet-numeric-input::placeholder { color:#70809d; }
.neet-question-tools { display:flex;flex-wrap:wrap;gap:9px;margin-top:22px; }
.neet-tool-button { min-height:42px;padding:8px 12px;border:1px solid #34425c;border-radius:10px;background:#121d31;color:#b9c6dd;font:inherit;font-size:.82rem;cursor:pointer; }
.neet-tool-button:hover,.neet-tool-button[aria-pressed=true] { border-color:#8e7bd8;color:#eae4ff;background:#24223d; }
.neet-question-navigation { display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:20px;padding-top:17px;border-top:1px solid #26334b; }
.neet-nav-button { min-height:46px;display:inline-flex;align-items:center;gap:9px;padding:9px 15px;border:1px solid #374660;border-radius:11px;background:#18243a;color:#e7eeff;font:inherit;font-weight:680;cursor:pointer; }
.neet-nav-button:hover:not(:disabled) { border-color:#8495bb;background:#202e49; }
.neet-nav-button:disabled { opacity:.45;cursor:not-allowed; }
.neet-nav-primary { border-color:#98a1fa;background:linear-gradient(120deg,#8678ef,#635fd2);color:#fff; }
.neet-nav-primary:hover:not(:disabled) { background:linear-gradient(120deg,#9a8eff,#726ff0); }
.neet-save-state { min-height:1.3rem;color:#9edfc8;font-size:.77rem;text-align:center; }
.neet-navigator-heading { display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px; }
.neet-kicker { color:#9686e7;font-size:.68rem;font-weight:800;letter-spacing:.13em; }
.neet-navigator-heading h2 { margin:2px 0 0;color:#f0f4ff;font-size:1.1rem;letter-spacing:-.02em; }
.neet-total-pill { min-width:35px;height:35px;display:grid;place-items:center;border:1px solid #3a4866;border-radius:11px;background:#1b2740;color:#dfe7fa;font-size:.82rem;font-weight:750; }
.neet-legend { display:grid;grid-template-columns:1fr 1fr;gap:9px 5px;margin:13px 0 17px;color:#b1bfd8;font-size:.7rem; }
.neet-legend span { display:flex;align-items:center;gap:6px;white-space:nowrap; }
.neet-status-dot { width:8px;height:8px;border-radius:50%;background:#68758c; }
.neet-status-dot.is-answered { background:#4dc6a1; }
.neet-status-dot.is-review { background:#b19aff; }
.neet-exam-shell .neet-palette { display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:6px;max-height:385px;overflow:auto;padding:2px 3px 3px 1px;scrollbar-color:#45536e transparent; }
.neet-exam-shell .neet-palette button { min-width:0;min-height:37px;padding:3px;border:1px solid #34435e;border-radius:9px;background:#141f34;color:#cfdaef;font:inherit;font-size:.75rem;font-weight:650;cursor:pointer; }
.neet-exam-shell .neet-palette button:hover { border-color:#8291b4; }
.neet-exam-shell .neet-palette button[aria-current=true] { outline:2px solid #aa9aff;outline-offset:1px;color:#fff; }
.neet-exam-shell .neet-palette button[data-state=answered] { border-color:#367c6b;background:#18352f;color:#b1f0da; }
.neet-exam-shell .neet-palette button[data-state=review] { border-color:#65558e;background:#2b2541;color:#e0d3ff; }
.neet-submit-open { width:100%;min-height:48px;display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:17px;padding:10px 14px;border:1px solid #9585ef;border-radius:12px;background:linear-gradient(115deg,#7569dd,#504fc3);color:#fff;font:inherit;font-weight:700;cursor:pointer; }
.neet-submit-open:hover:not(:disabled) { background:linear-gradient(115deg,#897df1,#6463da); }
.neet-submit-open:disabled { opacity:.45;cursor:not-allowed; }
.neet-save-note { margin:11px 0 0;color:#8ea4bd;font-size:.72rem;text-align:center; }
.neet-save-note span { color:#63d3aa;font-size:.56rem;margin-right:4px; }
.neet-exam-shell :focus-visible { outline:3px solid #9edfff;outline-offset:3px; }
.neet-exam-shell .neet-question [hidden] { display:none!important; }
.neet-exam-shell .neet-question[hidden] { display:none!important; }
.neet-exam-shell .neet-dialog { border:1px solid #465477;background:#16223a;color:#edf3ff;box-shadow:0 25px 85px #0009; }
.neet-exam-shell .neet-dialog::backdrop { background:#050917bb;backdrop-filter:blur(5px); }
.neet-exam-shell .neet-dialog button { min-height:44px; }
@media(max-width:1000px) {
    body:has(.neet-exam-shell) main { padding:0; }
    .neet-exam-header { grid-template-columns:165px minmax(0,1fr) auto;gap:14px; }
    .neet-brand img { width:134px; }
    .neet-console { grid-template-columns:minmax(0,1fr) 255px;gap:12px; }
    .neet-exam-shell .neet-stage,.neet-exam-shell .neet-navigator { padding:19px; }
    .neet-exam-shell .neet-palette { grid-template-columns:repeat(5,minmax(0,1fr)); }
}
@media(max-width:760px) {
    .neet-exam-shell { padding:0 12px 20px; }
    .neet-exam-header { min-height:unset;padding:12px 0;grid-template-columns:minmax(0,1fr) auto;gap:10px; }
    .neet-brand { grid-column:1;grid-row:1; }
    .neet-brand img { width:126px; }
    .neet-exam-context { grid-column:1;grid-row:2; }
    .neet-exam-context strong { max-width:53vw;font-size:.9rem; }
    .neet-exam-context span { font-size:.73rem; }
    .neet-timer-card { grid-column:2;grid-row:1 / span 2;min-width:133px;padding:8px 10px;gap:8px; }
    .neet-clock { font-size:1.35rem; }
    .neet-phase { font-size:.68rem;max-width:76px; }
    .neet-progress-row { grid-template-columns:auto auto minmax(44px,1fr);gap:8px;margin:14px 2px; }
    .neet-console { grid-template-columns:minmax(0,1fr);gap:12px; }
    .neet-exam-shell .neet-stage,.neet-exam-shell .neet-navigator { border-radius:15px;padding:16px; }
    .neet-exam-shell .neet-tabs { overflow-x:auto;gap:4px;margin-bottom:20px;padding-bottom:12px; }
    .neet-subject-tab { flex:0 0 auto;min-height:38px;padding:6px 9px;font-size:.8rem; }
    .neet-question { min-height:370px; }
    .neet-question-meta { gap:6px;margin-bottom:15px; }
    .neet-question-copy { font-size:1.05rem;line-height:1.65; }
    .neet-options { grid-template-columns:minmax(0,1fr); }
    .neet-exam-shell .neet-option { min-height:53px;padding:10px 11px; }
    .neet-question-navigation { gap:8px; }
    .neet-nav-button { min-height:44px;padding:8px 10px;font-size:.82rem; }
    .neet-nav-button span { white-space:nowrap; }
    .neet-save-state { font-size:.68rem; }
    .neet-navigator { order:2; }
    .neet-exam-shell .neet-palette { grid-template-columns:repeat(8,minmax(0,1fr));max-height:300px; }
}
@media(max-width:420px) {
    .neet-exam-shell { padding-inline:9px; }
    .neet-brand img { width:112px; }
    .neet-timer-card { min-width:123px; }
    .neet-clock { font-size:1.2rem; }
    .neet-phase { max-width:69px; }
    .neet-exam-shell .neet-stage,.neet-exam-shell .neet-navigator { padding:13px; }
    .neet-exam-shell .neet-palette { grid-template-columns:repeat(6,minmax(0,1fr)); }
    .neet-save-state { max-width:90px; }
}
@media(prefers-reduced-motion:reduce) {
    .neet-exam-shell *, .neet-exam-shell *::before, .neet-exam-shell *::after { scroll-behavior:auto!important;transition:none!important; }
}
@media print {
    body:has(.neet-exam-shell) { background:white; }
    .neet-exam-shell { min-height:0;padding:0;background:white;color:#172033; }
    .neet-exam-header { border-color:#ddd; }
    .neet-exam-shell .neet-stage,.neet-exam-shell .neet-navigator { background:white;color:#172033;box-shadow:none; }
}

</style>
<style>
.neet-surface :is(button,a):focus-visible{outline:3px solid #aa88f8;outline-offset:3px}
.neet-surface .neet-palette button:hover:not(:disabled){box-shadow:inset 0 0 0 2px #aa88f8}
.neet-surface .visual-bar-card:has(button):hover{border-color:#aa88f8}
</style>
<style>
html[data-theme=light] body:has(.neet-exam-shell){background:#f7f5fb}
html[data-theme=light] .neet-exam-shell{--exam-bg:#f7f5fb;--exam-panel:#fff;--exam-raised:#f1edfa;--exam-border:#d9d2e7;--exam-ink:#221945;--exam-muted:#635c79;--exam-blue:#315bae;--exam-violet:#5933ae;background:var(--exam-bg)}
html[data-theme=light] .neet-exam-shell .neet-stage,html[data-theme=light] .neet-exam-shell .neet-navigator{background:#fff;box-shadow:0 8px 24px #24195512}
html[data-theme=light] .neet-question-copy,html[data-theme=light] .neet-progress-row strong,html[data-theme=light] .neet-navigator-heading h2{color:var(--exam-ink)}
html[data-theme=light] .neet-subject-tab,html[data-theme=light] .neet-legend,html[data-theme=light] .neet-save-note{color:var(--exam-muted)}
html[data-theme=light] .neet-subject-tab[aria-pressed=true],html[data-theme=light] .neet-subject-tag,html[data-theme=light] .neet-kind-tag,html[data-theme=light] .neet-total-pill{background:#f0eaff;color:#382477;border-color:#d8c9ee}
html[data-theme=light] .neet-exam-shell .neet-option,html[data-theme=light] .neet-exam-shell .neet-palette button,html[data-theme=light] .neet-tool-button,html[data-theme=light] .neet-nav-button{background:#faf8ff;color:var(--exam-ink);border-color:var(--exam-border)}
html[data-theme=light] .neet-exam-shell .neet-option:has(input:checked),html[data-theme=light] .neet-exam-shell .neet-palette button[aria-current=true]{background:#efe8ff;color:#382477}
html[data-theme=light] .neet-exam-shell .neet-numeric-input{background:#fff!important;color:var(--exam-ink)!important;border-color:var(--exam-border)!important}
html[data-theme=light] .neet-exam-shell .neet-dialog{background:#fff;color:var(--exam-ink)}
</style>
<style>
.match-table{width:100%;border-collapse:collapse;margin:.8rem 0;font-size:.98em}
.match-table th,.match-table td{border:1px solid #8b82ac;padding:.55rem .7rem;text-align:left;vertical-align:top;white-space:normal;overflow-wrap:anywhere}
.match-table th{font-weight:800;text-align:center;background:rgba(118,97,204,.16)}
.match-table td:first-child,.match-table td:last-child{width:50%}
.match-table img{max-width:100%;height:auto}
</style>

<style>
.neet-result-play [data-state=invalid]{background:#fef3c7;color:#92400e}
.result-legend span[data-state=invalid] i{background:#f59e0b}
</style>

<style>/*mock-figure-v101 all figures block, no text overlap*/img.mock-figure,img[alt='Question figure']{display:block!important;clear:both!important;margin:14px auto!important;max-width:min(100%,680px)!important;max-height:520px!important;width:auto!important;height:auto!important;object-fit:contain!important;background:#fff!important;padding:6px!important;border-radius:8px!important}</style>
