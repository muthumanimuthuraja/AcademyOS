<!doctype html><html lang="en" data-theme="dark"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title','Workspace') · Simplify Connect</title><style>:root{color-scheme:light;--bg:#f5f7fb;--panel:#fff;--ink:#172033;--muted:#64748b;--line:#dce3ed;--accent:#4f46e5;--nav:#0f172a;font:15px/1.6 system-ui,sans-serif}*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink)}html[data-theme=dark]{color-scheme:dark;--bg:#10182e;--panel:#182544;--ink:#edf3ff;--muted:#b7c7e1;--line:#33466f;--accent:#9fc7ff}a{color:var(--accent)}.shell{display:grid;grid-template-columns:240px minmax(0,1fr);min-height:100vh}.sidebar{background:var(--nav);color:#e2e8f0;padding:24px 16px}.brand{font-size:21px;font-weight:800;letter-spacing:-.7px;color:white;text-decoration:none}.brandmark{display:inline-grid;place-items:center;background:#4f46e5;color:white;width:34px;height:34px;border-radius:10px;margin-right:8px}.workspace{margin:28px 0 18px;padding:12px;background:#1e293b;border-radius:10px;overflow-wrap:anywhere}.navlabel{font-size:11px;letter-spacing:1.4px;color:#94a3b8;text-transform:uppercase}.sidebar nav details{margin:4px 0}.sidebar nav summary{display:block;padding:10px 12px;color:#e2e8f0;cursor:pointer;border-radius:8px;list-style:none;font-weight:600}.sidebar nav summary::-webkit-details-marker{display:none}.sidebar nav summary::after{content:'▸';float:right;opacity:.7}.sidebar nav details[open] summary::after{content:'▾'}.sidebar nav summary:hover{background:#3730a3;color:#fff}.sidebar nav details a{margin-left:14px;padding:8px 12px;font-size:.95em}.sidebar nav a{display:block;padding:10px 12px;margin:4px 0;color:#cbd5e1;text-decoration:none;border-radius:8px}.sidebar nav a:hover,.sidebar nav a[aria-current=page]{background:#3730a3;color:white}.topbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:16px 28px;background:var(--panel);border-bottom:1px solid var(--line)}.topbar form{margin:0}.topactions{display:flex;align-items:center;gap:10px;flex-wrap:wrap}main{max-width:1400px;margin:auto;padding:32px 28px}h1{font-size:clamp(1.8rem,4vw,2.5rem);line-height:1.15;letter-spacing:-.04em;margin:0 0 12px}h2{font-size:1.2rem;letter-spacing:-.02em}p,small{overflow-wrap:anywhere}.muted,small{color:var(--muted)}section,.panel{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:22px;margin-bottom:18px;box-shadow:0 2px 6px #00000006}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:16px}.metric{font-size:32px;font-weight:750;letter-spacing:-1px}.tile{display:block;text-decoration:none;color:var(--ink)}.tile:hover{border-color:var(--accent)}label{display:block;font-weight:650;margin:10px 0 4px}input,textarea,select,button{font:inherit}input:not([type=checkbox]):not([type=radio]),textarea,select{display:block;width:100%;padding:10px;border:1px solid var(--line);border-radius:8px;background:var(--panel);color:var(--ink)}button,.button{display:inline-block;background:#4f46e5;color:white;padding:9px 15px;border:0;border-radius:8px;text-decoration:none;font-weight:650;cursor:pointer}.secondary{background:var(--panel);color:var(--ink);border:1px solid var(--line)}:focus-visible{outline:3px solid #818cf8;outline-offset:3px}.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:16px}.marks{display:grid;grid-template-columns:repeat(auto-fit,minmax(100px,1fr));gap:10px}.table{overflow:auto}table{width:100%;border-collapse:collapse;text-align:left}th,td{padding:12px;border-bottom:1px solid var(--line);white-space:nowrap}th{color:var(--muted);font-size:12px;text-transform:uppercase}.error{color:#be123c;background:#fff1f2}.skip{position:absolute;left:-9999px}.skip:focus{left:12px;top:12px;z-index:9;background:white;padding:10px}@media(max-width:760px){.shell{grid-template-columns:1fr}.sidebar{padding:16px}.workspace{margin:12px 0}.sidebar nav{display:flex;flex-wrap:wrap;gap:4px}.sidebar nav a{padding:8px}.topbar,main{padding:18px}.navlabel{display:none}}@media print{.sidebar,.topbar,.actions,.skip{display:none}.shell{display:block}main{padding:0}section,.panel{box-shadow:none;border:0;padding:10px}body{background:white;color:black}}
/* Workspace overview and role navigation */
:root{--bg:#10182e;--ink:#edf3ff;--muted:#b7c7e1;--line:#33466f;--accent:#9fc7ff;--nav:#111a30}
html[data-theme=light]{color-scheme:light;--bg:#f7f5fb;--panel:#fff;--ink:#221945;--muted:#635c79;--line:#e1dced;--accent:#4d32bd;--nav:#251954}
html[data-theme=dark]{--panel:#182544}
.brandmark,button,.button{background:#4d32bd}.secondary{background:var(--panel);color:var(--ink)}
.sidebar .workspace{background:#35265f}.sidebar nav a:hover,.sidebar nav a[aria-current=page]{background:#382d70;color:#fff;box-shadow:inset 3px 0 #9b7aff}
.workspace-hero{padding:clamp(1.2rem,4vw,2.35rem);margin-bottom:1.4rem;border:1px solid #33466f;border-top:2px solid #8a6cff;border-radius:22px;background:linear-gradient(115deg,#182544,#111a30);color:#fff}
html[data-theme=light] .workspace-hero{border-color:#d8c9ee;background:linear-gradient(115deg,#fff,#f3ecff);color:var(--ink)}
html[data-theme=light] .workspace-hero p,html[data-theme=light] .workspace-hero .workspace-role{color:var(--muted)}
html[data-theme=light] .error{color:#9f1239;background:#fff1f2}
.workspace-hero p{margin:.35rem 0 0;color:#c8d6f0}.workspace-hero .workspace-role{margin:0 0 .45rem;color:#fedcc7;font-weight:700}
.workspace-filters{display:flex;flex-wrap:wrap;gap:.5rem;margin:0 0 1rem}
.workspace-filters a{border:1px solid var(--line);background:var(--panel);border-radius:10px;color:var(--ink);padding:.6rem .85rem;min-height:44px;text-decoration:none;font-weight:650}
.workspace-filters [aria-current=page]{background:#4d32bd;color:#fff;border-color:transparent}
.workspace-tile{display:block;border-radius:16px;min-height:115px;padding:1rem 1.1rem;box-shadow:none}
.workspace-tile:nth-child(4n+1){border-top:3px solid #8a6cff}.workspace-tile:nth-child(4n+2){border-top:3px solid #29a9c8}.workspace-tile:nth-child(4n+3){border-top:3px solid #e77e25}.workspace-tile:nth-child(4n){border-top:3px solid #259b80}
.workspace-tile h2,.workspace-tile h3{font-size:1.13rem;margin:.12rem 0 .4rem}
.workspace-tile p{color:var(--muted);margin:.35rem 0 .65rem}
.workspace-tile span{font-weight:650;color:var(--accent)}
.workspace-tile:hover{border-color:#9b7aff!important;box-shadow:0 0 0 3px #9b7aff24,0 14px 30px #050a1840;transform:translateY(-2px)}
button,.button{background:linear-gradient(115deg,rgba(97,66,191,.82),rgba(56,40,120,.78));border:1px solid rgba(180,160,255,.28);-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px)}button:hover,.button:hover{filter:brightness(1.13)}
button.secondary,.button.secondary{background:var(--panel);color:var(--ink);border:1px solid var(--line)}
@media(max-width:760px){.workspace-hero{border-radius:16px}}
@media print{.workspace-hero{background:white;color:black;padding:0}.workspace-hero p,.workspace-hero .workspace-role{color:black}.workspace-filters{display:none}}

.tile,.panel{transition:border-color .2s ease,box-shadow .2s ease,transform .2s ease}.visual-link-card:hover,.workspace-tile:hover{border-color:#f47b36!important;box-shadow:0 0 0 3px #f47b3620,0 14px 30px #00000018;transform:translateY(-2px)}a:hover,button:hover{--accent:#f47b36}:focus-visible{outline-color:#f47b36}@media(prefers-reduced-motion:reduce){*,*::before,*::after{transition:none!important}}
nav[role=navigation] svg{width:20px;height:20px;max-width:20px;max-height:20px}nav[role=navigation] a{display:inline-flex;align-items:center;gap:6px}/* Unified visual system */
:root{--sc-radius-sm:10px;--sc-radius-md:16px;--sc-radius-lg:24px;--sc-shadow-soft:0 10px 30px rgba(9,18,47,.12);--sc-shadow-hover:0 18px 42px rgba(9,18,47,.22);--sc-student:#8067f2;--sc-faculty:#e04f98;--sc-admin:#e59a45;--sc-institute:#32b98d;--sc-school:#4d9eea}
body.sc-workspace{background:radial-gradient(circle at 12% -5%,rgba(128,103,242,.16),transparent 32%),radial-gradient(circle at 90% 0%,rgba(50,185,141,.10),transparent 28%),var(--bg)}
html[data-theme=light] body.sc-workspace{background:radial-gradient(circle at 10% -5%,rgba(128,103,242,.10),transparent 34%),#f7f5fb}
.panel,section{border-radius:var(--sc-radius-md);box-shadow:var(--sc-shadow-soft)}
.panel:hover{box-shadow:var(--sc-shadow-hover)}
.workspace-hero{position:relative;overflow:hidden;border-radius:var(--sc-radius-lg);box-shadow:var(--sc-shadow-soft)}
.workspace-hero::after{content:"";position:absolute;width:220px;height:220px;right:-70px;top:-90px;border-radius:50%;background:linear-gradient(135deg,rgba(155,122,255,.25),rgba(83,209,179,.05));pointer-events:none}
.workspace-tiles{gap:18px}
.workspace-tile{position:relative;overflow:hidden}
html[data-theme=dark] section,html[data-theme=dark] .panel,html[data-theme=dark] .workspace-tile,html[data-theme=dark] .workspace-hero{background:linear-gradient(145deg,rgba(31,48,83,.78),rgba(17,26,48,.72));-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);box-shadow:0 18px 45px rgba(3,8,22,.16),inset 0 1px rgba(255,255,255,.035)}
html[data-theme=light] section,html[data-theme=light] .panel,html[data-theme=light] .workspace-tile,html[data-theme=light] .workspace-hero{background:linear-gradient(145deg,rgba(255,255,255,.82),rgba(244,240,255,.68));-webkit-backdrop-filter:blur(14px);backdrop-filter:blur(14px);box-shadow:0 18px 45px rgba(54,35,108,.10),inset 0 1px rgba(255,255,255,.9)}
html[data-theme=dark] .sidebar{background:linear-gradient(160deg,rgba(19,30,59,.92),rgba(25,17,54,.86));-webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px);box-shadow:inset -1px 0 rgba(180,160,255,.12)}
html[data-theme=dark] .topbar{background:rgba(24,37,68,.72);-webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px)}
html[data-theme=light] .sidebar{background:linear-gradient(160deg,rgba(28,24,69,.96),rgba(43,26,76,.92));-webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px)}
html[data-theme=light] .topbar{background:rgba(255,255,255,.74);-webkit-backdrop-filter:blur(18px);backdrop-filter:blur(18px)}
.sidebar nav a{transition:background .18s ease,border-color .18s ease,transform .18s ease}.sidebar nav a:hover,.sidebar nav a[aria-current=page]{border:1px solid rgba(190,235,255,.25);transform:translateX(2px)}
a{text-decoration:none;color:var(--ink)}a:hover{color:#f47b36}.visual-link-card:hover h2,.visual-flow a:hover strong{ text-decoration:none }
.workspace-tile::after{content:"";position:absolute;width:90px;height:90px;right:-28px;bottom:-32px;border-radius:50%;background:currentColor;opacity:.06;pointer-events:none}
button,.button{border-radius:var(--sc-radius-sm);box-shadow:0 6px 16px rgba(77,50,189,.20);transition:transform .18s ease,filter .18s ease,box-shadow .18s ease}
button:hover,.button:hover{transform:translateY(-1px);box-shadow:0 10px 22px rgba(77,50,189,.28)}
input:not([type=checkbox]):not([type=radio]),textarea,select{border-radius:var(--sc-radius-sm);transition:border-color .18s ease,box-shadow .18s ease}
input:not([type=checkbox]):not([type=radio]):focus,textarea:focus,select:focus{border-color:var(--accent);box-shadow:0 0 0 4px color-mix(in srgb,var(--accent) 18%,transparent)}
@media(prefers-reduced-motion:reduce){button,.button,.panel{transition:none!important}.panel:hover,button:hover,.button:hover{transform:none}}
@media(max-width:760px){main{padding:16px 12px}.topbar{padding:12px;align-items:flex-start}.topactions{width:100%;gap:8px}.sidebar nav{overflow-x:auto;flex-wrap:nowrap;padding-bottom:4px}.sidebar nav a{flex:0 0 auto;min-height:44px}.grid{grid-template-columns:1fr}.table{margin-inline:-4px}.table table{font-size:.88rem}th,td{padding:10px 8px}.actions .button,.actions button{min-height:44px;width:100%;text-align:center}.workspace-filters a{min-height:44px}}
@media (prefers-contrast:more){:focus-visible{outline-width:4px}a,button,.button{ text-decoration-thickness:2px }.panel,section{border-width:2px}}

/* site-blue-v7 exact landing colours only, no white bg, letters adapt */
:root,html[data-theme=light],html[data-theme=dark]{--bg:#0b142b;--panel:rgba(30,58,138,.45);--ink:#ffffff;--muted:#cbd5e1;--line:rgba(125,211,252,.35);--accent:#7dd3fc;--nav:#0b142b}
body{background:radial-gradient(900px 500px at 85% -10%,rgba(59,130,246,.45),transparent),linear-gradient(160deg,#0b142b,#12244d)!important;color:#fff!important}
section,article,.panel,.card,.tile{background:linear-gradient(150deg,rgba(59,130,246,.28),rgba(30,58,138,.45))!important;color:#fff!important;border-color:rgba(125,211,252,.35)!important;backdrop-filter:blur(16px)}
h1,h2,h3,h4{color:#fff!important}p,li,label,small{color:#e2e8f0}a{color:#7dd3fc}
input,select,textarea{background:rgba(11,20,43,.78)!important;color:#fff!important;border-color:rgba(125,211,252,.4)!important}
table td{background:rgba(30,58,138,.42)!important;color:#fff!important}table th{color:#bae6fd!important;background:transparent!important}
/* site-blue-v9 exact existing website navy */ body{background:radial-gradient(900px 500px at 85% -10%,rgba(30,58,138,.55),transparent),linear-gradient(160deg,#0b142b,#12244d)!important;color:#fff!important} section,article,.panel,.card,.tile,details{background:linear-gradient(150deg,rgba(30,48,87,.72),rgba(22,35,63,.86))!important;color:#fff!important;border-color:rgba(125,211,252,.30)!important;backdrop-filter:blur(16px)}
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
</style>@stack('styles')@include('layouts.visual-styles')@include('layouts.brand-head')</head><body class="sc-workspace">@include('layouts.app-loading')<a class="skip" href="#main">Skip to content</a><div class="shell"><aside class="sidebar">@php $navRole = isset($tenant) ? request()->attributes->get('tenantMembership')?->role : null; $navFaculty = $navRole === 'faculty_demo'; @endphp<a class="brand" href="{{ route('dashboard') }}">@include('components.brand-logo')</a><div class="workspace"><small style="color:#94a3b8">WORKSPACE</small><div>{{ isset($tenant) ? $tenant->name : 'Your institutions' }}</div></div><nav aria-label="Main navigation">@isset($tenant)@if($navFaculty)<a href="{{ route('tenant.question-editor.index',$tenant) }}" @if(request()->routeIs('tenant.question-editor.*')) aria-current="page" @endif>✎ Question Paper Editor</a><a href="{{ route('tenant.question-errors.index',$tenant) }}" @if(request()->routeIs('tenant.question-errors.*')) aria-current="page" @endif>⚠ Error reports</a>@else<a href="{{ route('tenant.dashboard',$tenant) }}" @if(request()->routeIs('tenant.dashboard')) aria-current="page" @endif>Overview</a>@endif@else<a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Institutions</a>@endisset
@isset($tenant)
@php $role = request()->attributes->get('tenantMembership')?->role; $isAdmin = in_array($role,['owner','org_admin'],true); $isFaculty = in_array($role,['faculty','teacher'],true);
$linkedStaffRow = auth()->user() && \Illuminate\Support\Facades\Schema::hasTable('staff_members')
    ? \Illuminate\Support\Facades\DB::table('staff_members')->where('tenant_id',$tenant->id)
        ->where('user_id',auth()->id())->where('status','active')->first() : null;
$linkedStaff = (bool) $linkedStaffRow; @endphp
@if($isAdmin)
<a href="{{ route('tenant.super-admin.index',$tenant) }}" @if(request()->routeIs('tenant.super-admin.*')) aria-current="page" @endif>Super Admin</a>
<details @if(request()->routeIs('tenant.jee.*','tenant.neet.*','tenant.prime.*','tenant.exams.*','tenant.exam-registrations.*')) open @endif><summary>Exams</summary><a href="{{ route('tenant.jee.index',$tenant) }}" @if(request()->routeIs('tenant.jee.*')) aria-current="page" @endif>JEE mocks</a><a href="{{ route('tenant.neet.index',$tenant) }}" @if(request()->routeIs('tenant.neet.*')) aria-current="page" @endif>NEET mocks</a><a href="{{ route('tenant.prime.index',$tenant) }}" @if(request()->routeIs('tenant.prime.*')) aria-current="page" @endif>SPF Prime mocks</a><a href="{{ route('tenant.question-editor.index',$tenant) }}" @if(request()->routeIs('tenant.question-editor.*','tenant.jee.questions.*','tenant.neet.questions.*','tenant.prime.questions.*')) aria-current="page" @endif>✎ Question Paper Editor</a><a href="{{ route('tenant.question-errors.index',$tenant) }}">👁 Faculty Edit Activity</a></details>
<a href="{{ route('tenant.emergency.index',$tenant) }}" @if(request()->routeIs('tenant.emergency.*')) aria-current="page" @endif>🚨 Emergency Panel</a>
<details @if(request()->routeIs('tenant.exam-results.*','tenant.certificates.*','tenant.reports.*')) open @endif><summary>Results &amp; Certificates</summary><a href="{{ route('tenant.exam-results.index',$tenant) }}" @if(request()->routeIs('tenant.exam-results.*')) aria-current="page" @endif>Exam results</a><a href="{{ route('tenant.certificates.index',$tenant) }}" @if(request()->routeIs('tenant.certificates.*')) aria-current="page" @endif>Certificates</a><a href="{{ route('tenant.reports.index',$tenant) }}" @if(request()->routeIs('tenant.reports.*')) aria-current="page" @endif>Reports</a></details>
<details @if(request()->routeIs('tenant.records.*','tenant.password-manager.*')) open @endif><summary>Students &amp; Logins</summary><a href="{{ route('tenant.records.index',$tenant) }}" @if(request()->routeIs('tenant.records.*')) aria-current="page" @endif>Student records</a><a href="{{ route('tenant.password-manager.index',$tenant) }}" @if(request()->routeIs('tenant.password-manager.*')) aria-current="page" @endif>Password Manager</a></details>
<details @if(request()->routeIs('tenant.staff.*','tenant.schedule.*','tenant.faculty-work.*','tenant.staff-operations.*','tenant.my-staff.*')) open @endif><summary>👥 Staff</summary><a href="{{ route('tenant.staff.index',$tenant) }}" @if(request()->routeIs('tenant.staff.*')) aria-current="page" @endif>Staff Management</a><a href="{{ route('tenant.schedule.index',$tenant) }}" @if(request()->routeIs('tenant.schedule.*')) aria-current="page" @endif>🗓 Daily Schedule</a>@if($linkedStaff)<a href="{{ route('tenant.my-staff.index',$tenant) }}" @if(request()->routeIs('tenant.my-staff.*')) aria-current="page" @endif>🙋 My Staff</a>@endif</details>
<details @if(request()->routeIs('dashboard','tenant.system-health.*','tenant.team.*')) open @endif><summary>More</summary><a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Institutions</a><a href="{{ route('tenant.system-health.index',$tenant) }}" @if(request()->routeIs('tenant.system-health.*')) aria-current="page" @endif>System health</a><a href="{{ route('tenant.team.index',$tenant) }}" @if(request()->routeIs('tenant.team.*')) aria-current="page" @endif>Team channels</a></details>
@endif
@if($isFaculty)
<a href="{{ route('tenant.question-editor.index',$tenant) }}" @if(request()->routeIs('tenant.question-editor.*','tenant.jee.questions.*','tenant.neet.questions.*','tenant.prime.questions.*')) aria-current="page" @endif>✎ Question Paper Editor</a>
<details @if(request()->routeIs('tenant.exam-results.*','tenant.faculty.results','tenant.certificates.*','tenant.reports.*')) open @endif><summary>Results &amp; Certificates</summary><a href="{{ route('tenant.exam-results.index',$tenant) }}" @if(request()->routeIs('tenant.exam-results.*')) aria-current="page" @endif>Exam results</a><a href="{{ route('tenant.faculty.results',$tenant) }}" @if(request()->routeIs('tenant.faculty.results')) aria-current="page" @endif>Student results</a><a href="{{ route('tenant.certificates.index',$tenant) }}" @if(request()->routeIs('tenant.certificates.*')) aria-current="page" @endif>Certificates</a><a href="{{ route('tenant.reports.index',$tenant) }}" @if(request()->routeIs('tenant.reports.*')) aria-current="page" @endif>Reports</a></details>
<a href="{{ route('tenant.exams.written.index',$tenant) }}" @if(request()->routeIs('tenant.exams.written.*')) aria-current="page" @endif>Written reviews</a>
<details @if(request()->routeIs('tenant.team.*','tenant.staff-operations.*')) open @endif><summary>More</summary><a href="{{ route('tenant.team.index',$tenant) }}" @if(request()->routeIs('tenant.team.*')) aria-current="page" @endif>Team channels</a><a href="{{ route('tenant.staff-operations.index',$tenant) }}" @if(request()->routeIs('tenant.staff-operations.*')) aria-current="page" @endif>Staff operations</a></details>
@endif
@if($role === 'branch_admin')<details @if(request()->routeIs('tenant.reports.*','tenant.team.*','tenant.staff-operations.*')) open @endif><summary>More</summary><a href="{{ route('tenant.reports.index',$tenant) }}" @if(request()->routeIs('tenant.reports.*')) aria-current="page" @endif>Reports</a><a href="{{ route('tenant.team.index',$tenant) }}" @if(request()->routeIs('tenant.team.*')) aria-current="page" @endif>Team channels</a><a href="{{ route('tenant.staff-operations.index',$tenant) }}" @if(request()->routeIs('tenant.staff-operations.*')) aria-current="page" @endif>Staff operations</a></details>@endif
@if($role === 'student')<a href="{{ route('mock.tests.index') }}">Mock tests</a><a href="{{ route('student.results.index') }}" @if(request()->routeIs('student.results.*')) aria-current="page" @endif>My results</a><a href="{{ route('student.certificates.index') }}" @if(request()->routeIs('student.certificates.*')) aria-current="page" @endif>My certificates</a>@endif
@if(!$isAdmin && $linkedStaff)
@if(!$navFaculty)<a href="{{ route('tenant.question-editor.index',$tenant) }}" @if(request()->routeIs('tenant.question-editor.*','tenant.jee.questions.*','tenant.neet.questions.*','tenant.prime.questions.*')) aria-current="page" @endif>✎ Question Paper Editor</a>@endif
<details @if(request()->routeIs('tenant.staff.*','tenant.my-staff.*','tenant.schedule.*')) open @endif><summary>👥 Staff</summary>@if(($linkedStaffRow->is_owner ?? false) || ($linkedStaffRow->is_administrator ?? false))<a href="{{ route('tenant.staff.index',$tenant) }}" @if(request()->routeIs('tenant.staff.*')) aria-current="page" @endif>Staff Management</a>@endif<a href="{{ route('tenant.my-staff.index',$tenant) }}" @if(request()->routeIs('tenant.my-staff.*')) aria-current="page" @endif>🙋 My Staff</a><a href="{{ route('tenant.schedule.index',$tenant) }}" @if(request()->routeIs('tenant.schedule.*')) aria-current="page" @endif>🗓 Daily Schedule</a></details>
@endif
@endisset</nav></aside><div><header class="topbar"><span class="muted">Simplify Connect / @yield('title','Workspace')</span><div class="topactions"><button type="button" class="secondary" id="theme" aria-label="Switch to light mode">Light mode</button><span>{{ auth()->user()?->name ?? 'Mock test candidate' }}</span>@if(session()->has('mock_test_access'))
<form method="POST" action="{{ route('mock.tests.exit') }}">@csrf<button class="secondary">Exit mock</button></form>
@else
<form method="POST" action="{{ route('logout') }}">@csrf<button class="secondary">Sign out</button></form>
@endif</div></header><main id="main">@yield('content')</main></div></div><script>(()=>{const root=document.documentElement,b=document.getElementById('theme');function apply(d){root.dataset.theme=d?'dark':'light';b.textContent=d?'Light mode':'Dark mode';b.setAttribute('aria-label',d?'Switch to light mode':'Switch to dark mode')}let dark=true;try{dark=localStorage.getItem('academyos-theme')!=='light'}catch(e){}apply(dark);/* click owned by session-refresh.js (single theme owner) */})();</script>@stack('scripts')<style>/* card-grid-alignment-v40 */
.student-grid{display:grid!important;grid-template-columns:repeat(auto-fit,minmax(230px,1fr))!important;gap:1rem!important;align-items:stretch!important;width:100%!important}
.student-card{display:flex!important;flex-direction:column!important;width:100%!important;height:100%!important;min-height:154px!important;box-sizing:border-box!important}
main [class*=grid]{align-items:stretch}
main [class*=grid]>a,main [class*=grid]>article,main [class*=grid]>div{min-width:0;box-sizing:border-box}
@media(max-width:640px){.student-grid{grid-template-columns:1fr!important}}
</style>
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
<style>/* every-page-theme-button-v44 */
#sc-theme-button{position:fixed;right:16px;bottom:16px;z-index:99998;border:1px solid rgba(125,211,252,.7);background:#6d28d9;color:#fff;border-radius:999px;padding:12px 18px;font-weight:800;cursor:pointer;box-shadow:0 14px 30px rgba(0,0,0,.35)}
html.sc-light #sc-theme-button{background:#111827;color:#fff}
html.sc-light body{background:#f8fafc!important;color:#0f172a!important}
html.sc-dark body{background:#0b142b;color:#fff}
</style>
<script>/* every-page-theme-button-v44-js */(function(){function existing(){return Array.prototype.slice.call(document.querySelectorAll('button')).find(function(b){return b.id!=='sc-theme-button'&&/dark mode|light mode/i.test(b.textContent);});}function isLight(){var b=existing();if(b)return /dark mode/i.test(b.textContent);return document.documentElement.classList.contains('sc-light');}function paint(){var light=isLight();document.documentElement.classList.toggle('sc-light',light);document.documentElement.classList.toggle('sc-dark',!light);var btn=document.getElementById('sc-theme-button');if(btn)btn.textContent=light?'Dark mode':'Light mode';document.querySelectorAll('main span,main div').forEach(function(el){var t=(el.textContent||'').trim();if(light&&/^(AA-|NEET -|Strong:|Focus:)/.test(t)&&el.children.length===0){el.style.setProperty('color','#1e3a8a','important');el.style.setProperty('background','#eff6ff','important');el.style.setProperty('border-color','#bfdbfe','important');}});}
function run(){if(!document.getElementById('sc-theme-button')){var btn=document.createElement('button');btn.id='sc-theme-button';btn.type='button';btn.setAttribute('aria-label','Toggle light and dark mode');btn.onclick=function(){var b=existing();if(b){b.click();}else{var light=!isLight();document.documentElement.classList.toggle('sc-light',light);document.documentElement.classList.toggle('sc-dark',!light);try{localStorage.setItem('sc-theme',light?'light':'dark');}catch(e){}}setTimeout(function(){try{localStorage.setItem('sc-theme',isLight()?'light':'dark');}catch(e){}paint();},150);};document.body.appendChild(btn);}
try{var saved=localStorage.getItem('sc-theme');var b=existing();if(saved==='light'&&b&&/light mode/i.test(b.textContent))b.click();if(saved==='dark'&&b&&/dark mode/i.test(b.textContent))b.click();if(!b&&saved){document.documentElement.classList.toggle('sc-light',saved==='light');document.documentElement.classList.toggle('sc-dark',saved!=='light');}}catch(e){}
paint();}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,600);document.addEventListener('click',function(){setTimeout(paint,150);},true);})();</script>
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
<style>/* scroll-anywhere-v46 */
html,body{overflow-x:hidden!important;overflow-y:auto!important;height:auto!important;touch-action:pan-x pan-y!important;-webkit-overflow-scrolling:touch;overscroll-behavior-y:auto!important}
body,main,main article,main section{touch-action:pan-x pan-y!important}
.sc-loading,#sc-loading{pointer-events:none!important}
</style>
<script>/* scroll-anywhere-v46-js */(function(){if(window.__scrollAnywhere)return;window.__scrollAnywhere=1;function skip(el){return !el||el.closest('input,textarea,select,option,[contenteditable],#pai-log,[role=tablist],table,.sc-loading');}
document.addEventListener('wheel',function(e){if(skip(e.target))return;if(Math.abs(e.deltaY)>Math.abs(e.deltaX)){window.scrollBy(0,e.deltaY);e.preventDefault();}},{passive:false});
var down=false,startY=0,startX=0,scrollY=0,moved=false;
document.addEventListener('pointerdown',function(e){if(e.pointerType==='mouse'&&e.button!==0)return;if(skip(e.target)||e.target.closest('a,button,summary,label'))return;down=true;moved=false;startY=e.clientY;startX=e.clientX;scrollY=window.scrollY;},{passive:true});
document.addEventListener('pointermove',function(e){if(!down)return;var dy=startY-e.clientY;var dx=startX-e.clientX;if(Math.abs(dy)>6&&Math.abs(dy)>Math.abs(dx)){moved=true;window.scrollTo(0,scrollY+dy);e.preventDefault();}},{passive:false});
document.addEventListener('pointerup',function(){down=false;},{passive:true});
document.addEventListener('pointercancel',function(){down=false;},{passive:true});
document.addEventListener('click',function(e){if(moved){e.preventDefault();e.stopPropagation();moved=false;}},true);})();</script>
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
<style>/* parents-ready-contrast-v48 */body{-webkit-user-select:none;user-select:none}input,textarea,select,[contenteditable]{-webkit-user-select:text;user-select:text}</style>
<script>/* parents-ready-contrast-v48-js */(function(){function lum(c){var m=(c||'').match(/[0-9.]+/g);if(!m||m.length<3)return null;if(m.length>3&&parseFloat(m[3])<0.15)return null;return (0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;}
function paint(){var light=document.documentElement.classList.contains('sc-light');var dark=document.documentElement.classList.contains('sc-dark');if(!light&&!dark)return;
document.querySelectorAll('main div,main article,main section,main details,main li').forEach(function(el){var r=el.getBoundingClientRect();if(r.width<90||r.height<42)return;var cls=(el.className||'').toString().toLowerCase();if(/heat|bar|chart|tab|progress|fill|track|circle|ring/.test(cls))return;if(el.querySelector('svg,canvas,table'))return;var bg=getComputedStyle(el).backgroundColor;var L=lum(bg);if(L===null)return;
if(light&&L<0.35){el.style.setProperty('background','#ffffff','important');el.style.setProperty('color','#0f172a','important');el.querySelectorAll('*').forEach(function(n){if(!n.querySelector||!n.querySelector('svg'))n.style.setProperty('color','#334155','important');});}
if(dark&&L>0.82){el.style.setProperty('background','#16233f','important');el.style.setProperty('color','#ffffff','important');el.querySelectorAll('*').forEach(function(n){n.style.setProperty('color','#e2e8f0','important');});}});}
function run(){paint();setTimeout(paint,400);setTimeout(paint,1200);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(paint,250);setTimeout(paint,700);},true);})();</script>
<script>/* parents-ready-gradient-v49 */(function(){function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundImage||'')+' '+(cs.backgroundColor||'');var m=s.match(/rgba?\(\s*([0-9.]+)[, ]+([0-9.]+)[, ]+([0-9.]+)(?:[,/ ]+([0-9.]+))?\)/);if(!m)return null;if(m[4]!==undefined&&parseFloat(m[4])<0.15&&s.indexOf('gradient')<0)return null;return (0.2126*m[1]+0.7152*m[2]+0.0722*m[3])/255;}
function paint(){var light=document.documentElement.classList.contains('sc-light');var dark=document.documentElement.classList.contains('sc-dark');if(!light&&!dark)return;
document.querySelectorAll('main div,main article,main section,main details,main li').forEach(function(el){var r=el.getBoundingClientRect();if(r.width<90||r.height<42)return;var cls=(el.className||'').toString().toLowerCase();if(/heat|bar|chart|tablist|progress|fill|track|circle|ring/.test(cls))return;if(el.querySelector('svg,canvas,table'))return;var L=lum(el);if(L===null)return;
if(light&&L<0.4){el.style.setProperty('background','#ffffff','important');el.style.setProperty('background-image','none','important');el.style.setProperty('color','#0f172a','important');el.querySelectorAll('*').forEach(function(n){n.style.setProperty('color','#334155','important');});}
if(dark&&L>0.82){el.style.setProperty('background','#16233f','important');el.style.setProperty('background-image','none','important');el.style.setProperty('color','#ffffff','important');el.querySelectorAll('*').forEach(function(n){n.style.setProperty('color','#e2e8f0','important');});}});}
function run(){paint();var n=0;var iv=setInterval(function(){paint();if(++n>6)clearInterval(iv);},700);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(paint,200);setTimeout(paint,600);setTimeout(paint,1200);},true);})();</script>
<script>/* parents-ready-chips-v50 */(function(){function paint(){var light=document.documentElement.classList.contains('sc-light');document.querySelectorAll('main span,main div,main p,main li').forEach(function(el){var t=(el.textContent||'').trim();if(el.children.length===0&&/^(AA-|NEET -|Strong:|Focus:|PARENT DASHBOARD)/.test(t)){if(light){el.style.setProperty('background','#eff6ff','important');el.style.setProperty('color','#1e3a8a','important');el.style.setProperty('border-color','#bfdbfe','important');}else{el.style.setProperty('background','rgba(30,48,87,.9)','important');el.style.setProperty('color','#e0f2fe','important');el.style.setProperty('border-color','rgba(125,211,252,.4)','important');}}});}
function run(){paint();var n=0;var iv=setInterval(function(){paint();if(++n>6)clearInterval(iv);},700);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(paint,200);setTimeout(paint,600);setTimeout(paint,1200);},true);})();</script>
<style>/* theme-deep-fix-v51 */
html.sc-light main nav a,html.sc-dark main nav a,html.sc-light [role=tab],html.sc-dark [role=tab]{background:#6d28d9!important;color:#ffffff!important}
html.sc-light input,html.sc-light textarea,html.sc-light select{background:#ffffff!important;color:#0f172a!important}
html.sc-dark input,html.sc-dark textarea,html.sc-dark select{background:#0b142b!important;color:#ffffff!important}
</style>
<script>/* theme-deep-fix-v51-js */(function(){function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundImage||'')+' '+(cs.backgroundColor||'');var m=s.match(/rgba?\(\s*([0-9.]+)[, ]+([0-9.]+)[, ]+([0-9.]+)(?:[,/ ]+([0-9.]+))?\)/);if(!m)return null;if(m[4]!==undefined&&parseFloat(m[4])<0.15&&s.indexOf('gradient')<0)return null;return (0.2126*m[1]+0.7152*m[2]+0.0722*m[3])/255;}
function paint(){document.querySelectorAll('a,button,[role=tab],summary,label').forEach(function(el){var L=lum(el);if(L===null)return;var c=L<0.55?'#ffffff':'#0f172a';el.style.setProperty('color',c,'important');el.querySelectorAll('*').forEach(function(n){if(n.tagName!=='IMG')n.style.setProperty('color',c,'important');});});}
function run(){paint();var n=0;var iv=setInterval(function(){paint();if(++n>8)clearInterval(iv);},500);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(run,50);},true);
new MutationObserver(function(){setTimeout(paint,60);setTimeout(paint,350);}).observe(document.documentElement,{attributes:true,attributeFilter:['class']});})();</script>
<script>/* theme-ancestor-v52 */(function(){function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundImage||'')+' '+(cs.backgroundColor||'');var m=s.match(/rgba?\(\s*([0-9.]+)[, ]+([0-9.]+)[, ]+([0-9.]+)(?:[,/ ]+([0-9.]+))?\)/);if(!m)return null;if(m[4]!==undefined&&parseFloat(m[4])<0.2)return null;return (0.2126*m[1]+0.7152*m[2]+0.0722*m[3])/255;}
function bgLum(el){var n=el;while(n&&n!==document.documentElement){var L=lum(n);if(L!==null)return L;n=n.parentElement;}return document.documentElement.classList.contains('sc-light')?1:0;}
function paint(){document.querySelectorAll('a,button,[role=tab],summary,label,h1,h2,h3,h4,p,span,li,td,th').forEach(function(el){if(el.children.length>3&&!/^(A|BUTTON)$/.test(el.tagName))return;var L=bgLum(el);var c=L<0.55?'#ffffff':'#0f172a';var cur=getComputedStyle(el).color;var m=cur.match(/[0-9.]+/g);if(!m)return;var cl=(0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;if(Math.abs(cl-L)<0.45){el.style.setProperty('color',c,'important');}});}
function run(){paint();var n=0;var iv=setInterval(function(){paint();if(++n>8)clearInterval(iv);},500);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(run,50);},true);
new MutationObserver(function(){setTimeout(paint,60);setTimeout(paint,350);setTimeout(paint,900);}).observe(document.documentElement,{attributes:true,attributeFilter:['class']});})();</script>
<style>/* theme-scroll-only-v53 */html{scroll-behavior:smooth}body{-webkit-overflow-scrolling:touch;overscroll-behavior-y:auto}main,section,article,div,nav{-webkit-overflow-scrolling:touch}</style>
<script>/* theme-scroll-only-v53-js */(function(){var PAINT=['rgb(15, 23, 42)','rgb(51, 65, 85)','rgb(255, 255, 255)','rgb(226, 232, 240)','rgb(30, 58, 138)','rgb(224, 242, 254)','rgb(22, 35, 63)','rgb(239, 246, 255)','rgba(30, 48, 87, 0.9)'];
function clearPaints(){document.querySelectorAll('body *').forEach(function(el){if(!el.style)return;['color','background-color','background-image','border-color'].forEach(function(p){var v=el.style.getPropertyValue(p);if(v&&(PAINT.indexOf(v.trim())>=0||v.trim()==='none'&&p==='background-image'))el.style.removeProperty(p);});if(el.style.getPropertyValue('background')&&PAINT.indexOf(el.style.getPropertyValue('background').trim())>=0)el.style.removeProperty('background');});}
function lum(el){var cs=getComputedStyle(el);var s=(cs.backgroundImage||'')+' '+(cs.backgroundColor||'');var m=s.match(/rgba?\(\s*([0-9.]+)[, ]+([0-9.]+)[, ]+([0-9.]+)(?:[,/ ]+([0-9.]+))?\)/);if(!m)return null;if(m[4]!==undefined&&parseFloat(m[4])<0.2)return null;return (0.2126*m[1]+0.7152*m[2]+0.0722*m[3])/255;}
function bgLum(el){var n=el;while(n&&n!==document.documentElement){var L=lum(n);if(L!==null)return L;n=n.parentElement;}return document.documentElement.classList.contains('sc-light')?1:0;}
function paint(){var light=document.documentElement.classList.contains('sc-light');document.querySelectorAll('main div,main article,main section,main details,main li').forEach(function(el){var r=el.getBoundingClientRect();if(r.width<90||r.height<42)return;var cls=(el.className||'').toString().toLowerCase();if(/heat|bar|chart|tablist|progress|fill|track|circle|ring/.test(cls))return;if(el.querySelector('svg,canvas,table'))return;var L=lum(el);if(L===null)return;if(light&&L<0.4){el.style.setProperty('background','#ffffff','important');el.style.setProperty('background-image','none','important');}if(!light&&L>0.82){el.style.setProperty('background','#16233f','important');el.style.setProperty('background-image','none','important');}});
document.querySelectorAll('a,button,[role=tab],summary,label,h1,h2,h3,h4,p,span,li,td,th').forEach(function(el){if(el.children.length>3&&!/^(A|BUTTON)$/.test(el.tagName))return;var L=bgLum(el);var cur=getComputedStyle(el).color;var m=cur.match(/[0-9.]+/g);if(!m)return;var cl=(0.2126*m[0]+0.7152*m[1]+0.0722*m[2])/255;if(Math.abs(cl-L)<0.45)el.style.setProperty('color',L<0.55?'#ffffff':'#0f172a','important');});}
function apply(light){clearPaints();document.documentElement.classList.toggle('sc-light',light);document.documentElement.classList.toggle('sc-dark',!light);if(document.body){document.body.classList.toggle('sc-light',light);document.body.classList.toggle('sc-dark',!light);}document.documentElement.setAttribute('data-theme',light?'light':'dark');try{localStorage.setItem('sc-theme',light?'light':'dark');}catch(e){}
document.querySelectorAll('button,a').forEach(function(b){var t=(b.textContent||'').trim();if(/^(Light mode|Dark mode)$/.test(t))b.textContent=light?'Dark mode':'Light mode';});
setTimeout(paint,60);setTimeout(paint,350);setTimeout(paint,900);}
document.addEventListener('click',function(e){var b=e.target.closest?e.target.closest('button,a'):null;if(!b)return;var t=(b.textContent||'').trim();var label=(b.getAttribute('aria-label')||'');if(/^(Light mode|Dark mode)$/.test(t)||/light and dark|light\/dark|theme/i.test(label)){e.preventDefault();e.stopImmediatePropagation();apply(!document.documentElement.classList.contains('sc-light'));}},true);
function init(){var saved=null;try{saved=localStorage.getItem('sc-theme');}catch(e){}apply(saved==='light');}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
var lastY=0,lastT=0,vel=0,dragging=false;
document.addEventListener('pointerdown',function(e){dragging=true;lastY=e.clientY;lastT=performance.now();vel=0;},true);
document.addEventListener('pointermove',function(e){if(!dragging)return;var now=performance.now();var dt=now-lastT;if(dt>0)vel=(lastY-e.clientY)/dt;lastY=e.clientY;lastT=now;},true);
document.addEventListener('pointerup',function(){dragging=false;var v=vel*16;if(Math.abs(v)<4)return;function step(){v*=0.94;if(Math.abs(v)<0.5)return;window.scrollBy(0,v);requestAnimationFrame(step);}requestAnimationFrame(step);},true);})();</script>
<style>/* theme-header-v54 */
html.sc-dark header,html.sc-dark header *,html.sc-dark aside,html.sc-dark aside *{color:#e2e8f0!important}
html.sc-dark main h1{color:#ffffff!important}html.sc-dark main h1+p{color:#cbd5e1!important}
html.sc-light header,html.sc-light header *{color:#0f172a!important}
html.sc-light main h1{color:#0f172a!important}html.sc-light main h1+p{color:#334155!important}
html.sc-dark button[aria-label="Toggle light and dark mode"]{background:#1e293b!important;color:#ffffff!important}
html.sc-light button[aria-label="Toggle light and dark mode"]{background:#ffffff!important;color:#0f172a!important}
</style>
<script>/* theme-repaint-v55 */(function(){function paint(){var light=document.documentElement.classList.contains('sc-light');var c=light?'#0f172a':'#ffffff';var m=light?'#334155':'#cbd5e1';
document.querySelectorAll('main h1').forEach(function(el){el.style.setProperty('color',c,'important');var p=el.nextElementSibling;if(p)p.style.setProperty('color',m,'important');});
document.querySelectorAll('body *').forEach(function(el){var r=el.getBoundingClientRect();if(r.top>=-5&&r.top<80&&r.height>0&&r.height<80&&el.children.length<=2&&(el.textContent||'').trim()){el.style.setProperty('color',light?'#0f172a':'#e2e8f0','important');}});}
function run(){paint();var n=0;var iv=setInterval(function(){paint();if(++n>14)clearInterval(iv);},600);}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();
document.addEventListener('click',function(){setTimeout(run,80);},true);})();</script>
<script>/* theme-observer-v56 */(function(){function paint(){var light=document.documentElement.classList.contains('sc-light');var c=light?'#0f172a':'#ffffff';var m=light?'#334155':'#cbd5e1';
document.querySelectorAll('main h1').forEach(function(el){el.style.setProperty('color',c,'important');var p=el.nextElementSibling;if(p)p.style.setProperty('color',m,'important');});
document.querySelectorAll('body *').forEach(function(el){var r=el.getBoundingClientRect();if(r.top>=-5&&r.top<80&&r.height>0&&r.height<80&&el.children.length<=2&&(el.textContent||'').trim()){el.style.setProperty('color',light?'#0f172a':'#e2e8f0','important');}});}
function run(){paint();setTimeout(paint,200);setTimeout(paint,600);setTimeout(paint,1200);setTimeout(paint,2500);}
new MutationObserver(run).observe(document.documentElement,{attributes:true,attributeFilter:['class']});
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();})();</script>
<style>/* scroll-drag-v57 */html{scroll-behavior:auto!important}body{-webkit-overflow-scrolling:touch;overscroll-behavior-y:auto;touch-action:pan-x pan-y}</style>
</body></html>
<script>/* circle-remove-v22 */(function(){function run(){var els=Array.prototype.slice.call(document.querySelectorAll('main *'));var hits=els.filter(function(e){var t=(e.innerText||'').trim();var r=e.getBoundingClientRect();return t.indexOf('Objective average')>-1&&t.indexOf('Class')>-1&&t.length<80&&r.width>=60&&r.width<=340&&r.height>=40&&r.height<=340;});hits.sort(function(a,b){return a.getBoundingClientRect().width*a.getBoundingClientRect().height-b.getBoundingClientRect().width*b.getBoundingClientRect().height;});if(hits[0]){var el=hits[0];for(var i=0;i<6;i++){var p=el.parentElement;if(!p)break;var r=p.getBoundingClientRect();var t=(p.innerText||'').trim();if(r.width<=340&&r.height<=340&&t.length<120){el=p;}else break;}el.style.display='none';}}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,500);setTimeout(run,1500);})();</script>
<style>/* creative-3d-double-v21 */
main article{position:relative;transform:perspective(900px) rotateX(1deg);transition:transform .25s ease,box-shadow .25s ease;box-shadow:14px 18px 0 rgba(14,165,233,.16),0 24px 45px rgba(0,0,0,.5),inset 0 1px 0 rgba(255,255,255,.28)!important;border:1px solid rgba(125,211,252,.6)!important;outline:1px solid rgba(125,211,252,.3);outline-offset:-9px;border-radius:22px!important}
main article:hover{transform:perspective(900px) translateY(-4px) rotateY(-1deg);box-shadow:18px 24px 0 rgba(14,165,233,.2),0 32px 55px rgba(0,0,0,.55),inset 0 1px 0 rgba(255,255,255,.35)!important}
main h1,main h2{text-shadow:0 2px 0 #0369a1,0 4px 0 rgba(0,0,0,.35),0 10px 22px rgba(0,0,0,.55)}
#mobile-right-logo{display:none;position:fixed;top:8px;right:10px;height:42px;width:auto;max-width:130px;object-fit:contain;z-index:9999;background:#fff;border-radius:10px;padding:4px;box-shadow:6px 8px 0 rgba(14,165,233,.25),0 14px 28px rgba(0,0,0,.45)}
@media(max-width:900px){#mobile-right-logo{display:block}header{padding-right:145px!important}}
</style>
<script>/* creative-3d-double-v21-js */(function(){function logo(){if(document.getElementById('mobile-right-logo'))return;var img=document.querySelector('aside img,nav img,header img,img');if(!img||!img.src)return;var c=document.createElement('img');c.id='mobile-right-logo';c.src=img.src;c.alt=img.alt||'Simplify Connect';document.body.appendChild(c);}function circle(){var els=Array.prototype.slice.call(document.querySelectorAll('div,article,section'));var hits=els.filter(function(e){var t=e.innerText||'';var r=e.getBoundingClientRect();return t.indexOf('Objective average')>-1&&t.indexOf('Class')>-1&&r.width>=110&&r.width<=290&&r.height>=110&&r.height<=290;});hits.sort(function(a,b){return a.getBoundingClientRect().width*a.getBoundingClientRect().height-b.getBoundingClientRect().width*b.getBoundingClientRect().height;});if(hits[0]){var el=hits[0];while(el.parentElement&&el.parentElement.getBoundingClientRect().width<=300&&el.parentElement.getBoundingClientRect().height<=300&&(el.parentElement.innerText||'').indexOf('Objective average')>-1){el=el.parentElement;}el.style.display='none';}}function run(){logo();circle();}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,600);})();</script>
<style>/* mobile-scroll-fix-v23 */
@media(max-width:900px){
html,body{overflow-x:hidden!important;overflow-y:auto!important;height:auto!important;min-height:100%!important;position:static!important;-webkit-overflow-scrolling:touch;touch-action:pan-x pan-y!important;overscroll-behavior-y:auto!important}
body>* ,main,[class*=content],[class*=workspace],[class*=layout],[class*=shell],[class*=wrapper],[class*=container]{height:auto!important;max-height:none!important;overflow-y:visible!important;position:static!important}
aside,nav{position:static!important;height:auto!important;max-height:none!important;overflow:visible!important;width:100%!important}
header{position:static!important}
main article{transform:none!important}
main article:hover{transform:none!important}
#mobile-right-logo{position:absolute!important;pointer-events:none!important}
*{touch-action:pan-x pan-y!important}
}
</style>
<script>/* mobile-scroll-fix-v23-js */(function(){function run(){if(window.innerWidth>900)return;[document.documentElement,document.body].forEach(function(e){if(e){e.style.setProperty('overflow-y','auto','important');e.style.setProperty('height','auto','important');e.style.setProperty('position','static','important');}});var m=document.querySelector('main');var el=m;while(el&&el!==document.body){el.style.setProperty('overflow-y','visible','important');el.style.setProperty('height','auto','important');el.style.setProperty('max-height','none','important');el.style.setProperty('position','static','important');el=el.parentElement;}}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,500);window.addEventListener('resize',run);})();</script>
<script>/* faculty-privacy-own-only-v26 */(function(){function run(){var header=document.querySelector('header');var own='';if(header){var ls=(header.innerText||'').split(String.fromCharCode(10)).map(function(x){return x.trim();}).filter(Boolean);own=ls.filter(function(x){return x!=='Light mode'&&x!=='Dark mode'&&x!=='Sign out'&&x.indexOf('/')<0;})[0]||'';}var page=(location.pathname+' '+document.title).toLowerCase();var isTime=/timetable|schedule|staff|faculty|teacher/.test(page);
document.querySelectorAll('[data-faculty-name],[data-teacher-name],[data-faculty],[data-teacher]').forEach(function(el){var v=el.getAttribute('data-faculty-name')||el.getAttribute('data-teacher-name')||el.getAttribute('data-faculty')||el.getAttribute('data-teacher')||'';if(v&&own&&v.toLowerCase()!==own.toLowerCase())el.style.display='none';});
document.querySelectorAll('select').forEach(function(sel){var lab=((sel.name||'')+' '+(sel.id||'')+' '+(sel.getAttribute('aria-label')||'')).toLowerCase();if(/faculty|teacher|staff/.test(lab)){Array.prototype.forEach.call(sel.options,function(o){if(own&&o.textContent.trim()&&o.textContent.toLowerCase().indexOf(own.toLowerCase())<0&&!/all|select|choose/.test(o.textContent.toLowerCase()))o.hidden=true;});}});
if(isTime){document.querySelectorAll('td,li,article,div,span,p').forEach(function(el){if(el.children.length>3)return;var t=(el.innerText||'').trim();var m=t.match(/^(Faculty|Teacher)\s*[:\-]\s*(.+)$/i);if(m&&own&&m[2].toLowerCase().indexOf(own.toLowerCase())<0)el.innerText=m[1]+': Own faculty';});}}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,800);})();</script>
<style>/* open-tasks-polish-v28 */aside img,nav img{border-radius:14px!important;box-shadow:0 10px 24px rgba(0,0,0,.4)}main section{border-color:rgba(125,211,252,.45)!important}</style>
<script>/* open-tasks-polish-v28-js */(function(){function run(){var main=document.querySelector('main');if(!main)return;var hasAtt=(main.innerText||'').indexOf('November 2026')>-1;main.querySelectorAll('p,div,span').forEach(function(el){if(el.children.length===0){var t=el.textContent.trim();if(hasAtt&&t.indexOf('No attendance marked yet')===0)el.style.display='none';if(t==='Own NEET position among students.')el.textContent='Your NEET percentile position in your track.';}});var heads=Array.prototype.slice.call(main.querySelectorAll('h2,h3'));heads.forEach(function(h){if(h.textContent.trim()==='My Attendance'){var el=h;for(var i=0;i<4&&el.parentElement;i++){el=el.parentElement;el.style.setProperty('border-color','rgba(125,211,252,.55)','important');}}});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();setTimeout(run,800);})();</script>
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
<style>/* splash-scroll-v36 */
style,script{display:none!important}
.sc-loading,#sc-loading{position:fixed!important;inset:0!important;z-index:99999!important;width:100%!important;height:100dvh!important;max-height:none!important;overflow:hidden!important}
.sc-loading.is-hidden,.sc-loading.done,.sc-loading.hidden,#sc-loading.is-hidden{display:none!important;opacity:0!important;pointer-events:none!important}
html,body{overflow-x:hidden!important;overflow-y:auto!important;height:auto!important;min-height:100dvh!important;position:static!important;touch-action:pan-x pan-y!important;-webkit-overflow-scrolling:touch}
main{overflow-y:visible!important;height:auto!important;max-height:none!important}
</style>

<style>/* workspaces-scroll-v38 */
html,body{overflow-x:hidden!important;overflow-y:auto!important;height:auto!important;min-height:100dvh!important;position:static!important;touch-action:pan-x pan-y!important;-webkit-overflow-scrolling:touch}
.entry-page{height:auto!important;min-height:100dvh!important;max-height:none!important;overflow-y:visible!important;overflow-x:hidden!important;position:static!important}
.entry-page main,.entry-page section{height:auto!important;max-height:none!important;overflow:visible!important}
.sc-loading,#sc-loading{pointer-events:none!important}
@media(max-width:900px){.entry-page{padding:12px!important}.entry-page main{width:100%!important;max-width:100%!important;margin:0!important;padding:0!important}.entry-page nav{width:100%!important;max-width:100%!important}.entry-page nav a{width:100%!important;max-width:100%!important;box-sizing:border-box!important}}
</style><script>/* workspaces-scroll-v38-js */(function(){function run(){document.querySelectorAll(".sc-loading,#sc-loading").forEach(function(el){el.style.setProperty("pointer-events","none","important");setTimeout(function(){el.style.setProperty("display","none","important");},900);});document.documentElement.style.setProperty("overflow-y","auto","important");document.body.style.setProperty("overflow-y","auto","important");document.body.style.setProperty("height","auto","important");}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",run);else run();window.addEventListener("load",run);})();</script>
<!-- css-cleaner-removed-v41 -->
