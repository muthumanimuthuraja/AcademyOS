<style>/* css-wrap-fix-v37 */
.visual-flow { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,155px),1fr)); gap:14px; padding:0; margin:0 0 22px; list-style:none; }
    .visual-flow li { position:relative; display:flex; min-width:0; }
    .visual-flow a { display:flex; flex:1; flex-direction:column; align-items:flex-start; gap:6px; border:1px solid var(--line,#dce3ed); border-top:4px solid var(--flow-color,#6254d8); border-radius:14px; padding:15px; background:var(--panel,#fff); color:var(--ink,#172033); text-decoration:none; overflow-wrap:anywhere; }
    .visual-flow li:nth-child(2) { --flow-color:#008676; }
    .visual-flow li:nth-child(3) { --flow-color:#3769b4; }
    .visual-flow li:nth-child(4) { --flow-color:#aa5b1f; }
    .visual-flow li:nth-child(5) { --flow-color:#a34274; }
    .visual-flow a:hover,.visual-chart a:hover { border-color:var(--accent,#4f46e5); }
    .visual-flow a:hover strong,.visual-chart a:hover strong { text-decoration:none; }
    .visual-flow strong { font-size:1.04rem; line-height:1.35; }
    .visual-flow small { color:var(--muted,#475569); line-height:1.45; }
    .visual-flow .flow-arrow { margin-top:auto; color:var(--accent,#4f46e5); font-weight:800; }
    .visual-link-card:hover h2 { text-decoration:none; }
    .visual-jump { display:flex; flex-wrap:wrap; gap:8px; margin:0 0 18px; }
    .visual-jump a { display:inline-flex; align-items:center; min-height:44px; padding:5px 13px; border:1px solid var(--line); border-radius:9px; background:var(--panel); font-weight:650; }
    .visual-jump a:hover { border-color:var(--accent); }
    .visual-chart { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,175px),1fr)); gap:10px; margin:0; padding:0; list-style:none; }
    .visual-chart a,.visual-chart .visual-bar-card { display:grid; gap:8px; height:100%; padding:12px; border:1px solid var(--line); border-radius:10px; background:var(--panel); color:var(--ink); text-decoration:none; overflow-wrap:anywhere; }
    .visual-chart .visual-bar-label { display:flex; flex-wrap:wrap; justify-content:space-between; gap:2px 10px; }
    .visual-bar { display:flex; height:10px; overflow:hidden; border-radius:8px; background:var(--line); }
    .visual-bar span { display:block; height:100%; width:var(--bar-width); background:var(--bar-color,#6156d8); }
    .visual-bar .bar-correct { --bar-color:#008676; }
    .visual-bar .bar-wrong { --bar-color:#bc465c; }
    .visual-bar .bar-omitted { --bar-color:#c48424; }
    .visual-chart small { font-variant-numeric:tabular-nums; }
    html[data-theme=dark] .visual-flow a,html[data-theme=dark] .visual-chart a,html[data-theme=dark] .visual-chart .visual-bar-card { background:linear-gradient(145deg,rgba(31,48,83,.78),rgba(17,26,48,.72)); -webkit-backdrop-filter:blur(14px); backdrop-filter:blur(14px); box-shadow:0 14px 34px rgba(3,8,22,.16),inset 0 1px rgba(255,255,255,.035); }
    .topic-heatmap { display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,225px),1fr));gap:14px;list-style:none;margin:0;padding:0; }
    .topic-card { --topic-hue:209;--topic-color:hsl(var(--topic-hue) 78% 74%);min-width:0;padding:18px;border:1px solid hsl(var(--topic-hue) 48% 43%);border-top:2px solid var(--topic-color);border-radius:16px;background:linear-gradient(155deg,hsl(var(--topic-hue) 48% 20%),hsl(var(--topic-hue) 42% 12%));color:#f3f6ff;box-shadow:inset 0 4px 16px hsl(var(--topic-hue) 85% 65% / .08),0 10px 28px #050a1838;overflow-wrap:anywhere;transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease,background .2s ease; }
    .topic-card:nth-child(5n+1) { --topic-hue:254; }
    .topic-card:nth-child(5n+2) { --topic-hue:326; }
    .topic-card:nth-child(5n+3) { --topic-hue:29; }
    .topic-card:nth-child(5n+4) { --topic-hue:155; }
    .topic-card:nth-child(5n) { --topic-hue:209; }
    .topic-card.topic-subject-physics { --topic-hue:209; }
    .topic-card.topic-subject-chemistry { --topic-hue:29; }
    .topic-card.topic-subject-biology { --topic-hue:155; }
    .topic-card.topic-subject-mathematics { --topic-hue:254; }
    .topic-card:hover { transform:translateY(-3px);border-color:var(--topic-color);background:linear-gradient(155deg,hsl(var(--topic-hue) 58% 25%),hsl(var(--topic-hue) 45% 14%));box-shadow:0 0 0 3px hsl(var(--topic-hue) 90% 70% / .16),0 0 24px hsl(var(--topic-hue) 90% 70% / .22),0 16px 32px #050a1850; }
    .topic-card[data-level=strong] { --topic-color:#58dfb4; }
    .topic-card[data-level=moderate] { --topic-color:#ffc070; }
    .topic-card[data-level=weak] { --topic-color:#ff82ac; }
    .topic-card-heading { display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;font-variant-numeric:tabular-nums; }
    .topic-card-heading strong { font-size:1.55rem;line-height:1;color:var(--ink); }
    .topic-status { display:inline-flex;align-items:center;min-height:28px;padding:3px 9px;border:1px solid var(--topic-color);border-radius:99px;color:var(--ink);font-size:.75rem;font-weight:750; }
    .topic-card h3 { margin:0 0 5px;font-size:1.12rem;line-height:1.3;color:#fff; }
    .topic-card p { margin:0 0 14px;color:#c8d6ed;font-size:.87rem; }
    .topic-meter { height:10px;overflow:hidden;border-radius:10px;background:rgba(255,255,255,.13);border:1px solid rgba(255,255,255,.10);box-shadow:inset 0 1px rgba(255,255,255,.08); }
    .topic-meter span { display:block;width:var(--topic-width);height:100%;border-radius:inherit;background:var(--topic-color); }
    .topic-card .topic-count { margin:9px 0 0;color:#f0f5ff; font-variant-numeric:tabular-nums; }
    .topic-questions { display:flex;gap:6px;flex-wrap:wrap;margin-top:14px; }
    .topic-questions button { min-width:44px;min-height:44px;padding:5px 8px;border:1px solid rgba(190,170,255,.62);border-radius:9px;background:linear-gradient(135deg,rgba(132,104,235,.46),rgba(89,65,196,.30));color:#f7f4ff;font:inherit;font-weight:700;cursor:pointer;box-shadow:inset 0 1px rgba(255,255,255,.28),0 5px 14px rgba(3,8,22,.16);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);transition:transform .18s ease,filter .18s ease,box-shadow .18s ease; }
    .topic-questions button:hover { border-color:#d6c9ff;transform:translateY(-2px);filter:brightness(1.12);box-shadow:0 0 0 3px rgba(155,122,255,.18),0 8px 18px rgba(3,8,22,.24); }
    html[data-theme=light] .topic-questions button { color:#221945;background:linear-gradient(135deg,rgba(224,207,255,.72),rgba(180,160,255,.38)); }
    .topic-questions button[data-state=correct] { background:#d0faec;color:#064e3b;border-color:#58dfb4; }
    .topic-questions button[data-state=wrong] { background:#ffe1e8;color:#81192e;border-color:#ff82ac; }
    .topic-questions button[data-state=omitted] { background:#ffefce;color:#6e410b;border-color:#ffc070; }
    .site-pagination { display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin:22px 0;color:var(--ink); }
    .site-pagination p { margin:0;color:var(--muted);font-size:.9rem; }
    .site-pagination-links { display:flex;align-items:center;flex-wrap:wrap;gap:6px; }
    .site-pagination-links a,.site-pagination-links span { display:inline-flex;align-items:center;justify-content:center;min-width:40px;min-height:40px;padding:7px 11px;border:1px solid var(--line);border-radius:9px;background:var(--panel);color:var(--ink);font-size:.9rem;font-weight:700;text-decoration:none; }
    .site-pagination-links a:hover { border-color:var(--accent);color:var(--accent); }
    .site-pagination-links [aria-current=page] { border-color:#9b7aff;background:#443281;color:#fff; }
    .site-pagination-links [aria-disabled=true] { opacity:.55; }
    main [id] { scroll-margin-top:16px; }
    main tr:target { outline:2px solid var(--accent); outline-offset:-2px; }
    @media (max-width:600px) { .visual-flow { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width:350px) { .visual-flow,.visual-chart { grid-template-columns:1fr; } }
    html[data-theme=light] .topic-card { color:#221945;background:linear-gradient(155deg,#fff,#f2edff);border-color:#d8c9ee;box-shadow:0 10px 28px #24195514; }
    html[data-theme=light] .topic-card h3,html[data-theme=light] .topic-card .topic-count { color:#221945; }
    html[data-theme=light] .topic-card p { color:#635c79; }
    html[data-theme=light] .topic-meter { background:rgba(55,42,102,.12);border-color:rgba(55,42,102,.12); }
    .revision-topic-card { --revision-hue:326; padding:18px; border:1px solid hsl(var(--revision-hue) 48% 43%); border-top:2px solid hsl(var(--revision-hue) 78% 74%); border-radius:16px; background:linear-gradient(155deg,hsl(var(--revision-hue) 48% 20%),hsl(var(--revision-hue) 42% 12%)); color:#f3f6ff; box-shadow:inset 0 4px 16px hsl(var(--revision-hue) 85% 65% / .08),0 10px 28px #050a1838; transition:transform .2s ease,border-color .2s ease,box-shadow .2s ease; }
    .revision-topic-card:hover { transform:translateY(-3px); border-color:#ff82ac; box-shadow:0 0 0 3px #ff82ac29,0 0 24px #ff82ac3d,0 16px 32px #050a1850; }
    .revision-topic-card h3 { color:#fff; }
    .revision-topic-card p { color:#c8d6ed; }
    .revision-topic-card.revision-subject-physics { --revision-hue:209; }
    .revision-topic-card.revision-subject-chemistry { --revision-hue:29; }
    .revision-topic-card.revision-subject-biology { --revision-hue:155; }
    .revision-topic-card.revision-subject-mathematics { --revision-hue:254; }
    html[data-theme=light] .revision-topic-card { color:#221945; background:linear-gradient(155deg,#fff,#f2edff); border-color:#d8c9ee; }
    html[data-theme=light] .revision-topic-card h3 { color:#221945; }
    html[data-theme=light] .revision-topic-card p { color:#635c79; }
    @media (prefers-reduced-motion:reduce) { .topic-card { transition:none; } }
    @media print { .visual-jump,.topic-questions,.site-pagination { display:none; } .visual-bar,.topic-meter { print-color-adjust:exact; } }

/* site-blue-v7 exact landing colours only, no white bg, letters adapt */
:root,html[data-theme=light],html[data-theme=dark]{--bg:#0b142b;--panel:rgba(30,58,138,.45);--ink:#ffffff;--muted:#cbd5e1;--line:rgba(125,211,252,.35);--accent:#7dd3fc;--nav:#0b142b}
body{background:radial-gradient(900px 500px at 85% -10%,rgba(59,130,246,.45),transparent),linear-gradient(160deg,#0b142b,#12244d)!important;color:#fff!important}
section,article,.panel,.card,.tile{background:linear-gradient(150deg,rgba(59,130,246,.28),rgba(30,58,138,.45))!important;color:#fff!important;border-color:rgba(125,211,252,.35)!important;backdrop-filter:blur(16px)}
h1,h2,h3,h4{color:#fff!important}p,li,label,small{color:#e2e8f0}a{color:#7dd3fc}
input,select,textarea{background:rgba(11,20,43,.78)!important;color:#fff!important;border-color:rgba(125,211,252,.4)!important}
table td{background:rgba(30,58,138,.42)!important;color:#fff!important}table th{color:#bae6fd!important;background:transparent!important}

/* mobile-responsive-v18 all app */
*{box-sizing:border-box}html,body{max-width:100%;overflow-x:hidden}img,svg,video,canvas{max-width:100%;height:auto}
@media(max-width:900px){
  main{padding-left:14px!important;padding-right:14px!important}
  h1{font-size:30px!important;line-height:1.15}h2{font-size:24px!important;line-height:1.2}h3{font-size:19px!important}
  nav,[role=tablist]{overflow-x:auto;flex-wrap:nowrap!important;-webkit-overflow-scrolling:touch;scrollbar-width:none}
  nav::-webkit-scrollbar,[role=tablist]::-webkit-scrollbar{display:none}
  table{display:block;overflow-x:auto;-webkit-overflow-scrolling:touch;white-space:nowrap}
  button,a.btn,input,select,textarea{min-height:44px;font-size:16px}
  section,article,.panel,.card,.tile{max-width:100%!important}
  [class*=grid]{grid-template-columns:1fr!important}
  .g11-mobj .g11-row,.g11-msub .g11-row,section.panel[data-g11panel=summary] .g11-row{width:calc(50% - 10px)!important;margin-right:6px}
  section.panel[data-g11panel=visuals] .g11-grid{grid-template-columns:1fr!important}
  .pd article{min-height:0}
}
@media(max-width:560px){
  main{padding-left:10px!important;padding-right:10px!important}
  h1{font-size:26px!important}h2{font-size:21px!important}
  .g11-mobj .g11-row,.g11-msub .g11-row,section.panel[data-g11panel=summary] .g11-row{width:100%!important;margin-right:0;height:auto!important;min-height:120px}
  section.panel[data-g11panel]{padding:14px!important}
  section.panel span[title]{width:38px!important;height:34px!important;font-size:12px!important}
  #g11HeatPop{left:12px!important;right:12px!important;transform:translateY(-50%)!important;min-width:0!important}
}
/* splash-scroll-v36 */ style,script{display:none!important} .sc-loading,#sc-loading{position:fixed!important;inset:0!important;z-index:99999!important} html,body{overflow-y:auto!important;height:auto!important}
/* workspaces-scroll-v38 */
html,body{overflow-x:hidden!important;overflow-y:auto!important;height:auto!important;min-height:100dvh!important;position:static!important;touch-action:pan-x pan-y!important;-webkit-overflow-scrolling:touch}
.entry-page{height:auto!important;min-height:100dvh!important;max-height:none!important;overflow-y:visible!important;overflow-x:hidden!important;position:static!important}
.entry-page main,.entry-page section{height:auto!important;max-height:none!important;overflow:visible!important}
.sc-loading,#sc-loading{pointer-events:none!important}
@media(max-width:900px){.entry-page{padding:12px!important}.entry-page main{width:100%!important;max-width:100%!important;margin:0!important;padding:0!important}.entry-page nav{width:100%!important;max-width:100%!important}.entry-page nav a{width:100%!important;max-width:100%!important;box-sizing:border-box!important}}
</style>
<!-- css-cleaner-removed-v41 -->
