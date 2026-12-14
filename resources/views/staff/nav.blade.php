<nav aria-label="Staff management" style="display:flex;gap:.4rem;flex-wrap:wrap;margin:.6rem 0">
    <a class="button" href="{{ route('tenant.staff.index', $tenant) }}" @if(request()->routeIs('tenant.staff.index')) aria-current="page" @endif>👥 Staff directory</a>
    <a class="button" href="{{ route('tenant.staff.attendance', $tenant) }}" @if(request()->routeIs('tenant.staff.attendance')) aria-current="page" @endif>🗓 Attendance</a>
    <a class="button" href="{{ route('tenant.staff.leave', $tenant) }}" @if(request()->routeIs('tenant.staff.leave')) aria-current="page" @endif>🌴 Leave &amp; Permission</a>
    <a class="button" href="{{ route('tenant.staff.index', [$tenant, 'proofreader' => 1]) }}">✅ Proofreaders ({{ $counts['proofreaders'] ?? '' }})</a>
</nav>
