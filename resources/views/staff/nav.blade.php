<nav aria-label="Staff management" style="display:flex;gap:.4rem;flex-wrap:wrap;margin:.6rem 0">
    <a class="button" href="{{ route('tenant.staff.index', $tenant) }}" @if(request()->routeIs('tenant.staff.index')) aria-current="page" @endif>👥 Staff directory</a>
    <a class="button" href="{{ route('tenant.staff.attendance', $tenant) }}" @if(request()->routeIs('tenant.staff.attendance')) aria-current="page" @endif>🗓 Attendance</a>
    <a class="button" href="{{ route('tenant.staff.leave', $tenant) }}" @if(request()->routeIs('tenant.staff.leave')) aria-current="page" @endif>🌴 Leave &amp; Permission</a>
    <a class="button" href="{{ route('tenant.staff.work-reports', $tenant) }}" @if(request()->routeIs('tenant.staff.work-reports')) aria-current="page" @endif>📝 Work Reports</a>
    <a class="button" href="{{ route('tenant.schedule.index', $tenant) }}" @if(request()->routeIs('tenant.schedule.index')) aria-current="page" @endif>🗓 Daily Schedule</a>
    <a class="button" href="{{ route('tenant.schedule.yearly', $tenant) }}" @if(request()->routeIs('tenant.schedule.yearly')) aria-current="page" @endif>📅 Yearly Teacher Timetable</a>
    <a class="button" href="{{ route('tenant.staff.index', [$tenant, 'proofreader' => 1]) }}">✅ Proofreaders ({{ $counts['proofreaders'] ?? '' }})</a>
    <a class="button" href="{{ route('tenant.faculty-work.index', $tenant) }}" @if(request()->routeIs('tenant.faculty-work.*')) aria-current="page" @endif>📋 Faculty work log</a>
    <a class="button" href="{{ route('tenant.staff-operations.index', $tenant) }}" @if(request()->routeIs('tenant.staff-operations.*')) aria-current="page" @endif>🧑‍💼 Staff operations</a>
</nav>
