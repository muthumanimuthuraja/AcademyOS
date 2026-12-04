<fieldset class="written-row">
    <legend>Question row</legend>
    <div class="grid">
        <label>Section code <input name="items[{{ $index }}][section]" value="{{ $field($row, 'section') }}" maxlength="12" required></label>
        <label>Question <input name="items[{{ $index }}][question]" value="{{ $field($row, 'question') }}" maxlength="24" required></label>
        <label>Maximum marks <input name="items[{{ $index }}][maximum]" value="{{ $field($row, 'maximum') }}" maxlength="16" required></label>
        <label>Decision
            <select name="items[{{ $index }}][status]">
                @foreach(['pending', 'proposed', 'confirmed'] as $status)
                    <option value="{{ $status }}" @selected($field($row, 'status', 'pending') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <label>Awarded marks <input name="items[{{ $index }}][award]" value="{{ $field($row, 'award') }}" maxlength="16"></label>
        <label>Evidence reference <input name="items[{{ $index }}][evidence]" value="{{ $field($row, 'evidence') }}" maxlength="500" placeholder="Script page 3"></label>
        <label>Reason pending <input name="items[{{ $index }}][reason]" value="{{ $field($row, 'reason') }}" maxlength="500"></label>
    </div>
    <label>Worked solution for the student (optional)
        <textarea name="items[{{ $index }}][worked_solution]" rows="3" maxlength="2000">{{ $field($row, 'worked_solution') }}</textarea>
    </label>
    <button type="button" class="secondary" data-remove-written>Remove question</button>
</fieldset>
