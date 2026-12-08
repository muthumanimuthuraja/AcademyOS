{{-- PDF import: question paper + answer key + solutions + teacher copy --}}
<section aria-label="{{ strtoupper($track) }} PDF import">
    <h2>Import from PDF / DOCX</h2>
    <p>Upload the question paper PDF or DOCX (or a structured JSON package). Add the answer key, solutions and teacher copy files when available —
       they are merged by question number. You get a preview with errors/warnings and a converted Excel file
       before anything is published. DOCX formulas (OMML), images and tables are preserved. PDFs must have a text layer; scanned/image PDFs need OCR or Excel correction.</p>
    <form method="post" enctype="multipart/form-data" action="{{ route("tenant.$track.pdf.import", $tenant) }}">
        @csrf
        <label for="{{ $track }}-pdf-title">Mock title</label>
        <input id="{{ $track }}-pdf-title" name="title" maxlength="120" value="{{ old('title', 'Class 12 '.strtoupper($track).' PDF mock') }}">
        <label for="{{ $track }}-pdf-grade">Class</label>
        <select id="{{ $track }}-pdf-grade" name="grade">
            <option value="12" @selected(old('grade', '12') == '12')>Class 12</option>
            <option value="11" @selected(old('grade') == '11')>Class 11</option>
        </select>
        <label for="{{ $track }}-question-paper">Question paper PDF/DOCX/JSON (required)</label>
        <input id="{{ $track }}-question-paper" name="question_paper" type="file" accept="application/pdf,.pdf,.docx,.json" required>
        <label for="{{ $track }}-answer-key">Answer key PDF/DOCX</label>
        <input id="{{ $track }}-answer-key" name="answer_key" type="file" accept="application/pdf,.pdf,.docx">
        <label for="{{ $track }}-solutions">Solutions PDF/DOCX</label>
        <input id="{{ $track }}-solutions" name="solutions" type="file" accept="application/pdf,.pdf,.docx">
        <label for="{{ $track }}-teacher-copy">Teacher copy PDF/DOCX</label>
        <input id="{{ $track }}-teacher-copy" name="teacher_copy" type="file" accept="application/pdf,.pdf,.docx">
        <div class="actions"><button>Convert and preview</button></div>
    </form>
    @if(!empty($pdfImports) && $pdfImports->isNotEmpty())
        <h3>Recent imports</h3>
        <ul>
            @foreach($pdfImports as $pdfImport)
                <li><a href="{{ route("tenant.$track.pdf.preview", [$tenant, $pdfImport->id]) }}">{{ $pdfImport->title }}</a>
                    · Class {{ $pdfImport->grade }} · {{ str_replace('_', ' ', $pdfImport->status) }}</li>
            @endforeach
        </ul>
    @endif
</section>
