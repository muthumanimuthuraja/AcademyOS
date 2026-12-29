@php
    $label = match ($output) {
        'paper' => 'Question paper',
        'key' => 'Answer key',
        'solutions' => 'Solutions',
        'teacher' => 'Teacher’s copy',
    };
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ $label }}</title>
    <style>
        body { max-width: 210mm; margin: auto; padding: 16px; color: #172033; font: 16px/1.45 Georgia, serif; overflow-wrap: anywhere; }
        header { text-align: center; padding-bottom: 10px; border-bottom: 1px solid; }
        h1 { margin: 0; font-size: 1.65rem; }
        header p { margin: 4px 0; }
        .print { padding: 8px 14px; margin-bottom: 16px; font: inherit; cursor: pointer; }
        .questions { margin-top: 1em; }
        .question { break-inside: avoid; margin-bottom: 1em; }
        .topic { font-size: 1.2em; margin: 0 0 .1em; }
        .type { margin: 0 0 .55em; }
        .content { display: grid; grid-template-columns: max-content minmax(0, 1fr); gap: .55em; }
        .prompt, .option, .explanation { white-space: pre-wrap; }
        .options { display: grid; grid-template-columns: repeat(var(--option-columns, 2), minmax(0, 1fr)); gap: .15em .6em; list-style: none; margin: .3em 0; padding: 0; }
        .option { max-width: 100%; }
        .solution { margin-top: .35em; }
        .key .question { margin-bottom: .2em; }
        .paper-set + .paper-set { break-before: page; margin-top: 2em; }
        .key .topic { margin-top: .55em; }
        @media screen and (min-width: 720px) {
            .questions { column-count: 2; column-gap: 2.5em; column-rule: 1px solid #ccc; }
        }
        @media print {
            @page { size: A4; margin: 14mm; }
            body { padding: 0; color: black; font-size: 11pt; }
            .print { display: none; }
            .questions { column-count: 2; column-gap: 2.5em; column-rule: 1px solid #999; }
        }
    </style>
    <link rel="icon" type="image/webp" href="{{ route('brand.asset', ['file' => 'square'], false) }}">
</head>
<body>
    <button class="print" type="button" onclick="window.print()">Print or save PDF</button>
    @foreach($papers as $set => $questions)
    <section class="paper-set">
    <header>
        <p>{{ $tenant->name }}</p>
        <h1>{{ $title }}</h1>
        <p>{{ $label }} · {{ $output === 'paper' ? ($classLabel ?: 'Practice paper') : 'Staff use' }} · Set {{ $set }} · {{ count($questions) }} questions</p>
        @if(in_array($output, ['paper', 'teacher'], true))
            <p>Duration {{ $duration === 180 ? '3 Hrs' : $duration.' minutes' }}</p>
        @endif
    </header>
    <main class="questions {{ $output === 'key' ? 'key' : '' }}">
        @foreach($questions as $question)
            <article class="question">
                @if($loop->first || $questions[$loop->index - 1]['subject'] !== $question['subject'])
                    <h2 class="topic">{{ $question['subject'] }}</h2>
                    <p class="type">Single Correct MCQ</p>
                @endif
                <div class="content">
                    <strong>{{ $question['number'] }}.</strong>
                    <div>
                        @if(in_array($output, ['paper', 'teacher'], true))
                            <div class="prompt">{{ $question['prompt'] }}</div>
                            @php
                                $longestOption = max(array_map('mb_strwidth', $question['options']));
                                $columns = $longestOption <= 5 ? 4 : ($longestOption <= 19 ? 2 : 1);
                            @endphp
                            <ul class="options" style="--option-columns:{{ $columns }}">
                                @foreach($question['options'] as $option)
                                    <li class="option">({{ ['a', 'b', 'c', 'd'][$loop->index] }}) {{ $option }}</li>
                                @endforeach
                            </ul>
                        @endif
                        @if($output !== 'paper')
                            <div class="solution">
                                @if($output === 'teacher')<strong>Solution</strong> @endif
                                <span aria-label="Answer {{ $question['answer'] }}">({{ strtolower($question['answer']) }})</span>
                                @if($output !== 'key' && $question['solution'] !== '')
                                    <span class="explanation">{{ $question['solution'] }}</span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </main>
    </section>
    @endforeach
<style id="same-size-center-v90">main article,main nav a,main div[class*="card"],main div[class*="metric"],main div[class*="box"]{height:100%!important;min-height:120px!important;display:flex!important;flex-direction:column!important;align-items:center!important;justify-content:center!important;text-align:center!important;box-sizing:border-box!important}main article *,main nav a *{text-align:center!important}main h1 span{-webkit-text-fill-color:#ffffff!important;color:#ffffff!important}</style><script id="rest-before-v95">(function(){if(location.pathname==='/'||location.pathname==='')return;var C=['#38bdf8','#a78bfa','#34d399','#fbbf24','#fb7185','#22d3ee','#f97316','#818cf8'];function p(){var i=0;document.querySelectorAll('main article,main details,main section,main nav a,main div').forEach(function(e){var h=e.offsetHeight,w=e.offsetWidth,tx=(e.textContent||'').trim();var big=e.matches('article,details,section,nav a');if(!big&&(h<50||h>420||w<90||tx.length<3||tx.length>420||e.querySelector('table,svg,canvas,form')||parseFloat(getComputedStyle(e).borderRadius)<6))return;var c=C[i++%C.length];e.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');e.style.setProperty('border','none','important');e.style.setProperty('border-radius','16px','important');e.style.setProperty('box-shadow','none','important');e.style.setProperty('color','#ffffff','important');e.querySelectorAll('h1,h2,h3,h4,p,span,strong,small,li,td,th,label,summary').forEach(function(x){x.style.setProperty('color','#ffffff','important')})});document.querySelectorAll('main table tbody tr').forEach(function(r,i){var c=C[i%C.length];r.style.setProperty('background','linear-gradient(135deg,'+c+'33,#16233f 62%)','important');r.querySelectorAll('td,th').forEach(function(x){x.style.setProperty('color','#ffffff','important');x.style.setProperty('border','none','important');x.style.setProperty('text-align','center','important');x.style.setProperty('background','transparent','important')})});var h=[].slice.call(document.querySelectorAll('h2')).find(function(e){return e.textContent.trim()==='My Attendance'});if(h&&!document.getElementById('dec-box')){var sec=h.parentElement;var decBox=[].slice.call(sec.querySelectorAll('div')).some(function(d){return d.textContent.indexOf('December 2026')>-1&&d.textContent.length<120});if(!decBox){var d=document.createElement('div');d.id='dec-box';d.innerHTML='<div style="font-size:28px;font-weight:800;color:#fff">-</div><div style="color:#fff">December 2026</div><div style="color:#fff">December attendance not yet marked in the imported file</div>';d.style.cssText='background:linear-gradient(135deg,#38bdf833,#16233f 62%);border:none;border-radius:16px;padding:16px;margin-top:12px;max-width:320px;color:#fff';sec.appendChild(d)}}}p();document.addEventListener('DOMContentLoaded',p);window.addEventListener('load',p);document.addEventListener('click',function(){setTimeout(p,100);setTimeout(p,500)});setInterval(p,900)})();</script></body>
</html>
