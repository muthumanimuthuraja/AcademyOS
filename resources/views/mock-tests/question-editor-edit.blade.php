@extends('layouts.workspace')
@section('title', 'Edit '.strtoupper($track).' question')
@section('content')
@include(($track === 'prime' ? 'jee' : $track).'.style')
@include('jee.math')
@php
    $row = $found['row'];
    $filterQuery = array_filter($filters ?? [], fn ($v) => $v !== null && $v !== '');
    $filterSuffix = $filterQuery ? '?'.http_build_query($filterQuery) : '';
    $editUrl = fn ($item) => route("tenant.$track.questions.edit", ['tenant' => $tenant, 'source' => $item['source'], 'id' => $item['source_id'], 'number' => $item['source'] === 'bank' ? null : $item['number']]).$filterSuffix;
    $erroredUrl = route("tenant.$track.questions.index", array_merge(['tenant' => $tenant], $filterQuery, ['status' => 'errors']));
@endphp
<div class="jee-surface">
    <div class="jee-hero">
        <h1>Edit {{ strtoupper($track) }} Q{{ $number ?? ($row['source_number'] ?? $sourceId) }}</h1>
        <p>{{ $found['label'] }} · {{ $source }} #{{ $sourceId }}</p>
    </div>
    <nav aria-label="Previous next save question" style="display:flex;gap:1rem;margin:1rem 0;flex-wrap:wrap;align-items:center">
        @if(!empty($prev))<a class="button" href="{{ $editUrl($prev) }}">← Previous question (Q{{ $prev['number'] }})</a>@endif
        @if(!empty($next))<a class="button" href="{{ $editUrl($next) }}">Next question (Q{{ $next['number'] }}) →</a>@endif
        <button type="submit" form="question-editor-form">Save rectified</button>
    </nav>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    @if($found['attempts'] > 0)
        <section class="panel" role="alert" style="border-color:#f0b35b;background:#fff8e8">
            <strong>{{ $found['attempts'] }} attempt(s) already exist for this mock.</strong>
            Saving updates the question for future viewing; attempts and scores are not changed or re-scored.
        </section>
    @endif
    @if($found['errors'])
        <section aria-label="Detected errors">
            <h2>Detected errors — rectify these</h2>
            <ul>@foreach($found['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
        </section>
    @else
        <p>No detected errors for this question. Still verify against the original paper.</p>
    @endif
    @if($found['paper_errors'])
        <p><small>Paper-level issues: {{ implode(' ', $found['paper_errors']) }}</small></p>
    @endif

    @if($source === 'mock' && $number)
    @php $invalidModeHere = ($invalidQuestions ?? [])[(int) $number - 1] ?? null; $invalidHere = $invalidModeHere !== null; @endphp
    <section aria-label="Invalid question extra marks" class="panel" style="border:2px solid #f59e0b">
        <h2>⚠ Invalid / wrong question — extra marks</h2>
        <form method="post" action="{{ route("tenant.$track.questions.invalid", [$tenant, $sourceId]) }}">
            @csrf <input type="hidden" name="question_number" value="{{ $number }}">
            <label>Mode
              <select name="mode">
                <option value="all" @selected($invalidModeHere === 'all')>1 · Invalid question — +4 to ALL students</option>
                <option value="attempted" @selected($invalidModeHere === 'attempted')>2 · Wrong question/answer — +4 only who attempted, skipped 0</option>
              </select></label>
            <label><input type="checkbox" name="invalid" value="1" @checked($invalidHere)>
            Q{{ $number }} — apply extra marks (−1 removed)</label>
            <button>Save invalid marks</button>
            <small>Untick + save to reverse. Totals, subject marks, rank, results &amp; certificates recalculate; answers untouched.</small>
        </form>
    </section>
    @endif
    <section aria-label="Report question error" class="panel">
        <h2>🚩 Report an error in this question</h2>
        <form method="post" action="{{ route('tenant.question-errors.store', $tenant) }}">
            @csrf
            <input type="hidden" name="track" value="{{ $track }}">
            <input type="hidden" name="source" value="{{ $source }}">
            <input type="hidden" name="source_id" value="{{ $sourceId }}">
            <input type="hidden" name="question_number" value="{{ $number ?? ($row['source_number'] ?? '') }}">
            <input type="hidden" name="subject" value="{{ $row['subject'] ?? '' }}">
            <input type="hidden" name="exam_title" value="{{ $found['label'] }}">
            <label>What is wrong? (question / options / answer / solution)
                <textarea name="note" required maxlength="2000" rows="2" placeholder="e.g. Option C value wrong; correct answer should be B"></textarea></label>
            <button type="submit">Report error</button>
            <a href="{{ route('tenant.question-errors.index', $tenant) }}">My error reports</a>
        </form>
    </section>

    <section aria-label="Rich preview">
        <h2>Preview (as students see it)</h2>
        <article class="panel">
            <div class="jee-math">@if(!empty($row['question_html'])){!! $row['question_html'] !!}@else{{ $row['question'] ?? '' }}@endif</div>
            @if(($row['kind'] ?? '') === 'mcq')
                <ol type="A">
                    @foreach(['a','b','c','d'] as $letter)
                        <li class="jee-math">@if(!empty($row['option_'.$letter.'_html'])){!! $row['option_'.$letter.'_html'] !!}@else{{ $row['option_'.$letter] ?? '' }}@endif</li>
                    @endforeach
                </ol>
            @endif
            <p><small>Answer: {{ $row['answer'] ?? 'missing' }}</small></p>
            <div class="jee-math"><small>Solution: @if(!empty($row['solution_html'])){!! $row['solution_html'] !!}@else{{ $row['solution'] ?? '' }}@endif</small></div>
        </article>
    </section>

    <h2>✎ Change</h2>
    <form id="question-editor-form" method="post" action="{{ route("tenant.$track.questions.update", ['tenant' => $tenant, 'source' => $source, 'id' => $sourceId, 'number' => $number]).$filterSuffix }}">
        @csrf
        <div class="grid">
            <label>Subject
                <select name="subject" required>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject }}" @selected(old('subject', $row['subject'] ?? '') === $subject)>{{ $subject }}</option>
                    @endforeach
                </select>
            </label>
            <label>Class
                <select name="grade" required>
                    @foreach(($track ?? '') === 'prime' ? [6,7,8,9,10] : [12,11] as $g)
                    <option value="{{ $g }}" @selected(old('grade', $row['grade'] ?? 12) == $g)>Class {{ $g }}</option>
                    @endforeach
                </select>
            </label>
            <label>Type
                <select name="kind" required>
                    <option value="mcq" @selected(old('kind', $row['kind'] ?? 'mcq') === 'mcq')>Multiple-choice</option>
                    @if($track === 'jee')
                        <option value="numerical" @selected(old('kind', $row['kind'] ?? '') === 'numerical')>Numerical (integer)</option>
                    @endif
                </select>
            </label>
            <label>Chapter <input name="chapter" maxlength="200" value="{{ old('chapter', $row['chapter'] ?? '') }}"></label>
            <label>Portion <input name="portion" maxlength="200" value="{{ old('portion', $row['portion'] ?? '') }}"></label>
            <label>Difficulty <input name="difficulty" maxlength="40" value="{{ old('difficulty', $row['difficulty'] ?? '') }}"></label>
        </div>
        <p><small>LaTeX: use \( ... \) inline and \[ ... \] display (or $...$ / $$...$$).
            Keep [Image] / [Table] placeholders where figures/tables belong — they are preserved on save. Paste (Ctrl+V), drop, or insert an image into any box below.</small></p>
        <p><label>Insert image into focused box <input type="file" id="editor-image-file" accept="image/png,image/jpeg,image/gif,image/webp"></label> <span id="editor-image-status" role="status"></span></p>
        <label>Question
            <textarea name="question" rows="8" required maxlength="10000">{{ old('question', $row['question'] ?? '') }}</textarea>
        </label>
        @foreach(['a','b','c','d'] as $letter)
            <label>Option {{ strtoupper($letter) }}
                <textarea name="option_{{ $letter }}" rows="2" maxlength="2000">{{ old('option_'.$letter, $row['option_'.$letter] ?? '') }}</textarea>
            </label>
        @endforeach
        <label>Answer (A-D for MCQ, integer for numerical)
            <input name="answer" maxlength="20" required value="{{ old('answer', $row['answer'] ?? '') }}">
        </label>
        <label>Solution
            <textarea name="solution" rows="8" required maxlength="12000">{{ old('solution', $row['solution'] ?? '') }}</textarea>
        </label>
        <label>Editor note (audit, optional)
            <input name="editor_note" maxlength="500" value="{{ old('editor_note', $row['_editor_note'] ?? '') }}">
        </label>
        @if(!empty($row['_edited_at']))
            <p><small>Last edited {{ $row['_edited_at'] }}@if(!empty($row['_edited_by'])) by user #{{ $row['_edited_by'] }}@endif</small></p>
        @endif
        <p><label><input type="checkbox" name="confirm_attempts" value="1"> Confirm: real attempts exist (needed only when the warning above appears)</label></p>
        <div class="actions">
            <button type="submit">Save rectified</button>
            <a href="{{ $erroredUrl }}">Back to errored questions</a>
            · <a href="{{ route("tenant.$track.questions.index", $tenant) }}">All questions</a>
        </div>
    </form>
    <nav aria-label="Previous next save question" style="display:flex;gap:1rem;margin:1rem 0;flex-wrap:wrap;align-items:center">
        @if(!empty($prev))<a class="button" href="{{ $editUrl($prev) }}">← Previous question (Q{{ $prev['number'] }})</a>@endif
        @if(!empty($next))<a class="button" href="{{ $editUrl($next) }}">Next question (Q{{ $next['number'] }}) →</a>@endif
        <button type="submit" form="question-editor-form">Save rectified</button>
    </nav>
