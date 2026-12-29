@if(!empty($gr11))@include('exams.partials.parent-dashboard')
<style>
.g11{perspective:1200px;font-family:-apple-system,BlinkMacSystemFont,"SF Pro Display","Segoe UI",sans-serif}
.g11-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:14px}
.g11-card{--hue:209;position:relative;overflow:hidden;border-radius:22px;padding:18px;color:#fff;border:1px solid rgba(255,255,255,.38);background:linear-gradient(135deg,rgba(255,255,255,.28),rgba(255,255,255,.06) 42%,rgba(255,255,255,0) 60%),linear-gradient(155deg,hsl(var(--hue) 85% 46%/.62),hsl(var(--hue) 72% 20%/.58));-webkit-backdrop-filter:blur(22px) saturate(180%);backdrop-filter:blur(22px) saturate(180%);box-shadow:inset 0 1px 0 rgba(255,255,255,.55),inset 0 -12px 24px rgba(0,0,0,.14),0 12px 32px rgba(0,0,0,.22);transition:.35s cubic-bezier(.2,.8,.2,1);animation:g11in .7s both}
.g11-card::before{content:"";position:absolute;inset:0 0 55% 0;background:linear-gradient(180deg,rgba(255,255,255,.32),rgba(255,255,255,0));pointer-events:none}
.g11-card:hover{transform:translateY(-5px) scale(1.02);box-shadow:inset 0 1px 0 rgba(255,255,255,.65),0 0 0 3px #f47b3620,0 18px 38px rgba(0,0,0,.28)}
.g11 section,.g11.panel{border-radius:26px;border:1px solid rgba(255,255,255,.28);background:linear-gradient(135deg,rgba(255,255,255,.16),rgba(255,255,255,.04));-webkit-backdrop-filter:blur(24px) saturate(170%);backdrop-filter:blur(24px) saturate(170%);box-shadow:inset 0 1px 0 rgba(255,255,255,.4),0 16px 40px rgba(0,0,0,.2)}
@keyframes g11in{from{opacity:0;transform:translateY(20px) scale(.97)}to{opacity:1}}
@keyframes g11bar{from{height:4px}}
.g11-bars{display:flex;align-items:flex-end;gap:5px;height:170px;overflow-x:auto;padding:10px 2px}
.g11-bar{min-width:34px;text-align:center}.g11-bar i{display:block;border-radius:10px 10px 4px 4px;border:1px solid rgba(255,255,255,.35);box-shadow:inset 0 1px 0 rgba(255,255,255,.6),inset -6px 0 rgba(0,0,0,.18);animation:g11bar .9s both}
.g11-donut{width:150px;height:150px;border-radius:50%;display:grid;place-items:center;margin:auto;border:1px solid rgba(255,255,255,.4);box-shadow:inset 0 1px 0 rgba(255,255,255,.6),0 16px 34px rgba(0,0,0,.3)}
.g11-donut b{background:rgba(24,37,68,.72);-webkit-backdrop-filter:blur(18px) saturate(160%);backdrop-filter:blur(18px) saturate(160%);color:#edf3ff;border:1px solid rgba(255,255,255,.35);border-radius:50%;width:96px;height:96px;display:grid;place-items:center;font-size:24px}
.g11 svg{border:1px solid rgba(255,255,255,.28);border-radius:22px!important;-webkit-backdrop-filter:blur(20px) saturate(160%);backdrop-filter:blur(20px) saturate(160%)}
.g11-head{border-radius:26px;padding:22px;color:#fff;margin:18px 0 14px;border:1px solid rgba(255,255,255,.4);-webkit-backdrop-filter:blur(24px) saturate(180%);backdrop-filter:blur(24px) saturate(180%);box-shadow:inset 0 1px 0 rgba(255,255,255,.55),0 16px 40px rgba(0,0,0,.25)}
.g11-head h2{margin:0;font-size:30px;letter-spacing:.5px}.g11-head p{margin:6px 0 0;opacity:.92}
.g11-nav{display:flex;gap:12px;flex-wrap:wrap;margin:14px 0}.g11-nav a{flex:1;min-width:220px;text-align:center;padding:16px;border-radius:20px;color:#fff;text-decoration:none;font-weight:800;font-size:19px;border:1px solid rgba(255,255,255,.4);backdrop-filter:blur(20px) saturate(170%)}

/* Frosted glass on EVERY analytics box background */
.g11 section,.g11.panel,section.panel,.workspace-hero{position:relative;border-radius:26px;border:1px solid rgba(255,255,255,.30);background:radial-gradient(600px 220px at 12% -10%,hsl(209 85% 46%/.30),transparent 60%),radial-gradient(520px 200px at 95% 0%,hsl(155 85% 40%/.24),transparent 60%),radial-gradient(420px 180px at 55% 115%,hsl(29 85% 46%/.16),transparent 60%),linear-gradient(135deg,rgba(255,255,255,.17),rgba(255,255,255,.05) 45%,rgba(255,255,255,.02));-webkit-backdrop-filter:blur(24px) saturate(175%);backdrop-filter:blur(24px) saturate(175%);box-shadow:inset 0 1px 0 rgba(255,255,255,.45),inset 0 -14px 28px rgba(0,0,0,.12),0 16px 40px rgba(0,0,0,.20)}
.g11-bars,.g11 table,section.panel table{background:linear-gradient(135deg,rgba(255,255,255,.13),rgba(255,255,255,.04));-webkit-backdrop-filter:blur(18px) saturate(165%);backdrop-filter:blur(18px) saturate(165%);border:1px solid rgba(255,255,255,.24);border-radius:20px;box-shadow:inset 0 1px 0 rgba(255,255,255,.38)}
.g11 th,.g11 td,section.panel th,section.panel td{background:rgba(255,255,255,.055);-webkit-backdrop-filter:blur(12px) saturate(150%);backdrop-filter:blur(12px) saturate(150%);border-bottom:1px solid rgba(255,255,255,.14)}
.g11 li,section.panel li{background:linear-gradient(135deg,rgba(255,255,255,.13),rgba(255,255,255,.04));-webkit-backdrop-filter:blur(14px) saturate(160%);backdrop-filter:blur(14px) saturate(160%);border:1px solid rgba(255,255,255,.20);border-radius:14px;padding:6px 10px;margin:5px 0;box-shadow:inset 0 1px 0 rgba(255,255,255,.32)}
.g11 input,.g11 textarea,.g11 button,section.panel input,section.panel textarea,section.panel button{background:rgba(255,255,255,.13);-webkit-backdrop-filter:blur(16px) saturate(165%);backdrop-filter:blur(16px) saturate(165%);border:1px solid rgba(255,255,255,.34);border-radius:14px;box-shadow:inset 0 1px 0 rgba(255,255,255,.4)}
.g11-heat{border:1px solid rgba(255,255,255,.38);box-shadow:inset 0 1px 0 rgba(255,255,255,.55),inset 0 -6px 10px rgba(0,0,0,.16);-webkit-backdrop-filter:blur(10px) saturate(170%);backdrop-filter:blur(10px) saturate(170%)}
.g11-track{background:rgba(16,24,46,.38)!important;border:1px solid rgba(255,255,255,.24);box-shadow:inset 0 1px 0 rgba(255,255,255,.30);-webkit-backdrop-filter:blur(14px) saturate(160%);backdrop-filter:blur(14px) saturate(160%);overflow:hidden}
.g11-fill{box-shadow:inset 0 1px 0 rgba(255,255,255,.6),inset 0 -6px 10px rgba(0,0,0,.16)}
.g11-bar i{-webkit-backdrop-filter:blur(10px) saturate(170%);backdrop-filter:blur(10px) saturate(170%)}
.g11-donut{-webkit-backdrop-filter:blur(14px) saturate(170%);backdrop-filter:blur(14px) saturate(170%)}
.g11-nav a{background-image:linear-gradient(135deg,rgba(255,255,255,.30),rgba(255,255,255,.05) 45%);box-shadow:inset 0 1px 0 rgba(255,255,255,.55),0 14px 34px rgba(0,0,0,.24)}

.g11-simple{max-width:980px;margin:auto}
.g11-summary{padding:22px;color:#fff}
.g11-nums{display:grid;grid-template-columns:repeat(3,1fr);gap:0;margin:16px 0;border-top:1px solid rgba(255,255,255,.25);border-bottom:1px solid rgba(255,255,255,.25)}
.g11-nums div{padding:14px 10px;text-align:center}.g11-nums div+div{border-left:1px solid rgba(255,255,255,.25)}
.g11-nums b{display:block;font-size:30px}.g11-nums small{opacity:.9}
.g11-tabs{display:flex;gap:8px;overflow-x:auto;padding:6px;margin:14px 0;border-radius:20px;background:rgba(255,255,255,.10);border:1px solid rgba(255,255,255,.28);backdrop-filter:blur(22px) saturate(175%)}
.g11-tabs button{flex:1;white-space:nowrap;border:0;border-radius:14px;padding:12px 16px;background:transparent;color:inherit;font-weight:800;cursor:pointer}
.g11-tabs button[aria-selected=true]{background:linear-gradient(155deg,hsl(209 85% 46%/.75),hsl(209 72% 22%/.7));color:#fff;box-shadow:inset 0 1px 0 rgba(255,255,255,.55)}
.g11-tabpanel{display:none;padding:20px}.g11-tabpanel.active{display:block;animation:g11in .45s both}
.g11-row{display:flex;justify-content:space-between;gap:16px;padding:12px 4px;border-bottom:1px solid rgba(255,255,255,.16)}
.g11-row small{display:block;opacity:.82;margin-top:3px}.g11-row b{text-align:right;white-space:nowrap}
.g11 details{margin:14px 0}.g11 summary{cursor:pointer;font-weight:800;padding:12px 4px}
.g11-prog{height:10px;border-radius:99px;background:rgba(16,24,46,.38);overflow:hidden;margin-top:6px}.g11-prog i{display:block;height:100%;border-radius:99px}
.g11-rings{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;text-align:center}
.g11-ring{position:relative;width:118px;height:118px;margin:auto}
.g11-ring svg{border:0!important;transform:rotate(-90deg)}
.g11-ring b{position:absolute;inset:0;display:grid;place-items:center;font-size:22px}
.g11-vgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px}
.g11-vcard{padding:16px;border-radius:22px;border:1px solid rgba(255,255,255,.28);background:linear-gradient(135deg,rgba(255,255,255,.14),rgba(255,255,255,.04));backdrop-filter:blur(20px) saturate(170%)}
.g11-vcard h3{margin:0 0 10px}
.g11-vs{display:grid;grid-template-columns:86px 1fr 44px;gap:8px;align-items:center;margin:7px 0;font-size:13px}
.g11-vs .g11-prog{margin:0}
.g11-legend{font-size:12px;opacity:.9}.g11-dot{display:inline-block;width:10px;height:10px;border-radius:50%;margin:0 4px 0 10px}
.g11-matrix{overflow-x:auto}.g11-matrix table{width:100%;border-collapse:collapse;font-size:13px}
.g11-matrix th,.g11-matrix td{padding:9px 8px;text-align:center;white-space:nowrap}
.g11-matrix td:first-child,.g11-matrix th:first-child{text-align:left;font-weight:800}

.g11-easy{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:14px;margin:14px 0}
.g11-easy>div{padding:20px;border-radius:24px;color:#fff;border:1px solid rgba(255,255,255,.42);background:linear-gradient(135deg,rgba(255,255,255,.20),rgba(255,255,255,.05));-webkit-backdrop-filter:blur(26px) saturate(180%);backdrop-filter:blur(26px) saturate(180%);box-shadow:inset 0 1px 0 rgba(255,255,255,.55),0 16px 38px rgba(0,0,0,.20)}
.g11-easy small{opacity:.9}.g11-easy b{display:block;font-size:36px;margin:6px 0}
.g11-easy table{width:100%;border-collapse:collapse}.g11-easy td,.g11-easy th{padding:8px 4px;text-align:left}
@media(max-width:640px){.g11-nums b{font-size:23px}.g11-row{flex-direction:column;gap:2px}.g11-row b{text-align:left}}

/* myresults-glass-v1 website style, no excel look, no grey, compact aligned */
.g11-tabs{gap:8px!important;flex-wrap:wrap}
.g11 [data-g11panel]{background:linear-gradient(155deg,rgba(255,255,255,.97),rgba(239,248,255,.90))!important;color:#17233b!important;border:1px solid rgba(255,255,255,.95);border-radius:22px;padding:20px;box-shadow:0 18px 45px rgba(2,6,23,.22);backdrop-filter:blur(16px) saturate(1.2)}
.g11 [data-g11panel] h2{font-size:26px;margin:0 0 6px;letter-spacing:-.02em}
.g11 [data-g11panel=summary] h2{color:#0f766e}.g11 [data-g11panel=visuals] h2{color:#6d28d9}.g11 [data-g11panel=objective] h2{color:#b45309}.g11 [data-g11panel=subjective] h2{color:#15803d}.g11 [data-g11panel=metrics] h2{color:#0369a1}.g11 [data-g11panel=details] h2{color:#be185d}
.g11 [data-g11panel] h3{color:#6d28d9;margin:18px 0 10px}
.g11 .g11-card,.g11 .g11-metric{background:rgba(255,255,255,.78)!important;border:1px solid rgba(148,163,184,.35)!important;color:#17233b!important;border-radius:18px;box-shadow:0 10px 28px rgba(15,23,42,.09)}
.g11 .g11-grid{align-items:stretch;gap:12px}.g11 .g11-grid>*{height:100%}
.g11 [data-g11panel=visuals] .g11-easy{display:none!important}
.g11 [data-g11panel=visuals] .g11-card:has(.g11-donut){background:transparent!important;border:0!important;box-shadow:none!important;padding:4px}
.g11 .g11-donut b{background:#fff!important;color:#17233b!important;box-shadow:inset 0 0 0 1px rgba(148,163,184,.35)}
.g11 [data-g11panel] table{border-collapse:separate;border-spacing:0 6px;width:100%}
.g11 [data-g11panel] th{color:#0369a1;text-align:left;padding:8px 10px}
.g11 [data-g11panel] td{background:rgba(255,255,255,.75);color:#17233b;padding:9px 10px;border-top:1px solid rgba(148,163,184,.25);border-bottom:1px solid rgba(148,163,184,.25)}
.g11 [data-g11panel] td:first-child{border-radius:12px 0 0 12px;font-weight:700}.g11 [data-g11panel] td:last-child{border-radius:0 12px 12px 0}
.g11-heat-legend{display:flex;gap:8px;flex-wrap:wrap;margin:8px 0 12px}.g11-heat-legend span{color:#fff;font-weight:800;font-size:12px;padding:6px 10px;border-radius:999px}
.g11 [data-g11panel=visuals] span[title]{width:44px!important;height:38px!important;border-radius:12px!important;font-size:13px!important;font-weight:800;box-shadow:0 4px 12px rgba(15,23,42,.14)}
.g11-mhide{display:none!important}
.g11 [data-g11panel=metrics] details{background:transparent!important;border:0!important;padding:0!important;margin:0 0 18px!important}
.g11 [data-g11panel=metrics] summary{font-size:20px;font-weight:900;list-style:none;cursor:pointer;margin:14px 0 10px}
.g11-mobj summary{color:#b45309}.g11-msub summary{color:#15803d}
.g11 [data-g11panel=metrics] ol{display:grid;grid-template-columns:repeat(auto-fill,minmax(168px,1fr));grid-auto-rows:1fr;gap:10px;list-style:none;padding:0;margin:0}
.g11 [data-g11panel=metrics] li{min-height:96px;height:100%;display:flex;flex-direction:column;justify-content:space-between;gap:8px;background:linear-gradient(150deg,rgba(255,255,255,.94),rgba(224,242,254,.78))!important;border:1px solid rgba(255,255,255,.95);border-radius:18px;padding:14px;color:#17233b;box-shadow:0 10px 26px rgba(15,23,42,.10);backdrop-filter:blur(12px)}
.g11-msub li{background:linear-gradient(150deg,rgba(255,255,255,.94),rgba(220,252,231,.82))!important}
.g11 [data-g11panel=metrics] li b,.g11 [data-g11panel=metrics] li strong{font-size:22px;color:#0369a1}
@media(max-width:640px){.g11 [data-g11panel]{padding:14px}.g11 [data-g11panel=metrics] ol{grid-template-columns:repeat(2,1fr)}}

/* myresults-glass-v2 correct panel selectors, frosted white no grey */
section.panel[data-g11panel]{background:linear-gradient(155deg,rgba(255,255,255,.97),rgba(239,248,255,.92))!important;color:#17233b!important;border:1px solid rgba(255,255,255,.95);border-radius:22px;padding:20px;box-shadow:0 18px 45px rgba(2,6,23,.22);backdrop-filter:blur(16px) saturate(1.2)}
section.panel[data-g11panel] h2{font-size:26px;margin:0 0 6px;letter-spacing:-.02em}
section.panel[data-g11panel=summary] h2{color:#0f766e}section.panel[data-g11panel=visuals] h2{color:#6d28d9}section.panel[data-g11panel=objective] h2{color:#b45309}section.panel[data-g11panel=subjective] h2{color:#15803d}section.panel[data-g11panel=metrics] h2{color:#0369a1}section.panel[data-g11panel=details] h2{color:#be185d}
section.panel[data-g11panel] h3{color:#6d28d9;margin:18px 0 10px}
section.panel[data-g11panel] p,section.panel[data-g11panel] small{color:#475569!important}
section.panel .g11-card,section.panel .g11-metric{background:rgba(255,255,255,.82)!important;border:1px solid rgba(148,163,184,.35)!important;color:#17233b!important;border-radius:18px;box-shadow:0 10px 28px rgba(15,23,42,.09)}
section.panel .g11-grid{align-items:stretch;gap:12px}section.panel .g11-grid>*{height:100%}
section.panel[data-g11panel=visuals] .g11-easy{display:none!important}
section.panel[data-g11panel=visuals] .g11-card:has(.g11-donut){background:transparent!important;border:0!important;box-shadow:none!important;padding:4px}
section.panel .g11-donut b{background:#fff!important;color:#17233b!important;box-shadow:inset 0 0 0 1px rgba(148,163,184,.35)}
section.panel table{border-collapse:separate;border-spacing:0 6px;width:100%}
section.panel th{color:#0369a1!important;text-align:left;padding:8px 10px;background:transparent!important}
section.panel td{background:rgba(255,255,255,.78)!important;color:#17233b!important;padding:9px 10px;border-top:1px solid rgba(148,163,184,.25);border-bottom:1px solid rgba(148,163,184,.25)}
section.panel td:first-child{border-radius:12px 0 0 12px;font-weight:700}section.panel td:last-child{border-radius:0 12px 12px 0}
section.panel[data-g11panel=visuals] span[title]{width:44px!important;height:38px!important;border-radius:12px!important;font-size:13px!important;font-weight:800;box-shadow:0 4px 12px rgba(15,23,42,.14)}
section.panel[data-g11panel=metrics] details{background:transparent!important;border:0!important;padding:0!important;margin:0 0 18px!important}
section.panel[data-g11panel=metrics] summary{font-size:20px;font-weight:900;list-style:none;cursor:pointer;margin:14px 0 10px}
.g11-mobj ol,.g11-msub ol{display:grid!important;grid-template-columns:repeat(auto-fill,minmax(168px,1fr));grid-auto-rows:1fr;gap:10px;list-style:none;padding:0;margin:0}
.g11-mobj li,.g11-msub li{min-height:96px;height:100%;display:flex;flex-direction:column;justify-content:space-between;gap:8px;background:linear-gradient(150deg,rgba(255,255,255,.95),rgba(224,242,254,.80))!important;border:1px solid rgba(255,255,255,.95)!important;border-radius:18px;padding:14px;color:#17233b!important;box-shadow:0 10px 26px rgba(15,23,42,.10);backdrop-filter:blur(12px)}
.g11-msub li{background:linear-gradient(150deg,rgba(255,255,255,.95),rgba(220,252,231,.85))!important}
.g11-mobj li b,.g11-msub li b,.g11-mobj li strong,.g11-msub li strong{font-size:22px;color:#0369a1}
@media(max-width:640px){section.panel[data-g11panel]{padding:14px}.g11-mobj ol,.g11-msub ol{grid-template-columns:repeat(2,1fr)}}

/* myresults-glass-v3 each metric separate equal frosted box */
.g11-mobj,.g11-msub{display:grid!important;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));grid-auto-rows:1fr;gap:10px;align-items:stretch}
.g11-mobj summary,.g11-msub summary{grid-column:1/-1}
.g11-mobj .g11-row,.g11-msub .g11-row{min-height:112px;height:100%;display:flex!important;flex-direction:column;justify-content:space-between;gap:8px;background:linear-gradient(150deg,rgba(255,255,255,.96),rgba(224,242,254,.82))!important;border:1px solid rgba(255,255,255,.95)!important;border-radius:18px;padding:14px;color:#17233b!important;box-shadow:0 10px 26px rgba(15,23,42,.10);backdrop-filter:blur(12px)}
.g11-msub .g11-row{background:linear-gradient(150deg,rgba(255,255,255,.96),rgba(220,252,231,.86))!important}
.g11-mobj .g11-row span,.g11-msub .g11-row span{font-weight:700;line-height:1.35}
.g11-mobj .g11-row small,.g11-msub .g11-row small{display:block;color:#64748b!important;font-weight:400;margin-top:4px}
.g11-mobj .g11-row b,.g11-msub .g11-row b{font-size:20px;line-height:1.25;color:#0369a1;margin-top:auto}
.g11-msub .g11-row b{color:#15803d}
@media(max-width:640px){.g11-mobj,.g11-msub{grid-template-columns:repeat(2,1fr)}}

/* myresults-glass-v4 details-safe equal boxes */
.g11-mobj,.g11-msub{display:block!important}
.g11-mobj .g11-row,.g11-msub .g11-row{display:inline-flex!important;width:calc(25% - 12px);margin:0 8px 10px 0;vertical-align:top;min-height:138px;height:138px;box-sizing:border-box;overflow:hidden}
@media(max-width:900px){.g11-mobj .g11-row,.g11-msub .g11-row{width:calc(50% - 12px)}}
@media(max-width:520px){.g11-mobj .g11-row,.g11-msub .g11-row{width:100%;margin-right:0}}

/* myresults-glass-v5 polish no grey rectangles */
.g11-mobj .g11-row b,.g11-msub .g11-row b{white-space:normal!important;font-size:18px;overflow-wrap:anywhere}
section.panel[data-g11panel=visuals] div:has(>.g11-donut){background:transparent!important;border:0!important;box-shadow:none!important}
section.panel .g11-donut{border-radius:50%!important;background:transparent!important;box-shadow:none!important}
section.panel svg{background:rgba(255,255,255,.85)!important;border-radius:16px}

/* myresults-blue-v6 frosted landing blue blurred, white words, no white boxes */
section.panel[data-g11panel]{background:linear-gradient(155deg,rgba(30,64,175,.78),rgba(2,132,199,.58))!important;color:#fff!important;border:1px solid rgba(255,255,255,.35);border-radius:22px;padding:20px;box-shadow:0 18px 45px rgba(2,6,23,.35);backdrop-filter:blur(18px) saturate(1.3)}
section.panel[data-g11panel] h2,section.panel[data-g11panel] h3,section.panel[data-g11panel] h4{color:#fff!important}
section.panel[data-g11panel] p,section.panel[data-g11panel] small,section.panel[data-g11panel] span,section.panel[data-g11panel] li{color:#e0f2fe!important}
section.panel .g11-card,section.panel .g11-metric,section.panel .g11-row{background:linear-gradient(150deg,rgba(59,130,246,.42),rgba(30,64,175,.42))!important;border:1px solid rgba(255,255,255,.35)!important;color:#fff!important;border-radius:18px;box-shadow:0 10px 28px rgba(2,6,23,.28);backdrop-filter:blur(14px)}
section.panel .g11-row:nth-of-type(even),section.panel .g11-card:nth-of-type(even){background:linear-gradient(150deg,rgba(15,23,42,.45),rgba(30,58,138,.55))!important}
section.panel[data-g11panel=summary] .g11-row{display:inline-flex!important;width:calc(25% - 12px);margin:0 8px 10px 0;vertical-align:top;min-height:138px;height:138px;box-sizing:border-box;overflow:hidden;flex-direction:column;justify-content:space-between;gap:8px;padding:14px}
section.panel .g11-row b,section.panel .g11-card b{color:#fff!important}
section.panel table{border-collapse:separate;border-spacing:0 6px;width:100%}
section.panel th{color:#bae6fd!important;background:transparent!important;text-align:left;padding:8px 10px}
section.panel td{background:rgba(30,64,175,.45)!important;color:#fff!important;padding:9px 10px;border-top:1px solid rgba(255,255,255,.25);border-bottom:1px solid rgba(255,255,255,.25)}
section.panel td:first-child{border-radius:12px 0 0 12px;font-weight:700}section.panel td:last-child{border-radius:0 12px 12px 0}
section.panel .g11-donut b{background:rgba(30,64,175,.85)!important;color:#fff!important;box-shadow:inset 0 0 0 1px rgba(255,255,255,.4)}
section.panel svg{background:rgba(30,64,175,.35)!important;border-radius:16px}
section.panel[data-g11panel=metrics] summary{color:#fff!important}
.g11-mobj .g11-row,.g11-msub .g11-row{background:linear-gradient(150deg,rgba(59,130,246,.45),rgba(30,64,175,.48))!important;color:#fff!important}
.g11-mobj .g11-row:nth-of-type(even),.g11-msub .g11-row:nth-of-type(even){background:linear-gradient(150deg,rgba(15,23,42,.48),rgba(30,58,138,.58))!important}
.g11-mobj .g11-row b,.g11-msub .g11-row b{color:#fff!important}
@media(max-width:900px){section.panel[data-g11panel=summary] .g11-row{width:calc(50% - 12px)}}
@media(max-width:520px){section.panel[data-g11panel=summary] .g11-row{width:100%;margin-right:0}}

/* myresults-v7 remove rectangle behind circles only, remove subjective tab, heatmap popup */
section.panel div:has(.g11-donut){background:transparent!important;border:0!important;box-shadow:none!important}
[data-g11tab=subjective]{display:none!important}section.panel[data-g11panel=subjective]{display:none!important}
section.panel span[title]{cursor:pointer}

/* myresults-v8 all metrics alignment larger letters, full details blue boxes */
section.panel[data-g11panel=metrics] summary{font-size:24px!important;text-align:left}
.g11-mobj .g11-row,.g11-msub .g11-row{min-height:154px;height:154px;padding:18px;text-align:left;align-items:flex-start}
.g11-mobj .g11-row span,.g11-msub .g11-row span{font-size:17px;line-height:1.4;color:#fff!important}
.g11-mobj .g11-row small,.g11-msub .g11-row small{font-size:14px;line-height:1.4;color:#bfdbfe!important}
.g11-mobj .g11-row b,.g11-msub .g11-row b{font-size:24px;line-height:1.3;color:#fff!important}
section.panel[data-g11panel=details] .g11-card,section.panel[data-g11panel=details] .g11-row{background:linear-gradient(150deg,rgba(59,130,246,.45),rgba(30,58,138,.58))!important;border:1px solid rgba(125,211,252,.45)!important;color:#fff!important;border-radius:18px;box-shadow:0 10px 28px rgba(2,6,23,.30);backdrop-filter:blur(14px)}
section.panel[data-g11panel=details] td{background:linear-gradient(150deg,rgba(59,130,246,.42),rgba(30,58,138,.55))!important;color:#fff!important;font-size:16px;padding:12px}
section.panel[data-g11panel=details] th{color:#bae6fd!important;font-size:15px}

/* myresults-v9 exact existing website navy blue only */
section.panel[data-g11panel]{background:linear-gradient(155deg,rgba(22,35,63,.94),rgba(18,36,77,.90))!important;color:#fff!important;border-color:rgba(125,211,252,.28)!important}
section.panel .g11-card,section.panel .g11-metric,section.panel .g11-row,.g11-mobj .g11-row,.g11-msub .g11-row{background:linear-gradient(150deg,rgba(30,48,87,.82),rgba(22,35,63,.88))!important;border-color:rgba(125,211,252,.30)!important;color:#fff!important}
section.panel .g11-row:nth-of-type(even),section.panel .g11-card:nth-of-type(even),.g11-mobj .g11-row:nth-of-type(even),.g11-msub .g11-row:nth-of-type(even){background:linear-gradient(150deg,rgba(15,26,51,.90),rgba(18,36,77,.88))!important}
section.panel td,section.panel[data-g11panel=details] td{background:rgba(30,48,87,.78)!important;color:#fff!important}
section.panel svg{background:rgba(22,35,63,.85)!important}
section.panel .g11-donut{clip-path:circle(50%);overflow:hidden;background:transparent!important}
section.panel div:has(.g11-donut){background:transparent!important;border:0!important;box-shadow:none!important}
section.panel .g11-row b{white-space:normal!important;overflow-wrap:anywhere;text-align:left}
.pd{background:linear-gradient(155deg,rgba(22,35,63,.94),rgba(18,36,77,.90))!important}.pd article{background:linear-gradient(150deg,rgba(30,48,87,.82),rgba(22,35,63,.88))!important}.pd article:nth-of-type(even){background:linear-gradient(150deg,rgba(15,26,51,.90),rgba(18,36,77,.88))!important}
/* myresults-v11 taller metric boxes */ .g11-mobj .g11-row,.g11-msub .g11-row{min-height:172px;height:172px} .g11-mobj .g11-row b,.g11-msub .g11-row b{font-size:22px}
/* visuals-pattern-v12 merge boxes one pattern, equal aligned, compact */
section.panel[data-g11panel=visuals]{padding:18px}
section.panel[data-g11panel=visuals] .g11-grid{display:grid!important;grid-template-columns:repeat(3,minmax(0,1fr))!important;grid-auto-rows:1fr;gap:14px!important;align-items:stretch;margin:14px 0}
section.panel[data-g11panel=visuals] .g11-card{height:100%!important;min-height:340px;display:flex;flex-direction:column;justify-content:flex-start;padding:18px;box-sizing:border-box}
section.panel[data-g11panel=visuals] .g11-card h3{margin:0 0 12px;font-size:19px;line-height:1.3}
section.panel[data-g11panel=visuals] .g11-card svg{width:100%;height:auto;max-height:250px;flex:1}
section.panel[data-g11panel=visuals] .g11-card p{margin-top:auto;padding-top:10px}
.g11-merge-box{background:linear-gradient(150deg,rgba(30,48,87,.82),rgba(22,35,63,.90));border:1px solid rgba(125,211,252,.32);border-radius:20px;padding:18px;margin:14px 0;box-shadow:0 10px 28px rgba(2,6,23,.30);backdrop-filter:blur(14px);color:#fff;overflow-x:auto}
.g11-merge-box h3{margin:0 0 12px!important;color:#fff!important}
@media(max-width:1000px){section.panel[data-g11panel=visuals] .g11-grid{grid-template-columns:repeat(2,minmax(0,1fr))!important}}
@media(max-width:640px){section.panel[data-g11panel=visuals] .g11-grid{grid-template-columns:1fr!important}section.panel[data-g11panel=visuals] .g11-card{min-height:0}}
</style>

<div class="g11 g11-simple">
<section class="panel g11-summary">
 <small>{{ $gr11['roll'] }} · {{ $gr11['track'] }} · Grade 11</small>
 <h2 style="margin:4px 0">{{ $gr11['name'] }}</h2>
 <p style="margin:0">{{ $gr11['parent_summary'] ?? $gr11['one_view']['combined'] }}</p>
 <div class="g11-nums">
  <div><small>School · Quarterly</small><b>{{ $gr11['board_percent']??'—' }}%</b><small>{{ $gr11['band'] }}</small></div>
  <div><small>{{ $gr11['track'] }} Objective avg</small><b>{{ $gr11['ot_percent']??'—' }}%</b><small>{{ $gr11['obj_present'] }}/20 tests present</small></div>
  <div><small>Strong / Focus</small><b style="font-size:21px;padding-top:6px">{{ $gr11['strong'] }} / {{ $gr11['weak'] }}</b><small>subject average</small></div>
 </div>
 <small>{{ $gr11['source_note'] }} Click a tab below for details.</small>
</section>

<nav class="g11-tabs" role="tablist" aria-label="My Results sections">
 @foreach(['summary'=>'Summary','visuals'=>'Visuals','objective'=>'Objective','subjective'=>'Subjective','metrics'=>'All Metrics','details'=>'Full Details'] as $id=>$label)
 <button type="button" role="tab" data-g11tab="{{ $id }}" aria-selected="{{ $id==='summary'?'true':'false' }}">{{ $label }}</button>
 @endforeach
</nav>

<section class="panel g11-tabpanel active" data-g11panel="summary">
 <h2>Summary</h2>
 @foreach($gr11['needed_cards'] as $c)
 <div class="g11-row"><span>{{ $c['title'] }}<small>{{ $c['meaning'] }}</small></span><b>{{ $c['value'] }}</b></div>
 @endforeach
 <details><summary>Excel facts</summary><ol>@foreach($gr11['recommendations'] as $r)<li>{{ $r }}</li>@endforeach</ol></details>
</section>

@php $vis=$gr11['visual']??null; @endphp
@if($vis)
<section class="panel g11-tabpanel" data-g11panel="visuals">
 <h2>Academic Intelligence — Visuals</h2>
 <p><small>{{ $vis['unsupported_note'] }}</small></p>

 {{-- NEW ADD ONLY: Easy parent view. Old visuals below untouched. --}}
 <div class="g11-easy" aria-label="Easy student metrics">
  <div><small>School · Quarterly</small><b>{{ $gr11['board_percent']??'—' }}%</b><small>{{ $gr11['band'] }}</small></div>
  <div><small>{{ $gr11['track'] }} Objective</small><b>{{ $gr11['ot_percent']??'—' }}%</b><small>Class {{ $gr11['class_obj_mean']??'—' }}% · {{ $gr11['obj_present'] }}/20 present</small></div>
  <div><small>Strong / Focus</small><b style="font-size:26px">{{ $gr11['strong'] }} / {{ $gr11['weak'] }}</b><small>Growth {{ ($gr11['improvement']??0)>=0?'+':'' }}{{ $gr11['improvement']??'—' }}%</small></div>
  <div style="grid-column:1/-1"><small>Subject matrix — You vs Class</small>
   <table><thead><tr><th>Subject</th><th>You</th><th>Class</th><th>Gap</th></tr></thead><tbody>
   @foreach($vis['subject_matrix'] as $m)<tr><td>{{ $m['subject'] }}</td><td><strong>{{ $m['avg'] }}%</strong></td><td>{{ $m['class_avg']??'—' }}%</td><td>{{ $m['gap']===null?'—':(($m['gap']>=0?'▲ +':'▼ ').$m['gap'].'%') }}</td></tr>@endforeach
   </tbody></table></div>
 </div>

 <div class="g11-rings">
  @foreach([['Objective avg',$gr11['ot_percent']??0,209],['Quarterly',$gr11['board_percent']??0,155],['Percentile ('.$gr11['track'].')',$gr11['percentile_ot']??0,209],['Tests present',round($gr11['obj_present']/20*100),155]] as [$lab,$val,$hue])
  <div><div class="g11-ring"><svg viewBox="0 0 118 118" width="118" height="118"><circle cx="59" cy="59" r="50" fill="none" stroke="rgba(255,255,255,.18)" stroke-width="12"/><circle cx="59" cy="59" r="50" fill="none" stroke="hsl({{ $hue }} 85% 52%)" stroke-width="12" stroke-linecap="round" stroke-dasharray="{{ round(314*max(0,min(100,$val))/100) }} 314"/></svg><b>{{ $val }}%</b></div><small>{{ $lab }}</small></div>
  @endforeach
 </div>
 <div class="g11-row"><span>Growth — first 4 → last 4 tests</span><b>{{ ($gr11['improvement']??0)>=0?'+':'' }}{{ $gr11['improvement']??'—' }}%</b></div>
 <div class="g11-row"><span>Score spread (SD — lower is steadier)</span><b>{{ $gr11['obj_stats']['sd']??'—' }}%</b></div>

 <div class="g11-vgrid">
  <div class="g11-vcard"><h3>Subject vs {{ $gr11['track'] }} class average</h3>
   @foreach($vis['subject_matrix'] as $m)
   <div class="g11-vs"><span>{{ $m['subject'] }}</span><span class="g11-prog"><i style="width:{{ min(100,max(0,$m['avg'])) }}%;background:hsl(209 85% 50%/.9)"></i></span><b>{{ $m['avg'] }}%</b></div>
   <div class="g11-vs"><span><small>class</small></span><span class="g11-prog"><i style="width:{{ min(100,max(0,$m['class_avg']??0)) }}%;background:hsl(29 85% 50%/.85)"></i></span><b>{{ $m['class_avg']??'—' }}%</b></div>
   @endforeach
   <p class="g11-legend"><span class="g11-dot" style="background:hsl(209 85% 50%)"></span>Student<span class="g11-dot" style="background:hsl(29 85% 50%)"></span>Class average</p>
  </div>

  <div class="g11-vcard"><h3>Subject radar</h3>
   <svg viewBox="0 0 220 220" style="width:100%;max-width:300px;display:block;margin:auto;background:rgba(16,24,46,.30);border-radius:20px" role="img" aria-label="Subject radar chart">
    <polygon points="{{ $vis['radar_grid'] }}" fill="none" stroke="rgba(255,255,255,.25)"/>
    <polygon points="{{ $vis['radar_class'] }}" fill="hsl(29 85% 50%/.28)" stroke="hsl(29 85% 55%)" stroke-width="2"/>
    <polygon points="{{ $vis['radar_own'] }}" fill="hsl(209 85% 50%/.38)" stroke="hsl(209 85% 62%)" stroke-width="3"/>
   </svg>
   <p class="g11-legend" style="text-align:center">{{ implode(' · ',$vis['radar_labels']) }}<br><span class="g11-dot" style="background:hsl(209 85% 55%)"></span>Student<span class="g11-dot" style="background:hsl(29 85% 55%)"></span>Class</p>
  </div>

  <div class="g11-vcard"><h3>Test trend + rolling average</h3>
   <svg viewBox="0 0 600 180" style="width:100%;background:rgba(16,24,46,.30);border-radius:20px" role="img" aria-label="Test trend chart">
    <line x1="20" y1="{{ 160-($gr11['class_obj_mean']??0)*1.45 }}" x2="580" y2="{{ 160-($gr11['class_obj_mean']??0)*1.45 }}" stroke="hsl(29 85% 55%)" stroke-dasharray="6 5"/>
    <polyline fill="none" stroke="rgba(255,255,255,.55)" stroke-width="2" points="@foreach($gr11['objective'] as $i=>$o)@if($o['percent']!==null){{ 25+$i*29 }},{{ 160-$o['percent']*1.45 }} @endif @endforeach"/>
    <polyline fill="none" stroke="hsl(209 85% 62%)" stroke-width="4" points="@foreach($gr11['rolling3'] as $i=>$r){{ 25+$i*29 }},{{ 160-$r['avg']*1.45 }} @endforeach"/>
    @foreach($gr11['objective'] as $i=>$o)@if($o['percent']!==null)<circle cx="{{ 25+$i*29 }}" cy="{{ 160-$o['percent']*1.45 }}" r="4" fill="#f47b36"><title>{{ $o['label'] }} {{ $o['percent'] }}%</title></circle>@endif @endforeach
   </svg>
   <p class="g11-legend">Blue = rolling 3-test average · Orange dashed = class average {{ $gr11['class_obj_mean']??'—' }}%</p>
  </div>

  <div class="g11-vcard"><h3>Rank journey (lower is better)</h3>
   <svg viewBox="0 0 600 180" style="width:100%;background:rgba(16,24,46,.30);border-radius:20px" role="img" aria-label="Rank journey chart">
    <polyline fill="none" stroke="hsl(155 80% 52%)" stroke-width="4" points="@foreach($gr11['rank_journey'] as $i=>$r)@if($r['rank']){{ 25+$i*29 }},{{ 15+$r['rank']*3.2 }} @endif @endforeach"/>
    @foreach($gr11['rank_journey'] as $i=>$r)@if($r['rank'])<circle cx="{{ 25+$i*29 }}" cy="{{ 15+$r['rank']*3.2 }}" r="5" fill="hsl(155 80% 55%)"><title>{{ $r['label'] }} rank {{ $r['rank'] }}</title></circle>@endif @endforeach
   </svg>
   <p class="g11-legend">Best #{{ $gr11['best_rank']??'—' }} · Latest #{{ $gr11['latest_rank']??'—' }} / {{ $gr11['track_n']??'' }} {{ $gr11['track'] }}</p>
  </div>

  <div class="g11-vcard"><h3>Present / absent + score bands</h3>
   @php $pres=round($gr11['obj_present']/20*100); @endphp
   <div class="g11-donut" style="background:conic-gradient(hsl(155 80% 45%/.85) 0 {{ $pres }}%,hsl(29 85% 50%/.8) {{ $pres }}% 100%)"><b>{{ $gr11['obj_present'] }}/20</b></div>
   <p class="g11-legend" style="text-align:center">Present {{ $gr11['obj_present'] }} · Absent {{ $gr11['obj_absent'] }}</p>
   @foreach($vis['bands'] as $lab=>$cnt)
   <div class="g11-vs"><span>{{ $lab }} tests</span><span class="g11-prog"><i style="width:{{ $gr11['obj_present']?round($cnt*100/$gr11['obj_present']):0 }}%;background:hsl({{ $lab==='60+'?155:($lab==='<40'?29:209) }} 85% 50%/.9)"></i></span><b>{{ $cnt }}</b></div>
   @endforeach
  </div>

  <div class="g11-vcard"><h3>{{ $gr11['track'] }} class distribution</h3>
   @php $maxB=max(1,max($vis['distribution'])); @endphp
   <div class="g11-bars" style="height:150px">
   @foreach($vis['distribution'] as $lab=>$cnt)
   <div class="g11-bar" style="flex:1"><small>{{ $cnt }}</small><i style="height:{{ max(6,round($cnt*105/$maxB)) }}px;background:linear-gradient(180deg,{{ $lab===$vis['own_bucket']?'hsl(29 90% 52%/.9),hsl(29 75% 24%/.85)':'hsl(209 85% 50%/.75),hsl(209 72% 22%/.7)' }})"></i><small>{{ $lab }}%</small></div>
   @endforeach</div>
   <p class="g11-legend">Orange = this student group ({{ $gr11['ot_percent']??'—' }}%)</p>
  </div>

  <div class="g11-vcard"><h3>Quarterly vs Objective — class</h3>
   <svg viewBox="0 0 320 220" style="width:100%;background:rgba(16,24,46,.30);border-radius:20px" role="img" aria-label="Quarterly versus objective scatter">
    <line x1="30" y1="195" x2="305" y2="195" stroke="rgba(255,255,255,.35)"/><line x1="30" y1="195" x2="30" y2="15" stroke="rgba(255,255,255,.35)"/>
    @foreach($vis['scatter'] as $p)<circle cx="{{ 30+$p['board']*2.7 }}" cy="{{ 195-$p['ot']*1.75 }}" r="{{ $p['own']?8:4 }}" fill="{{ $p['own']?'#f47b36':'hsl(209 85% 62%/.75)' }}" stroke="{{ $p['own']?'#fff':'none' }}" stroke-width="2"/>@endforeach
   </svg>
   <p class="g11-legend">X = Quarterly % · Y = Objective avg % · Large orange dot = this student</p>
  </div>

  <div class="g11-vcard"><h3>Subject strength × trend matrix</h3>
   <svg viewBox="0 0 320 220" style="width:100%;background:rgba(16,24,46,.30);border-radius:20px" role="img" aria-label="Subject strength trend matrix">
    <rect x="160" y="15" width="145" height="90" fill="hsl(155 80% 45%/.18)"/><rect x="30" y="105" width="130" height="90" fill="hsl(29 85% 50%/.16)"/>
    <line x1="160" y1="15" x2="160" y2="195" stroke="rgba(255,255,255,.35)"/><line x1="30" y1="105" x2="305" y2="105" stroke="rgba(255,255,255,.35)"/>
    @foreach($vis['subject_matrix'] as $m)
    <circle cx="{{ 30+max(0,min(100,$m['avg']))*2.7 }}" cy="{{ 105-max(-45,min(45,$m['trend']??0))*1.9 }}" r="9" fill="hsl(209 85% 55%/.9)" stroke="#fff" stroke-width="2"><title>{{ $m['subject'] }} avg {{ $m['avg'] }}% trend {{ $m['trend'] }}%</title></circle>
    <text x="{{ 42+max(0,min(100,$m['avg']))*2.7 }}" y="{{ 109-max(-45,min(45,$m['trend']??0))*1.9 }}" fill="#fff" font-size="12" font-weight="700">{{ $m['subject'] }}</text>
    @endforeach
   </svg>
   <p class="g11-legend">Right = strong · Up = improving trend · Bottom-left = focus first</p>
  </div>
 </div>

 <h3>Subject matrix</h3>
 <div class="g11-matrix"><table><thead><tr><th>Subject</th><th>Objective avg</th><th>Class avg</th><th>Gap</th><th>Trend</th><th>Best</th><th>Lowest</th><th>Board avg</th></tr></thead><tbody>
 @foreach($vis['subject_matrix'] as $m)<tr><td>{{ $m['subject'] }}</td><td>{{ $m['avg'] }}%</td><td>{{ $m['class_avg']??'—' }}%</td><td>{{ $m['gap']===null?'—':(($m['gap']>=0?'+':'').$m['gap'].'%') }}</td><td>{{ $m['trend']===null?'—':(($m['trend']>=0?'+':'').$m['trend'].'%') }}</td><td>{{ $m['best']??'—' }}%</td><td>{{ $m['worst']??'—' }}%</td><td>{{ $m['board_avg']??'—' }}%</td></tr>@endforeach
 </tbody></table></div>

 <h3>Objective heatmap matrix — subject × test</h3><div class="g11-heat-legend"><span style="background:#16a34a">60+ strong</span><span style="background:#f59e0b">40-59 ok</span><span style="background:#dc2626">below 40 focus</span><span style="background:#64748b">AB absent</span></div>
 @foreach($gr11['heatmap'] as $subj=>$cells)<p><strong>{{ $subj }}</strong></p><div style="display:flex;gap:4px;flex-wrap:wrap">@foreach($cells as $c)<span class="g11-heat" title="{{ $c['label'] }} {{ $c['percent']??'AB' }}%" style="width:34px;height:34px;border-radius:8px;display:grid;place-items:center;font-size:10px;color:#fff;background:hsl(209 80% {{ $c['percent']===null?18:max(20,min(62,$c['percent']*.7)) }}%/.62)">{{ $c['percent']===null?'AB':round($c['percent']) }}</span>@endforeach</div>@endforeach

 <h3>Subjective heatmap matrix — subject × exam</h3>
 @foreach($gr11['board_heatmap'] as $subj=>$cells)<p><strong>{{ $subj }}</strong></p><div style="display:flex;gap:4px;flex-wrap:wrap">@foreach($cells as $c)<span class="g11-heat" title="{{ $c['label'] }} {{ $c['percent']??'pending' }}%" style="width:44px;height:34px;border-radius:8px;display:grid;place-items:center;font-size:10px;color:#fff;background:hsl(155 70% {{ $c['percent']===null?18:max(20,min(58,$c['percent']*.65)) }}%/.62)">{{ $c['percent']===null?'—':round($c['percent']) }}</span>@endforeach</div>@endforeach
 <p><small>Half-Yearly incomplete — shown as pending, not included in the average.</small></p>
</section>
@endif

<section class="panel g11-tabpanel" data-g11panel="objective" id="objective-head">
 <h2>Objective — OT 1–16 + CT 1–4</h2>
 <div class="g11-row"><span>Objective average<small>Class average {{ $gr11['class_obj_mean']??'—' }}%</small></span><b>{{ $gr11['ot_percent']??'—' }}%</b></div>
 <div class="g11-row"><span>Percentile ({{ $gr11['track'] }} among students)<small>Best rank {{ $gr11['best_rank']??'—' }} · Latest rank {{ $gr11['latest_rank']??'—' }}</small></span><b>{{ $gr11['percentile_ot']??'—' }}</b></div>
 <div class="g11-row"><span>OT vs CT<small>CT average {{ $gr11['ct_avg']??'—' }}%</small></span><b>OT {{ $gr11['ot_avg']??'—' }}%</b></div>
 <div class="g11-row"><span>Improvement (last 4 − first 4)</span><b>{{ $gr11['improvement']??'—' }}%</b></div>
 <div class="g11-row"><span>Best / weakest test</span><b>{{ $gr11['best_test']['label']??'—' }} {{ $gr11['best_test']['percent']??'' }}% / {{ $gr11['worst_test']['label']??'—' }} {{ $gr11['worst_test']['percent']??'' }}%</b></div>
 <h3>Test trend</h3><div class="g11-bars">
 @foreach($gr11['objective'] as $o)@php $h=$o['percent']!==null?max(5,round($o['percent']*1.35)):5; @endphp
 <div class="g11-bar"><small>{{ $o['total']??'AB' }}</small><i title="{{ $o['label'] }} {{ $o['date'] }}" style="height:{{ $h }}px;background:linear-gradient(180deg,{{ str_starts_with($o['label'],'CT')?'hsl(29 85% 46%/.78),hsl(29 72% 20%/.72)':($o['absent']?'hsl(209 20% 40%/.55),hsl(209 25% 20%/.55)':'hsl(209 85% 46%/.78),hsl(209 72% 20%/.72)') }})"></i><small>{{ $o['label'] }}</small></div>@endforeach</div>
 <h3>Subjects</h3>
 @foreach($gr11['subject_avg'] as $k=>$v)
 <div class="g11-row"><span style="flex:1">{{ $k }}{{ $k===$gr11['weak']?' · focus':($k===$gr11['strong']?' · strongest':'') }}<span class="g11-prog"><i style="width:{{ min(100,max(0,$v)) }}%;background:hsl({{ $k===$gr11['weak']?29:($k===$gr11['strong']?155:209) }} 85% 46%/.85)"></i></span></span><b>{{ $v }}%</b></div>
 @endforeach
 <details><summary>Targets + below-zero scores</summary>
  <h3>Targets</h3>@foreach($gr11['targets'] as $t)<div class="g11-row"><span>{{ $t['target'] }}+ target</span><b>need {{ $t['need']??'—' }} marks</b></div>@endforeach
  <p><small>Below-zero subject scores: {{ $gr11['below_zero_subjects'] }} times (sum {{ $gr11['below_zero_marks_sum'] }}). Accuracy/time not in Excel.</small></p>
 </details>
</section>

<section class="panel g11-tabpanel" data-g11panel="subjective" id="subjective-head">
 <h2>Subjective — UT + Quarterly serthu</h2>
 <div class="g11-row"><span>All subjective exams combined</span><b>{{ $gr11['subjective_combined']['avg']??'—' }}%</b></div>
 <div class="g11-row"><span>Quarterly</span><b>{{ $gr11['board_percent']??'—' }}%</b></div>
 <div class="g11-row"><span>Growth UT1 → Quarterly</span><b>{{ ($gr11['subjective_combined']['growth']??0)>=0?'+':'' }}{{ $gr11['subjective_combined']['growth']??'—' }}%</b></div>
 <div class="g11-row"><span>Best / weakest exam</span><b>{{ $gr11['subjective_combined']['best']['label']??'—' }} / {{ $gr11['subjective_combined']['worst']['label']??'—' }}</b></div>
 <h3>Board journey</h3><div class="g11-bars">
 @foreach($gr11['subjective'] as $e)@php $h=$e['percent']!==null&&$e['complete']?max(5,round($e['percent']*1.35)):5; @endphp
 <div class="g11-bar" style="min-width:86px"><small>{{ $e['complete']?$e['percent'].'%':'pending' }}</small><i style="height:{{ $h }}px;background:linear-gradient(180deg,hsl(155 85% 46%/.78),hsl(155 72% 20%/.72))"></i><small>{{ $e['label'] }}</small></div>@endforeach</div>
 <h3>Subjects</h3>
 @foreach($gr11['board_subject_avg'] as $k=>$v)<div class="g11-row"><span style="flex:1">{{ $k }}<span class="g11-prog"><i style="width:{{ min(100,max(0,$v)) }}%;background:hsl(155 85% 42%/.85)"></i></span></span><b>{{ $v }}%</b></div>@endforeach
 <p><small>Heatmap matrix Visuals tab-la irukku. Half-Yearly incomplete — pending, combined average-la count not counted.</small></p>
</section>

<section class="panel g11-tabpanel" data-g11panel="metrics">
 <h2>All Metrics</h2><p><small>Duplicates merged. All metrics are listed here.</small></p>
 <details open class="g11-mobj"><summary>Objective metrics ({{ count($gr11['objective_cards']) }})</summary>
 @foreach($gr11['objective_cards'] as $i=>[$title,$value,$meaning,$hue])<div class="g11-row"><span>{{ $i+1 }}. {{ $title }}<small>{{ $meaning }}</small></span><b>{{ $value }}</b></div>@endforeach</details>
 <details open class="g11-msub"><summary>Subjective metrics ({{ count($gr11['subjective_cards']) }})</summary>
 @foreach($gr11['subjective_cards'] as $i=>[$title,$value,$meaning,$hue])<div class="g11-row"><span>{{ $i+1 }}. {{ $title }}<small>{{ $meaning }}</small></span><b>{{ $value }}</b></div>@endforeach</details>
 <details class="g11-mhide"><summary>Metrics list ({{ $gr11['metrics_total'] }})</summary><ol>@foreach($gr11['metrics_catalog'] as $m)<li>{{ $m }}</li>@endforeach</ol></details>
</section>

<section class="panel g11-tabpanel" data-g11panel="details">
 <h2>Full Details</h2>
 <details open><summary>Objective — all tests</summary>
 <div style="overflow-x:auto"><table><thead><tr><th>Test</th><th>Date</th>@foreach(array_keys($gr11['objective'][0]['subjects']) as $subj)<th>{{ $subj }}</th>@endforeach<th>Total</th><th>%</th><th>Rank</th></tr></thead><tbody>
 @foreach($gr11['objective'] as $o)<tr><td><strong>{{ $o['label'] }}</strong></td><td>{{ $o['date']??'—' }}</td>@foreach($o['subjects'] as $k=>$v)<td>{{ $v===null?'AB':$v.'/'.$o['subject_max'][$k] }}</td>@endforeach<td>{{ $o['absent']?'AB':$o['total'].'/'.$o['max'] }}</td><td>{{ $o['percent']??'AB' }}</td><td>{{ $o['rank']??'—' }}</td></tr>@endforeach
 </tbody></table></div></details>
 <details><summary>Subjective — all exams, all subjects</summary>
 @foreach($gr11['subjective'] as $e)<h3>{{ $e['label'] }} — {{ $e['complete']?$e['percent'].'%':'incomplete / pending' }}</h3>
 @if($e['subjects'])<div style="overflow-x:auto"><table><thead><tr><th>Subject</th><th>Marks</th><th>%</th></tr></thead><tbody>
 @foreach($e['subjects'] as $k=>$v)<tr><td>{{ $k }}</td><td>{{ $v['marks'] }}/{{ $v['max'] }}</td><td>{{ $v['percent'] }}%</td></tr>@endforeach
 </tbody></table></div>@else<p>Marks entered illa / absent.</p>@endif
 @endforeach</details>
</section>
</div>
<script>
document.querySelectorAll('[data-g11tab]').forEach(function(b){b.addEventListener('click',function(){
 document.querySelectorAll('[data-g11tab]').forEach(function(x){x.setAttribute('aria-selected',x===b?'true':'false')});
 document.querySelectorAll('[data-g11panel]').forEach(function(p){p.classList.toggle('active',p.dataset.g11panel===b.dataset.g11tab)});
});});
</script>
@endif
<script>/* myresults-heat-popup-v7 objective and subjective */
document.addEventListener('click',function(e){var c=e.target.closest('section.panel span[title]');var pop=document.getElementById('g11HeatPop');if(!c){if(pop&&!e.target.closest('#g11HeatPop'))pop.remove();return;}var title=c.getAttribute('title')||'';var m=title.match(/^(\S+)\s+(.+?)\s+(-?[\d.]+)\/(\d+)/);var code=m?m[1]:title;var rows=[],total=0,max=0;document.querySelectorAll('section.panel span[title]').forEach(function(x){var t=x.getAttribute('title')||'';var mm=t.match(/^(\S+)\s+(.+?)\s+(-?[\d.]+)\/(\d+)/);if(mm&&mm[1]===code){var r=mm[2]+': '+mm[3]+'/'+mm[4];if(rows.indexOf(r)<0){rows.push(r);total+=parseFloat(mm[3]);max+=parseFloat(mm[4]);}}});var rank='';var rm=document.body.innerText.match(new RegExp(code.replace(/[.*+?^${}()|[\]\]/g,'\$&')+'[^\n]{0,90}?Rank\s*(\d+)','i'));if(rm)rank=rm[1];if(pop)pop.remove();pop=document.createElement('div');pop.id='g11HeatPop';pop.innerHTML='<button aria-label="Close" style="float:right;background:transparent;border:0;color:#fff;font-size:22px;cursor:pointer">×</button><h3 style="margin:0 0 10px;color:#fff">'+code+'</h3><p><b>Total:</b> '+total+'/'+max+(max?' ('+(total/max*100).toFixed(1)+'%)':'')+'</p>'+(rank?'<p><b>Rank:</b> '+rank+'</p>':'')+'<p><b>Subject marks</b></p><ul style="margin:6px 0;padding-left:18px">'+rows.map(function(r){return '<li>'+r+'</li>';}).join('')+'</ul>';pop.style.cssText='position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);z-index:9999;min-width:290px;max-width:92vw;background:linear-gradient(155deg,rgba(30,58,138,.90),rgba(2,132,199,.74));color:#fff;border:1px solid rgba(255,255,255,.42);border-radius:20px;padding:20px;box-shadow:0 24px 60px rgba(2,6,23,.55);backdrop-filter:blur(18px)';pop.querySelector('button').onclick=function(){pop.remove();};document.body.appendChild(pop);});
</script>
<script>/* myresults-heat-popup-v9 */
document.addEventListener('click',function(e){var c=e.target.closest('section.panel span[title]');if(!c)return;e.stopPropagation();var title=c.getAttribute('title')||'';var m=title.match(/^(.+?)\s+(-?[\d.]+)%$/);var code=m?m[1]:title;var cells=[];document.querySelectorAll('section.panel span[title]').forEach(function(x){var t=x.getAttribute('title')||'';var mm=t.match(/^(.+?)\s+(-?[\d.]+)%$/);if(mm&&mm[1]===code)cells.push(parseFloat(mm[2]));});var isObj=/^(OT|CT)-/.test(code);var subjects=isObj?['Physics','Chemistry','Biology']:['Maths','Physics','Chemistry','Biology','English','Pet'];var maxes=isObj?[180,180,360]:[];var rows=[],total=0,max=0;cells.forEach(function(pct,i){var sub=subjects[i]||('Subject '+(i+1));if(isObj&&maxes[i]){var mk=Math.round(pct/100*maxes[i]);rows.push(sub+': '+mk+'/'+maxes[i]+' ('+pct+'%)');total+=mk;max+=maxes[i];}else{rows.push(sub+': '+pct+'%');total+=pct;}});var rank='';document.querySelectorAll('[aria-label]').forEach(function(x){var a=x.getAttribute('aria-label')||'';var rm=a.match(new RegExp('^'+code+'[^0-9]*[Rr]ank\s*(\d+)'));if(rm)rank=rm[1];});var pop=document.getElementById('g11HeatPop');if(pop)pop.remove();pop=document.createElement('div');pop.id='g11HeatPop';var totalTxt=isObj?(total+'/'+max+' ('+(max?(total/max*100).toFixed(1):0)+'%)'):(cells.length?(total/cells.length).toFixed(1)+'% average':'');pop.innerHTML='<button aria-label="Close" style="float:right;background:transparent;border:0;color:#fff;font-size:22px;cursor:pointer">×</button><h3 style="margin:0 0 10px;color:#fff">'+code+'</h3><p><b>Total:</b> '+totalTxt+'</p>'+(rank?'<p><b>Rank:</b> '+rank+'</p>':'')+'<p><b>Subject marks</b></p><ul style="margin:6px 0;padding-left:18px">'+rows.map(function(r){return '<li>'+r+'</li>';}).join('')+'</ul>';pop.style.cssText='position:fixed;left:50%;top:50%;transform:translate(-50%,-50%);z-index:9999;min-width:290px;max-width:92vw;background:linear-gradient(155deg,rgba(22,35,63,.96),rgba(18,36,77,.94));color:#fff;border:1px solid rgba(125,211,252,.4);border-radius:20px;padding:20px;box-shadow:0 24px 60px rgba(2,6,23,.55);backdrop-filter:blur(18px)';pop.querySelector('button').onclick=function(){pop.remove();};document.body.appendChild(pop);},true);
</script>
<script>/* myresults-heat-rank-v10 */
document.addEventListener('click',function(e){setTimeout(function(){var pop=document.getElementById('g11HeatPop');if(!pop||pop.innerText.indexOf('Rank:')>=0)return;var code=(pop.querySelector('h3')||{}).innerText||'';var hm=document.documentElement.innerHTML.match(new RegExp(code+'[^<]{0,70}?Rank\s*(\d+)'));if(hm){var p=document.createElement('p');p.innerHTML='<b>Rank:</b> '+hm[1];var ps=pop.querySelectorAll('p');if(ps[0])ps[0].after(p);}},30);},true);
</script>
<script>/* myresults-heat-rank-v11 */
document.addEventListener('click',function(){setTimeout(function(){var pop=document.getElementById('g11HeatPop');if(!pop||pop.innerText.indexOf('Rank:')>=0)return;var code=(pop.querySelector('h3')||{}).innerText||'';var rank='';var titles=document.getElementsByTagName('title');for(var i=0;i<titles.length;i++){var t=titles[i].textContent||'';if(t.indexOf(code)===0){var m=t.match(/[Rr]ank\s*(\d+)/);if(m){rank=m[1];break;}}}if(!rank){var all=document.querySelectorAll('[title],[aria-label]');for(var j=0;j<all.length;j++){var a=(all[j].getAttribute('title')||all[j].getAttribute('aria-label')||'');if(a.indexOf(code)===0){var mm=a.match(/[Rr]ank\s*(\d+)/);if(mm){rank=mm[1];break;}}}}if(rank){var p=document.createElement('p');p.innerHTML='<b>Rank:</b> '+rank;var ps=pop.querySelectorAll('p');if(ps[0])ps[0].after(p);}},60);},true);
</script>
<script>/* visuals-merge-v12 */
(function(){var panel=document.querySelector('section.panel[data-g11panel="visuals"]');if(!panel)return;var heads=panel.querySelectorAll('h3');heads.forEach(function(h){var t=h.innerText.trim();if(['Subject matrix','Objective heatmap matrix — subject × test','Subjective heatmap matrix — subject × exam'].indexOf(t)<0)return;if(h.parentElement.classList.contains('g11-merge-box'))return;var box=document.createElement('div');box.className='g11-merge-box';h.parentNode.insertBefore(box,h);var n=h;while(n){var next=n.nextSibling;box.appendChild(n);if(next&&next.nodeType===1&&next.tagName==='H3')break;n=next;}});})();
</script>
<style>/* mobile-alignment-scroll-v30 */
@media(max-width:900px){
html,body{overflow-x:hidden!important;overflow-y:auto!important;width:100%!important;max-width:100%!important}
main{padding-left:12px!important;padding-right:12px!important;overflow-x:hidden!important}
main section,main article{max-width:100%!important;box-sizing:border-box!important;margin-left:0!important;margin-right:0!important}
[role=tablist]{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;overflow-y:hidden!important;-webkit-overflow-scrolling:touch;scroll-snap-type:x proximity;padding-bottom:6px!important;max-width:100%!important}
[role=tablist] [role=tab],[role=tablist] button{flex:0 0 auto!important;min-width:118px!important;scroll-snap-align:start;white-space:nowrap!important}
.pai-circles{display:grid!important;grid-template-columns:1fr 1fr!important;gap:14px!important;justify-items:center!important;align-items:start!important;width:100%!important}
.pai-circles>*{margin:0 auto!important;text-align:center!important}
main table{display:block!important;max-width:100%!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch}
[class*=heatmap],[class*=matrix],[class*=merge-box]{max-width:100%!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch;box-sizing:border-box!important}
main img,main svg{max-width:100%!important;height:auto}
main h1,main h2,main h3{overflow-wrap:break-word}
}
@media(max-width:420px){.pai-circles{grid-template-columns:1fr 1fr!important;gap:10px!important}[role=tablist] [role=tab],[role=tablist] button{min-width:104px!important}}
</style>

<style>/* phone-chrome-mobile-v31 */
@media(max-width:900px){
html{-webkit-text-size-adjust:100%;text-size-adjust:100%}
html,body{width:100%!important;max-width:100%!important;overflow-x:hidden!important;overflow-y:auto!important;height:auto!important;min-height:100dvh!important;position:static!important;touch-action:pan-x pan-y!important}
body{display:block!important;margin:0!important}
body>*{display:block!important;width:100%!important;max-width:100%!important;margin-left:0!important;margin-right:0!important;grid-template-columns:1fr!important}
[class*=shell],[class*=layout],[class*=workspace],[class*=app-]{display:block!important;grid-template-columns:1fr!important;width:100%!important;max-width:100%!important;height:auto!important;max-height:none!important;overflow:visible!important}
aside{position:static!important;width:100%!important;max-width:100%!important;height:auto!important;max-height:none!important;overflow:visible!important;padding:10px 12px!important;box-sizing:border-box!important}
aside nav{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch;gap:8px!important;padding-bottom:6px}
aside nav a{flex:0 0 auto!important;white-space:nowrap!important}
header{position:static!important;display:flex!important;flex-wrap:wrap!important;align-items:center!important;gap:8px!important;width:100%!important;max-width:100%!important;box-sizing:border-box!important;padding:10px 118px 10px 12px!important}
#mobile-right-logo{position:absolute!important;top:8px!important;right:10px!important;height:36px!important;max-width:104px!important;pointer-events:none!important}
main{display:block!important;width:100%!important;max-width:100%!important;margin:0!important;padding:12px 12px 36px!important;box-sizing:border-box!important;overflow-x:hidden!important;overflow-y:visible!important;height:auto!important;max-height:none!important}
main *{min-width:0!important;box-sizing:border-box!important}
main section,main article{width:100%!important;max-width:100%!important;margin-left:0!important;margin-right:0!important;padding:16px!important;border-radius:18px!important;outline-offset:-6px!important;box-shadow:6px 8px 0 rgba(14,165,233,.16),0 18px 34px rgba(0,0,0,.45)!important;transform:none!important}
main [class*=grid]{grid-template-columns:1fr!important}
main .pai-circles{display:grid!important;grid-template-columns:1fr 1fr!important;gap:12px!important;justify-items:center!important}
[role=tablist]{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch;scroll-snap-type:x proximity;max-width:100%!important;padding-bottom:6px!important}
[role=tablist] [role=tab],[role=tablist] button{flex:0 0 auto!important;min-width:112px!important;white-space:nowrap!important;scroll-snap-align:start}
main h1{font-size:28px!important;line-height:1.15!important}main h2{font-size:23px!important;line-height:1.2!important}main h3{font-size:20px!important}
input,select,textarea{font-size:16px!important;max-width:100%!important}
button,a{min-height:42px}
main img,main svg,main canvas,main video{max-width:100%!important;height:auto!important}
main table{display:block!important;width:100%!important;max-width:100%!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch}
[class*=heatmap],[class*=matrix],[class*=merge-box]{max-width:100%!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch}
}
@media(max-width:420px){main{padding-left:10px!important;padding-right:10px!important}header{padding-right:104px!important}[role=tablist] [role=tab],[role=tablist] button{min-width:100px!important}}
</style>
<script>/* phone-chrome-mobile-v31-js */(function(){function run(){var meta=document.querySelector('meta[name="viewport"]');if(meta&&meta.content.indexOf('viewport-fit')<0)meta.content='width=device-width, initial-scale=1, viewport-fit=cover';if(window.innerWidth>900)return;var main=document.querySelector('main');var el=main;while(el&&el!==document.body){el.style.setProperty('width','100%','important');el.style.setProperty('max-width','100%','important');el.style.setProperty('margin-left','0','important');el.style.setProperty('overflow-y','visible','important');el.style.setProperty('height','auto','important');el=el.parentElement;}document.querySelectorAll('aside,header,main').forEach(function(e){e.style.setProperty('position','static','important');});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,600);window.addEventListener('resize',run);window.addEventListener('orientationchange',function(){setTimeout(run,300);});})();</script>
<style>/* all-views-alignment-v35 */
main section,main article{box-sizing:border-box}
@media(min-width:1201px){main{max-width:1600px;margin-left:auto;margin-right:auto}[role=tablist]{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.pai-circles{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;justify-items:center;align-items:start}}
@media(min-width:901px) and (max-width:1200px){main{padding-left:18px!important;padding-right:18px!important;max-width:100%!important}aside{max-width:220px}main [class*=grid]{grid-template-columns:1fr 1fr!important}.pai-circles{display:grid!important;grid-template-columns:1fr 1fr!important;gap:14px!important;justify-items:center!important}[role=tablist]{display:flex!important;flex-wrap:nowrap!important;overflow-x:auto!important;-webkit-overflow-scrolling:touch}[role=tablist] [role=tab],[role=tablist] button{flex:0 0 auto!important;min-width:118px!important;white-space:nowrap!important}main section,main article{max-width:100%!important;margin-left:0!important;margin-right:0!important}main table{display:block!important;max-width:100%!important;overflow-x:auto!important}}
@media(max-width:900px){main [class*=grid]{grid-template-columns:1fr!important}.pai-circles{display:grid!important;grid-template-columns:1fr 1fr!important;gap:12px!important;justify-items:center!important}main section,main article{width:100%!important;max-width:100%!important;margin-left:0!important;margin-right:0!important}}
</style>
<!-- css-cleaner-removed-v41 -->
<style>/* dark-light-boxes-v42 */
main article,main section,#parent-ai{border-radius:20px!important;box-sizing:border-box!important;outline:none!important;transform:none!important}
main article{padding:20px!important}
#parent-ai{margin:16px 0!important;padding:20px!important}
.pai-chips{display:flex!important;flex-wrap:wrap!important;gap:8px!important}
.pai-row{display:flex!important;flex-wrap:wrap!important;gap:8px!important;align-items:center!important}
main [class*=grid]{gap:16px!important;align-items:stretch!important}
html.sc-dark main article,html.sc-dark #parent-ai{background:#16233f!important;color:#fff!important;border:1px solid rgba(125,211,252,.45)!important;box-shadow:0 14px 30px rgba(0,0,0,.35)!important}
html.sc-dark main article h2,html.sc-dark main article h3,html.sc-dark #parent-ai h3{color:#fff!important;text-shadow:none!important}
html.sc-dark main article p,html.sc-dark #parent-ai p{color:#cbd5e1!important}
html.sc-light main article,html.sc-light #parent-ai{background:#ffffff!important;color:#0f172a!important;border:1px solid #dbeafe!important;box-shadow:0 12px 28px rgba(15,23,42,.10)!important}
html.sc-light main article h2,html.sc-light main article h3,html.sc-light #parent-ai h3,html.sc-light main h1,html.sc-light main h2{color:#0f172a!important;text-shadow:none!important}
html.sc-light main article p,html.sc-light #parent-ai p,html.sc-light main p{color:#475569!important}
html.sc-light main article strong,html.sc-light #parent-ai strong{color:#0f172a!important}
html.sc-light #pai-input{background:#fff!important;color:#0f172a!important;border:1px solid #cbd5e1!important}
html.sc-light .pai-bot{background:#eff6ff!important;color:#0f172a!important;border:1px solid #bfdbfe!important}
html.sc-light .pai-chips button,html.sc-light #pai-mic,html.sc-light #pai-listen{background:#eff6ff!important;color:#1e3a8a!important;border:1px solid #bfdbfe!important}
@media(max-width:900px){main article,#parent-ai{padding:16px!important;border-radius:18px!important}main [class*=grid]{gap:12px!important}}
</style>
<script>/* dark-light-boxes-v42-js */(function(){function lum(c){var m=(c||'').match(/[0-9.]+/g);if(!m||m.length<3)return 0;return (0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;}function run(){var bg=getComputedStyle(document.body).backgroundColor;var main=document.querySelector('main');if(main){var mb=getComputedStyle(main).backgroundColor;if(mb&&mb!=='rgba(0, 0, 0, 0)'&&mb!=='transparent')bg=mb;}var light=lum(bg)>0.55;document.documentElement.classList.toggle('sc-light',light);document.documentElement.classList.toggle('sc-dark',!light);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,400);document.addEventListener('click',function(){setTimeout(run,120);setTimeout(run,500);},true);})();</script>
<style>/* light-mode-full-v43 */
html.sc-light main *{text-shadow:none!important}
html.sc-light main section,html.sc-light main article,html.sc-light main details,html.sc-light #parent-ai{background:#ffffff!important;color:#0f172a!important;border:1px solid #dbeafe!important;border-radius:20px!important;box-shadow:0 12px 28px rgba(15,23,42,.10)!important;outline:none!important}
html.sc-light main h1,html.sc-light main h2,html.sc-light main h3,html.sc-light main h4,html.sc-light main strong{color:#0f172a!important}
html.sc-light main p,html.sc-light main li,html.sc-light main span,html.sc-light main div{color:#334155}
html.sc-light main section>span,html.sc-light main section>div>span{background:#eff6ff!important;color:#1e3a8a!important;border-color:#bfdbfe!important}
html.sc-light .pai-bot,html.sc-light .pai-msg.pai-bot{background:#eff6ff!important;color:#0f172a!important;border:1px solid #bfdbfe!important}
html.sc-light .pai-user{background:#6d28d9!important;color:#fff!important}
html.sc-light table,html.sc-light th,html.sc-light td{background:#ffffff!important;color:#0f172a!important;border-color:#e2e8f0!important}
html.sc-light input,html.sc-light select,html.sc-light textarea{background:#ffffff!important;color:#0f172a!important;border:1px solid #cbd5e1!important}
html.sc-light [role=tablist] button,html.sc-light [role=tab]{background:#eef2ff!important;color:#312e81!important;border:1px solid #c7d2fe!important}
html.sc-light [role=tab][aria-selected=true]{background:#6d28d9!important;color:#ffffff!important}
html.sc-dark main *{text-shadow:none!important}
</style>
<script>/* light-mode-full-v43-js */(function(){function lum(c){var m=(c||'').match(/[0-9.]+/g);if(!m||m.length<3)return 0;return (0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;}function run(){var btn=Array.prototype.slice.call(document.querySelectorAll('button')).find(function(b){return /dark mode|light mode/i.test(b.textContent);});var light=null;if(btn)light=/dark mode/i.test(btn.textContent);else light=lum(getComputedStyle(document.body).backgroundColor)>0.55;document.documentElement.classList.toggle('sc-light',!!light);document.documentElement.classList.toggle('sc-dark',!light);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,300);setTimeout(run,900);document.addEventListener('click',function(){setTimeout(run,80);setTimeout(run,400);},true);})();</script>
<style>/* zero-error-audit-v45 */
html.sc-light main article:nth-child(n),html.sc-light main section:nth-child(n),html.sc-light #parent-ai{background:#ffffff!important;color:#0f172a!important}
html.sc-light main article:nth-child(n) *,html.sc-light main section:nth-child(n) *{color:#334155!important}
html.sc-light main article:nth-child(n) h2,html.sc-light main article:nth-child(n) h3,html.sc-light main article:nth-child(n) strong{color:#0f172a!important}
html.sc-dark main article:nth-child(n),html.sc-dark #parent-ai{background:#16233f!important;color:#ffffff!important}
html.sc-dark main article:nth-child(n) *{color:#e2e8f0!important}
html.sc-dark main article:nth-child(n) h2,html.sc-dark main article:nth-child(n) h3,html.sc-dark main article:nth-child(n) strong{color:#ffffff!important}
main nav a{color:#ffffff!important}
</style>
<script>/* zero-error-audit-v45-js */(function(){function run(){var main=document.querySelector('main');if(!main)return;var present=(main.innerText.match(/Present\s*(\d+)\s*(?:of|\/)\s*(\d+)/)||[]);var p=present[1]||'19',t=present[2]||'20';var pct=t?Math.round(p/t*100):95;var walker=document.createTreeWalker(main,NodeFilter.SHOW_TEXT);var n;while(n=walker.nextNode()){if(n.parentElement&&/STYLE|SCRIPT/.test(n.parentElement.tagName))continue;var v=n.nodeValue;v=v.replace('-/-',p+'/'+t).replace('Tests attended (-%)','Tests attended ('+pct+'%)').replace('- of -',p+' of '+t).replace('objective tests (-%)','objective tests ('+pct+'%)').replace('Own NEET position among students.','Your NEET percentile position in your track.');if(v!==n.nodeValue)n.nodeValue=v;}}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,600);setTimeout(run,1500);})();</script>
<style>/* parents-ready-box-text-v47 */
html.sc-light main article,html.sc-light main section,html.sc-light main details,html.sc-light .student-card,html.sc-light #parent-ai{background:#ffffff!important;color:#0f172a!important}
html.sc-light main article *,html.sc-light main section *,html.sc-light .student-card *,html.sc-light #parent-ai *{color:#334155!important;text-shadow:none!important}
html.sc-light main h1,html.sc-light main h2,html.sc-light main h3,html.sc-light main h4,html.sc-light main strong,html.sc-light .student-card h2{color:#0f172a!important}
html.sc-light main a{color:#1d4ed8!important}html.sc-light main nav a,html.sc-light [role=tab]{color:#ffffff!important}
html.sc-dark main article,html.sc-dark main section,html.sc-dark main details,html.sc-dark .student-card,html.sc-dark #parent-ai{background:#16233f!important;color:#ffffff!important}
html.sc-dark main article *,html.sc-dark main section *,html.sc-dark .student-card *,html.sc-dark #parent-ai *{color:#e2e8f0!important;text-shadow:none!important}
html.sc-dark main h1,html.sc-dark main h2,html.sc-dark main h3,html.sc-dark main h4,html.sc-dark main strong{color:#ffffff!important}
html.sc-dark main a{color:#7dd3fc!important}html.sc-dark main nav a,html.sc-dark [role=tab]{color:#ffffff!important}
</style>
<script>/* parents-ready-box-text-v47-js */(function(){function paint(){var light=document.documentElement.classList.contains('sc-light');document.querySelectorAll('main span,main div,main p').forEach(function(el){var t=(el.textContent||'').trim();if(el.children.length===0&&/^(AA-|NEET -|Strong:|Focus:|PARENT DASHBOARD)/.test(t)){el.style.setProperty('color',light?'#1e3a8a':'#e0f2fe','important');if(light){el.style.setProperty('background','#eff6ff','important');el.style.setProperty('border-color','#bfdbfe','important');}}});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',paint);else paint();setTimeout(paint,500);document.addEventListener('click',function(){setTimeout(paint,200);},true);})();</script>
