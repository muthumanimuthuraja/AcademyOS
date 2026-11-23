<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title') · AcademyOS</title>
<style>
:root{font:16px/1.55 system-ui,sans-serif;color:#152235;background:#f4f7fc}*{box-sizing:border-box}body{margin:0}main,nav{max-width:1080px;margin:auto;padding:22px}header{background:#12213e;color:#fff}header a{color:#e2eaff}nav{display:flex;gap:24px;align-items:center}nav strong{margin-right:auto}h1{font-size:clamp(1.8rem,4vw,2.7rem);line-height:1.15;margin:.5em 0}h2{font-size:1.2rem}section{background:white;border:1px solid #dce5f3;border-radius:12px;padding:22px;margin-bottom:18px}label{display:block;font-weight:650;margin:10px 0 4px}small{display:block;color:#495a71}input,textarea,select,button{font:inherit}input,textarea,select{display:block;width:100%;padding:.55rem;border:1px solid #aab8cc;border-radius:6px}textarea{font:14px/1.5 ui-monospace,monospace}button,.button{display:inline-block;background:#174fc7;color:white;padding:.65rem .95rem;border:0;border-radius:6px;text-decoration:none;font-weight:650;cursor:pointer}a{color:#144bb7}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,220px),1fr));gap:16px}.marks{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}.actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:16px}.table{overflow:auto}table{width:100%;border-collapse:collapse;text-align:left}th,td{padding:.55rem .6rem;border-bottom:1px solid #e3eaf4;white-space:nowrap}.error{color:#8e1832;background:#fff0f3}@media print{header,.actions{display:none}main{padding:0}section{border:0;margin:0;padding:10px}body{background:white}}
</style>
</head>
<body><header><nav><strong>AcademyOS</strong><a href="{{ route('tenant.dashboard',$tenant) }}">{{ $tenant->name }}</a><a href="{{ route('tenant.exams.index',$tenant) }}">Exams</a></nav></header>
<main>@yield('content')</main>
</body></html>
