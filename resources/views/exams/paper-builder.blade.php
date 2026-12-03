@extends('exams.layout')
@section('title', 'NEET paper builder')
@section('content')
@php
    $demo = str_starts_with($tenant->slug, 'demo-workspace-');
    $example = <<<'CSV'
subject,question,option_a,option_b,option_c,option_d,answer,solution
Physics,Which unit measures force?,Joule,Newton,Watt,Pascal,B,Force is measured in newtons.
Chemistry,Which element has atomic number 8?,Nitrogen,Carbon,Oxygen,Fluorine,C,Oxygen has eight protons.
CSV;
@endphp
<h1>NEET paper builder</h1>
<p>Turn reviewed multiple-choice questions into a paper for students and an answer key for staff.</p>
@if($errors->any())
    <section class="error" role="alert"><ul>
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul></section>
@endif
<section>
    <form method="post" target="_blank" action="{{ route('tenant.exams.paper.render', $tenant) }}">
        @csrf
        <div class="grid">
            <div>
                <label for="title">Paper title</label>
                <input id="title" name="title" maxlength="120" placeholder="Grade 12 NEET Weekly Test" value="{{ $demo ? 'Demo NEET Practice Paper' : '' }}" required>
            </div>
            <div>
                <label for="duration">Duration in minutes</label>
                <input id="duration" name="duration" type="number" min="1" max="600" value="180" required>
            </div>
        </div>
        <label for="questions">Questions in CSV format</label>
        <p id="questions-help">Paste up to 180 reviewed questions in print order. Put fields containing commas or line breaks inside double quotes. Add an optional eighth column for a reviewed solution. Use Physics, Chemistry, Biology, Botany or Zoology as the subject.</p>
        <details>
            <summary>See example CSV</summary>
            <pre style="overflow:auto">{{ $example }}</pre>
        </details>
        <textarea id="questions" name="questions" aria-describedby="questions-help" rows="12" maxlength="250000" spellcheck="false" required>{{ $demo ? $example : '' }}</textarea>
        <p><small>Print previews open in a new tab. Print from the browser or save as PDF.</small></p>
        <div class="actions">
            <button name="output" value="paper">Preview question paper</button>
            <button class="secondary" name="output" value="key">Preview answer key</button>
            <button class="secondary" name="output" value="solutions">Preview solutions</button>
            <button class="secondary" name="output" value="teacher">Preview teacher’s copy</button>
            <button class="secondary" name="output" value="scoring">Download scoring CSV</button>
        </div>
    </form>
</section>
@endsection
