@php
    $portals = [
        'school' => ['enrolments, classes and attendance', 'M3 21h18M5 21V9l7-5 7 5v12M9 21v-6h6v6M9 10v1m6-1v1'],
        'institute' => ['academy batches, exam papers and reporting', 'M3 6h18M4 10h16M6 10v8m4-8v8m4-8v8m4-8v8M3 21h18M4 6l8-3 8 3'],
        'admin' => ['institution settings and academic operations', 'M12 22s7-3.5 7-11V6l-7-4-7 4v5c0 7.5 7 11 7 11ZM9 12l2 2 4-4'],
        'faculty' => ['teaching and academic workspaces', 'M4 5h16v11H4zM9 20l3-4 3 4M9 9h6m-6 3h4'],
        'student' => ['your institution and learning workspace', 'm2 9 10-5 10 5-10 5-10-5Zm4 3v5c4 3 8 3 12 0v-5M22 9v6'],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Simplify Connect · Choose your workspace</title>
    @include('layouts.portal-styles')
    @include('layouts.visual-styles')
    @include('layouts.brand-head')
</head>
<body class="entry-page">
    <a class="entry-skip" href="#main">Skip to content</a>
    <header class="entry-header entry-wrap">
        <a class="entry-brand" href="{{ route('home') }}">@include('components.brand-logo')</a>
        <a class="entry-link" href="{{ route('login') }}">Sign in</a>
    </header>
    <main id="main" class="entry-wrap">
        <section class="entry-hero" aria-labelledby="welcome">
            <div class="entry-intro">
                <p class="sc-eyebrow">School, academy and student portal</p>
                <h1 id="welcome">Your academic world, <em>connected.</em></h1>
                <p>Run your institution, manage exams and see where every student can improve.</p>
                <div class="entry-actions">
                    <a class="entry-button" href="#choose">Choose your workspace</a>
                    @if(config('academy.demo_enabled'))
                    <a class="entry-link" href="{{ route('demo', ['section' => 'examinations']) }}">Try the exam demo <span aria-hidden="true">↗</span></a>
                    @endif
                </div>
            </div>
            <div class="entry-workspaces">
                <h2 id="choose">Choose your workspace</h2>
                <nav class="sc-stack" aria-label="Workspace entry points">
                    @foreach (array_reverse($portals, true) as $key => [$description, $icon])
                        <a class="sc-layer sc-layer-{{ $key }}" href="{{ route('dashboard', ['portal' => $key]) }}">
                            <span class="entry-glyph" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="{{ $icon }}"/></svg>
                            </span>
                            <span class="sc-layer-text">
                                <strong>{{ \App\Support\PortalAccess::LABELS[$key] }}</strong>
                                <small>{{ ucfirst($description) }}</small>
                            </span>
                            <span class="sc-layer-arrow" aria-hidden="true">↗</span>
                        </a>
                    @endforeach
                </nav>
            </div>
        </section>

        <section class="entry-section mock-entry" aria-labelledby="mock-tests">
            <div><p class="sc-eyebrow">For Class 11 and 12</p><h2 id="mock-tests">Mock Tests</h2>
            <p>Choose JEE or NEET, open your class, then sign in with your roll number and password.</p></div>
            <a class="entry-button" href="{{ route('mock.tests.index') }}">Open mock tests <span aria-hidden="true">→</span></a>
        </section>

        @if(config('academy.demo_enabled'))
        <section class="entry-section" aria-labelledby="demo-roadmap">
            <h2 id="demo-roadmap">Explore the student journey</h2>
            @include('components.workflow-map', ['heading' => 'demo-roadmap', 'steps' => [
                [route('demo', ['section' => 'admissions']), 'Admissions', 'Follow a student from application to enrolment.'],
                [route('demo', ['section' => 'examinations']), 'Exams and scoring', 'Score a sample exam and explore the results.'],
                [route('demo', ['section' => 'reports']), 'Performance reports', 'See how schools can track progress.'],
            ]])
        </section>

        <nav class="entry-samples" aria-label="Sample workflows">
            <strong>Sample workflows</strong>
            <a href="{{ route('demo', ['section' => 'reports']) }}">For schools</a>
            <a href="{{ route('demo', ['section' => 'admissions']) }}">For academies</a>
            <a href="{{ route('demo', ['section' => 'examinations']) }}">For students</a>
        </nav>
        @endif
    </main>
    <footer class="entry-wrap sc-footer"><img src="{{ route('brand.asset', ['file' => 'square'], false) }}" width="44" height="44" alt="Simplify Connect"></footer>
</body>
</html>
