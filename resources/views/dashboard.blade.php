@extends('layouts.workspace')
@section('title', 'Your workspaces')
@section('content')
@php($portalLabels = \App\Support\PortalAccess::LABELS)
<style>
.student-hero{position:relative;overflow:hidden;padding:clamp(1.6rem,4vw,3.2rem);border-radius:24px;background:linear-gradient(135deg,#182a55 0%,#29205c 56%,#401d52 100%);box-shadow:0 24px 70px #080d241f}
.student-hero:after{content:"";position:absolute;width:240px;height:240px;right:-70px;top:-95px;border-radius:50%;background:#8b6dff33;filter:blur(2px)}
.student-hero h1,.student-hero p{position:relative;z-index:1}.student-hero h1{max-width:760px;font-size:clamp(2.25rem,5vw,4.2rem);letter-spacing:-.06em;line-height:1.02;margin:0 0 .7rem}.student-hero p{max-width:620px;color:#d7e3ff;font-size:1.08rem}
.student-hero .hero-kicker{color:#9fdcff;font-size:.75rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;margin-bottom:1rem}
.student-section{margin-top:1.8rem}.student-section h2{font-size:1.15rem;margin:0 0 .85rem}
.student-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:1rem}
.student-card{position:relative;overflow:hidden;display:flex;flex-direction:column;min-height:154px;padding:1.25rem;border:1px solid #39517d;border-radius:18px;background:linear-gradient(145deg,#172747,#18213d);transition:transform .2s,box-shadow .2s,border-color .2s}
.student-card:before{content:"";position:absolute;inset:0 auto auto 0;width:100%;height:4px;background:linear-gradient(90deg,#8d6cff,#50d7ff)}
.student-card:hover{transform:translateY(-4px);border-color:#9e83ff;box-shadow:0 14px 34px #070b1b45}.student-card h2{margin:.35rem 0 .4rem;font-size:1.15rem;color:#f5f0ff}.student-card p{color:#bdcce8;margin:0 0 1rem}.student-card span{margin-top:auto;color:#e0cfff;font-weight:800}.student-card:nth-child(2):before{background:linear-gradient(90deg,#58dfb4,#9b7aff)}.student-card:nth-child(3):before{background:linear-gradient(90deg,#ffc070,#ff82ac)}
.student-card.mock:before{background:linear-gradient(90deg,#7e55ff,#50d7ff)}
.proofread-big{display:flex;align-items:center;justify-content:space-between;gap:1rem;width:100%;box-sizing:border-box;padding:1.3rem 1.4rem;margin:0 0 1rem;border-radius:18px;background:#16a34a;color:#fff;text-decoration:none;font-size:1.35rem;font-weight:900;box-shadow:0 14px 34px #052e1640}.proofread-big small{display:block;font-size:.95rem;font-weight:600;color:#dcfce7;margin-top:.25rem}.proofread-big .arr{font-size:2rem;line-height:1}@media(max-width:480px){.proofread-big{font-size:1.2rem;padding:1.15rem}}
.notice-panel{padding:1.15rem 1.25rem;border:1px solid #3c5b86;border-radius:18px;background:linear-gradient(135deg,#152744,#1e2450)}
.notice-list{display:grid;gap:.7rem;margin:0;padding:0;list-style:none}.notice-list a{display:flex;justify-content:space-between;gap:1rem;padding:.8rem 1rem;border-radius:12px;background:#ffffff0a;color:#e8f1ff;text-decoration:none}.notice-list a:hover{background:#ffffff18}.notice-list small{color:#b6c9e9}.student-card.results:before{background:linear-gradient(90deg,#33d6a0,#57b7ff)}.student-card.academic:before{background:linear-gradient(90deg,#ff5f9e,#ffb35a)}.student-card.certificates:before{background:linear-gradient(90deg,#ffb35a,#ff6d9f)}
</style>
<div class="student-hero">
    <div class="hero-kicker">Simplify Connect · {{ !empty($facultySlug) ? 'Faculty portal' : 'Student portal' }}</div>
    <h1>{{ !empty($facultySlug) ? 'Faculty options' : ($portal === null ? 'Your learning world, connected.' : $portalLabels[$portal].' workspaces') }}</h1>
    <p>{{ !empty($facultySlug) ? 'Click JEE & NEET mock tests or Prime Foundation, select the exam, then proofread in the student console.' : 'Choose an institution, jump into your next mock, and keep every result and certificate in one clear place.' }}</p>
</div>
@if(!empty($facultySlug))
    <div class="student-section"><h2>Faculty options</h2><a class="proofread-big" href="{{ route('tenant.question-editor.index', $facultySlug) }}"><span>✅ Proofread Exams<small>Tap here → choose exam → student view + answers + solutions</small></span><span class="arr" aria-hidden="true">→</span></a><div class="student-grid">
    <a class="student-card mock" href="{{ route('tenant.question-editor.index', $facultySlug) }}#jee"><h2>JEE & NEET mock tests</h2><p>All JEE and NEET exams. Click an exam name to open the proofread session console.</p><span>Open all exams →</span></a>
    <a class="student-card mock" href="{{ route('tenant.question-editor.index', $facultySlug) }}#prime"><h2>Prime Foundation mock tests</h2><p>All Prime Foundation exams. Click an exam name to open the proofread session console.</p><span>Open all exams →</span></a>
    <a class="student-card" href="{{ route('tenant.question-errors.index', $facultySlug) }}"><h2>Error reports</h2><p>Questions reported with errors.</p><span>View error reports →</span></a>
    @if(!empty($facultyStaff))<a class="student-card" href="{{ route('tenant.my-staff.index', $facultySlug) }}"><h2>My Staff</h2><p>Attendance, leave and your staff details.</p><span>Open My Staff →</span></a>@endif
    </div></div>
@endif
@if(empty($facultySlug))<nav class="workspace-filters" aria-label="Filter workspaces">
    <a href="{{ route('dashboard') }}" @if($portal === null) aria-current="page" @endif>All</a>
    @foreach($availablePortals as $key => $label)
        <a href="{{ route('dashboard', ['portal' => $key]) }}" @if($portal === $key) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>@endif
@if(empty($facultySlug) && $hasStudentWorkspace && ($portal === 'student' || $portal === null))
    <div class="student-section"><h2>Student essentials</h2><div class="student-grid">
    <a class="student-card mock" href="{{ route('mock.tests.index') }}"><h2>JEE & NEET mock tests</h2><p>Open your assigned JEE and NEET practice directly.</p><span>Open mock tests →</span></a>
    @if($portal === 'student' || $memberships->contains('role', 'student'))
    <a class="student-card" href="{{ route('student.profile.edit') }}"><h2>My profile</h2><p>Keep your private student details and photo up to date.</p><span>Manage profile →</span></a>
    @endif
    <a class="student-card results" href="{{ route('student.results.index') }}"><h2>My exam results</h2><p>See the results your institution has shared with you.</p><span>View results →</span></a>
    <a class="student-card academic" href="{{ route('student.academic') }}"><h2>📈 Academic Progress</h2><p>My Results (Objective + Subjective), attendance, overall performance and feedback.</p><span>View academic progress →</span></a>
    <a class="student-card certificates" href="{{ route('student.certificates.index') }}"><h2>My certificates</h2><p>Rank 1 exam certificates and class completion certificates.</p><span>View certificates →</span></a>
    </div></div>
    <div class="student-section"><h2>Notifications</h2>
        <section class="notice-panel" aria-label="Notifications">
            <ul class="notice-list">
                <li><a href="{{ route('mock.tests.index') }}"><span><strong>Mock practice</strong><br><small>Check your assigned JEE or NEET papers and continue where you left off.</small></span><span aria-hidden="true">→</span></a></li>
                <li><a href="{{ route('student.results.index') }}"><span><strong>Results and revision</strong><br><small>Review shared results, heatmaps, and your next revision priorities.</small></span><span aria-hidden="true">→</span></a></li>
                <li><a href="{{ route('student.academic') }}"><span><strong>Academic Progress</strong><br><small>Objective OT/CT, subjective exams, attendance and overall performance chart.</small></span><span aria-hidden="true">→</span></a></li>
                <li><a href="{{ route('student.certificates.index') }}"><span><strong>Certificates</strong><br><small>Rank 1 exam certificates and completion certificates.</small></span><span aria-hidden="true">→</span></a></li>
            </ul>
        </section>
    </div>
@endif
@if(empty($facultySlug))<div class="student-section"><h2>{{ $portal === 'student' ? 'Assigned institutions' : 'Your workspaces' }}</h2><div class="grid workspace-tiles">
    @forelse($memberships as $membership)
        <a class="panel tile workspace-tile" href="{{ route('tenant.dashboard', $membership->tenant) }}">
            <small>{{ \App\Support\PortalAccess::roleLabel($membership->role) }}</small>
            <h2>{{ $membership->tenant->name }}</h2>
            <span>Open workspace <span aria-hidden="true">→</span></span>
        </a>
    @empty
        <section>
            @if($hasStudentWorkspace && ($portal === 'student' || $portal === null))
                <p>Your student account is linked. Open your mock tests or published results above.</p>
            @elseif($portal)
                <p>Your account has no active assignments for this workspace.</p>
                <a href="{{ route('dashboard') }}">See all assigned workspaces</a>
            @else
                <p>Your student or staff account does not have an active workspace assignment yet. Ask your institution administrator to link or activate your account.</p>
            @endif
        </section>
    @endforelse
</div></div>@endif
@endsection
