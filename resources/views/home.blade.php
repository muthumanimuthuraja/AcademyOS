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
    <title>AcademyOS · Choose your workspace</title>
    @include('layouts.portal-styles')
    @include('layouts.visual-styles')
</head>
<body class="entry-page">
    <a class="entry-skip" href="#main">Skip to content</a>
    <header class="entry-header entry-wrap">
        <a class="entry-brand" href="{{ route('home') }}"><span class="entry-logo" aria-hidden="true">A</span>AcademyOS</a>
        <a class="entry-link" href="{{ route('login') }}">Sign in</a>
    </header>
    <main id="main" class="entry-wrap">
        <section class="entry-hero" aria-labelledby="welcome">
            <div>
                <h1 id="welcome">Your school and academy workspace</h1>
                <p>Manage admissions, classes and examinations. Choose a workspace to get started.</p>
            </div>
            <aside class="entry-preview">
                <h2>Explore the demo</h2>
                <p>Try scoring an exam and reviewing the results with sample data.</p>
                <a class="entry-button" href="{{ route('demo', ['section' => 'examinations']) }}">Open exam demo</a>
            </aside>
        </section>

        <section class="entry-section" aria-labelledby="choose">
            <h2 id="choose">Choose your workspace</h2>
            <nav class="entry-grid" aria-label="Workspace entry points">
                @foreach ($portals as $key => [$description, $icon])
                    @php($label = \App\Support\PortalAccess::LABELS[$key])
                    <a class="entry-card" href="{{ route('dashboard', ['portal' => $key]) }}">
                        <span class="entry-glyph" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="{{ $icon }}"/></svg>
                        </span>
                        <strong>{{ $label }}</strong>
                        <span>{{ ucfirst($description) }}</span>
                        <span>Open workspace <span aria-hidden="true">→</span></span>
                    </a>
                @endforeach
            </nav>
        </section>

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
    </main>
</body>
</html>
