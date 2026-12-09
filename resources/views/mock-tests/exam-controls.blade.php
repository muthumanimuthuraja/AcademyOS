{{-- Per-exam controls: order set, result posting, candidates, solution PDF --}}
<section aria-label="Exam controls">
<h2>Exam controls</h2>
<form method="get" action="{{ route("tenant.$track.index", $tenant) }}">
  <label>Search student by name or roll to add
    <input name="candidate_search" value="{{ $candidateSearch ?? '' }}" placeholder="Name or roll"></label>
  <button>Search</button>
</form>
@foreach($mocks as $mock)
@php $ctl = $examControls[$mock->id] ?? ['settings'=>['order'=>'original','result_mode'=>'immediate','result_posted'=>true],'candidates'=>collect()]; $s=$ctl['settings']; @endphp
<article class="panel" style="margin:1rem 0">
  <h3>{{ $mock->title }} · Class {{ $mock->grade }} · {{ $ctl['candidates']->count() }} candidates</h3>
  <form method="post" action="{{ route("tenant.$track.exam.settings", [$tenant, $mock->id]) }}">
    @csrf
    <fieldset><legend>Question order for new attempts</legend>
      @foreach(['original'=>'Original order','set_a'=>'Set A','set_b'=>'Set B','set_c'=>'Set C','set_d'=>'Set D','shuffle'=>'Shuffle sets'] as $val=>$label)
        <button name="order" value="{{ $val }}" @if(($s['order']??'original')===$val) aria-current="true" style="font-weight:800" @endif>{{ $label }}</button>
      @endforeach
    </fieldset>
    <fieldset><legend>Result</legend>
      <button name="result_mode" value="immediate" @if(($s['result_mode']??'immediate')==='immediate') style="font-weight:800" @endif>Immediate result</button>
      <button name="result_mode" value="later" @if(($s['result_mode']??'')==='later') style="font-weight:800" @endif>Post result later</button>
      @if(($s['result_mode']??'')==='later' && empty($s['result_posted']))
        <button name="post_now" value="1">Post results now</button>
        <span>Results not posted yet — students see “submitted” only.</span>
      @endif
    </fieldset>
  </form>
  <p><a href="{{ route("tenant.$track.exam.solutions", [$tenant, $mock->id]) }}">Download Solution PDF</a>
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
</article>
@endforeach
</section>
