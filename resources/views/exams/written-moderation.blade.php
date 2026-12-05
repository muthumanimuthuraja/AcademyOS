@extends('exams.layout')
@section('title', 'Written-answer moderation')
@section('content')
@php
    $values = old('reference') !== null ? old() : ($data ?? []);
    $field = fn ($row, $key, $default = '') => is_scalar($row[$key] ?? null) ? (string) $row[$key] : $default;
    $sectionRows = array_values(array_filter((array) ($values['sections'] ?? []), 'is_array')) ?: [['code' => 'A']];
    $itemRows = array_values(array_filter((array) ($values['items'] ?? []), 'is_array')) ?: [['section' => 'A', 'question' => '1']];
    $format = fn ($units) => number_format($units / \App\Services\WrittenMarkSummary::UNITS_PER_MARK, 2);
@endphp
<style>
    .written-group { display:grid; gap:.7rem; margin-bottom:.9rem; }
    .written-row { border:1px solid var(--line); border-radius:12px; margin:0; padding:.8rem; }
    .written-row legend { font-weight:700; padding:0 .2rem; }
    .written-row button { margin-top:.7rem; }
    .written-status { font-weight:700; }
    @media print { .written-entry, .written-nav { display:none; } }
</style>
<h1>Written-answer moderation</h1>
<p class="written-nav"><a href="{{ route('tenant.dashboard', $tenant) }}">Institution dashboard</a> · <a href="{{ route('tenant.exams.written.index', $tenant) }}">Saved written reviews</a></p>
@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if(isset($review))
    <p><strong>{{ $review->report['students'][0]['name'] }}</strong> · Roll {{ $review->report['students'][0]['roll'] }} · {{ $review->batch }}</p>
    @if($locked)<p>This result was published and is locked for editing.</p>@endif
@endif
@if($errors->any())
    <section class="error" role="alert"><ul>
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul></section>
@endif
@isset($reviews)
    <section>
        <h2>Saved written reviews</h2>
        @forelse($reviews as $item)
            <p><a href="{{ route('tenant.exams.written.show', [$tenant, $item->id]) }}">{{ $item->title }}</a> · {{ $item->batch }}</p>
        @empty
            <p>No written reviews are available for your assigned batches.</p>
        @endforelse
        {{ $reviews->links('components.pagination') }}
    </section>
@endisset
@if(isset($review))
    <section class="written-entry" aria-labelledby="written-evidence">
        <h2 id="written-evidence">Private PDF evidence</h2>
        <p>Use the evidence number and page in a question decision, for example E14, page 2.</p>
        <ul>
        @forelse($evidence as $attachment)
            <li><a href="{{ route('tenant.exams.written.evidence.download', [$tenant, $review->id, $attachment->id]) }}">E{{ $attachment->id }} · {{ $attachment->filename }}</a>
                <small>{{ ucfirst(str_replace('-', ' ', $attachment->kind)) }} · {{ number_format($attachment->bytes / 1024, 1) }} KB</small></li>
        @empty
            <li>No evidence files uploaded.</li>
        @endforelse
        </ul>
        @if(!$locked)
            <form method="post" enctype="multipart/form-data" action="{{ route('tenant.exams.written.evidence.upload', [$tenant, $review->id]) }}">
                @csrf
                <div class="grid">
                    <label>Evidence type<select name="kind" required>
                        <option value="answer-script">Student answer script</option>
                        <option value="rubric">Answer key or rubric</option>
                        <option value="faculty-review">Faculty review notes</option>
                    </select></label>
                    <label>PDF file (up to 5 MB)<input type="file" name="pdf" accept=".pdf,application/pdf" required></label>
                </div>
                <div class="actions"><button>Upload evidence</button></div>
            </form>
        @endif
    </section>
