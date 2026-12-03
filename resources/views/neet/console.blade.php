@extends('layouts.workspace')
@section('title', 'Live NEET mock')
@section('content')
@include('neet.style')
@include('neet.math')
<div class="jee-surface jee-exam-shell" id="jee-console">
    <header class="jee-exam-header">
        <a class="jee-brand" href="{{ route('neet.index') }}" aria-label="Simplify Connect · Exit to my mock tests">
            <img src="{{ route('brand.asset', ['file' => 'horizontal'], false) }}" width="172" height="54" alt="Simplify Connect">
        </a>
        <div class="jee-exam-context">
            <strong>{{ $exam->title }}</strong>
            <span>Class {{ $exam->grade }} <i aria-hidden="true"></i> Set {{ $attempt->paper_set }} <i aria-hidden="true"></i> 180 questions</span>
        </div>
        <div class="jee-timer-card" aria-label="Exam timer">
            <span id="jee-phase" class="jee-phase">Connecting to timer</span>
            <span id="jee-clock" class="jee-clock" role="timer" aria-live="off">--:--</span>
        </div>
    </header>
    <div class="jee-main">
        <div class="jee-progress-row">
            <span>Progress</span>
            <strong id="jee-progress-label">0 of 75 answered</strong>
            <div class="jee-progress-track" role="progressbar" aria-label="Answered questions" aria-valuemin="0" aria-valuemax="75" aria-valuenow="0">
                <span id="jee-progress-bar"></span>
            </div>
        </div>
        <div class="jee-console">
            <section class="jee-stage" aria-label="Exam question">
                <nav class="jee-tabs" aria-label="Subjects">
                    @foreach(['Physics', 'Chemistry', 'Biology'] as $index => $subject)
                        <button type="button" class="jee-subject-tab" data-go="{{ $index * 25 }}" aria-pressed="false">
                            <span class="jee-subject-dot" aria-hidden="true"></span>{{ $subject }}
                        </button>
                    @endforeach
                </nav>
                @foreach($questions as $index => $question)
                    <article class="jee-question" data-question="{{ $index }}" @if($index !== 0) hidden @endif>
                        <div class="jee-question-meta">
                            <span class="jee-question-number">Question {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="jee-subject-tag">{{ $question['subject'] }}</span>
                            <span class="jee-kind-tag">{{ $question['kind'] === 'mcq' ? 'Single correct' : 'Numerical answer' }}</span>
                        </div>
                        <h2 tabindex="-1" class="jee-prompt-heading">Question {{ $index + 1 }}</h2>
                        <div class="jee-question-copy jee-math">{{ $question['question'] }}</div>
                        <fieldset disabled class="jee-answer-set">
                            <legend>{{ $question['kind'] === 'mcq' ? 'Choose one answer' : 'Enter your numerical answer' }}</legend>
                            @if($question['kind'] === 'mcq')
                                <div class="jee-options">
                                    @foreach($question['options'] as $letter => $option)
                                        <label class="jee-option">
                                            <input type="radio" name="q{{ $index }}" value="{{ $letter }}" @checked(($state['answers'][$index] ?? null) === $letter)>
                                            <span class="jee-option-letter">{{ $letter }}</span>
                                            <span class="jee-math jee-option-copy">{{ $option }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <label class="jee-numeric-label" for="jee-answer-{{ $index }}">Your answer</label>
                                <input id="jee-answer-{{ $index }}" class="jee-numeric-input" type="text" inputmode="text" data-number maxlength="10" autocomplete="off" aria-label="Integer answer"
                                    value="{{ $state['answers'][$index] ?? '' }}" placeholder="Enter an integer">
                            @endif
                            <div class="jee-question-tools">
                                <button type="button" class="jee-tool-button" data-clear>Clear response</button>
                                <button type="button" class="jee-tool-button" data-review aria-pressed="{{ !empty($state['review'][$index]) ? 'true' : 'false' }}">
                                    <span aria-hidden="true">◇</span> Mark for review
                                </button>
                            </div>
                        </fieldset>
                    </article>
                @endforeach
                <div class="jee-question-navigation">
                    <button type="button" class="jee-nav-button" id="jee-prev">← <span>Previous</span></button>
                    <span class="jee-save-state" id="jee-save" role="status" aria-live="polite"></span>
                    <button type="button" class="jee-nav-button jee-nav-primary" id="jee-next"><span>Save &amp; next</span> →</button>
                </div>
                <noscript><p>Enable JavaScript to use the timer and save answers.</p></noscript>
            </section>
            <aside class="jee-navigator">
                <div class="jee-navigator-heading">
                    <div><span class="jee-kicker">YOUR PAPER</span><h2>Question map</h2></div>
                    <span class="jee-total-pill">75</span>
                </div>
                <div class="jee-legend" aria-label="Question status">
                    <span><i class="jee-status-dot is-answered"></i> Answered</span>
                    <span><i class="jee-status-dot is-review"></i> Review</span>
                    <span><i class="jee-status-dot is-unanswered"></i> Unanswered</span>
                </div>
                <div class="jee-palette" aria-label="Choose a question">
                    @foreach($questions as $index => $question)
                        <button type="button" data-go="{{ $index }}" aria-label="Question {{ $index + 1 }}">{{ $index + 1 }}</button>
                    @endforeach
                </div>
                <button type="button" class="jee-submit-open" id="jee-finish" disabled>Review and submit <span aria-hidden="true">→</span></button>
                <p class="jee-save-note"><span aria-hidden="true">●</span> Answers save as you go</p>
            </aside>
        </div>
    </div>
    <dialog class="jee-dialog" id="jee-confirm">
        <h2>Submit this mock?</h2>
        <p id="jee-summary"></p>
        <div class="actions"><button type="button" id="jee-submit">Submit answers</button><button type="button" class="secondary" id="jee-continue">Continue test</button></div>
    </dialog>
</div>
<script>
(() => {
    const root = document.getElementById('jee-console');
    const panes = Array.from(root.querySelectorAll('[data-question]'));
    const palette = Array.from(root.querySelectorAll('.jee-palette button'));
    const tabs = Array.from(root.querySelectorAll('.jee-tabs button'));
    const start = performance.now();
    const serverTime = {{ (int) $now }};
    const unlock = {{ (int) $unlock }};
    const deadline = {{ (int) $deadline }};
    const saveUrl = {{ \Illuminate\Support\Js::from(route('neet.save', [$exam->id, $student->id])) }};
    const token = {{ \Illuminate\Support\Js::from(csrf_token()) }};
    const message = document.getElementById('jee-save');
    const finish = document.getElementById('jee-finish');
    const dialog = document.getElementById('jee-confirm');
    const submit = document.getElementById('jee-submit');
    const selected = {{ \Illuminate\Support\Js::from((object) ($state['answers'] ?? [])) }};
    const flagged = {{ \Illuminate\Support\Js::from((object) ($state['review'] ?? [])) }};
    let current = 0, active = false, ending = false, finished = false;
    let queue = Promise.resolve();
    const pending = new Map();
    const now = () => serverTime + (performance.now() - start) / 1000;

    function refreshPalette() {
        let answered = 0;
        palette.forEach((button, index) => {
            const state = flagged[index] ? 'review' : (index in selected ? 'answered' : 'unanswered');
            if (index in selected) answered++;
            button.dataset.state = state;
            button.setAttribute('aria-label', 'Question ' + (index + 1) + ', ' + (state === 'review' ? 'marked for review' : state));
            button.setAttribute('aria-current', String(index === current));
        });
        document.getElementById('jee-progress-label').textContent = answered + ' of ' + panes.length + ' answered';
        const progress = document.querySelector('.jee-progress-track');
        progress.setAttribute('aria-valuenow', String(answered));
        document.getElementById('jee-progress-bar').style.width = (answered / panes.length * 100) + '%';
    }
    function save(payload, quiet = false) {
        const key = 'question' in payload ? payload.question : null;
        if (key !== null) pending.set(key, payload);
        const send = async () => {
            if (finished) return;
            try {
                const response = await fetch(saveUrl, {method:'POST', headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token}, body:JSON.stringify(payload)});
                if (!response.ok) throw new Error('Save failed');
                const data = await response.json();
                if (key !== null && pending.get(key) === payload) pending.delete(key);
                if (data.submitted) {
                    finished = true;
                    window.location.reload();
                } else if (!quiet && pending.size === 0) {
                    message.textContent = 'Saved';
                }
            } catch {
                if (!quiet || pending.size) message.textContent = 'Connection issue. Unsaved changes will retry while this page stays open.';
                if (payload.finish) {
                    submit.disabled = false;
                    ending = false;
                }
            }
        };
        queue = queue.then(send, send);
    }
    function go(index, focusHeading = true) {
        current = Math.max(0, Math.min(panes.length - 1, index));
        panes.forEach((pane, i) => pane.hidden = i !== current);
        tabs.forEach((tab, i) => tab.setAttribute('aria-pressed', String(Math.floor(current / 25) === i)));
        document.getElementById('jee-prev').disabled = current === 0;
        document.getElementById('jee-next').disabled = current === panes.length - 1;
        refreshPalette();
        if (focusHeading) panes[current].querySelector('h2').focus();
        if (active && focusHeading) save({focus:current}, true);
    }
    function answer(index, value) {
        if (value === null) delete selected[index]; else selected[index] = value;
        refreshPalette();
        message.textContent = 'Saving…';
        save({question:index, answer:value, review:!!flagged[index], focus:current});
    }
    function clock() {
        const time = now();
        const writable = time >= unlock && time < deadline && !ending;
        if (writable !== active) {
            active = writable;
            panes.forEach(pane => pane.querySelector('fieldset').disabled = !active);
            finish.disabled = !active;
            if (active) save({focus:current}, true);
        }
        const left = Math.max(0, Math.ceil((time < unlock ? unlock : deadline) - time));
        document.getElementById('jee-clock').textContent = String(Math.floor(left / 60)).padStart(2,'0') + ':' + String(left % 60).padStart(2,'0');
        document.getElementById('jee-phase').textContent = time < unlock ? 'Reading time · answers locked' : (time < deadline ? 'Active exam' : 'Time ended · submitting');
        if (time >= deadline && !ending && !finished) {
            ending = true;
            save({finish:true});
        }
    }
    root.querySelectorAll('[data-go]').forEach(button => button.addEventListener('click', () => go(Number(button.dataset.go))));
    document.getElementById('jee-prev').addEventListener('click', () => go(current - 1));
    document.getElementById('jee-next').addEventListener('click', () => go(current + 1));
    panes.forEach((pane, index) => {
        const number = pane.querySelector('[data-number]');
        pane.querySelectorAll('input[type=radio]').forEach(input => input.addEventListener('change', () => answer(index, input.value)));
        if (number) number.addEventListener('input', () => {
            if (number.value === '' || /^-?\d{1,9}$/.test(number.value)) answer(index, number.value || null);
            else message.textContent = 'Enter a whole number to save this answer.';
        });
        pane.querySelector('[data-clear]').addEventListener('click', () => {
            pane.querySelectorAll('input[type=radio]').forEach(input => input.checked = false);
            if (number) number.value = '';
            answer(index, null);
        });
        const review = pane.querySelector('[data-review]');
        review.addEventListener('click', () => {
            flagged[index] = !flagged[index];
            review.setAttribute('aria-pressed', String(!!flagged[index]));
            refreshPalette();
            save({question:index, answer:selected[index] ?? null, review:!!flagged[index], focus:current});
        });
    });
    finish.addEventListener('click', () => {
        document.getElementById('jee-summary').textContent = Object.keys(selected).length + ' answered. ' + pending.size + ' waiting to save.';
        dialog.showModal();
    });
    document.getElementById('jee-continue').addEventListener('click', () => dialog.close());
    submit.addEventListener('click', () => {
        for (const payload of pending.values()) save(payload, true);
        queue = queue.then(() => {
            if (pending.size && now() < deadline) {
                document.getElementById('jee-summary').textContent = 'Some answers still need to save. Check your connection or continue the test.';
                submit.disabled = false;
                return;
            }
            ending = true;
            dialog.close();
            clock();
            save({finish:true});
        });
        submit.disabled = true;
    });
    setInterval(() => {
        if (active && !document.hidden) {
            for (const payload of pending.values()) save(payload, true);
            save({focus:current}, true);
        }
    }, 15000);
    go(0, false);
    clock();
    setInterval(clock, 1000);
})();
</script>
@endsection
