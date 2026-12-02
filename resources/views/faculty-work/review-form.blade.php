@php($activities = \App\Services\FacultyWorkMessage::ACTIVITIES)
<section>
    <h2>{{ $data['faculty'] }} · {{ $data['subject'] }}</h2>
    <p>{{ $branch->name }} · {{ $data['work_date'] }}</p>
    <p>Check each proposed grade and activity. Clear an entry’s notes to leave it out.</p>
    @if($draft['unclassified'])
        <details>
            <summary>Review lines without a grade</summary>
            <ul>@foreach($draft['unclassified'] as $line)<li>{{ $line }}</li>@endforeach</ul>
            <p>Add anything relevant to the extra entry. Use Leave notice to record a notice for review.</p>
        </details>
    @endif
    <form method="post" action="{{ route('tenant.faculty-work.store', $tenant) }}">
        @csrf
        @foreach(['branch_id', 'work_date', 'faculty', 'subject'] as $field)
            <input type="hidden" name="{{ $field }}" value="{{ $data[$field] }}">
        @endforeach
        @foreach($draft['entries'] as $index => $entry)
            <fieldset>
                <legend>Activity {{ $loop->iteration }}</legend>
                <div class="grid">
                    <div><label for="grade-{{ $index }}">Grade</label>
                        <input id="grade-{{ $index }}" name="entries[{{ $index }}][grade]" type="number" min="1" max="12" value="{{ $entry['grade'] }}">
                    </div>
                    <div><label for="type-{{ $index }}">Activity type</label>
                        <select id="type-{{ $index }}" name="entries[{{ $index }}][activity]">
                            @foreach($activities as $activity)
                                <option @selected($entry['activity'] === $activity)>{{ $activity }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <label for="notes-{{ $index }}">Work notes</label>
                <textarea id="notes-{{ $index }}" name="entries[{{ $index }}][notes]" maxlength="1000" rows="2">{{ $entry['notes'] }}</textarea>
            </fieldset>
        @endforeach
        <div class="actions"><button>Save work update</button><a class="button secondary" href="{{ route('tenant.faculty-work.index', $tenant) }}">Cancel</a></div>
    </form>
</section>