@endif
@if(isset($summary))
    <section aria-labelledby="written-summary">
        <h2 id="written-summary">Marking summary</h2>
        <p>{{ $data['reference'] }} · Paper {{ $data['paper_version'] }} · Rubric {{ $data['rubric_version'] }}</p>
        <p class="written-status">{{ $summary['eligible_total'] === null ? 'Provisional — review still required' : 'Ready for approval' }}</p>
        <div class="grid">
            <p>Assessed subtotal <strong>{{ $format($summary['assessed_subtotal']) }} / {{ $format($summary['assessed_maximum']) }}</strong></p>
            <p>Maximum pending <strong>{{ $format($summary['pending_maximum']) }}</strong></p>
            <p>Declared maximum <strong>{{ $format($summary['declared_maximum']) }}</strong></p>
        </div>
        @if($summary['paper_holds'])
            <h3>Paper issues</h3>
            <ul>@foreach($summary['paper_holds'] as $hold)<li>{{ $hold }}</li>@endforeach</ul>
        @endif
        <div class="table">
            <table>
                <thead><tr><th scope="col">Section</th><th scope="col">Subtotal</th><th scope="col">Assessed maximum</th><th scope="col">Pending maximum</th></tr></thead>
                <tbody>
                    @foreach($summary['sections'] as $code => $section)
                        <tr><th scope="row">{{ $code }}</th><td>{{ $format($section['subtotal']) }}</td><td>{{ $format($section['assessed_maximum']) }}</td><td>{{ $format($section['pending_maximum']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @foreach($summary['sections'] as $code => $section)
            @if($section['holds'] || $section['proposed_items'])
                <h3>Section {{ $code }}</h3>
                <ul>
                    @foreach($section['holds'] as $question => $reason)<li>{{ $question }} — {{ $reason ?: 'Faculty review required' }}</li>@endforeach
                    @foreach($section['proposed_items'] as $question)<li>{{ $question }} — proposed mark awaits confirmation</li>@endforeach
                </ul>
            @endif
        @endforeach
        <h3>Question evidence</h3>
        <div class="table">
            <table>
                <thead><tr><th scope="col">Question</th><th scope="col">Recorded decision</th><th scope="col">Entered marks</th><th scope="col">Evidence or reason</th></tr></thead>
                <tbody>
                @foreach($data['items'] as $item)
                    @php($heldSection = isset($summary['sections'][strtoupper($item['section'])]['holds']['section']))
                    <tr>
                        <th scope="row">{{ strtoupper($item['section']) }}/{{ strtoupper($item['question']) }}</th>
                        <td>{{ $heldSection ? 'Section held' : ucfirst($item['status']) }}</td>
                        <td>{{ $item['award'] ?? '—' }} / {{ $item['maximum'] }}</td>
                        <td style="white-space:normal">{{ $item['evidence'] ?? $item['reason'] ?? '—' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="actions">
            @isset($review)<a class="button secondary" href="{{ route('tenant.exams.written.report', [$tenant, $review->id]) }}">Download faculty review PDF</a>@endisset
            <button type="button" onclick="window.print()">Print summary</button>
        </div>
    </section>
@endif
@if(isset($review) && !$locked && ($canModerate ?? true))
    <section class="written-entry">
        <h2>Student account and publication</h2>
        @include('exams.publication-actions', [
            'exam' => $review, 'result' => $review->report['students'][0],
            'resultIndex' => 0, 'canPublish' => $summary['eligible_total'] !== null,
        ])
        @if($summary['eligible_total'] === null)<p>Confirm the rubric and resolve pending marks before publishing.</p>@endif
    </section>
@endif
@if(!($locked ?? false) && ($canModerate ?? true))
<form id="written-entry" class="written-entry" method="post" action="{{ route('tenant.exams.written.preview', $tenant) }}">
    @csrf
    <input type="hidden" name="review_id" value="{{ $review->id ?? $field($values, 'review_id') }}">
    <input type="hidden" name="revision" value="{{ $review->report['written_moderation']['revision'] ?? $field($values, 'revision') }}">
    <section>
        <h2>Student and paper</h2>
        <p>Choose the student’s batch and roll number to save this review. You can calculate a preview without selecting a student.</p>
        <div class="grid">
            <label>Batch
                <select name="academic_batch_id">
                    <option value="">Choose a batch</option>
                    @foreach($batches as $batch)
                        <option value="{{ $batch->id }}" @selected($field($values, 'academic_batch_id') === (string) $batch->id)>{{ $batch->branch_name }} · {{ $batch->name }} · {{ $batch->academic_year }}</option>
                    @endforeach
                </select>
            </label>
            <label>Student roll number <input name="roll" value="{{ $field($values, 'roll') }}" maxlength="40"></label>
        </div>
    </section>
    <section>
        <h2>Paper and rubric</h2>
        <p>Record only the selected option for an either-or question. For an unresolved choice, keep one pending row with the question’s maximum.</p>
        <div class="grid">
            <label>Review reference <input name="reference" value="{{ $field($values, 'reference') }}" maxlength="120" placeholder="Mock test" @readonly(isset($review) || $field($values, 'review_id') !== '') required></label>
            <label>Paper version <input name="paper_version" value="{{ $field($values, 'paper_version') }}" maxlength="80" @readonly(isset($review) || $field($values, 'review_id') !== '') required></label>
            <label>Rubric version <input name="rubric_version" value="{{ $field($values, 'rubric_version') }}" maxlength="80" required></label>
            <label>Declared maximum <input name="maximum" value="{{ $field($values, 'maximum') }}" maxlength="16" placeholder="70" required></label>
        </div>
        <label>Unresolved paper issue <input name="paper_hold" value="{{ $field($values, 'paper_hold') }}" maxlength="500"></label>
        <label><input type="checkbox" name="rubric_approved" value="1" @checked($field($values, 'rubric_approved') === '1')> Faculty has approved this rubric version</label>
    </section>
    <section>
        <h2>Sections</h2>
        <div class="written-group" id="sections" data-max="12" data-next="{{ count($sectionRows) }}">
            @foreach($sectionRows as $index => $row)
                @include('exams.written-section-row', compact('index', 'row', 'field'))
            @endforeach
        </div>
        <button type="button" class="secondary" data-add-written="sections">Add section</button>
    </section>
    <section>
        <h2>Question decisions</h2>
        <p>Use fractions such as 2/3 for exact credit. Enter an evidence reference for awarded or proposed marks and a reason for pending marks.</p>
        <div class="written-group" id="items" data-max="100" data-next="{{ count($itemRows) }}">
            @foreach($itemRows as $index => $row)
                @include('exams.written-item-row', compact('index', 'row', 'field'))
            @endforeach
        </div>
        <button type="button" class="secondary" data-add-written="items">Add question</button>
        <div class="actions">
            <button name="action" value="preview">Calculate moderation summary</button>
            <button class="secondary" name="action" value="save">Save written review</button>
        </div>
    </section>
</form>
<template id="sections-template">@include('exams.written-section-row', ['index' => '__INDEX__', 'row' => [], 'field' => $field])</template>
<template id="items-template">@include('exams.written-item-row', ['index' => '__INDEX__', 'row' => [], 'field' => $field])</template>
<script>
    const syncRows = (group) => {
        const rows = Array.from(group.children);
        document.querySelector('[data-add-written="' + group.id + '"]').disabled = rows.length >= Number(group.dataset.max);
        rows.forEach((row, index) => {
            row.querySelector('legend').textContent = (group.id === 'sections' ? 'Section ' : 'Question row ') + (index + 1);
            row.querySelector('[data-remove-written]').disabled = rows.length <= 1;
        });
    };

    document.querySelectorAll('.written-group').forEach(syncRows);
    document.getElementById('written-entry').addEventListener('click', (event) => {
        if (event.target.matches('[data-add-written]')) {
            const group = document.getElementById(event.target.dataset.addWritten);
            if (group.childElementCount >= Number(group.dataset.max)) return;
            const template = document.getElementById(group.id + '-template');
            group.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', group.dataset.next));
            group.dataset.next = Number(group.dataset.next) + 1;
            syncRows(group);
            group.lastElementChild.querySelector('input').focus();
        }
        if (event.target.matches('[data-remove-written]')) {
            const row = event.target.closest('fieldset');
            const group = row.parentElement;
            if (group.childElementCount <= 1) return;
            row.remove();
            syncRows(group);
            document.querySelector('[data-add-written="' + group.id + '"]').focus();
        }
    });
</script>
@endif
@endsection
