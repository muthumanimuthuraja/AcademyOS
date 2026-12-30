<style>
.jee-surface{--jee-purple:#5946d8;--jee-green:#08765b;--jee-red:#b32f46;--jee-amber:#865410;--jee-blue:#225bbb;color:var(--ink)}
.jee-surface .jee-empty-state{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:18px;padding:clamp(18px,3vw,28px);border:1px solid var(--line);border-radius:16px;background:linear-gradient(135deg,var(--panel),color-mix(in srgb,var(--accent) 8%,var(--panel)));list-style:none}
.jee-empty-state h2{margin:0 0 6px;font-size:1.15rem}
.jee-empty-state p{max-width:680px;margin:0 0 8px;color:var(--muted)}
.jee-empty-state small{display:block;color:var(--muted);font-size:.86rem}
.jee-empty-state form{margin:0}
.jee-empty-state button{min-height:48px;padding:11px 16px;border:0;border-radius:11px;background:var(--accent);color:#fff;font:inherit;font-weight:700;cursor:pointer}
.jee-empty-state button:hover{filter:brightness(1.08)}
.jee-empty-state button:focus-visible{outline:3px solid var(--ink);outline-offset:3px}
@media(max-width:600px){.jee-empty-state{align-items:stretch}.jee-empty-state form,.jee-empty-state button{width:100%}}
.jee-surface .jee-hero{background:radial-gradient(ellipse at 82% 20%, #293e7099, transparent 58%), linear-gradient(125deg,#142744,#111d38 58%,#151c39);border:1px solid #34466a;border-top:3px solid #ff892f;color:#fff;padding:clamp(20px,5vw,48px);border-radius:22px;margin-bottom:20px}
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
.jee-palette button[data-state=answered],.jee-result-play [data-state=correct]{background:#d0faec;color:#064e3b}
.jee-palette button[data-state=review]{background:#e9e2ff;color:#4326a6}
<style>
.jee-result-play [data-state=wrong]{background:#ffe1e8;color:#81192e}
<style>
.jee-result-play [data-state=omitted]{background:#ffefce;color:#6e410b}
.result-legend{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 14px}.result-legend span{display:inline-flex;align-items:center;gap:7px;padding:5px 10px;border:1px solid var(--line);border-radius:999px;background:var(--panel);color:var(--ink);font-size:.82rem;font-weight:700}.result-legend i{width:9px;height:9px;border-radius:50%;background:#94a3b8}.result-legend span[data-state=correct] i{background:#58dfb4}.result-legend span[data-state=wrong] i{background:#ff82ac}.result-legend span[data-state=omitted] i{background:#ffc070}
.jee-tabs button[aria-pressed=true]{border-color:var(--accent);box-shadow:inset 0 0 0 1px var(--accent)}
.jee-clock{font-size:1.5rem;font-variant-numeric:tabular-nums;font-weight:800}
.jee-stats strong{display:block;font-size:1.35rem}
.jee-topic{padding:10px;border-radius:10px;overflow-wrap:anywhere}
.jee-topic a{color:inherit}
.jee-dialog{border:1px solid #536b96;background:linear-gradient(145deg,#1b2b4bee,#151b38e8);color:#f3f6ff;border-radius:18px;padding:22px;width:min(680px,calc(100% - 32px));max-height:85vh;overflow:auto;box-shadow:0 24px 90px #05081588,inset 0 1px 0 #9ddaff22;-webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px)}
.jee-dialog::backdrop{background:radial-gradient(circle at 50% 35%,#57449c55,transparent 45%),#060b18cc;backdrop-filter:blur(7px)}
.jee-dialog p{color:#cbd8ee}.jee-dialog h2,.jee-dialog h3{color:#fff}
html[data-theme=light] .jee-dialog{background:linear-gradient(145deg,#fff,#f3ecff);color:#221945;border-color:#d8c9ee}.jee-dialog .jee-math{color:inherit}
.jee-dialog header{display:flex;justify-content:space-between;gap:10px;align-items:start}
.jee-dialog button:focus-visible{outline:3px solid #8bd6ff;outline-offset:3px}
.jee-dialog li{margin:.55rem 0}
.jee-legend{font-size:.94rem;color:var(--muted)}
.jee-surface [hidden]{display:none!important}
@media(max-width:960px){.jee-console{grid-template-columns:1fr}}
@media(max-width:600px){.jee-dialog{padding:18px;width:calc(100% - 20px);border-radius:15px}.jee-dialog header{position:sticky;top:-18px;padding:4px 0 12px;background:linear-gradient(#1b2b4b,#1b2b4b00);z-index:1}}
@media(prefers-reduced-motion:no-preference){.jee-options label,.jee-palette button{transition:background-color .15s ease,border-color .15s ease}}
html[data-theme=dark] .sc-workspace .jee-palette button,
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state] { background:var(--panel);color:var(--ink); }
html[data-theme=dark] .sc-workspace .jee-palette button[data-state=answered],
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state=correct] { background:#144838;color:#b7fae4; }
html[data-theme=dark] .sc-workspace .jee-palette button[data-state=review] { background:#493375;color:#eee3ff; }
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state=wrong] { background:#642339;color:#ffe1e8; }
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state=omitted] { background:#56391d;color:#ffefce; }
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state=correct] { background:linear-gradient(145deg,#1b594b,#123c35);border-color:#58dfb4;color:#d8fff1; }
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state=wrong] { background:linear-gradient(145deg,#6c2943,#482033);border-color:#ff82ac;color:#ffe8f0; }
html[data-theme=dark] .sc-workspace .jee-result-play button[data-state=omitted] { background:linear-gradient(145deg,#68451f,#4a3118);border-color:#ffc070;color:#fff0d0; }
<style>
.jee-result-play [data-state=correct],.jee-result-play [data-state=wrong],.jee-result-play [data-state=omitted] { box-shadow:inset 0 2px 8px #fff2; transition:transform .18s ease,box-shadow .18s ease,filter .18s ease; }
<style>
.jee-result-play [data-state=correct]:hover,.jee-result-play [data-state=wrong]:hover,.jee-result-play [data-state=omitted]:hover { transform:translateY(-2px); filter:brightness(1.12); box-shadow:0 0 0 3px #ffffff22,0 8px 18px #05081555; }
/* Focused, responsive JEE exam console */
body:has(.jee-exam-shell) { background:#0b1020; }
body:has(.jee-exam-shell) .shell { grid-template-columns:minmax(0,1fr); min-height:100vh; }
body:has(.jee-exam-shell) .sidebar,
body:has(.jee-exam-shell) .topbar { display:none; }
body:has(.jee-exam-shell) main { width:100%; max-width:none; margin:0; padding:0; }
.jee-exam-shell {
    --exam-bg:#0b1020; --exam-panel:#111a2e; --exam-raised:#18243d;
    --exam-border:#2b3955; --exam-ink:#edf3ff; --exam-muted:#9eacc8;
    --exam-blue:#8bd6ff; --exam-violet:#b6a2ff;
    min-height:100vh; padding:0 22px 32px; color:var(--exam-ink);
    background:radial-gradient(ellipse at 50% -15%,#29244e 0%,transparent 49%),var(--exam-bg);
    font:15px/1.55 Inter,system-ui,sans-serif;
}
.jee-exam-header {
    min-height:82px; width:min(1440px,100%); margin:auto; display:grid;
    grid-template-columns:200px minmax(0,1fr) auto; align-items:center; gap:26px;
    border-bottom:1px solid var(--exam-border);
}
.jee-brand { display:inline-flex; align-items:center; width:max-content; max-width:100%; padding:5px 10px; background:#fff; border:1px solid #d6e2f8; border-radius:11px; }
.jee-brand img { display:block; width:154px; max-width:100%; height:auto; }
.jee-exam-context { min-width:0; display:grid; gap:3px; }
.jee-exam-context strong { overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:1rem; letter-spacing:-.015em; }
.jee-exam-context span { display:flex; align-items:center; gap:9px; color:var(--exam-muted); font-size:.82rem; }
.jee-exam-context i { width:3px;height:3px;border-radius:50%;background:#7484a5; }
.jee-timer-card { min-width:154px; padding:8px 14px; display:flex; align-items:center; justify-content:space-between; gap:15px; background:linear-gradient(140deg,#1c2641,#171b35); border:1px solid #47426c; border-radius:13px; }
.jee-phase { color:#dacfff; font-size:.74rem; line-height:1.2; max-width:94px; }
.jee-clock { color:#fff; font-size:1.55rem; font-weight:750; line-height:1; font-variant-numeric:tabular-nums; letter-spacing:-.045em; }
.jee-main { width:min(1280px,100%); margin:20px auto 0; }
.jee-progress-row { display:grid; grid-template-columns:auto auto minmax(100px,1fr); align-items:center; gap:13px; margin:0 auto 17px; color:var(--exam-muted); font-size:.8rem; }
.jee-progress-row strong { color:#e6edff; font-size:.8rem; font-weight:650; }
.jee-progress-track { height:5px; overflow:hidden; border-radius:6px; background:#202b43; }
.jee-progress-track span { display:block; width:0; height:100%; border-radius:inherit; background:linear-gradient(90deg,#8b7bff,#7dd5ff); transition:width .2s ease; }
.jee-console { display:grid; grid-template-columns:minmax(0,1fr) 286px; gap:16px; align-items:start; }
.jee-exam-shell .jee-stage,.jee-exam-shell .jee-navigator {
    min-width:0; margin:0; padding:24px; border:1px solid var(--exam-border);
    border-radius:19px; color:var(--exam-ink); background:linear-gradient(160deg,#131e34,#101828);
    box-shadow:0 12px 40px #03071455;
}
.jee-exam-shell .jee-tabs { display:flex; gap:8px; margin:0 0 27px; padding-bottom:17px; border-bottom:1px solid #25324a; }
.jee-subject-tab { display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:7px 12px;border:1px solid transparent;border-radius:10px;background:transparent;color:#aebbd3;font:inherit;font-weight:650;cursor:pointer; }
.jee-subject-tab:hover { background:#1a2640;color:#fff; }
.jee-subject-tab[aria-pressed=true] { color:#eff4ff;background:#242545;border-color:#5e5489;box-shadow:inset 0 0 18px #826fe31c; }
.jee-subject-dot { width:8px;height:8px;border-radius:50%;background:#74819a; }
.jee-subject-tab[aria-pressed=true] .jee-subject-dot { background:#a899ff;box-shadow:0 0 10px #a899ff99; }
.jee-subject-tab:nth-child(2)[aria-pressed=true] .jee-subject-dot { background:#6fdbbb;box-shadow:0 0 10px #6fdbbb99; }
.jee-subject-tab:nth-child(3)[aria-pressed=true] .jee-subject-dot { background:#8bd6ff;box-shadow:0 0 10px #8bd6ff99; }
.jee-question { min-height:410px; }
.jee-question-meta { display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:20px; }
.jee-question-number { color:var(--exam-violet);font-size:.8rem;font-weight:750;letter-spacing:.025em; }
.jee-subject-tag,.jee-kind-tag { padding:4px 9px;border:1px solid #31415f;border-radius:99px;color:#bfcae0;background:#151f34;font-size:.73rem; }
.jee-prompt-heading { position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0; }
.jee-question-copy { margin:0 0 24px;color:#eef3ff;font-size:clamp(1.08rem,2vw,1.33rem);line-height:1.72;white-space:pre-wrap; }
.jee-answer-set { margin:0;padding:0;border:0;min-width:0; }
.jee-answer-set legend { margin-bottom:11px;color:var(--exam-muted);font-size:.81rem;font-weight:650; }
.jee-options { display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px; }
.jee-exam-shell .jee-option { min-width:0;min-height:58px;display:flex;align-items:center;gap:12px;padding:12px 14px;border:1px solid #34435f;border-radius:12px;background:#131e33;color:#e6edfb;cursor:pointer;overflow:hidden;transition:border-color .16s,background .16s,transform .16s; }
.jee-exam-shell .jee-option:hover { border-color:#6978a1;background:#192641;transform:translateY(-1px); }
.jee-exam-shell .jee-option:has(input:checked) { border-color:#a899ff;background:#282542;box-shadow:inset 0 0 0 1px #a899ff55; }
.jee-option input { accent-color:#a899ff;flex:0 0 auto;width:17px;height:17px; }
.jee-option-letter { width:28px;height:28px;flex:0 0 auto;display:grid;place-items:center;border:1px solid #455574;border-radius:8px;color:#b8c6df;font-size:.78rem;font-weight:750; }
.jee-option:has(input:checked) .jee-option-letter { border-color:#a899ff;color:#eee9ff;background:#494074; }
.jee-option-copy { min-width:0;line-height:1.55; }
.jee-numeric-label { display:block;margin-bottom:7px;color:var(--exam-muted);font-size:.82rem; }
.jee-exam-shell .jee-numeric-input { width:min(100%,360px)!important;min-height:52px;padding:12px 15px!important;border:1px solid #435473!important;border-radius:12px!important;background:#101a2d!important;color:#f2f5ff!important;font:inherit; }
.jee-exam-shell .jee-numeric-input::placeholder { color:#70809d; }
.jee-question-tools { display:flex;flex-wrap:wrap;gap:9px;margin-top:22px; }
.jee-tool-button { min-height:42px;padding:8px 12px;border:1px solid #34425c;border-radius:10px;background:#121d31;color:#b9c6dd;font:inherit;font-size:.82rem;cursor:pointer; }
.jee-tool-button:hover,.jee-tool-button[aria-pressed=true] { border-color:#8e7bd8;color:#eae4ff;background:#24223d; }
.jee-question-navigation { display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:20px;padding-top:17px;border-top:1px solid #26334b; }
.jee-nav-button { min-height:46px;display:inline-flex;align-items:center;gap:9px;padding:9px 15px;border:1px solid #374660;border-radius:11px;background:#18243a;color:#e7eeff;font:inherit;font-weight:680;cursor:pointer; }
.jee-nav-button:hover:not(:disabled) { border-color:#8495bb;background:#202e49; }
.jee-nav-button:disabled { opacity:.45;cursor:not-allowed; }
.jee-nav-primary { border-color:#98a1fa;background:linear-gradient(120deg,#8678ef,#635fd2);color:#fff; }
.jee-nav-primary:hover:not(:disabled) { background:linear-gradient(120deg,#9a8eff,#726ff0); }
.jee-save-state { min-height:1.3rem;color:#9edfc8;font-size:.77rem;text-align:center; }
.jee-navigator-heading { display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px; }
.jee-kicker { color:#9686e7;font-size:.68rem;font-weight:800;letter-spacing:.13em; }
.jee-navigator-heading h2 { margin:2px 0 0;color:#f0f4ff;font-size:1.1rem;letter-spacing:-.02em; }
.jee-total-pill { min-width:35px;height:35px;display:grid;place-items:center;border:1px solid #3a4866;border-radius:11px;background:#1b2740;color:#dfe7fa;font-size:.82rem;font-weight:750; }
.jee-legend { display:grid;grid-template-columns:1fr 1fr;gap:9px 5px;margin:13px 0 17px;color:#b1bfd8;font-size:.7rem; }
.jee-legend span { display:flex;align-items:center;gap:6px;white-space:nowrap; }
.jee-status-dot { width:8px;height:8px;border-radius:50%;background:#68758c; }
.jee-status-dot.is-answered { background:#4dc6a1; }
.jee-status-dot.is-review { background:#b19aff; }
.jee-exam-shell .jee-palette { display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:6px;max-height:385px;overflow:auto;padding:2px 3px 3px 1px;scrollbar-color:#45536e transparent; }
.jee-exam-shell .jee-palette button { min-width:0;min-height:37px;padding:3px;border:1px solid #34435e;border-radius:9px;background:#141f34;color:#cfdaef;font:inherit;font-size:.75rem;font-weight:650;cursor:pointer; }
.jee-exam-shell .jee-palette button:hover { border-color:#8291b4; }
.jee-exam-shell .jee-palette button[aria-current=true] { outline:2px solid #aa9aff;outline-offset:1px;color:#fff; }
.jee-exam-shell .jee-palette button[data-state=answered] { border-color:#367c6b;background:#18352f;color:#b1f0da; }
.jee-exam-shell .jee-palette button[data-state=review] { border-color:#65558e;background:#2b2541;color:#e0d3ff; }
.jee-submit-open { width:100%;min-height:48px;display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:17px;padding:10px 14px;border:1px solid #9585ef;border-radius:12px;background:linear-gradient(115deg,#7569dd,#504fc3);color:#fff;font:inherit;font-weight:700;cursor:pointer; }
.jee-submit-open:hover:not(:disabled) { background:linear-gradient(115deg,#897df1,#6463da); }
.jee-submit-open:disabled { opacity:.45;cursor:not-allowed; }
.jee-save-note { margin:11px 0 0;color:#8ea4bd;font-size:.72rem;text-align:center; }
.jee-save-note span { color:#63d3aa;font-size:.56rem;margin-right:4px; }
.jee-exam-shell :focus-visible { outline:3px solid #9edfff;outline-offset:3px; }
.jee-exam-shell .jee-question [hidden] { display:none!important; }
.jee-exam-shell .jee-question[hidden] { display:none!important; }
.jee-exam-shell .jee-dialog { border:1px solid #465477;background:#16223a;color:#edf3ff;box-shadow:0 25px 85px #0009; }
.jee-exam-shell .jee-dialog::backdrop { background:#050917bb;backdrop-filter:blur(5px); }
.jee-exam-shell .jee-dialog button { min-height:44px; }
@media(max-width:1000px) {
    body:has(.jee-exam-shell) main { padding:0; }
    .jee-exam-header { grid-template-columns:165px minmax(0,1fr) auto;gap:14px; }
    .jee-brand img { width:134px; }
    .jee-console { grid-template-columns:minmax(0,1fr) 255px;gap:12px; }
    .jee-exam-shell .jee-stage,.jee-exam-shell .jee-navigator { padding:19px; }
    .jee-exam-shell .jee-palette { grid-template-columns:repeat(5,minmax(0,1fr)); }
}
@media(max-width:760px) {
    .jee-exam-shell { padding:0 12px 20px; }
    .jee-exam-header { min-height:unset;padding:12px 0;grid-template-columns:minmax(0,1fr) auto;gap:10px; }
    .jee-brand { grid-column:1;grid-row:1; }
    .jee-brand img { width:126px; }
    .jee-exam-context { grid-column:1;grid-row:2; }
    .jee-exam-context strong { max-width:53vw;font-size:.9rem; }
    .jee-exam-context span { font-size:.73rem; }
    .jee-timer-card { grid-column:2;grid-row:1 / span 2;min-width:133px;padding:8px 10px;gap:8px; }
    .jee-clock { font-size:1.35rem; }
    .jee-phase { font-size:.68rem;max-width:76px; }
    .jee-progress-row { grid-template-columns:auto auto minmax(44px,1fr);gap:8px;margin:14px 2px; }
    .jee-console { grid-template-columns:minmax(0,1fr);gap:12px; }
    .jee-exam-shell .jee-stage,.jee-exam-shell .jee-navigator { border-radius:15px;padding:16px; }
    .jee-exam-shell .jee-tabs { overflow-x:auto;gap:4px;margin-bottom:20px;padding-bottom:12px; }
    .jee-subject-tab { flex:0 0 auto;min-height:38px;padding:6px 9px;font-size:.8rem; }
    .jee-question { min-height:370px; }
    .jee-question-meta { gap:6px;margin-bottom:15px; }
    .jee-question-copy { font-size:1.05rem;line-height:1.65; }
    .jee-options { grid-template-columns:minmax(0,1fr); }
    .jee-exam-shell .jee-option { min-height:53px;padding:10px 11px; }
    .jee-question-navigation { gap:8px; }
    .jee-nav-button { min-height:44px;padding:8px 10px;font-size:.82rem; }
    .jee-nav-button span { white-space:nowrap; }
    .jee-save-state { font-size:.68rem; }
    .jee-navigator { order:2; }
    .jee-exam-shell .jee-palette { grid-template-columns:repeat(8,minmax(0,1fr));max-height:300px; }
}
@media(max-width:420px) {
    .jee-exam-shell { padding-inline:9px; }
    .jee-brand img { width:112px; }
    .jee-timer-card { min-width:123px; }
    .jee-clock { font-size:1.2rem; }
    .jee-phase { max-width:69px; }
    .jee-exam-shell .jee-stage,.jee-exam-shell .jee-navigator { padding:13px; }
    .jee-exam-shell .jee-palette { grid-template-columns:repeat(6,minmax(0,1fr)); }
    .jee-save-state { max-width:90px; }
}
@media(prefers-reduced-motion:reduce) {
    .jee-exam-shell *, .jee-exam-shell *::before, .jee-exam-shell *::after { scroll-behavior:auto!important;transition:none!important; }
}
@media print {
    body:has(.jee-exam-shell) { background:white; }
    .jee-exam-shell { min-height:0;padding:0;background:white;color:#172033; }
    .jee-exam-header { border-color:#ddd; }
    .jee-exam-shell .jee-stage,.jee-exam-shell .jee-navigator { background:white;color:#172033;box-shadow:none; }
}

</style>
<style>
.jee-surface :is(button,a):focus-visible{outline:3px solid #aa88f8;outline-offset:3px}
.jee-surface .jee-palette button:hover:not(:disabled){box-shadow:inset 0 0 0 2px #aa88f8}
.jee-surface .visual-bar-card:has(button):hover{border-color:#aa88f8}
</style>
<style>
html[data-theme=light] body:has(.jee-exam-shell){background:#f7f5fb}
html[data-theme=light] .jee-exam-shell{--exam-bg:#f7f5fb;--exam-panel:#fff;--exam-raised:#f1edfa;--exam-border:#d9d2e7;--exam-ink:#221945;--exam-muted:#635c79;--exam-blue:#315bae;--exam-violet:#5933ae;background:var(--exam-bg)}
html[data-theme=light] .jee-exam-shell .jee-stage,html[data-theme=light] .jee-exam-shell .jee-navigator{background:#fff;box-shadow:0 8px 24px #24195512}
html[data-theme=light] .jee-question-copy,html[data-theme=light] .jee-progress-row strong,html[data-theme=light] .jee-navigator-heading h2{color:var(--exam-ink)}
html[data-theme=light] .jee-subject-tab,html[data-theme=light] .jee-legend,html[data-theme=light] .jee-save-note{color:var(--exam-muted)}
html[data-theme=light] .jee-subject-tab[aria-pressed=true],html[data-theme=light] .jee-subject-tag,html[data-theme=light] .jee-kind-tag,html[data-theme=light] .jee-total-pill{background:#f0eaff;color:#382477;border-color:#d8c9ee}
html[data-theme=light] .jee-exam-shell .jee-option,html[data-theme=light] .jee-exam-shell .jee-palette button,html[data-theme=light] .jee-tool-button,html[data-theme=light] .jee-nav-button{background:#faf8ff;color:var(--exam-ink);border-color:var(--exam-border)}
html[data-theme=light] .jee-exam-shell .jee-option:has(input:checked),html[data-theme=light] .jee-exam-shell .jee-palette button[aria-current=true]{background:#efe8ff;color:#382477}
html[data-theme=light] .jee-exam-shell .jee-numeric-input{background:#fff!important;color:var(--exam-ink)!important;border-color:var(--exam-border)!important}
html[data-theme=light] .jee-exam-shell .jee-dialog{background:#fff;color:var(--exam-ink)}
</style>
<style>
.match-table{width:100%;border-collapse:collapse;margin:.8rem 0;font-size:.98em}
.match-table th,.match-table td{border:1px solid #8b82ac;padding:.55rem .7rem;text-align:left;vertical-align:top;white-space:normal;overflow-wrap:anywhere}
.match-table th{font-weight:800;text-align:center;background:rgba(118,97,204,.16)}
.match-table td:first-child,.match-table td:last-child{width:50%}
.match-table img{max-width:100%;height:auto}
.jee-math{overflow-wrap:anywhere}
.jee-math .katex-display{overflow-x:auto;overflow-y:hidden;padding:.35rem 0;max-width:100%}
.jee-math img{max-width:100%;height:auto}
.jee-math table{max-width:100%}
</style>

<style>
.jee-result-play [data-state=invalid]{background:#fef3c7;color:#92400e}
.result-legend span[data-state=invalid] i{background:#f59e0b}
</style>

<style>/*mock-figure-v101 all figures block, no text overlap*/img.mock-figure,img[alt='Question figure']{display:block!important;clear:both!important;margin:14px auto!important;max-width:min(100%,680px)!important;max-height:520px!important;width:auto!important;height:auto!important;object-fit:contain!important;background:#fff!important;padding:6px!important;border-radius:8px!important}</style>
