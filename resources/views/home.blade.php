<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AcademyOS · Students, academies and schools</title>
    <style>
        * { box-sizing: border-box }
        body { margin: 0; background: #f8f8f3; color: #142f31; font: 1rem/1.55 system-ui, sans-serif }
        header, main { width: min(72rem, 90%); margin: auto }
        header { display: flex; justify-content: space-between; align-items: center; padding: 1.4rem 0; border-bottom: 1px solid #bdceca }
        header strong { font-size: 1.4rem; letter-spacing: -.045em }
        a { color: #075a54; text-underline-offset: .22em }
        a:focus-visible { outline: 3px solid #a35806; outline-offset: 4px }
        h1 { font: 500 clamp(2.8rem, 7vw, 5.8rem)/1.02 Georgia, serif; letter-spacing: -.05em; margin: clamp(3rem, 8vw, 7rem) 0 1rem; max-width: 14ch }
        .intro { max-width: 52ch; color: #445c59; margin-bottom: 2.2rem }
        .paths { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 17rem), 1fr)); gap: 1rem; padding-bottom: 3rem }
        article { padding: clamp(1.25rem, 3vw, 2rem); border-radius: 1rem; background: #deeee7; display: flex; flex-direction: column }
        article:nth-child(2) { background: #eee6d5 }
        article:nth-child(3) { background: #e4e8f2 }
        h2 { font-size: 1.5rem; margin: 0 }
        article p { flex: 1; margin: .75rem 0 1.5rem }
        article a { font-weight: 650; align-self: flex-start; padding: .5rem 0 }
    </style>
</head>
<body>
<header><strong>AcademyOS</strong><a href="{{ route('login') }}">Staff sign-in</a></header>
<main>
    <h1>Your NEET &amp; JEE workspace</h1>
    <p class="intro">Choose a path to explore AcademyOS with sample records. Academy and school staff can sign in above to access their institution.</p>
    <div class="paths">
        <article>
            <h2>For students</h2>
            <p>Try a sample exam question and see how a correct, incorrect or skipped answer affects your score.</p>
            <a href="{{ route('demo', ['section' => 'examinations']) }}">Try a sample question</a>
        </article>
        <article>
            <h2>For academies</h2>
            <p>Follow a sample applicant through admissions and explore how your team can organise coaching batches.</p>
            <a href="{{ route('demo', ['section' => 'admissions']) }}">Explore admissions</a>
        </article>
        <article>
            <h2>For schools</h2>
            <p>Review a sample class report and see how students performed on a mock exam.</p>
            <a href="{{ route('demo', ['section' => 'reports']) }}">View a class report</a>
        </article>
    </div>
</main>
</body>
</html>
