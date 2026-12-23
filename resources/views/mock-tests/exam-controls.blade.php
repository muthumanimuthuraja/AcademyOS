{{-- Per-exam controls: order set, result posting, candidates, solution PDF --}}
<section aria-label="Exam controls">
<style>
.exam-ctl-btn{background:#dbeafe;color:#1e3a5f;border:2px solid #93c5fd;border-radius:.5rem;padding:.45rem .8rem;cursor:pointer}
.exam-ctl-btn.is-active{background:#15803d !important;color:#fff !important;border-color:#14532d;font-weight:800}
.exam-ctl-status{margin-left:.6rem;font-weight:700}
.exam-box{margin:.6rem 0;border-radius:16px;padding:0;overflow:hidden}
.exam-box>summary{list-style:none;cursor:pointer;display:flex;flex-wrap:wrap;gap:.45rem .7rem;align-items:center;min-height:56px;padding:.8rem 1rem;font-weight:700}
.exam-box>summary::-webkit-details-marker{display:none}
.exam-box>summary .exam-title{font-size:1.05rem;margin-right:auto}
.exam-badge{border-radius:999px;padding:.18rem .6rem;font-size:.8rem;font-weight:800}
.exam-badge.open{background:#15803d;color:#fff}.exam-badge.locked{background:#b91c1c;color:#fff}
.exam-meta{opacity:.85;font-size:.9rem;font-weight:600}
.exam-chevron{transition:transform .2s}.exam-box[open ] .exam-chevron{transform:rotate(180deg)}
.exam-box-body{padding:0 1rem 1rem}
.exam-edit-row{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin:.2rem 0 .8rem}
.exam-edit-btn{display:inline-flex;align-items:center;min-height:44px;padding:.55rem 1rem;border-radius:10px;background:#b45309;color:#fff;font-weight:800;text-decoration:none}
.exam-edit-btn:hover,.exam-edit-btn:focus-visible{box-shadow:0 0 0 3px #f59e0b66,0 6px 18px #b4530955}
@media(max-width:640px){.exam-box>summary{padding:.75rem}.exam-box>summary .exam-title{flex:1 1 100%}}
</style>
<form method="get" action="{{ route("tenant.$track.index", $tenant) }}">
  <label>Search student by name or roll to add
    <input name="candidate_search" value="{{ $candidateSearch ?? '' }}" placeholder="Name or roll"></label>
  <button>Search</button>
</form>
@foreach($mocks as $mock)
@php $ctl = $examControls[$mock->id] ?? ['settings'=>['order'=>'original','result_mode'=>'immediate','result_posted'=>true],'candidates'=>collect()]; $s=$ctl['settings'];
  $activeOrder=$s['order']??'original';
  $activeResult=app(\App\Services\MockExamSettings::class)->activeResultMode($s); @endphp
<details class="panel exam-controls-card exam-box" name="exam-accordion-{{ $track }}" id="exam-{{ $track }}-{{ $mock->id }}">
  <summary>
    <span class="exam-title">{{ $mock->title }} · Class {{ $mock->grade }}</span>
    @if(!empty($s['entry_closed']))<span class="exam-badge locked">Locked</span>@else<span class="exam-badge open">Entry open</span>@endif
    @if(!empty($s['exam_date']))<span class="exam-meta">{{ $s['exam_date'] }}</span>@endif
    <span class="exam-meta">{{ $ctl['candidates']->count() }} candidates</span>
    <span class="exam-meta">{{ ($ctl['standings'] ?? collect())->count() }} submitted</span>
    <span class="exam-chevron" aria-hidden="true">▾</span>
  </summary>
  <div class="exam-box-body">
  {{-- Simple box right under the Locked/Entry-open badge: opens this
       exam at Q1 in the editor — student-view preview + Change/Save. --}}
  @php $examQuestions = json_decode($mock->questions ?? '[]', true) ?: [];
    $editQuestionsUrl = $examQuestions
      ? route("tenant.$track.questions.edit", [$tenant, 'source' => 'mock', 'id' => $mock->id, 'number' => 1]).'?'.http_build_query(['source' => 'mock', 'mock_id' => $mock->id])
      : route("tenant.$track.questions.index", [$tenant, 'source' => 'mock', 'mock_id' => $mock->id]); @endphp
  <p class="exam-edit-row">
    @if(!empty($s['entry_closed']))<span class="exam-badge locked">Locked</span>@else<span class="exam-badge open">Entry open</span>@endif
    <a class="exam-edit-btn" href="{{ $editQuestionsUrl }}">✎ Edit Questions</a>
    <span><a href="{{ route("tenant.$track.questions.index", [$tenant, 'source' => 'mock', 'mock_id' => $mock->id]) }}">All questions / proofread</a> · <a href="{{ route("tenant.$track.questions.index", [$tenant, 'source' => 'mock', 'mock_id' => $mock->id, 'status' => 'errors']) }}">Errored</a></span>
  </p>
  <form method="post" class="exam-toggle-form" action="{{ route("tenant.$track.exam.settings", [$tenant, $mock->id]) }}">
    @csrf
    <fieldset><legend>Question order for new attempts</legend>
      @foreach(['original'=>'Original order','set_a'=>'Set A','set_b'=>'Set B','set_c'=>'Set C','set_d'=>'Set D','set_e'=>'Set E','shuffle'=>'Shuffle sets','abc_roll'=>'Sets A/B/C by roll','abcde_roll'=>'Sets A/B/C/D/E by roll'] as $val=>$label)
        <button type="submit" name="order" value="{{ $val }}" data-group="order" data-value="{{ $val }}" data-label="{{ $label }}"
          class="exam-ctl-btn{{ $activeOrder===$val ? ' is-active' : '' }}"
          aria-pressed="{{ $activeOrder===$val ? 'true' : 'false' }}">@if($activeOrder===$val)✓ @endif{{ $label }}</button>
      @endforeach
    </fieldset>
    <fieldset><legend>Result</legend>
      @foreach(['immediate'=>'Immediate result','later'=>'Post result later'] as $val=>$label)
        <button type="submit" name="result_mode" value="{{ $val }}" data-group="result" data-value="{{ $val }}" data-label="{{ $label }}"
          class="exam-ctl-btn{{ $activeResult===$val ? ' is-active' : '' }}"
          aria-pressed="{{ $activeResult===$val ? 'true' : 'false' }}">@if($activeResult===$val)✓ @endif{{ $label }}</button>
      @endforeach
      <span class="exam-post-now" @if(!($activeResult==='later' && empty($s['result_posted']))) hidden @endif>
        <button type="submit" name="post_now" value="1" data-post-now="1" class="exam-ctl-btn">Post results now</button>
        <span>Results not posted yet — students see “submitted” only.</span>
      </span>
      <span class="exam-ctl-status" role="status" aria-live="polite"></span>
    </fieldset>
  </form>
  <form method="post" action="{{ route("tenant.$track.exam.settings", [$tenant, $mock->id]) }}">
    @csrf
    <fieldset><legend>Exam date, time band &amp; result publish</legend>
      <label>Exam date <input type="date" name="exam_date" value="{{ $s['exam_date'] ?? '' }}"></label>
      <label>Entry start <input type="time" name="start_time" value="{{ isset($s['start_time']) ? substr($s['start_time'],0,5) : '' }}"></label>
      <label>Entry end <input type="time" name="end_time" value="{{ isset($s['end_time']) ? substr($s['end_time'],0,5) : '' }}"></label>
      <label>Publish results at (IST) <input type="datetime-local" name="result_publish_at" value="{{ isset($s['result_publish_at']) ? \Illuminate\Support\Carbon::parse($s['result_publish_at'])->setTimezone('Asia/Kolkata')->format('Y-m-d\TH:i') : '' }}"></label>
      <button>Save schedule</button>
      <span>Leave time blank = open all exam day. Leave publish blank = use Immediate/Post-later above.</span>
    </fieldset>
  </form>

  @php $invalidQs = app(\App\Services\MockExamSettings::class)->invalidQuestions($mock); $mockQuestions = json_decode($mock->questions ?? '[]', true) ?: []; @endphp
  <fieldset style="border:2px solid #f59e0b;border-radius:.6rem;padding:.7rem;margin:.7rem 0">
    <legend><strong>⚠ Invalid / wrong question — extra marks</strong></legend>
    <p style="margin:.2rem 0"><strong>Mode 1 Invalid question:</strong> +4 to every student. <strong>Mode 2 Wrong question/answer:</strong> +4 only to students who attempted it, skipped 0. −1 removed either way. Totals, subject marks, rank, results &amp; certificates recalculate. Untick to reverse. Answers are never changed.</p>
    <form method="post" action="{{ route("tenant.$track.questions.invalid", [$tenant, $mock->id]) }}" style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:end">
      @csrf
      <label>Question
        <select name="question_number" required>
          @foreach($mockQuestions as $qi => $qq)
            <option value="{{ $qi + 1 }}">Q{{ $qi + 1 }} · {{ $qq['subject'] ?? '' }}{{ isset($invalidQs[$qi]) ? ' · '.($invalidQs[$qi] === 'attempted' ? 'WRONG Q (+4 attempted only)' : 'INVALID (+4 all)') : '' }}</option>
          @endforeach
        </select></label>
      <label>Mode
        <select name="mode">
          <option value="all">1 · Invalid question — +4 to ALL students</option>
          <option value="attempted">2 · Wrong question/answer — +4 only who attempted, skipped 0</option>
        </select></label>
      <label><input type="checkbox" name="invalid" value="1" checked> Apply extra marks</label>
      <button>Save invalid marks</button>
    </form>
    @if($invalidQs)
      <p style="margin:.4rem 0"><strong>Currently marked:</strong>
      @foreach($invalidQs as $qi => $qMode)
        <form method="post" action="{{ route("tenant.$track.questions.invalid", [$tenant, $mock->id]) }}" style="display:inline">
          @csrf <input type="hidden" name="question_number" value="{{ $qi + 1 }}">
          <button title="Untick — restore normal scoring">Q{{ $qi + 1 }} {{ $qMode === 'attempted' ? 'wrong Q (+4 attempted only)' : 'invalid (+4 all)' }} ✕ untick</button>
        </form>
      @endforeach</p>
    @endif
  </fieldset>
  <p><a class="button" href="{{ route("tenant.$track.exam.results", [$tenant, $mock->id]) }}">📊 Total Results</a>
     · <a href="{{ route("tenant.$track.exam.live", [$tenant, $mock->id]) }}">🔴 Live monitor</a>
     · <a href="{{ route("tenant.$track.exam.solutions", [$tenant, $mock->id]) }}">Download Solution PDF</a>
     @if($track==='jee') · Set answer key: <a href="{{ route("tenant.$track.exam.set-key", [$tenant, $mock->id, 'A']) }}">Set A PDF</a> · <a href="{{ route("tenant.$track.exam.set-key", [$tenant, $mock->id, 'B']) }}">Set B PDF</a> · <a href="{{ route("tenant.$track.exam.set-key", [$tenant, $mock->id, 'C']) }}">Set C PDF</a> · <a href="{{ route("tenant.$track.exam.set-key", [$tenant, $mock->id, 'D']) }}">Set D PDF</a> · <a href="{{ route("tenant.$track.exam.set-key", [$tenant, $mock->id, 'E']) }}">Set E PDF</a> · <a href="{{ route("tenant.$track.exam.set-key", [$tenant, $mock->id]) }}">All sets PDF</a>@endif
     · <a href="{{ route("tenant.$track.questions.index", [$tenant,'source'=>'mock','mock_id'=>$mock->id]) }}">Questions</a></p>
  @if(!empty($candidateSearch))
    <h4>Add candidate</h4>
    @forelse($candidateResults as $stu)
      <form method="post" action="{{ route("tenant.$track.exam.candidate", [$tenant, $mock->id]) }}" style="display:inline">
        @csrf <input type="hidden" name="action" value="add">
        <input type="hidden" name="student_record_id" value="{{ $stu->id }}">
        <button>Add {{ $stu->name }} ({{ $stu->roll }})</button>
      </form>
    @empty <p>No student found for “{{ $candidateSearch }}”.</p> @endforelse
  @endif
  <details><summary>Results / standings (admin — visible immediately, {{ ($ctl['standings'] ?? collect())->count() }} submitted)</summary>
    <ol>@foreach(($ctl['standings'] ?? collect()) as $row)
      <li>{{ $row->name }} ({{ $row->roll }}) — <strong>{{ $row->score }}</strong>
        · <a href="{{ route("tenant.$track.exam.results.preview", [$tenant, $mock->id, $row->student_record_id]) }}">View as student</a></li>
    @endforeach</ol>
    @if(($ctl['standings'] ?? collect())->isEmpty())<p>No submitted attempts yet.</p>@endif
    @if(!empty($ctl['earlier_standings']) && $ctl['earlier_standings']->isNotEmpty())
      <p><small>🧪 Earlier test attempts (excluded above): {{ $ctl['earlier_standings']->count() }}
      @foreach($ctl['earlier_standings'] as $row) · {{ $row->name }} ({{ $row->roll }}){{ $row->submitted_at ? ' — '.$row->score : ' — in progress' }}@endforeach</small></p>
    @endif
  </details>
  <details><summary>Candidates ({{ $ctl['candidates']->count() }}) — remove</summary>
    <ul>@foreach($ctl['candidates'] as $stu)
      <li>{{ $stu->name }} ({{ $stu->roll }})
        <form method="post" action="{{ route("tenant.$track.exam.candidate", [$tenant, $mock->id]) }}" style="display:inline"
              onsubmit="return confirm('Remove this candidate from the exam? Attempts are kept.')">
          @csrf <input type="hidden" name="action" value="remove">
          <input type="hidden" name="student_record_id" value="{{ $stu->id }}">
          <button>Remove</button>
        </form></li>
    @endforeach</ul>
  </details>
</div>
</details>
@endforeach
<script>
(function(){
  if(window.__examCtlBound) return; window.__examCtlBound=true;
  function setActive(form,group,value){
    form.querySelectorAll('[data-group="'+group+'"]').forEach(function(b){
      var on=b.dataset.value===value;
      b.classList.toggle('is-active',on);
      b.setAttribute('aria-pressed',on?'true':'false');
      b.textContent=(on?'✓ ':'')+b.dataset.label;
    });
  }
  document.querySelectorAll('.exam-toggle-form').forEach(function(form){
    form.addEventListener('submit',function(e){
      var btn=e.submitter; if(!btn||!btn.name) return;
      e.preventDefault();
      var status=form.querySelector('.exam-ctl-status');
      var group=btn.dataset.group||null;
      var prev=group?form.querySelector('[data-group="'+group+'"].is-active'):null;
      var prevVal=prev?prev.dataset.value:null;
      if(group) setActive(form,group,btn.dataset.value); // optimistic
      if(status) status.textContent='Saving…';
      var body=new FormData();
      body.append('_token',form.querySelector('[name="_token"]').value);
      body.append(btn.name,btn.value); // only the sent field is patched
      fetch(form.action,{method:'POST',body:body,headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}})
        .then(function(r){ if(!r.ok) throw new Error('save failed'); return r.json(); })
        .then(function(d){
          setActive(form,'order',d.active_order);
          setActive(form,'result',d.active_result_mode);
          var card=form.closest('.exam-controls-card');
          if(card){
            if(d.active_result_mode==='immediate'){
              var pub=card.querySelector('[name="result_publish_at"]'); if(pub) pub.value='';
            }
            var pn=card.querySelector('.exam-post-now');
            if(pn) pn.hidden=!(d.active_result_mode==='later' && !(d.settings&&d.settings.result_posted));
          }
          if(status) status.textContent='Saved ✓';
        })
        .catch(function(){
          if(group&&prevVal) setActive(form,group,prevVal);
          if(status) status.textContent='Could not save — try again.';
        });
    });
  });
})();
</script>
</section>
