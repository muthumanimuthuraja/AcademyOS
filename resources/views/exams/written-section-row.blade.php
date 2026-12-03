<fieldset class="written-row">
    <legend>Section</legend>
    <div class="grid">
        <label>Section code <input name="sections[{{ $index }}][code]" value="{{ $field($row, 'code') }}" maxlength="12" required></label>
        <label>Section maximum <input name="sections[{{ $index }}][maximum]" value="{{ $field($row, 'maximum') }}" maxlength="16" required></label>
        <label>Reason to hold this section <input name="sections[{{ $index }}][hold]" value="{{ $field($row, 'hold') }}" maxlength="500"></label>
    </div>
    <button type="button" class="secondary" data-remove-written>Remove section</button>
</fieldset>
