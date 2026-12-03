@extends('layouts.workspace')
@section('title', 'Live JEE mock')
@section('content')
@include('jee.style')
@include('jee.math')
<div class="jee-surface" id="jee-console">
    <div class="jee-hero">
        <h1>{{ $exam->title }}</h1><p>Class {{ $exam->grade }} · Set {{ $attempt->paper_set }} · 75 questions</p>
        <p><span id="jee-phase">Connecting to timer</span> · <span id="jee-clock" class="jee-clock" role="timer" aria-live="off">--:--</span></p>
    </div>
    <div class="jee-console">
        <section>
            <nav class="jee-tabs actions" aria-label="Subjects">
                @foreach(['Physics', 'Chemistry', 'Mathematics'] as $index => $subject)
                    <button type="button" class="secondary" data-go="{{ $index * 25 }}" aria-pressed="false">{{ $subject }}</button>
                @endforeach
            </nav>
            @foreach($questions as $index => $question)
                <article class="jee-question" data-question="{{ $index }}" @if($index !== 0) hidden @endif>
                    <h2 tabindex="-1">Question {{ $index + 1 }} · {{ $question['subject'] }}</h2>
                    <p class="jee-math">{{ $question['question'] }}</p>
                    <fieldset disabled>
                        <legend>{{ $question['kind'] === 'mcq' ? 'Choose one option' : 'Enter an integer' }}</legend>
                        @if($question['kind'] === 'mcq')
                            <div class="jee-options">
                                @foreach($question['options'] as $letter => $option)
                                    <label><input type="radio" name="q{{ $index }}" value="{{ $letter }}" @checked(($state['answers'][$index] ?? null) === $letter)>
                                    <strong>{{ $letter }}</strong><span class="jee-math">{{ $option }}</span></label>
                                @endforeach
                            </div>
                        @else
                            <input type="text" inputmode="text" data-number maxlength="10" autocomplete="off" aria-label="Integer answer"
                                value="{{ $state['answers'][$index] ?? '' }}" placeholder="Example 24 or -7">
                        @endif
                        <div class="actions">
                            <button type="button" class="secondary" data-clear>Clear answer</button>
                            <button type="button" class="secondary" data-review aria-pressed="{{ !empty($state['review'][$index]) ? 'true' : 'false' }}">Mark for review</button>
                        </div>
                    </fieldset>
                </article>
            @endforeach
            <div class="actions">
                <button type="button" class="secondary" id="jee-prev">Previous</button>
                <button type="button" class="secondary" id="jee-next">Next question</button>
            </div>
            <p id="jee-save" role="status" aria-live="polite"></p>
            <noscript><p>Enable JavaScript to use the timer and save answers.</p></noscript>
        </section>
        <section>
            <h2>Question palette</h2>
            <p class="jee-legend">Answered · Unanswered · Marked for review</p>
            <div class="jee-palette">
                @foreach($questions as $index => $question)
                    <button type="button" data-go="{{ $index }}" aria-label="Question {{ $index + 1 }}">{{ $index + 1 }}</button>
                @endforeach
            </div>
            <div class="actions"><button type="button" id="jee-finish" disabled>Review and submit</button></div>
        </section>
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
    const saveUrl = {{ \Illuminate\Support\Js::from(route('jee.save', [$exam->id, $student->id])) }};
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
        palette.forEach((button, index) => {
            const state = flagged[index] ? 'review' : (index in selected ? 'answered' : 'unanswered');
            button.dataset.state = state;
            button.setAttribute('aria-label', 'Question ' + (index + 1) + ', ' + (state === 'review' ? 'marked for review' : state));
            button.setAttribute('aria-current', String(index === current));
        });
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