</div>
<script>
(function(){let focused=null;const boxes=document.querySelectorAll('textarea[name="question"],textarea[name^="option_"],textarea[name="solution"]');
boxes.forEach(b=>b.addEventListener('focus',()=>focused=b));
async function upload(file,box){if(!file||!box)return;const st=document.getElementById('editor-image-status');st.textContent='Uploading image…';
const fd=new FormData();fd.append('image',file);fd.append('_token','{{ csrf_token() }}');
try{const r=await fetch('{{ route("tenant.$track.questions.image", $tenant) }}',{method:'POST',body:fd,headers:{Accept:'application/json'}});
const d=await r.json();if(!r.ok)throw new Error(d.message||'Upload failed');
const t=' '+d.token+' ';const a=box.selectionStart??box.value.length,b=box.selectionEnd??a;
box.value=box.value.slice(0,a)+t+box.value.slice(b);box.focus();box.selectionStart=box.selectionEnd=a+t.length;
box.dispatchEvent(new Event('input',{bubbles:true}));st.textContent='Image inserted. Save to keep it.';const pv=document.querySelector('[aria-label="Rich preview"] article');if(pv){const im=document.createElement('img');im.src=d.url;im.style.maxWidth='100%';pv.appendChild(im);}}
catch(e){st.textContent=e.message;}}
boxes.forEach(b=>{b.addEventListener('paste',e=>{const f=[...(e.clipboardData?.files||[])].find(f=>f.type.startsWith('image/'));if(f){e.preventDefault();upload(f,b);}});
b.addEventListener('drop',e=>{const f=[...(e.dataTransfer?.files||[])].find(f=>f.type.startsWith('image/'));if(f){e.preventDefault();upload(f,b);}});
b.addEventListener('dragover',e=>e.preventDefault());});
document.getElementById('editor-image-file')?.addEventListener('change',e=>upload(e.target.files[0],focused||boxes[0]));
})();
</script>
@endsection
