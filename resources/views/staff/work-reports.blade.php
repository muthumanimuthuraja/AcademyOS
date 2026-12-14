@extends('layouts.workspace')
@section('title', 'Staff Work Reports')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero"><h1>📝 Daily Work Done Reports</h1>
        <p>Submitted {{ $submitted }} / {{ $staff->count() }} for {{ $date }}.</p></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @php $counts = ['proofreaders' => '']; @endphp
    @include('staff.nav')
    <form method="get" action="{{ route('tenant.staff.work-reports', $tenant) }}"
          style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:end">
        <label>Date <input type="date" name="date" value="{{ $date }}"></label>
        <label>Department <select name="department"><option value="">All</option>
            @foreach($departments as $d)<option value="{{ $d }}" @selected($department === $d)>{{ $d }}</option>@endforeach</select></label>
        <button type="submit">Filter</button>
    </form>
    <form method="get" action="{{ route('tenant.staff.work-reports.export', $tenant) }}"
          style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:end">
        <label>Export from <input type="date" name="from" value="{{ $date }}"></label>
        <label>to <input type="date" name="to" value="{{ $date }}"></label>
        <input type="hidden" name="department" value="{{ $department }}">
        <button type="submit">⬇ Export Excel</button>
    </form>

    <h2>✅ Submitted ({{ $submitted }})</h2>
    @forelse($staff->filter(fn ($s) => isset($reports[$s->id])) as $s)
        @php $r = $reports[$s->id]; @endphp
        <section><h3>{{ $s->emp_id }} — {{ $s->name }} <small>{{ $s->department }}</small></h3>
            <p>{{ $r->work_done }}</p>
            <p><small>
                @if($r->classes_count !== null)Classes: {{ $r->classes_count }} · @endif
                @if($r->class_topics)Topics: {{ $r->class_topics }} · @endif
                @if($r->students_handled !== null)Students: {{ $r->students_handled }} · @endif
                @if($r->proofreading_questions !== null)Proofreading: {{ $r->proofreading_exam }} {{ $r->proofreading_questions }} questions · @endif
                @if(!empty($proofreads[$s->id]['total']))System proofread count: {{ $proofreads[$s->id]['total'] }} ({{ implode(', ', $proofreads[$s->id]['by_exam']) }}) · @endif
                Submitted {{ $r->submitted_at }} · Updated {{ $r->updated_at }}</small></p>
            @if($r->other_work)<p><strong>Other work:</strong> {{ $r->other_work }}</p>@endif
            @if($r->tomorrow_plan)<p><strong>Tomorrow plan:</strong> {{ $r->tomorrow_plan }}</p>@endif
            @if($r->issues)<p><strong>Issues / support:</strong> {{ $r->issues }}</p>@endif
        </section>
    @empty<p>No reports submitted for this date/filter.</p>@endforelse

    <h2>⏳ Not submitted ({{ $staff->count() - $submitted }})</h2>
    <ul>@forelse($staff->filter(fn ($s) => !isset($reports[$s->id])) as $s)
        <li>{{ $s->emp_id }} — {{ $s->name }} <small>{{ $s->department }}</small></li>
    @empty<li>Everyone submitted 🎉</li>@endforelse</ul>
</div>
@endsection
