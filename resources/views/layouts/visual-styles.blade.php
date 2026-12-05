<style>
    .visual-flow { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(100%,155px),1fr)); gap:14px; padding:0; margin:0 0 22px; list-style:none; }
    .visual-flow li { position:relative; display:flex; min-width:0; }
    .visual-flow a { display:flex; flex:1; flex-direction:column; align-items:flex-start; gap:6px; border:1px solid var(--line,#dce3ed); border-top:4px solid var(--flow-color,#6254d8); border-radius:14px; padding:15px; background:var(--panel,#fff); color:var(--ink,#172033); text-decoration:none; overflow-wrap:anywhere; }
    .visual-flow li:nth-child(2) { --flow-color:#008676; }
    .visual-flow li:nth-child(3) { --flow-color:#3769b4; }
    .visual-flow li:nth-child(4) { --flow-color:#aa5b1f; }
    .visual-flow li:nth-child(5) { --flow-color:#a34274; }
    .visual-flow a:hover,.visual-chart a:hover { border-color:var(--accent,#4f46e5); }
    .visual-flow a:hover strong,.visual-chart a:hover strong { text-decoration:underline; }
    .visual-flow strong { font-size:1.04rem; line-height:1.35; }
    .visual-flow small { color:var(--muted,#475569); line-height:1.45; }
    .visual-flow .flow-arrow { margin-top:auto; color:var(--accent,#4f46e5); font-weight:800; }
    .visual-link-card:hover h2 { text-decoration:underline; }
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
    .topic-heatmap { display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,225px),1fr));gap:14px;list-style:none;margin:0;padding:0; }
    .topic-card { --topic-color:#63b9ec;min-width:0;padding:18px;border:1px solid var(--line);border-top:3px solid var(--topic-color);border-radius:16px;background:var(--panel);color:var(--ink);box-shadow:0 10px 28px #050a1814;overflow-wrap:anywhere; }
    .topic-card[data-level=strong] { --topic-color:#3cc7a1; }
    .topic-card[data-level=moderate] { --topic-color:#eaa45c; }
    .topic-card[data-level=weak] { --topic-color:#df7492; }
    .topic-card-heading { display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;font-variant-numeric:tabular-nums; }
    .topic-card-heading strong { font-size:1.55rem;line-height:1;color:var(--ink); }
    .topic-status { display:inline-flex;align-items:center;min-height:28px;padding:3px 9px;border:1px solid var(--topic-color);border-radius:99px;color:var(--ink);font-size:.75rem;font-weight:750; }
    .topic-card h3 { margin:0 0 5px;font-size:1.12rem;line-height:1.3; }
    .topic-card p { margin:0 0 14px;color:var(--muted);font-size:.87rem; }
    .topic-meter { height:10px;overflow:hidden;border-radius:10px;background:var(--line); }
    .topic-meter span { display:block;width:var(--topic-width);height:100%;border-radius:inherit;background:var(--topic-color); }
    .topic-card .topic-count { margin:9px 0 0;color:var(--ink);font-variant-numeric:tabular-nums; }
    .topic-questions { display:flex;gap:6px;flex-wrap:wrap;margin-top:14px; }
    .topic-questions button { min-width:44px;min-height:44px;padding:5px 8px;border:1px solid var(--line);border-radius:9px;background:transparent;color:var(--ink);font:inherit;font-weight:700;cursor:pointer; }
    .topic-questions button:hover { border-color:var(--topic-color); }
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
    @media print { .visual-jump,.topic-questions,.site-pagination { display:none; } .visual-bar,.topic-meter { print-color-adjust:exact; } }
</style>
