<style>/* css-wrap-fix-v37 */
.entry-page {
    margin: 0;
    --ink: #221945;
    --muted: #635c79;
    --accent: #4d32bd;
    --line: #e1dced;
    background: #f7f5fb;
    color: var(--ink);
    font: 16px/1.55 system-ui, sans-serif;
}
.entry-page *, .entry-page *::before, .entry-page *::after { box-sizing: border-box; }
.entry-wrap { width: min(1200px, calc(100% - 48px)); margin-inline: auto; }
.entry-header { display: flex; align-items: center; justify-content: space-between; gap: .8rem; padding-block: .9rem; }
.entry-brand { display: inline-flex; align-items: center; gap: .75rem; color: inherit; font-size: 1.28rem; font-weight: 800; letter-spacing: -.035em; text-decoration: none; }
.entry-logo { width: 2.4rem; min-height: 2.4rem; background: #4d32bd; color: #fff; border-radius: 12px; display: grid; place-items: center; font-size: 1.05rem; letter-spacing: 0; }
.entry-link, .entry-button { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: .45rem .85rem; border-radius: 10px; font-weight: 700; }
.entry-link { color: var(--accent); text-underline-offset: 3px; }
.entry-button { background: color-mix(in srgb, #a9ddff 82%, transparent); color: #101a3a; text-decoration: none; border: 1px solid rgba(190,235,255,.78); box-shadow: 0 10px 28px rgba(25,70,120,.18), inset 0 1px rgba(255,255,255,.52); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); }
.entry-button:hover { background: #38238e; }
.entry-hero { background: linear-gradient(135deg,rgba(37,25,84,.88),rgba(18,31,70,.76)); color: white; border:1px solid rgba(173,147,255,.34); border-radius: 30px; margin: 1rem 0 2rem; padding: clamp(1.5rem, 5vw, 4.2rem); display: grid; grid-template-columns: 1fr 16rem; gap: clamp(1.2rem, 4vw, 3rem); align-items: end; box-shadow:0 22px 55px rgba(21,16,61,.22),inset 0 1px rgba(255,255,255,.08); backdrop-filter:blur(16px); -webkit-backdrop-filter:blur(16px); }
.entry-hero h1 { font-size: clamp(2.4rem, 6vw, 5.15rem); line-height: 1.02; max-width: 13ch; letter-spacing: -.065em; margin: 0 0 1.15rem; }
.entry-hero p { color: #e0d9fd; margin: 0; max-width: 40ch; font-size: clamp(1rem, 2vw, 1.16rem); }
.entry-preview { align-self: end; padding: 1.2rem; border-radius: 18px; background: #3a2972; border: 1px solid #705aaa; }
.entry-preview h2 { margin: 0 0 .25rem; color: #fff; font-size: 1.18rem; }
.entry-preview p { font-size: .94rem; }
.entry-preview a { color: #271a52; background: #f9d9c4; width: 100%; margin-top: .85rem; }
.entry-preview a:hover { color: #271a52; background: #ffe5d4; }
.entry-section { margin-bottom: 2rem; }
.entry-section h2 { font-size: clamp(1.5rem, 3vw, 2rem); line-height: 1.12; letter-spacing: -.045em; margin: 0 0 .75rem; }
.entry-grid { display: grid; grid-template-columns: repeat(5,minmax(0,1fr)); gap: .8rem; }
.entry-card { display: grid; grid-template-rows: auto auto 1fr auto; gap: .55rem; align-content: start; min-height: 205px; color: var(--ink); background: rgba(255,255,255,.72); border: 1px solid rgba(255,255,255,.58); border-radius: 17px; padding: 1rem; text-decoration: none; box-shadow: 0 12px 30px #24195514, inset 0 1px rgba(255,255,255,.78); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); }
.entry-card:hover { border-color: var(--accent); }
.entry-card strong { font-size: 1.13rem; line-height: 1.2; letter-spacing: -.03em; }
.entry-card span:nth-child(3) { color: var(--muted); font-size: .89rem; }
.entry-card span:last-child { color: var(--accent); font-size: .87rem; font-weight: 750; }
.entry-glyph { display: grid; place-items: center; width: 2.25rem; height: 2.25rem; border-radius: 10px; color: #342170; background: #ede5ff; }
.entry-glyph svg { width: 1.35rem; height: 1.35rem; }
.entry-card:nth-child(2) .entry-glyph { background: #d8f1eb; color: #164f4a; }
.entry-card:nth-child(3) .entry-glyph { background: #e3e9ff; color: #323d7b; }
.entry-card:nth-child(4) .entry-glyph { background: #ffe6d5; color: #763517; }
.entry-card:nth-child(5) .entry-glyph { background: #fbe6f2; color: #722651; }
.entry-samples { display: flex; align-items: baseline; flex-wrap: wrap; gap: .35rem 1rem; color: var(--muted); padding-block: .65rem 1.6rem; border-top: 1px solid var(--line); }
.entry-samples a { color: var(--accent); min-height: 44px; display: inline-flex; align-items: center; text-underline-offset: 3px; }
.entry-page :focus-visible { outline: 3px solid #9b4c13; outline-offset: 4px; }
.entry-skip { position: absolute; top: .5rem; left: .5rem; padding: .6rem 1rem; color: var(--ink); background: white; z-index: 4; transform: translateY(-150%); }
.entry-skip:focus { transform: none; }
@media (max-width: 1000px) { .entry-grid { grid-template-columns: repeat(3,minmax(0,1fr)); } }
@media (max-width: 650px) {
    .entry-wrap { width: calc(100% - 28px); }
    .entry-hero { grid-template-columns: 1fr; border-radius: 20px; margin-top: .4rem; }
    .entry-grid { grid-template-columns: repeat(2,minmax(0,1fr)); }
    .entry-card { min-height: 0; }
}
@media (max-width: 360px) { .entry-grid { grid-template-columns: 1fr; } }

.entry-card:hover{border-color:#f47b36;box-shadow:0 0 0 3px #f47b3620,0 12px 24px #24195514;transform:translateY(-2px)}
.entry-card,.sc-layer,.entry-button{transition:border-color .2s ease,box-shadow .2s ease,transform .2s ease,background-color .2s ease}
.entry-page .sc-layer:hover{border-color:#f47b36;box-shadow:0 0 0 3px #f47b3620,0 10px 24px #24195518;transform:translateY(-2px)}
.entry-page .entry-button:hover{box-shadow:0 0 0 3px #f47b3655,0 10px 24px #24195522;transform:translateY(-2px)}
.entry-page .mock-entry{display:flex;align-items:center;justify-content:space-between;gap:1.2rem;padding:1.25rem 1.5rem;border:1px solid #8d5cf6;border-radius:18px;background:linear-gradient(135deg,rgba(91,43,189,.82),rgba(56,32,111,.74));color:#fff;box-shadow:0 10px 28px #24195535;backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);transition:.2s ease}
.entry-page .mock-entry:hover{border-color:#b99aff;box-shadow:0 0 0 4px #9b6cff55,0 14px 32px #24195555;transform:translateY(-2px)}
.entry-page .mock-entry h2,.entry-page .mock-entry p{margin:.25rem 0}
.entry-page .mock-entry h2{color:#fff}
.entry-page .mock-entry .sc-eyebrow{color:#e0cfff}
.entry-page .mock-entry>div>p:not(.sc-eyebrow){color:#f0eaff}
.entry-page .mock-entry .entry-button{background:#a9ddff;color:#101a3a;border-color:#a9ddff}
.entry-page .mock-entry .entry-button:hover{background:#c7ebff;border-color:#c7ebff}
@media(max-width:650px){.entry-page .mock-entry{align-items:flex-start;flex-direction:column}}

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
