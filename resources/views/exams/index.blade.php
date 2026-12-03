@extends('exams.layout')
@section('title', 'Exam intelligence')
@section('content')
<h1>Exam intelligence</h1>
<h2 id="exam-workflow">Exam workflow</h2>
@include('components.workflow-map', ['heading' => 'exam-workflow', 'steps' => [
    [route('tenant.exam-registrations.index', $tenant), 'Register candidates', 'Schedule exams and assign paper sets.'],
    [route('tenant.exams.paper.index', $tenant), 'Build a paper', 'Prepare a NEET paper and answer key.'],
    [route('tenant.exams.omr.index', $tenant), 'Review OMR scans', 'Check scanned answers before scoring.'],
    [route('tenant.exams.written.index', $tenant), 'Moderate written answers', 'Review rubric marks and publish feedback.'],
    ['#saved-score-runs', 'Open score reports', 'Find saved results and student question reviews.'],
]])
<nav class="visual-jump" aria-label="Score run sections">
    <a href="#new-score-run">New score run</a>
    <a href="#saved-score-runs">Saved score runs</a>
</nav>
<p>Score a weekly test and review where your batch needs help.</p>
@if($errors->any())
<section class="error" role="alert"><h2>Check the import</h2><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>
@endif
<section>
<h2 id="new-score-run">New score run</h2>
<form method="post" enctype="multipart/form-data" action="{{ route('tenant.exams.store',$tenant) }}">
@csrf
<div class="grid">
<div><label for="exam_sitting_id">Scheduled exam (optional)</label>
<select id="exam_sitting_id" name="exam_sitting_id">
<option value="">Score without a scheduled exam</option>
@foreach($sittings as $sitting)
<option value="{{ $sitting->id }}" @selected((string) old('exam_sitting_id') === (string) $sitting->id)>{{ $sitting->title }} · {{ $sitting->batch_name }} · {{ $sitting->exam_date }} · Sets {{ implode(', ', json_decode($sitting->paper_sets, true)) }}</option>
@endforeach
</select>
<small>For a scheduled exam, use its assigned set code and the matching answer key.</small></div>
<div><label for="title">Exam name</label><input id="title" name="title" maxlength="120" required value="{{ old('title') }}"></div>
<div><label for="paper_set">Paper set code</label><input id="paper_set" name="paper_set" maxlength="24" pattern="[A-Za-z0-9][A-Za-z0-9_\-]*" placeholder="A" value="{{ old('paper_set') }}"><small>Use the set code printed on the paper. Upload responses for this set only.</small></div>
<div><label for="batch_id">Saved batch</label>
<select id="batch_id" name="batch_id">
<option value="">Enter a batch and roster manually</option>
@foreach($batches as $record)
<option value="{{ $record->id }}" @selected((string) old('batch_id') === (string) $record->id)>{{ $record->name }} · {{ $record->branch_name }} · {{ $record->academic_year }}</option>
@endforeach
</select>
<label for="batch">Manual batch name</label><input id="batch" name="batch" maxlength="80" value="{{ old('batch') }}"></div>
</div>
<div class="marks">
@foreach(['correct'=>4,'wrong'=>-1,'skipped'=>0] as $field=>$default)
<div><label for="{{ $field }}">{{ ucfirst($field) }} marks</label><input id="{{ $field }}" name="{{ $field }}" type="number" required value="{{ old($field,$default) }}"></div>
@endforeach
</div>
<div class="grid">
<div><label for="key">Answer key</label><small>One subject and answer per line, in question order. To show topics in individual results, add syllabus, portion and topic after the answer. No header.</small><textarea id="key" name="key" rows="7" required placeholder="Physics,A">{{ old('key') }}</textarea></div>
<div><label for="roster">Manual roster</label><small>Leave blank for a saved batch. For manual entry, enter one roll number and student name per line without a header.</small><textarea id="roster" name="roster" rows="7" placeholder="001,Demo Student">{{ old('roster') }}</textarea></div>
</div>
<label for="file">Upload response CSV</label><input type="file" id="file" name="file" accept=".csv,.txt">
<small>For an EvalBee workbook, save its Reports sheet as CSV UTF-8 with the headers intact. Use the approved answer key for the same paper.</small>
<label for="responses">Or paste CSV responses</label><small>Start each row with the roll number. Use one column per answer, including blanks for skips. No header.</small>
<textarea id="responses" name="responses" rows="5" placeholder="001,A,B,,C">{{ old('responses') }}</textarea>
<div class="actions"><button name="action" value="preview">Preview scores</button><button name="action" value="save">Validate and save</button><button type="button" id="demo">Load demo data</button></div>
</form>
</section>
<section><h2 id="saved-score-runs">Saved score runs</h2><ul>
@forelse($runs as $run)<li><a href="{{ route('tenant.exams.show',[$tenant,$run->id]) }}">{{ $run->title }}</a> · {{ $run->batch }}</li>
@empty<li>No saved score runs.</li>@endforelse
</ul>{{ $runs->links() }}</section>
<script>
const savedBatch = document.getElementById('batch_id');
const scheduledExam = document.getElementById('exam_sitting_id');
function updateRosterInputs() {
    const scheduled = scheduledExam.value !== '';
    savedBatch.disabled = scheduled;
    document.getElementById('title').disabled = scheduled;
    document.getElementById('paper_set').required = scheduled;
    for (const id of ['batch', 'roster']) {
        const field = document.getElementById(id);
        field.disabled = scheduled || savedBatch.value !== '';
        field.required = !field.disabled;
    }
}
scheduledExam.addEventListener('change', updateRosterInputs);
savedBatch.addEventListener('change', updateRosterInputs);
updateRosterInputs();

document.getElementById('demo').onclick = () => {
    scheduledExam.value = '';
    savedBatch.value = '';
    document.getElementById('paper_set').value = '';
    updateRosterInputs();
    const answers = ['A','B','C','D','A','B','C','D','A','B','C','D','A','B','C'];
    const rolls = Array.from({length:10}, (_, i) => String(i + 1).padStart(3,'0'));
    const fields = {
        title:'NEET Weekly Test 01', batch:'Demo Grade 12', correct:4, wrong:-1, skipped:0,
        key:answers.map((answer,i) => ['Physics','Chemistry','Biology'][Math.floor(i / 5)] + ',' + answer).join('\n'),
        roster:rolls.map((roll,i) => roll + ',Demo Student ' + (i + 1)).join('\n'),
        responses:rolls.map((roll,i) => [roll, ...answers.map((a,j) => {
            if (j >= 13 || (i > 0 && (i+j) % 9 === 0)) return '';
            return j < 10 && (i === 0 || (i+j) % 4 !== 0) ? a : (a === 'A' ? 'B' : 'A');
        })].join(',')).join('\n')
    };
    for (const [id,value] of Object.entries(fields)) document.getElementById(id).value = value;
    document.getElementById('file').value = '';
};
</script>
@endsection
