@php
    $subjects = collect($questions)->pluck('subject')->unique()->values();
    $total = count($questions);
@endphp
@include('jee.style')
@include('jee.math')
<style>
#mock-map-filter { display:block; width:100%; margin:.35rem 0 .8rem; padding:.55rem; font:inherit; border:1px solid #8b82ac; border-radius:.5rem; }
#jee-console [hidden] { display:none; }
#jee-console :focus-visible { outline:3px solid #7661cc; outline-offset:3px; }
#jee-console.cbt-locked .jee-main, #jee-console.cbt-locked .jee-exam-header { filter:blur(14px); pointer-events:none; user-select:none; }
#cbt-lock-overlay { position:fixed; inset:0; z-index:60; display:grid; place-items:center; background:rgba(10,14,28,.88); color:#fff; padding:1rem; text-align:center; }
#cbt-lock-overlay[hidden] { display:none; }
#cbt-lock-overlay .cbt-lock-card { max-width:32rem; }
#cbt-lock-overlay button { padding:.8rem 1.4rem; border-radius:.7rem; border:0; font:inherit; font-weight:700; cursor:pointer; }
#cbt-warning { margin:.6rem 0; padding:.6rem .9rem; border:1px solid #f0b35b; border-radius:.6rem; background:#fff8e8; color:#6b4a00; }
#cbt-warning[hidden] { display:none; }
.jee-progress-row { grid-template-columns:auto auto minmax(60px,1fr) auto; }
#jee-refresh-questions { min-height:40px; padding:.45rem .9rem; border-radius:10px; border:1px solid #4dc6a1; background:#14532d; color:#eafff4; font:inherit; font-weight:700; cursor:pointer; white-space:nowrap; }
#jee-refresh-questions:hover:not(:disabled) { background:#1e7a4f; }
#jee-refresh-questions:disabled { opacity:.55; cursor:wait; }
#jee-toast { position:fixed; left:50%; bottom:1.2rem; transform:translateX(-50%); z-index:70; max-width:min(92vw,34rem); padding:.75rem 1.1rem; border-radius:.7rem; background:#14532d; color:#eafff4; font-weight:700; text-align:center; box-shadow:0 12px 40px #03071488; }
#jee-toast[hidden] { display:none; }
.jee-shortcuts-help { margin:.6rem 0 0; color:inherit; opacity:.72; font-size:.78rem; text-align:center; }
html { scroll-behavior:smooth; }
@media (prefers-reduced-motion: reduce) { html { scroll-behavior:auto; } }
@if(!empty($demo) && !empty($proofread))
#proofread-bar { margin-top:1rem; padding:1rem; border:1px solid #367c6b; border-radius:.8rem; background:linear-gradient(160deg,#131e34,#101828); color:#edf3ff; box-shadow:0 12px 40px #03071455; }
#proofread-bar[hidden], .proofread-panel[hidden] { display:none; }
#proofread-bar .pr-actions { display:flex; flex-wrap:wrap; gap:.6rem; margin-top:.6rem; }
#proofread-bar button { position:relative; padding:.75rem 1.1rem; border-radius:.6rem; border:1px solid #367c6b; font:inherit; font-weight:700; cursor:pointer; background:#18243d; color:#e7eeff; }
#proofread-bar button:hover { background:#1e2d4a; border-color:#4dc6a1; }
#pr-done { background:#1e7a4f !important; border-color:#2e9e6b !important; color:#fff !important; font-size:1.05rem; }
#pr-done.is-done { background:#14532d !important; color:#b1f0da !important; }
#proofread-bar button[data-shortcut]::after { content:attr(data-shortcut); position:absolute; left:50%; bottom:calc(100% + 6px); transform:translateX(-50%); background:#0b1020; border:1px solid #367c6b; color:#b1f0da; padding:.3rem .55rem; border-radius:.4rem; font-size:.8rem; font-weight:600; white-space:nowrap; opacity:0; pointer-events:none; transition:opacity .15s; z-index:5; }
#proofread-bar button[data-shortcut]:hover::after, #proofread-bar button[data-shortcut]:focus-visible::after { opacity:1; }
#pr-status, #pr-progress { color:#b9c6dd; }
#pr-message { color:#9edfc8; }
#pr-attempts-warning { padding:.6rem .8rem; border:1px solid #8a6d2f; border-radius:.6rem; background:#2b2410; color:#ffd98a; }
.proofread-panel { margin-top:.8rem; padding:.8rem; border:1px solid #2b3955; border-radius:.6rem; background:#101a2d; color:#edf3ff; }
.proofread-panel label { display:block; margin:.5rem 0; font-weight:600; color:#dbe6f7; }
.proofread-panel input, .proofread-panel select, .proofread-panel textarea { width:100%; padding:.55rem; font:inherit; border:1px solid #435473; border-radius:.45rem; box-sizing:border-box; background:#0f1729; color:#f2f5ff; color-scheme:dark; }
.proofread-panel input::placeholder, .proofread-panel textarea::placeholder { color:#70809d; }
.jee-palette button .pr-tick { color:#4dc6a1; font-weight:900; }
.jee-palette button .pr-flag { color:#ff82ac; font-weight:900; }
/* Faculty only: correct answer highlighted (never rendered for students) */
.jee-exam-shell .jee-option.is-answer-key { border-color:#2e9e6b; background:linear-gradient(145deg,#17352c,#12291f); box-shadow:inset 0 0 0 1px #2e9e6b88,0 0 0 1px #2e9e6b44; color:#eafff4; }
.jee-exam-shell .jee-option.is-answer-key .jee-option-letter { border-color:#2e9e6b; background:#1e7a4f; color:#fff; }
.pr-answer-badge { margin-left:auto; flex:0 0 auto; padding:.22rem .6rem; border:1px solid #2e9e6b; border-radius:99px; background:#14532d; color:#b1f0da; font-size:.75rem; font-weight:800; white-space:nowrap; }
.pr-numeric-answer { display:inline-flex; align-items:center; gap:.45rem; margin-top:.7rem; padding:.5rem .85rem; border:1px solid #2e9e6b; border-radius:.65rem; background:linear-gradient(145deg,#17352c,#12291f); color:#b1f0da; font-weight:800; }
.pr-solution { margin-top:1rem; padding:1rem; border:1px solid #2e9e6b; border-radius:.8rem; background:linear-gradient(160deg,#12291f,#101a2d); color:#edf3ff; }
.pr-solution h3 { margin:0 0 .5rem; color:#b1f0da; font-size:1rem; }
.pr-solution .pr-solution-body { line-height:1.65; overflow-wrap:anywhere; }
.pr-solution img { max-width:100%; height:auto; border-radius:.5rem; }
.pr-solution table { border-collapse:collapse; max-width:100%; }
.pr-solution td, .pr-solution th { border:1px solid #435473; padding:.35rem .55rem; }
@endif
</style>
<div class="jee-surface jee-exam-shell" id="jee-console">
    <header class="jee-exam-header">
        <span class="jee-brand" aria-label="Simplify Connect">
            <img src="{{ route('brand.asset', ['file' => 'horizontal'], false) }}" width="172" height="54" alt="Simplify Connect">
        </span>
        <div class="jee-exam-context">
            <strong>{{ $exam->title }}</strong>
            <span>Class {{ $exam->grade }} <i aria-hidden="true"></i> {{ (!empty($demo) || $attempt->paper_set === 'O') ? 'Original' : 'Set '.$attempt->paper_set }} <i aria-hidden="true"></i> {{ $total }} questions</span>
        </div>
        <div class="jee-timer-card" aria-label="Exam timer">
            <span id="jee-phase" class="jee-phase">Connecting to timer</span>
            <span id="jee-clock" class="jee-clock" role="timer" aria-live="off">--:--</span>
        </div>
        @if(!empty($demo))
        <form method="post" action="{{ route($module.'.reset', [$exam->id, $student->id]) }}" data-inline-confirm="Reset this demo attempt and start fresh?">
            @csrf <button type="submit">Reset demo attempt</button>
        </form>
        @endif
    </header>
    <div id="cbt-lock-overlay" hidden role="alertdialog" aria-labelledby="cbt-lock-title" aria-describedby="cbt-lock-text">
        <div class="cbt-lock-card">
            <h2 id="cbt-lock-title">Exam locked</h2>
            <p id="cbt-lock-text">This CBT exam runs in fullscreen. The timer keeps running. Leaving fullscreen, switching tabs or windows is recorded as a violation; <span class="violation-limit">3</span> violations auto-submit your exam.</p>
            <p id="cbt-lock-count" role="status"></p>
            <button type="button" id="cbt-enter-fullscreen">Enter fullscreen and continue</button>
        </div>
    </div>
    <div class="jee-main">
        <p id="cbt-warning" hidden role="alert"></p>
        <div class="jee-progress-row">
            <span>Progress</span>
            <strong id="jee-progress-label">0 of {{ $total }} answered</strong>
            <div class="jee-progress-track" role="progressbar" aria-label="Answered questions" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="0">
                <span id="jee-progress-bar"></span>
            </div>
            @if(!empty($demo))<button type="button" id="jee-skip-reading" title="Demo only: skip reading time and start answering">⏭ Skip reading time</button>@endif
            <button type="button" id="jee-refresh-questions" title="Get the latest question corrections now — your answers and timer stay safe">↻ Refresh questions</button>
        </div>
        <div id="jee-toast" role="status" aria-live="polite" hidden></div>
        <div class="jee-console">
            <section class="jee-stage" aria-label="Exam question">
                <nav class="jee-tabs" aria-label="Subjects">
                    @foreach($subjects as $subject)
                        <button type="button" class="jee-subject-tab" data-go="{{ collect($questions)->search(fn ($question) => $question['subject'] === $subject) }}" data-subject="{{ $subject }}" aria-pressed="false">
                            <span class="jee-subject-dot" aria-hidden="true"></span>{{ $subject }}
                        </button>
                    @endforeach
                </nav>
                @foreach($questions as $index => $question)
                    <article class="jee-question" data-question="{{ $index }}" data-subject="{{ $question['subject'] }}" @if($index !== 0) hidden @endif>
                        <div class="jee-question-meta">
                            <span class="jee-question-number">Question {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="jee-subject-tag">{{ $question['subject'] }}</span>
                            <span class="jee-kind-tag">{{ $question['kind'] === 'mcq' ? 'Single correct' : 'Numerical answer' }}</span>
                        </div>
                        <h2 tabindex="-1" class="jee-prompt-heading">Question {{ $index + 1 }}</h2>
                        <div class="jee-question-copy jee-math">@if(!empty($question['question_html'])){!! $question['question_html'] !!}@else{{ $question['question'] }}@endif</div>
                        <fieldset disabled class="jee-answer-set">
                            <legend>{{ $question['kind'] === 'mcq' ? 'Choose one answer' : 'Enter your numerical answer' }}</legend>
                            @if($question['kind'] === 'mcq')
                                <div class="jee-options">
                                    @foreach($question['options'] as $letter => $option)
                                        @php $isAnswerKey = !empty($demo) && !empty($proofread) && strtoupper((string) $letter) === strtoupper((string) ($proofread['rows'][$index]['display_answer'] ?? '')); @endphp
                                        <label class="jee-option @if($isAnswerKey) is-answer-key @endif" title="Shortcut: Ctrl+{{ $letter }} — select option {{ $letter }}">
                                            <input type="radio" name="q{{ $index }}" value="{{ $letter }}" @checked(($state['answers'][$index] ?? null) === $letter)>
                                            <span class="jee-option-letter">{{ $letter }}</span>
                                            <span class="jee-math jee-option-copy">@if(!empty($question['options_html'][$letter])){!! $question['options_html'][$letter] !!}@else{{ $option }}@endif</span>
                                            @if($isAnswerKey)<span class="pr-answer-badge">✓ Answer key</span>@endif
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <label class="jee-numeric-label" for="jee-answer-{{ $index }}">Your answer</label>
                                <input id="jee-answer-{{ $index }}" class="jee-numeric-input" type="text" inputmode="text" data-number maxlength="10" autocomplete="off" aria-label="Integer answer"
                                    value="{{ $state['answers'][$index] ?? '' }}" placeholder="Enter an integer">
                                @if(!empty($demo) && !empty($proofread))<div><span class="pr-numeric-answer">✓ Answer key: {{ $proofread['rows'][$index]['display_answer'] ?? '' }}</span></div>@endif
                            @endif
                            <div class="jee-question-tools">
                                <button type="button" class="jee-tool-button" data-clear>Clear response</button>
                                <button type="button" class="jee-tool-button" data-review title="Shortcut: Ctrl+M — mark for review" aria-pressed="{{ !empty($state['review'][$index]) ? 'true' : 'false' }}">
                                    <span aria-hidden="true">◇</span> Mark for review
                                </button>
                            </div>
                        </fieldset>
                        @if(!empty($demo) && !empty($proofread))
                        <section class="pr-solution" aria-label="Faculty answer and solution">
                            <h3>✓ Answer key: {{ $proofread['rows'][$index]['display_answer'] ?? '' }} · Worked solution (faculty only)</h3>
                            <div class="pr-solution-body jee-math">@if(!empty($proofread['rows'][$index]['solution_html'])){!! $proofread['rows'][$index]['solution_html'] !!}@elseif(!empty($proofread['rows'][$index]['solution'])){{ $proofread['rows'][$index]['solution'] }}@else<em>Solution not added yet — use Change to add it.</em>@endif</div>
                        </section>
                        @endif
                    </article>
                @endforeach
                <div class="jee-question-navigation">
                    <button type="button" class="jee-nav-button" id="jee-prev" title="Shortcut: Ctrl+Left — previous question">← <span>Previous</span></button>
                    <span class="jee-save-state" id="jee-save" role="status" aria-live="polite"></span>
                    <button type="button" class="jee-nav-button jee-nav-primary" id="jee-next" title="Shortcut: {{ !empty($demo) && !empty($proofread) ? 'Ctrl+Right — next question' : 'Ctrl+Enter — save and next question' }}"><span>Save &amp; next</span> →</button>
                </div>
                <p class="jee-shortcuts-help">Keyboard: {{ !empty($demo) && !empty($proofread) ? 'Ctrl+Enter proof read done & next' : 'Ctrl+Enter save & next' }} · Ctrl+←/→ prev/next · Ctrl+A–D options · Ctrl+M review</p>
                @if(!empty($demo) && !empty($proofread))
                <section id="proofread-bar" aria-label="Faculty proofread">
                    <strong>Faculty proofread</strong>
                    <span id="pr-progress"></span>
                    <div id="pr-status" role="status"></div>
                    <div class="pr-actions">
                        <button type="button" id="pr-done" title="Shortcut: Ctrl+Enter — proof read done and next question" data-shortcut="Ctrl+Enter">✓ Proof read done</button>
                        <button type="button" id="pr-error-open" title="Shortcut: Ctrl+E — mention error" data-shortcut="Ctrl+E">⚠ Mention error</button>
                        <button type="button" id="pr-change-open" title="Shortcut: Ctrl+K — change / edit question" data-shortcut="Ctrl+K">✎ Change</button>
                    </div>
                    <p id="pr-message" role="status" aria-live="polite"></p>
                    <form id="pr-error-panel" class="proofread-panel" hidden>
                        <label>Error type
                            <select id="pr-error-type">@foreach($proofread['error_types'] as $type)<option>{{ $type }}</option>@endforeach</select></label>
                        <label>Comment / error mention
                            <textarea id="pr-error-note" rows="3" required placeholder="Mention the error clearly for admin / next exam"></textarea></label>
                        <button type="submit">Save error mention</button>
                    </form>
                    <form id="pr-change-panel" class="proofread-panel" hidden>
                        <p>Change this question like the question editor. Options and answer key below are the <strong>original A–D</strong> (exam screen may shuffle display order).</p>
                        <p id="pr-attempts-warning" hidden></p>
                        <label>Question <textarea id="pr-question" rows="5" required></textarea></label>
                        <label>Option A <textarea id="pr-option-a" rows="2"></textarea></label>
                        <label>Option B <textarea id="pr-option-b" rows="2"></textarea></label>
                        <label>Option C <textarea id="pr-option-c" rows="2"></textarea></label>
                        <label>Option D <textarea id="pr-option-d" rows="2"></textarea></label>
                        <label>Answer key (A/B/C/D or numerical) <input id="pr-answer" required></label>
                        <label>Solution <textarea id="pr-solution" rows="5" required></textarea></label>
                        <label id="pr-confirm-wrap" hidden><input type="checkbox" id="pr-confirm-attempts" style="width:auto"> I confirm changing this question even though real student attempts exist (their answers/scores stay unchanged).</label>
                        <button type="submit" id="pr-save" title="Shortcut: Ctrl+S — save rectified and next question" data-shortcut="Ctrl+S">Save rectified</button>
                    </form>
                </section>
                @endif
                <noscript><p>Enable JavaScript to use the timer and save answers.</p></noscript>
            </section>
            <aside class="jee-navigator">
                <div class="jee-navigator-heading">
                    <div><span class="jee-kicker">YOUR PAPER</span><h2>Question map</h2></div>
                    <span class="jee-total-pill">{{ $total }}</span>
                </div>
                <div class="jee-legend" aria-label="Question status">
                    <span><i class="jee-status-dot is-answered"></i> Answered</span>
                    <span><i class="jee-status-dot is-review"></i> Review</span>
                    <span><i class="jee-status-dot is-unanswered"></i> Unanswered</span>
                    @if(!empty($demo) && !empty($proofread))<span><span class="pr-tick">✓</span> Proofread done</span><span><span class="pr-flag">⚠</span> Error mentioned</span>@endif
                </div>
                <label for="mock-map-filter">Show questions</label>
                <select id="mock-map-filter">
                    <option value="all">All questions</option>
                    <option value="unanswered">Unanswered</option>
                    <option value="review">Marked for review</option>
                    <option value="subject">Current subject</option>
                    @if(!empty($demo) && !empty($proofread))<option value="proofread-not-done">Proofread not done</option><option value="proofread-errors">Errors mentioned</option>@endif
                </select>
                <p id="mock-map-empty" hidden>No questions match this filter.</p>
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
    let serverTime = {{ (int) $now }};
    let unlock = {{ (int) $unlock }};
    let deadline = {{ (int) $deadline }};
    let paused = {{ !empty($state['emergency_paused_at']) ? 'true' : 'false' }};
    let deadlineCheck = false;
    const demo = {{ !empty($demo) ? 'true' : 'false' }}; // faculty demo: no timer, no CBT lock
    const saveUrl = {{ \Illuminate\Support\Js::from(route($module.'.save', [$exam->id, $student->id])) }};
    let contentVersion = {{ \Illuminate\Support\Js::from($contentVersion ?? null) }}; // realtime question sync
    const token = {{ \Illuminate\Support\Js::from(csrf_token()) }};
    const message = document.getElementById('jee-save');
    const finish = document.getElementById('jee-finish');
    const dialog = document.getElementById('jee-confirm');
    const submit = document.getElementById('jee-submit');
    const selected = {{ \Illuminate\Support\Js::from((object) ($state['answers'] ?? [])) }};
    const flagged = {{ \Illuminate\Support\Js::from((object) ($state['review'] ?? [])) }};
    const filter = document.getElementById('mock-map-filter');
    const proofread = {{ \Illuminate\Support\Js::from($proofread ?? null) }};
    const prDone = new Set(proofread ? proofread.done : []);
    const prErrors = new Set(proofread ? proofread.errors : []);
    const prBase = {{ \Illuminate\Support\Js::from(url('/'.$module.'/'.$exam->id.'/'.$student->id.'/proofread')) }};
    let current = 0, active = false, ending = false, finished = false;
    let violationLimit = {{ \App\Services\MockExamEmergencyExtend::violationLimitFor($state ?? [], $exam ?? null, isset($student) ? (string) $student->roll : null) }};
    document.querySelectorAll('.violation-limit').forEach(e=>e.textContent=violationLimit);
    let violationCount = {{ (int) ($state['violation_count'] ?? count($state['violations'] ?? [])) }};
    let enteredFullscreen = false, lastViolationAt = 0;
    const lockOverlay = document.getElementById('cbt-lock-overlay');
    const lockCount = document.getElementById('cbt-lock-count');
    const warning = document.getElementById('cbt-warning');
    const fullscreenSupported = typeof document.documentElement.requestFullscreen === 'function';
    let queue = Promise.resolve();
    const pending = new Map();
    const offlineKey = 'academy-mock-pending:' + new URL(saveUrl, window.location.href).pathname;
    try {
        const stored = JSON.parse(sessionStorage.getItem(offlineKey) || '[]');
        stored.forEach(([index, payload]) => pending.set(Number(index), payload));
    } catch {
        sessionStorage.removeItem(offlineKey);
    }
    function persistPending() {
        if (pending.size) sessionStorage.setItem(offlineKey, JSON.stringify(Array.from(pending.entries())));
        else sessionStorage.removeItem(offlineKey);
    }
    let flushTimer = null; let lastFlushAt = 0; let finalFlushAt = 0; let lastDeadlineAt = 0; function scheduleFlush(delay = 3000) { if (flushTimer || finished || demo) return; flushTimer = setTimeout(() => { flushTimer = null; retryPending(true); }, delay); } const now = () => serverTime + (performance.now() - start) / 1000;

    function refreshPalette() {
        let answered = 0, visible = 0;
        palette.forEach((button, index) => {
            const state = flagged[index] ? 'review' : (index in selected ? 'answered' : 'unanswered');
            if (index in selected) answered++;
            button.dataset.state = state;
            const srcNo = proofread ? proofread.rows[index].source_number : null;
            if (proofread) {
                button.innerHTML = (index + 1)
                    + (prDone.has(srcNo) ? ' <span class="pr-tick" aria-hidden="true">✓</span>' : '')
                    + (prErrors.has(srcNo) ? ' <span class="pr-flag" aria-hidden="true">⚠</span>' : '');
            }
            const matches = filter.value === 'all'
                || (filter.value === 'unanswered' && !(index in selected))
                || (filter.value === 'review' && !!flagged[index])
                || (filter.value === 'subject' && panes[index].dataset.subject === panes[current].dataset.subject)
                || (filter.value === 'proofread-not-done' && proofread && !prDone.has(srcNo))
                || (filter.value === 'proofread-errors' && proofread && prErrors.has(srcNo));
            button.hidden = !matches;
            if (matches) visible++;
            button.setAttribute('aria-label', 'Question ' + (index + 1) + ', ' + (state === 'review' ? 'marked for review' : state));
            button.setAttribute('aria-current', String(index === current));
        });
        document.getElementById('mock-map-empty').hidden = visible > 0;
        document.getElementById('jee-progress-label').textContent = answered + ' of ' + panes.length + ' answered';
        const progress = document.querySelector('.jee-progress-track');
        progress.setAttribute('aria-valuenow', String(answered));
        document.getElementById('jee-progress-bar').style.width = (answered / panes.length * 100) + '%';
    }
    let toastTimer = null;
    function showToast(text) {
        const toast = document.getElementById('jee-toast');
        toast.textContent = text;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => { toast.hidden = true; }, 4000);
    }
    // Swap question/option HTML in place; inputs (checked answers,
    // numerical values), timer, focus and fullscreen untouched.
    function applyQuestions(data) {
        if (!Array.isArray(data.questions) || data.questions.length !== panes.length) return false;
        data.questions.forEach((q, i) => {
            const copy = panes[i].querySelector('.jee-question-copy');
            if (copy) { copy.innerHTML = q.question_html || ''; if (!q.question_html) copy.textContent = q.question || ''; delete copy.dataset.mathRendered; }
            panes[i].querySelectorAll('.jee-option').forEach(label => {
                const letter = label.querySelector('input[type=radio]')?.value;
                const opt = label.querySelector('.jee-option-copy');
                if (opt && letter && q.options) { opt.innerHTML = (q.options_html && q.options_html[letter]) || ''; if (!(q.options_html && q.options_html[letter])) opt.textContent = q.options[letter] || ''; delete opt.dataset.mathRendered; }
            });
        });
        if (window.typesetMath) window.typesetMath(root);
        return true;
    }
    function save(payload, quiet = false) {
        const key = 'question' in payload ? payload.question : null;
        if (key !== null) {
            pending.set(key, payload);
            persistPending();
        }
        const send = async () => {
            if (finished) return;
            try {
                let response;
                try {
                    const controller = new AbortController(); setTimeout(() => controller.abort(), 8000); response = await fetch(saveUrl, {method:'POST', signal:controller.signal, headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token}, body:JSON.stringify({...payload, content_version:contentVersion})});
                } catch {
                    response = null;
                }
                if (response?.status === 401) {
                    finished = true;
                    message.textContent = 'Logged out: this account was logged in on another device. Your saved answers are safe — log in again to continue the exam.';
                    warning.hidden = false;
                    warning.textContent = message.textContent;
                    return;
                }
                if (response?.ok) {
                    const data = await response.json();
                    if (key !== null && pending.get(key) === payload) pending.delete(key);
                    persistPending();
                    if (pending.size === 0 && navigator.onLine) message.textContent = 'All answers saved';
                    if (typeof data.violation_limit === 'number') violationLimit = data.violation_limit;
                    // Server clock/deadline is authoritative (emergency extend/pause).
                    if (typeof data.server_now === 'number') serverTime = data.server_now - (performance.now() - start) / 1000;
                    if (typeof data.unlock === 'number') unlock = data.unlock;
                    if (typeof data.deadline === 'number') deadline = data.deadline;
                    if (typeof data.paused === 'boolean') paused = data.paused;
                    if (deadlineCheck && !data.submitted) {
                        deadlineCheck = false;
                        if (now() >= deadline && !paused) { save({finish:true}); }
                        else { ending = false; message.textContent = paused ? 'Exam paused by admin. Answers are locked until resume.' : 'Extra time added. Continue your exam.'; }
                    }
                    if (typeof data.violation_count === 'number') {
                        violationCount = data.violation_count;
                        if (violationCount > 0 && !data.submitted) {
                            warning.hidden = false;
                            warning.textContent = 'Warning: ' + violationCount + ' of ' + violationLimit + ' CBT lock violations recorded. At ' + violationLimit + ' violations your exam is auto-submitted.';
                            lockCount.textContent = warning.textContent;
                        }
                    }
                    if (applyQuestions(data)) {
                        message.textContent = 'Question updated by faculty — your answers are safe.';
                        showToast('Question updated by faculty — your answers are safe.');
                    }
                    if (typeof data.content_version === 'string') contentVersion = data.content_version;
                    if (data.submitted) {
                        finished = true;
                        window.location.reload();
                    } else if (!quiet && pending.size === 0) {
                        message.textContent = 'Saved';
                    }
                    return;
                }
                if (key !== null && pending.get(key) === payload && !finished) {
                    message.textContent = 'Connection interrupted. This answer is stored on this device and will retry.'; scheduleFlush(deadline - now() <= 120 ? 2000 : 5000);
                }
                if (payload.finish) {
                    submit.disabled = false;
                    ending = false;
                }
                if (deadlineCheck) { deadlineCheck = false; ending = false; }
            } catch {
                if (!quiet || pending.size) message.textContent = 'Could not confirm the save. Your answer remains queued for retry.'; if (pending.size) scheduleFlush(deadline - now() <= 120 ? 2000 : 5000);
                if (payload.finish) {
                    submit.disabled = false;
                    ending = false;
                }
            }
        };
        queue = queue.then(send, send);
    }
    function flushPending() { retryPending(true); return queue; } function retryPending(force = false) { if (paused || (!demo && now() < unlock)) return; const stamp = Date.now(); if (!force && stamp - lastFlushAt < 2000) return; lastFlushAt = stamp;
        if (!navigator.onLine || finished) return;
        for (const payload of pending.values()) save(payload, true);
        if (pending.size === 0 && navigator.onLine) message.textContent = 'All answers saved';
    }
    function applyPendingToUi() { for (const [index, payload] of pending.entries()) { if (!panes[index]) continue; if (payload.answer === null || payload.answer === undefined) delete selected[index]; else selected[index] = payload.answer; flagged[index] = !!payload.review; panes[index].querySelectorAll('input[type=radio]').forEach(input => input.checked = input.value === payload.answer); const number = panes[index].querySelector('[data-number]'); if (number) number.value = payload.answer ?? ''; } if (pending.size) { refreshPalette(); message.textContent = 'Restored unsaved answers from this device. Saving...'; } } applyPendingToUi(); if (pending.size) scheduleFlush(500); window.addEventListener('online', retryPending); document.addEventListener('visibilitychange', () => { if (!document.hidden && !finished && (active || pending.size)) { flushPending(); if (active) { flushPending(); save({focus:current}, true); } } });
    window.addEventListener('pagehide', () => { if (!finished && !paused && (demo || now() >= unlock)) { for (const payload of pending.values()) fetch(saveUrl, {method:'POST', keepalive:true, headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token}, body:JSON.stringify({...payload, content_version:contentVersion})}).catch(() => {}); if (!demo && now() >= deadline) fetch(saveUrl, {method:'POST', keepalive:true, headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token}, body:JSON.stringify({finish:true, content_version:contentVersion})}).catch(() => {}); }
        if (!active || finished || pending.size === 0) return;
        persistPending();
    });
    function go(index, focusHeading = true) {
        current = Math.max(0, Math.min(panes.length - 1, index));
        panes.forEach((pane, i) => pane.hidden = i !== current);
        tabs.forEach(tab => tab.setAttribute('aria-pressed', String(tab.dataset.subject === panes[current].dataset.subject)));
        document.getElementById('jee-prev').disabled = current === 0;
        document.getElementById('jee-next').disabled = current === panes.length - 1;
        refreshPalette();
        if (proofread) updateProofreadBar();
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
        const skipBtn=document.getElementById('jee-skip-reading'); if(skipBtn) skipBtn.hidden = time>=unlock;
        const writable = time >= unlock && time < deadline && !ending && !paused;
        if (writable !== active) {
            active = writable;
            panes.forEach(pane => pane.querySelector('fieldset').disabled = !active);
            finish.disabled = !active;
            if (active) { flushPending(); save({focus:current}, true); }
        }
        const left = Math.max(0, Math.ceil((time < unlock ? unlock : deadline) - time));
        document.getElementById('jee-clock').textContent = (demo && time >= unlock) ? 'No time limit' : [Math.floor(left / 3600), Math.floor(left / 60) % 60, left % 60].map(value => String(value).padStart(2, '0')).join(':');
        document.getElementById('jee-phase').textContent = demo ? (time < unlock ? 'Reading time · answers locked (demo)' : 'Faculty demo · student view') : (paused ? 'Paused by admin · answers locked' : (time < unlock ? 'Reading time · answers locked' : (time < deadline ? 'Active exam' : 'Time ended · submitting')));
        if (!demo && !paused && !finished && time < deadline && deadline - time <= 60 && pending.size && time - finalFlushAt >= 10) { finalFlushAt = time; message.textContent = 'Final minute: saving your answers... stay connected.'; flushPending(); } if (time >= deadline && !ending && !finished && !paused && time - lastDeadlineAt >= 5) { lastDeadlineAt = time;
            // Re-check server deadline first (emergency extend may have moved it).
            ending = true; flushPending(); deadlineCheck = true;
            save({focus:current}, true);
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
    // Heartbeat 10s: answer clicks save immediately; this also
    // polls question-content version so faculty corrections reach
    // writing students realtime (HTML swap, answers untouched).
    // this only retries pending saves and pings focus, so 1000-student
    // load drops ~6x without changing exam behaviour.
    setInterval(() => {
        if (!demo && !finished && !document.hidden && (paused || now() < unlock)) {
            save({focus:current}, true); // learn resume/extend/unlock from server
        } else if (active && !document.hidden) {
            retryPending(); save({focus:current}, true);
        } else if (!demo && (active || ending) && (pending.size || deadline - now() <= 120)) {
            retryPending(); save({focus:current}, true);
        }
    }, 10000);

    const skipReading=document.getElementById('jee-skip-reading');
    if(skipReading) skipReading.addEventListener('click', async()=>{ skipReading.disabled=true;
      try{ const r=await fetch(saveUrl,{method:'POST',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},body:JSON.stringify({skip_reading:true})});
        const d=await r.json(); if(typeof d.unlock==='number') unlock=d.unlock; skipReading.hidden=true; showToast("Reading skipped"); clock();
      }catch{ skipReading.disabled=false; } });
    // Refresh questions button: force-fetch latest corrections now
    // (same sync as heartbeat, immediate). Answers/timer untouched.
    document.getElementById('jee-refresh-questions').addEventListener('click', async event => {
        const button = event.currentTarget;
        if (finished || button.disabled) return;
        button.disabled = true;
        const label = button.textContent;
        button.textContent = 'Refreshing…';
        try {
            await queue; // let any in-flight answer save land first
            const previousVersion = contentVersion;
            const response = await fetch(saveUrl, {method:'POST',
                headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},
                body:JSON.stringify({focus:current, content_version:contentVersion, content_refresh:true})});
            if (!response.ok) throw new Error('refresh failed');
            const data = await response.json();
            const applied = applyQuestions(data);
            if (typeof data.content_version === 'string') contentVersion = data.content_version;
            if (applied && data.content_version !== previousVersion) {
                message.textContent = 'Questions updated — your answers are safe.';
                showToast('✓ Questions updated — your answers are safe.');
            } else {
                message.textContent = 'Already up to date — no question changes.';
                showToast('✓ Already up to date — no question changes.');
            }
            if (data.submitted) { finished = true; window.location.reload(); }
        } catch {
            message.textContent = 'Could not refresh questions. Check connection and tap Refresh again — answers are safe.';
            showToast('Could not refresh. Check connection and tap Refresh again.');
        } finally {
            button.disabled = false;
            button.textContent = label;
        }
    });

    // ---- Exam panel shortcuts (students + faculty, this console only) ----
    // Ctrl+Enter = Save & next question (faculty proofread mode: the
    // proofread handler below owns Ctrl+Enter = proof read done + next),
    // Ctrl+Right = next question, Ctrl+Left = previous question,
    // Ctrl+A/B/C/D = select display option A/B/C/D,
    // Ctrl+M = mark for review toggle.
    // Letter shortcuts never fire while typing (text input/textarea/
    // select/contentEditable, incl. the numerical answer box, so
    // Ctrl+A/C keep their text meaning there); Enter/arrows still work
    // from the numerical box. Nothing fires inside the proofread panels
    // (faculty Ctrl+E/K/S handler owns those) or the submit dialog.
    function isTextEntry(target) {
        if (!(target instanceof Element)) return false;
        if (target.tagName === 'TEXTAREA' || target.tagName === 'SELECT' || target.isContentEditable) return true;
        return target.tagName === 'INPUT'
            && ['text', 'number', 'search', 'password', 'email', 'tel', 'url', ''].includes((target.type || '').toLowerCase());
    }
    function saveAndNext() {
        if (active) save({question:current, answer:selected[current] ?? null,
            review:!!flagged[current], focus:Math.min(current + 1, panes.length - 1)});
        if (current < panes.length - 1) go(current + 1);
    }

    // Plain ArrowUp/ArrowDown = normal page scroll up/down (students +
    // faculty): never navigates questions (only Ctrl+Left/Right do) and
    // generally no preventDefault, so the browser scrolls smoothly
    // (scroll-behavior above). Only when an option radio/checkbox or the
    // numerical box is focused do we step in, because there the native
    // arrow would move the answer selection / do nothing instead of
    // scrolling; then we smooth-scroll the page ourselves. Textareas,
    // selects and text inputs keep their native caret behaviour.
    document.addEventListener('keydown', event => {
        if ((event.key !== 'ArrowUp' && event.key !== 'ArrowDown')
            || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey || dialog.open) return;
        const target = event.target;
        if (!(target instanceof Element)) return;
        if (target.tagName === 'TEXTAREA' || target.tagName === 'SELECT' || target.isContentEditable) return;
        if (target.matches('input[type=radio], input[type=checkbox], [data-number]')) {
            event.preventDefault();
            window.scrollBy({top: event.key === 'ArrowDown' ? 240 : -240, behavior:'smooth'});
        }
    });
    document.addEventListener('keydown', event => {
        if (!(event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey || finished || dialog.open) return;
        const target = event.target;
        if (target instanceof Element && target.closest('[aria-label="Faculty proofread"]')) return;
        const numericBox = target instanceof Element && target.matches('[data-number]');
        const typing = isTextEntry(target);
        const key = event.key.toLowerCase();
        if (event.key === 'Enter') {
            if ((typing && !numericBox) || (demo && proofread)) return; // proofread Ctrl+Enter wins
            event.preventDefault();
            if (!event.repeat) saveAndNext();
        } else if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
            if (typing && !numericBox) return;
            event.preventDefault();
            go(current + (event.key === 'ArrowRight' ? 1 : -1));
        } else if (['a', 'b', 'c', 'd'].includes(key)) {
            if (typing) return;
            const input = panes[current].querySelector('input[type=radio][value="' + key.toUpperCase() + '"]');
            if (!input) return;
            event.preventDefault();
            if (!active || event.repeat || input.checked) return;
            input.checked = true;
            input.dispatchEvent(new Event('change', {bubbles:true}));
            input.focus();
        } else if (key === 'm') {
            if (typing) return;
            event.preventDefault();
            if (active && !event.repeat) panes[current].querySelector('[data-review]').click();
        }
    });

    // ---- Faculty proofread (demo/reviewer only; absent for students) ----
    @if(!empty($demo) && !empty($proofread))
    function prRow() { return proofread.rows[current]; }
    function updateProofreadBar() {
        const row = prRow();
        document.getElementById('pr-progress').textContent =
            ' — ' + prDone.size + '/' + proofread.total + ' proofread by me · '
            + proofread.overall_done + '/' + proofread.total + ' by faculty overall';
        document.getElementById('pr-status').textContent =
            'Question ' + (current + 1) + ' (original Q' + row.source_number + ', ' + row.subject + '): '
            + (prDone.has(row.source_number) ? '✓ proofread done by you' : 'not proofread yet')
            + (prErrors.has(row.source_number) ? ' · ⚠ error mentioned' : '')
            + ' · Answer key: ' + row.answer;
        const doneBtn = document.getElementById('pr-done');
        doneBtn.classList.toggle('is-done', prDone.has(row.source_number));
        doneBtn.textContent = prDone.has(row.source_number) ? '✓ Proof read done — next' : '✓ Proof read done';
        document.getElementById('pr-error-panel').hidden = true;
        document.getElementById('pr-change-panel').hidden = true;
    }
    async function prPost(path, payload) {
        const response = await fetch(prBase + path, {method:'POST',
            headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':token},
            body:JSON.stringify({...payload, content_version:contentVersion})});
        const data = await response.json().catch(() => ({}));
        return {ok: response.ok, status: response.status, data};
    }
    if (proofread) {
        document.getElementById('pr-done').addEventListener('click', async () => {
            const row = prRow();
            const {ok, data} = await prPost('/done', {question_number: row.source_number});
            const msg = document.getElementById('pr-message');
            if (!ok) { msg.textContent = 'Could not save proofread tick. Try again.'; return; }
            prDone.add(row.source_number);
            proofread.overall_done = data.overall_done;
            refreshPalette(); updateProofreadBar();
            // Auto-advance to next un-proofread question (wrap around).
            let next = -1;
            for (let step = 1; step <= panes.length; step++) {
                const i = (current + step) % panes.length;
                if (!prDone.has(proofread.rows[i].source_number)) { next = i; break; }
            }
            if (next === -1) msg.textContent = '🎉 All ' + proofread.total + ' questions proofread by you.';
            else { go(next); msg.textContent = '✓ Saved. Next question.'; }
        });
        document.getElementById('pr-error-open').addEventListener('click', () => {
            const panel = document.getElementById('pr-error-panel');
            panel.hidden = !panel.hidden;
            document.getElementById('pr-change-panel').hidden = true;
            if (!panel.hidden) document.getElementById('pr-error-note').focus();
        });
        document.getElementById('pr-error-panel').addEventListener('submit', async event => {
            event.preventDefault();
            const row = prRow();
            const {ok} = await prPost('/error', {question_number: row.source_number,
                error_type: document.getElementById('pr-error-type').value,
                note: document.getElementById('pr-error-note').value});
            const msg = document.getElementById('pr-message');
            if (!ok) { msg.textContent = 'Could not save error mention. Write a comment and try again.'; return; }
            prErrors.add(row.source_number);
            document.getElementById('pr-error-note').value = '';
            refreshPalette(); updateProofreadBar();
            msg.textContent = '⚠ Error mentioned and saved. Admin will see it in the error inbox.';
        });
        document.getElementById('pr-change-open').addEventListener('click', () => {
            const panel = document.getElementById('pr-change-panel');
            const row = prRow();
            document.getElementById('pr-question').value = row.question;
            document.getElementById('pr-option-a').value = row.option_a;
            document.getElementById('pr-option-b').value = row.option_b;
            document.getElementById('pr-option-c').value = row.option_c;
            document.getElementById('pr-option-d').value = row.option_d;
            document.getElementById('pr-answer').value = row.answer;
            document.getElementById('pr-solution').value = row.solution;
            const warn = document.getElementById('pr-attempts-warning');
            warn.hidden = !(proofread.real_attempts > 0);
            warn.textContent = proofread.real_attempts > 0
                ? '⚠ ' + proofread.real_attempts + ' real student attempt(s) exist. Saved answers/scores will not change.' : '';
            document.getElementById('pr-confirm-wrap').hidden = !(proofread.real_attempts > 0);
            panel.hidden = !panel.hidden;
            document.getElementById('pr-error-panel').hidden = true;
        });
        document.getElementById('pr-change-panel').addEventListener('submit', async event => {
            event.preventDefault();
            const row = prRow();
            const payload = {question_number: row.source_number,
                question: document.getElementById('pr-question').value,
                option_a: document.getElementById('pr-option-a').value,
                option_b: document.getElementById('pr-option-b').value,
                option_c: document.getElementById('pr-option-c').value,
                option_d: document.getElementById('pr-option-d').value,
                answer: document.getElementById('pr-answer').value,
                solution: document.getElementById('pr-solution').value,
                confirm_attempts: document.getElementById('pr-confirm-attempts').checked};
            const {ok, data} = await prPost('/change', payload);
            const msg = document.getElementById('pr-message');
            if (!ok) {
                msg.textContent = data.message || Object.values(data.errors || {}).flat().join(' ')
                    || 'Could not save change. Check all fields.';
                return;
            }
            Object.assign(row, payload);
            msg.textContent = '✎ Saved rectified and synchronized. Reloading to show corrected question…';
            sessionStorage.setItem('proofread-focus', String(window.__prSaveNext ? Math.min(current + 1, panes.length - 1) : current));
            setTimeout(() => window.location.reload(), 600);
        });
        // Keyboard shortcuts (faculty proofread only, 2-key):
        // Ctrl+Enter = proof read done + next question,
        // Ctrl+S = save rectified + next (Change panel open; browser
        // save dialog always prevented), Ctrl+E = mention error,
        // Ctrl+K = change/edit. Never fire while typing in a text
        // input/textarea/select/contentEditable, except Ctrl+S save.
        // Shortcut shown only in the hover tooltip, not on the button.
        document.addEventListener('keydown', event => {
            const target = event.target;
            const typing = isTextEntry(target)
                && !(target instanceof Element && target.matches('[data-number]'));
            if (!event.ctrlKey && !event.metaKey) return;
            const key = event.key.toLowerCase();
            const changePanel = document.getElementById('pr-change-panel');
            if (key === 's') {
                event.preventDefault();
                if (!changePanel.hidden) {
                    window.__prSaveNext = true;
                    changePanel.requestSubmit();
                }
                return;
            }
            if (typing || event.altKey) return;
            if (event.key === 'Enter') { event.preventDefault(); document.getElementById('pr-done').click(); }
            else if (key === 'e') { event.preventDefault(); document.getElementById('pr-error-open').click(); }
            else if (key === 'k') { event.preventDefault(); document.getElementById('pr-change-open').click(); }
        });
    }

    @endif

    // ---- CBT lock: fullscreen, tab/window violation detection, deterrents ----
    // A web page cannot stop another device/app; this records and penalises
    // leaving this exam window. True lockdown needs a kiosk/SEB client.
    function showLock() {
        if (demo || !fullscreenSupported || finished) return;
        root.classList.add('cbt-locked');
        lockOverlay.hidden = false;
        if (violationCount > 0) lockCount.textContent = violationCount + ' of ' + violationLimit + ' violations recorded. At ' + violationLimit + ', your exam is auto-submitted.';
        document.getElementById('cbt-enter-fullscreen').focus();
    }
    function hideLock() {
        root.classList.remove('cbt-locked');
        lockOverlay.hidden = true;
    }
    function enterFullscreen() {
        if (!fullscreenSupported) { hideLock(); return; }
        document.documentElement.requestFullscreen().then(hideLock).catch(showLock);
    }
    function reportViolation(type) {
        if (demo || finished) return;
        const stamp = Date.now();
        if (stamp - lastViolationAt < 3000) return; // blur+hidden+fullscreen fire together
        lastViolationAt = stamp;
        save({violation:type});
    }
    document.getElementById('cbt-enter-fullscreen').addEventListener('click', enterFullscreen);
    document.addEventListener('fullscreenchange', () => {
        if (document.fullscreenElement) {
            enteredFullscreen = true;
            hideLock();
        } else if (!finished) {
            if (enteredFullscreen) reportViolation('fullscreen_exit');
            showLock();
        }
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && !finished) {
            reportViolation('tab_hidden');
            showLock();
        }
    });
    window.addEventListener('blur', () => {
        if (!finished) {
            reportViolation('window_blur');
            showLock();
        }
    });
    window.addEventListener('focus', () => {
        if (!document.fullscreenElement) showLock();
    });
    if (!demo) ['contextmenu', 'copy', 'cut', 'paste'].forEach(eventName =>
        document.addEventListener(eventName, event => event.preventDefault()));
    document.addEventListener('keydown', event => {
        const key = event.key.toLowerCase();
        const blocked = !demo && (event.key === 'F12'
            || ((event.ctrlKey || event.metaKey) && ['p', 's', 'u'].includes(key))
            || ((event.ctrlKey || event.metaKey) && event.shiftKey && ['i', 'j', 'c'].includes(key)));
        if (blocked) event.preventDefault();
    });
    window.addEventListener('beforeunload', event => {
        if (!demo && !finished) {
            event.preventDefault();
            event.returnValue = '';
        }
    });
    if (fullscreenSupported && !document.fullscreenElement) showLock();
    filter.addEventListener('change', refreshPalette);
    @if(!empty($demo) && !empty($proofread))
    go(sessionStorage.getItem('proofread-focus') !== null
        ? Number(sessionStorage.getItem('proofread-focus')) : {{ (int) ($state['focus'] ?? 0) }}, false);
    sessionStorage.removeItem('proofread-focus');
    @else
    go({{ (int) ($state['focus'] ?? 0) }}, false);
    @endif
    clock();
    setInterval(clock, 1000);
})();
</script>
@include('mock-tests.inline-confirm')
