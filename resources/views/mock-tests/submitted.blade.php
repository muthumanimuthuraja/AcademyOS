<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Submitted · {{ $exam->title }}</title>@include('layouts.brand-head')</head>
<body style="font-family:system-ui,sans-serif;max-width:640px;margin:10vh auto;padding:24px">
<h1>Exam submitted</h1>
<p>Your answers for <strong>{{ $exam->title }}</strong> are submitted.</p>
@php $sched = app(\App\Services\MockExamSettings::class)->scheduleLabel($exam); @endphp
<p>Result will be posted by your faculty.@if($sched) {{ $sched }}.@endif Score, answers and solutions will appear here after posting.</p>
</body></html>
