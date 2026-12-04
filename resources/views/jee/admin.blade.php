@extends('layouts.workspace')
@section('title', 'JEE Mock LMS')
@section('content')
@include('jee.style')
<div class="jee-surface">
    <div class="jee-hero"><h1>JEE Mock LMS</h1><p>Build a question bank and publish a timed mock to your batches.</p></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif
    <div class="grid">
        <section>
            <h2>Question bank</h2>
            <p>Import CSV, Excel XLSX or JSON. For Excel, put the template columns on the first sheet. Use Mathematics as the subject label for Maths.</p>
            <a href="{{ route('tenant.jee.template', $tenant) }}">Download CSV template</a>
            @if(str_starts_with($tenant->slug, 'demo-workspace-'))
                <div class="actions">
                    <a href="{{ route('tenant.jee.sample', [$tenant, 'grade' => 11]) }}">Download Class 11 sandbox bank</a>
                    <a href="{{ route('tenant.jee.sample', [$tenant, 'grade' => 12]) }}">Download Class 12 sandbox bank</a>
                </div>
                <p><small>These fictional banks test the exam workflow with simple exercises.</small></p>
            @endif
            <form method="post" enctype="multipart/form-data" action="{{ route('tenant.jee.import', $tenant) }}">
                @csrf
                <label for="questions">Question bank file</label>
                <input id="questions" name="questions" type="file" accept=".csv,.xlsx,.json" required>
                <p><small>Use \( ... \) for inline math and \[ ... \] for display equations. Numerical answers must be integers.</small></p>
                <button>Import questions</button>
            </form>
        </section>
        <section>
            <h2>Publish a mock</h2>
            <p>Each subject has 25 questions. Choose a paper format and publish to the selected batches.</p>
            <form method="post" action="{{ route('tenant.jee.publish', $tenant) }}">
                @csrf
                <label for="title">Mock title</label><input id="title" name="title" maxlength="120" required value="{{ old('title') }}">
                <label for="grade">Class</label><select id="grade" name="grade"><option value="11">Class 11</option><option value="12">Class 12</option></select>
                <fieldset>
                    <legend>Eligible batches</legend>
                    @forelse($batches as $batch)
                        <label><input type="checkbox" name="batches[]" value="{{ $batch->id }}"> {{ $batch->name }} · {{ $batch->campus }}</label>
                    @empty
                        <p>Add a batch with students before publishing.</p>
                    @endforelse
                </fieldset>
                <label for="numerical">Question format per subject</label>
                <select id="numerical" name="numerical">
                    <option value="1" @selected(old('numerical', '1') === '1')>20 multiple-choice, then 5 numerical</option>
                    <option value="0" @selected(old('numerical') === '0')>25 multiple-choice</option>
                </select>
                <div class="actions"><button>Publish mock</button></div>
            </form>
        </section>
    </div>
    <section>
        <h2>Available bank coverage</h2>
        <div class="table"><table>
            <thead><tr><th scope="col">Class</th><th scope="col">Subject</th><th scope="col">Type</th><th scope="col">Questions</th></tr></thead>
            <tbody>@forelse($counts as $row)
                <tr><td>{{ $row->grade }}</td><td>{{ $row->subject }}</td><td>{{ $row->kind }}</td><td>{{ $row->total }}</td></tr>
            @empty <tr><td colspan="4">No questions imported yet.</td></tr>@endforelse</tbody>
        </table></div>
    </section>
    <section>
        <h2>Published mocks</h2>
        <ul>@forelse($mocks as $mock)<li>{{ $mock->title }} · Class {{ $mock->grade }}</li>@empty<li>No mocks yet.</li>@endforelse</ul>
        {{ $mocks->links() }}
    </section>
</div>
@endsection
