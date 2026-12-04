@if(($canManagePublication ?? false) && isset($resultIndex) && !empty($result['student_record_id']))
    @if(session('student_account_status'))
        <p role="status">{{ session('student_account_status') }}</p>
    @endif
    <form method="post" action="{{ route('tenant.exams.link-account', [$tenant, $exam->id, $resultIndex]) }}">
        @csrf
        <label for="student-email">Verified AcademyOS account email</label>
        <input id="student-email" name="student_email" type="email" value="{{ old('student_email') }}" required>
        @error('student_email')
            <p role="alert">{{ $message }}</p>
        @enderror
        <label><input name="identity_confirmed" type="checkbox" value="1" required> I verified this account belongs to this student.</label>
        @error('identity_confirmed')
            <p role="alert">{{ $message }}</p>
        @enderror
        <button type="submit">Link student account</button>
    </form>
    @error('publication')
        <p role="alert">{{ $message }}</p>
    @enderror
    @if($canPublish ?? true)
    <form method="post" action="{{ route('tenant.exams.publish', [$tenant, $exam->id, $resultIndex]) }}">
        @csrf
        @if($exam->isWrittenReview())
            <label><input type="checkbox" name="written_result_confirmed" value="1" required> I approve sharing this result with the linked student.</label>
            @error('written_result_confirmed')<p role="alert">{{ $message }}</p>@enderror
        @endif
        <button type="submit">Publish to student</button>
    </form>
    @endif
@endif
