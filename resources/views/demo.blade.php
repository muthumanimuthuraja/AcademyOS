<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Simplify Connect demo</title>
    <style>
        :root{font:16px/1.55 system-ui,sans-serif;color:#17243b;background:#f1f5f6;--line:#d6e2e4;--accent:#086359}
        *{box-sizing:border-box}body{margin:0}a{color:var(--accent)}a,input,button{font:inherit}
        :focus-visible{outline:3px solid #bd8621;outline-offset:3px}
        .skip{position:absolute;left:1rem;top:-5rem;background:white;padding:.75rem;z-index:1}.skip:focus{top:1rem}
        .shell{display:grid;grid-template-columns:15rem minmax(0,1fr);min-height:100vh}
        aside{padding:2rem 1.25rem;background:#102b31;color:#e2efed}
        aside a{color:inherit;text-decoration:none}.brand{font-size:1.45rem;font-weight:800}
        nav{display:grid;gap:.3rem;margin-top:1.5rem}nav a{padding:.65rem .8rem;border-radius:.5rem}
        nav a:hover,nav a[aria-current]{background:#23524f;color:white}
        main{width:min(100%,74rem);padding:clamp(1rem,4vw,3rem);margin:0 auto}
        header,.actions,.programs{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:.75rem}
        .programs,.actions{justify-content:flex-start}.programs a{padding:.45rem .7rem;border-radius:.4rem;background:white}
        .programs [aria-current]{background:var(--accent);color:white}
        .hero{margin:1.5rem 0;background:#123c41;color:white;padding:clamp(1.3rem,4vw,2.6rem);border-radius:1rem}
        h1{font-size:clamp(2rem,5vw,3.4rem);line-height:1.1;letter-spacing:-.045em;margin:.35rem 0}
        h2{margin:0 0 .8rem;font-size:1.2rem}.hero p{margin-bottom:0;color:#cfe6e1}
        section{border:1px solid var(--line);border-radius:.85rem;background:white;padding:clamp(1rem,3vw,1.65rem);margin:1rem 0}
        .table{overflow:auto;margin-top:1rem}table{border-collapse:collapse;width:100%;text-align:left}
        th,td{padding:.75rem;border-bottom:1px solid var(--line);white-space:nowrap}
        th{background:#f1f6f5;color:#25494e}
        input[type=search],button{padding:.55rem .8rem;border:1px solid #819e9c;border-radius:.45rem}
        input[type=search]{max-width:100%;min-width:0}button{background:var(--accent);color:white;cursor:pointer}
        fieldset{border:1px solid var(--line);border-radius:.5rem;margin:0 0 1rem}fieldset label{display:inline-block;margin:.35rem .8rem .35rem 0}
        @media(max-width:700px){.shell{grid-template-columns:minmax(0,1fr)}aside{padding:1rem}nav{display:flex;flex-wrap:wrap;margin-top:.65rem}nav a{padding:.4rem .6rem}}
    </style>
    @include('layouts.brand-head')
</head>
<body class="sc-demo">
<a class="skip" href="#workspace">Skip to content</a>
<div class="shell">
    <aside>
        <a class="brand" href="{{ route('demo') }}">@include('components.brand-logo')</a>
        <nav aria-label="Demo workspace">
            @foreach ($sections as $key => [$label])
                <a href="{{ route('demo', ['section' => $key, 'program' => $program, 'answer' => $selectedAnswer ?: null]) }}" @if ($section === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
    </aside>
    <main id="workspace">
        <header><strong>Public demo · Fictional records</strong><a href="{{ route('login') }}">Staff sign-in</a></header>
        <div class="hero">
            <span>{{ $batch }}</span>
            <h1>{{ $title }}</h1>
            <p>Explore academy operations and score a short practice exam without signing in.</p>
        </div>
        <nav class="programs" aria-label="Programme">
            @foreach (['neet' => 'NEET UG', 'jee' => 'JEE Main'] as $key => $label)
                <a href="{{ route('demo', ['section' => $section, 'program' => $key]) }}" @if ($program === $key) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        @if ($section === 'overview' || $section === 'examinations')
            <section>
                <h2>Score a mini mock</h2>
                <p>Two answers are prefilled. Try the final question using +4 correct, −1 incorrect and 0 skipped.</p>
                <form action="{{ route('demo') }}">
                    <input type="hidden" name="section" value="examinations">
                    <input type="hidden" name="program" value="{{ $program }}">
                    <fieldset>
                        <legend>{{ $isJee ? 'What is the positive square root of 16?' : 'Which plant organ is the main site of photosynthesis?' }}</legend>
                        @foreach ($choices as $index => $choice)
                            <label><input type="radio" name="answer" value="{{ chr(65 + $index) }}" @checked($selectedAnswer === chr(65 + $index))> {{ $choice }}</label>
                        @endforeach
                        <label><input type="radio" name="answer" value="" @checked($selectedAnswer === '')> Skip question</label>
                    </fieldset>
                    <button>Calculate score</button>
                </form>
                @if ($section === 'examinations')
                    <p>Demo Student A earned <strong>{{ $sample['score'] }} / {{ $report['maximum'] }}</strong>. Final answer: {{ $sample['answers'][2]['status'] }}.</p>
                    <div class="actions">
                        <a href="{{ route('demo', ['section' => 'analytics', 'program' => $program, 'answer' => $selectedAnswer]) }}">Question analytics</a>
                        <a href="{{ route('demo', ['section' => 'reports', 'program' => $program, 'answer' => $selectedAnswer]) }}">Score report</a>
                    </div>
                @endif
            </section>
        @endif

        @if ($section === 'analytics')
            <section>
                <h2>Question difficulty and accuracy</h2>
                <p>Accuracy uses all submitted students, including skipped answers. Difficulty bands are illustrative, not official exam classifications.</p>
                @foreach ($report['questions'] as $question)
                    @php
                        $total = $question['correct'] + $question['wrong'] + $question['skipped'];
                        $accuracy = $total ? round(100 * $question['correct'] / $total) : 0;
                        $difficulty = $accuracy >= 70 ? 'Easy' : ($accuracy >= 40 ? 'Moderate' : 'Hard');
                    @endphp
                    <div style="margin:1rem 0">
                        <strong>Q{{ $question['number'] }} · {{ $question['subject'] }}</strong>
                        <p>{{ $accuracy }}% accuracy · {{ $difficulty }} · {{ $question['wrong'] }} incorrect · {{ $question['skipped'] }} skipped</p>
                        <meter min="0" max="100" value="{{ $accuracy }}" aria-label="Question {{ $question['number'] }} accuracy" style="width:100%;height:1.4rem">{{ $accuracy }}%</meter>
                    </div>
                @endforeach
                <h2>Priority revision question</h2>
                @if (count($report['hardest']))
                    <p>Q{{ $report['hardest'][0]['number'] }} · {{ $report['hardest'][0]['subject'] }} — highest combined incorrect and skipped count.</p>
                @endif
            </section>
        @endif

        <section>
            <h2>{{ $title }} records</h2>
            <form class="actions" action="{{ route('demo') }}">
                <input type="hidden" name="section" value="{{ $section }}">
                <input type="hidden" name="program" value="{{ $program }}">
                <input type="hidden" name="answer" value="{{ $selectedAnswer }}">
                <label for="q">Search records</label>
                <input type="search" name="q" id="q" value="{{ $query }}" maxlength="100">
                <button>Search</button>
            </form>
            @if ($rows)
                <div class="table" tabindex="0" role="region" aria-label="{{ $title }} records">
                    <table aria-label="{{ $title }} records">
                        <thead><tr>@foreach ($columns as $column)<th scope="col">{{ $column }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($rows as $row)
                                <tr>@foreach ($row as $value)<td>{{ $value }}</td>@endforeach</tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p>No sample records match your search.</p>
            @endif
            @if ($section === 'reports')
                <p><a href="{{ route('demo', ['section' => 'reports', 'program' => $program, 'answer' => $selectedAnswer, 'format' => 'csv']) }}">Download full score report (CSV)</a></p>
            @endif
        </section>
    </main>
</div>
</body>
</html>
