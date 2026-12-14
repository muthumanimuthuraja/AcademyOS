@extends('layouts.workspace')
@section('title', 'Daily Schedule')
@section('content')
@include('jee.style')
<style>
.sched{background:#fff;color:#172033;border-radius:16px;padding:1.2rem;margin:1rem 0}
.sched h2{margin:.8rem 0 .4rem}.sched table{width:100%;border-collapse:collapse;margin-bottom:1rem}
.sched th,.sched td{border:1px solid #cbd5e1;padding:.45rem;text-align:center;vertical-align:top;white-space:normal}
.sched th{background:#312e81;color:#fff}.sched td.rowlabel{font-weight:800;background:#eef2ff}
.sched .mine{outline:3px solid #f59e0b;outline-offset:-3px;font-weight:700}
.sched .quote{text-align:center;font-style:italic;color:#475569}
.cellbtn{width:100%;min-height:3.2rem;color:#172033;border:1px solid #cbd5e1}
@media print{body *{visibility:hidden}.sched,.sched *{visibility:visible}.sched{position:absolute;inset:0}
 @page{size:A4 landscape;margin:8mm}.sched{font-size:11px}}
</style>
<div class="jee-surface">
    <div class="jee-hero"><h1>🗓 Daily Schedule / Timetable</h1>
        <p>{{ \Illuminate\Support\Carbon::parse($date)->format('l, d M Y') }}
           @if($day) · {{ ucfirst($day->status) }} · version {{ $day->version }} @else · not created yet @endif
           @if($canEdit) · You can edit @else · View only @endif</p></div>
    @if(session('status'))<p role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<section class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></section>@endif

    <form method="get" action="{{ route('tenant.schedule.index', $tenant) }}"
          style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:end">
        <label>Date <input type="date" name="date" value="{{ $date }}"></label>
        <button type="submit">Open date</button>
        <button type="button" onclick="window.print()">🖨 Print / Download A4</button>
        @if($whatsapp)<a class="button" target="_blank" rel="noopener" href="{{ $whatsapp }}">💬 Share on WhatsApp</a>@endif
        @if($isAdmin)<a class="button" href="{{ route('tenant.staff.index', $tenant) }}">👥 Staff / Schedule Creators</a>@endif
        <a class="button" href="{{ route('tenant.schedule.yearly', $tenant) }}">📅 Yearly Teacher Timetable</a>
    </form>

    @if($ownClasses)
    <section><h2>⭐ My classes today</h2><ul>
        @foreach($ownClasses as $c)<li>{{ $c['section'] }} · {{ $c['row'] }} · {{ $c['column'] }} — {{ $c['text'] }}</li>@endforeach
    </ul></section>
    @endif

    @if($day || $canEdit)
    <div class="sched" id="sched-print">
        <h2 style="text-align:center">{{ $day->title ?? 'Daily Schedule' }} — {{ \Illuminate\Support\Carbon::parse($date)->format('l, d M Y') }}</h2>
        @foreach($data['sections'] as $section)
            <h2>{{ $section['title'] }}</h2>
            <table><thead><tr><th></th>@foreach($section['columns'] as $col)<th>{{ $col }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach($section['rows'] as $row)
                <tr><td class="rowlabel">{{ $row['label'] }}</td>
                @foreach($row['cells'] as $cell)
                    @php $mine = $staff && (in_array((int)$staff->id, array_map('intval',$cell['teachers'] ?? []), true)
                        || (($cell['teacher_text'] ?? '') !== '' && stripos($cell['teacher_text'], $staff->name) !== false)); @endphp
                    @php $pkey = \App\Services\TeacherTimetable::periodKeyForColumn($section['columns'][$loop->index] ?? '', $loop->index);
                         $hl = ($finderTeacher && stripos($section['title'],'prime')!==false)
                            ? (in_array($pkey,$freePeriods,true) ? 'outline:3px solid #16a34a;outline-offset:-3px;'
                               : (isset($busyPeriods[$pkey]) ? 'outline:3px solid #dc2626;outline-offset:-3px;' : '')) : ''; @endphp
                    <td colspan="{{ $cell['colspan'] ?? 1 }}" style="background:{{ $cell['color'] ?? '#fff' }};{{ $hl }}" @if($mine) class="mine" @endif>
                        {{ $cell['text'] ?? '' }}
                        @php $tnames = collect($cell['teachers'] ?? [])->map(fn ($id) => $names[$id] ?? null)->filter()->implode(', '); @endphp
                        @if($tnames)<br><small>{{ $tnames }}</small>@endif
                        @if(!empty($cell['teacher_text']))<br><small>{{ $cell['teacher_text'] }}</small>@endif
                    </td>
                @endforeach</tr>
            @endforeach
            </tbody></table>
        @endforeach
        @if(!empty($day->quote))<p class="quote">“{{ $day->quote }}”</p>@endif
    </div>
    @else
        <section><p>Schedule for {{ $date }} is not published yet.</p></section>
    @endif

    @if($isAdmin)
    <section aria-label="Schedule creators"><h2>🗓 Schedule Creators (select multiple)</h2>
        <p><small>Only these staff + Owner/Administrator/site admin can create/edit. Everyone else views the published schedule.
           Selected staff need a login (Create/link login in Staff directory).</small></p>
        <form method="post" action="{{ route('tenant.staff.schedule-creators', $tenant) }}">
            @csrf
            @foreach($allStaff as $s)
            <label style="display:inline-block;margin:.2rem .6rem .2rem 0">
                <input type="checkbox" name="staff_ids[]" value="{{ $s->id }}" @checked($s->is_schedule_creator)>
                {{ $s->emp_id }} {{ $s->name }}@unless($s->user_id) (no login)@endunless</label>
            @endforeach
            <br><button type="submit">Save Schedule Creators</button>
            <small id="creator-warn" role="alert"></small>
        </form>
    </section>
    @endif


    @if($canEdit)
    <section aria-label="Free period finder" class="panel"><h2>🔎 Free Period Finder — Prime 6–10</h2>
        <p><small>Teachers timetable is fixed by school for one year. Prime classes can take only
        periods where the teacher is <strong>FREE</strong> in the yearly timetable.
        Green outline = free, red outline = busy in Prime grid below.</small></p>
        <form method="get" action="{{ route('tenant.schedule.index', $tenant) }}"
              style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:end">
            <input type="hidden" name="date" value="{{ $date }}">
            <label>Prime class <select name="finder_class">
                @foreach($primeClasses as $cls)<option @selected($finderClass===$cls)>{{ $cls }}</option>@endforeach
            </select></label>
            <label>Teacher <select name="finder_teacher" required>
                <option value="">— choose teacher —</option>
                @foreach($allStaff as $s)<option value="{{ $s->id }}" @selected($finderTeacher===$s->id)>{{ $s->emp_id }} — {{ $s->name }}</option>@endforeach
            </select></label>
            <label>Subject <input name="finder_subject" value="{{ $finderSubject }}" placeholder="e.g. MATH"></label>
            <button type="submit">✨ Auto-suggest free slots</button>
        </form>
        @if($finderTeacher)
        <h3>Suggested free slots — {{ $finderClass }} · {{ \Illuminate\Support\Carbon::parse($date)->format('l') }}</h3>
        @if($freePeriods)
        <div style="display:flex;gap:.4rem;flex-wrap:wrap">
            @foreach($freePeriods as $key)
            <form method="post" action="{{ route('tenant.schedule.assign-prime', $tenant) }}">
                @csrf <input type="hidden" name="schedule_date" value="{{ $date }}">
                <input type="hidden" name="prime_class" value="{{ $finderClass }}">
                <input type="hidden" name="teacher_id" value="{{ $finderTeacher }}">
                <input type="hidden" name="subject" value="{{ $finderSubject ?: 'Prime class' }}">
                <input type="hidden" name="period_key" value="{{ $key }}">
                <button type="submit">✅ Period {{ $periods[$key][0] }} ({{ $periods[$key][1] }}) — assign</button>
            </form>
            @endforeach
        </div>
        @else <p>No free periods for this teacher on this weekday.</p> @endif
        @if($busyPeriods)<p><small>Busy (blocked):
            @foreach($busyPeriods as $key=>$label) Period {{ $periods[$key][0] }} {{ $label }}; @endforeach</small></p>@endif
        @endif
    </section>
    @endif

    @if($canEdit)
    <section aria-label="Schedule builder"><h2>✏️ Click-to-edit builder</h2>
        <form method="post" action="{{ route('tenant.schedule.copy-previous', $tenant) }}"
              style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:end">
            @csrf <input type="hidden" name="schedule_date" value="{{ $date }}">
            <label><input type="checkbox" name="replace" value="1"> Replace existing</label>
            <button type="submit">📋 Copy previous day</button>
        </form>
        <form method="post" action="{{ route('tenant.schedule.save', $tenant) }}" id="sched-form">
            @csrf <input type="hidden" name="schedule_date" value="{{ $date }}">
            <input type="hidden" name="data_json" id="data_json">
            <label>Title <input name="title" value="{{ $day->title ?? 'Daily Schedule' }}"></label>
            <label>Quote footer <input name="quote" value="{{ $day->quote ?? '' }}" placeholder="e.g. Discipline is the bridge between goals and achievement."></label>
            <div id="builder"></div>
            <button type="button" id="add-section">➕ Add section</button>
            <div id="cell-editor" class="panel" hidden>
                <h3>Edit cell</h3>
                <label>Subject / activity <input id="ce-text"></label>
                <label>Teachers (select staff) <select id="ce-teachers" multiple size="5">
                    @foreach($allStaff as $s)<option value="{{ $s->id }}">{{ $s->emp_id }} — {{ $s->name }}</option>@endforeach
                </select></label>
                <label>Teachers (free text) <input id="ce-teacher-text"></label>
                <label>Merge across columns (colspan) <input id="ce-colspan" type="number" min="1" max="16" value="1"></label>
                <div>Colour:
                    @foreach($colors as $color)<button type="button" class="swatch" data-color="{{ $color }}"
                        style="background:{{ $color }};width:2rem;height:2rem;border:1px solid #94a3b8" aria-label="Colour {{ $color }}"></button>@endforeach
                </div>
                <button type="button" id="ce-apply">Apply to cell</button>
            </div>
            <p><button type="submit" name="status" value="draft">💾 Save draft</button>
               <button type="submit" name="status" value="published">✅ Publish schedule</button></p>
        </form>
    </section>
    <script>
    (() => {
      const state = @json($data);
      const names = @json($names);
      let selected = null, selectedColor = '#ffffff';
      const builder = document.getElementById('builder');
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
      const blankCell = () => ({text:'',teachers:[],teacher_text:'',color:'#ffffff',colspan:1});
      function render() {
        builder.innerHTML = state.sections.map((sec, si) => `
        <div class="panel"><label>Section title <input data-sec-title="${si}" value="${esc(sec.title)}"></label>
          <button type="button" data-del-section="${si}">Remove section</button>
          <button type="button" data-add-col="${si}">➕ Period column</button>
          <button type="button" data-del-col="${si}">➖ Period column</button>
          <button type="button" data-add-row="${si}">➕ Row</button>
          <div style="overflow:auto"><table><thead><tr><th>Row</th>
          ${sec.columns.map((c,ci)=>`<th><input data-col="${si}:${ci}" value="${esc(c)}" aria-label="Period"></th>`).join('')}<th></th></tr></thead>
          <tbody>${sec.rows.map((row,ri)=>`<tr><td><input data-row="${si}:${ri}" value="${esc(row.label)}"></td>
            ${row.cells.map((cell,ci)=>`<td colspan="${cell.colspan||1}"><button type="button" class="cellbtn"
              style="background:${esc(cell.color||'#fff')}" data-cell="${si}:${ri}:${ci}">${esc(cell.text)||'＋'}<br><small>${
              esc([...(cell.teachers||[]).map(id=>names[id]||''), cell.teacher_text||''].filter(Boolean).join(', '))}</small></button></td>`).join('')}
            <td><button type="button" data-del-row="${si}:${ri}">✕</button></td></tr>`).join('')}
          </tbody></table></div></div>`).join('');
        builder.querySelectorAll('[data-sec-title]').forEach(el => el.oninput = () => state.sections[+el.dataset.secTitle].title = el.value);
        builder.querySelectorAll('[data-col]').forEach(el => el.oninput = () => { const [s,c]=el.dataset.col.split(':').map(Number); state.sections[s].columns[c]=el.value; });
        builder.querySelectorAll('[data-row]').forEach(el => el.oninput = () => { const [s,r]=el.dataset.row.split(':').map(Number); state.sections[s].rows[r].label=el.value; });
        builder.querySelectorAll('[data-cell]').forEach(el => el.onclick = () => openCell(el.dataset.cell.split(':').map(Number)));
        builder.querySelectorAll('[data-add-row]').forEach(el => el.onclick = () => { const s=state.sections[+el.dataset.addRow];
          s.rows.push({label:'New row',cells:s.columns.map(blankCell)}); render(); });
        builder.querySelectorAll('[data-del-row]').forEach(el => el.onclick = () => { const [s,r]=el.dataset.delRow.split(':').map(Number);
          state.sections[s].rows.splice(r,1); render(); });
        builder.querySelectorAll('[data-add-col]').forEach(el => el.onclick = () => { const s=state.sections[+el.dataset.addCol];
          s.columns.push('Period '+(s.columns.length+1)); s.rows.forEach(r=>r.cells.push(blankCell())); render(); });
        builder.querySelectorAll('[data-del-col]').forEach(el => el.onclick = () => { const s=state.sections[+el.dataset.delCol];
          if(s.columns.length>1){s.columns.pop(); s.rows.forEach(r=>r.cells.pop()); render();} });
        builder.querySelectorAll('[data-del-section]').forEach(el => el.onclick = () => { state.sections.splice(+el.dataset.delSection,1); render(); });
      }
      function openCell([s,r,c]) {
        selected = [s,r,c];
        const cell = state.sections[s].rows[r].cells[c];
        document.getElementById('cell-editor').hidden = false;
        document.getElementById('ce-text').value = cell.text || '';
        document.getElementById('ce-teacher-text').value = cell.teacher_text || '';
        document.getElementById('ce-colspan').value = cell.colspan || 1;
        selectedColor = cell.color || '#ffffff';
        [...document.getElementById('ce-teachers').options].forEach(o =>
          o.selected = (cell.teachers||[]).map(Number).includes(+o.value));
        document.getElementById('cell-editor').scrollIntoView({behavior:'smooth'});
      }
      document.querySelectorAll('.swatch').forEach(el => el.onclick = () => selectedColor = el.dataset.color);
      document.getElementById('ce-apply').onclick = () => {
        if (!selected) return;
        const [s,r,c] = selected;
        state.sections[s].rows[r].cells[c] = {
          text: document.getElementById('ce-text').value,
          teachers: [...document.getElementById('ce-teachers').selectedOptions].map(o=>+o.value),
          teacher_text: document.getElementById('ce-teacher-text').value,
          color: selectedColor,
          colspan: Math.max(1, +document.getElementById('ce-colspan').value || 1)};
        render();
      };
      document.getElementById('add-section').onclick = () => {
        state.sections.push({title:'New section',type:'grid',columns:['8:00–8:40','8:40–9:20'],
          rows:[{label:'Row 1',cells:[blankCell(),blankCell()]}]}); render();
      };
      document.getElementById('sched-form').onsubmit = () =>
        document.getElementById('data_json').value = JSON.stringify(state);
      render();
    })();
    </script>
    @endif
</div>
@endsection
